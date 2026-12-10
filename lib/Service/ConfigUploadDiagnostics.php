<?php
declare(strict_types=1);
namespace OCA\ShiRE\Service;

use OCP\IRequest;
use OCP\Files\Storage\IStorage;
use Psr\Log\LoggerInterface;

/** Diagnose only failed PUTs to the current user's Config mount; never record headers or content. */
class ConfigUploadDiagnostics {
    private bool $registered = false;

    public function __construct(private IRequest $request, private LoggerInterface $logger) {}

    public function observe(string $uid, ?IStorage $storage): void {
        if ($this->registered || $this->request->getMethod() !== 'PUT') return;
        $path = rawurldecode((string)parse_url($this->request->getRequestUri(), PHP_URL_PATH));
        $prefix = '/remote.php/dav/files/' . $uid . '/ShiRE/Config/';
        $offset = strpos($path, $prefix);
        if ($offset === false) return;
        $relative = substr($path, $offset + strlen($prefix));
        if ($relative === '' || in_array('..', explode('/', $relative), true)) return;
        $this->registered = true;
        $before = $this->snapshot($storage, $relative);
        register_shutdown_function(function () use ($storage, $relative, $before): void {
            $status = http_response_code();
            if (!is_int($status) || $status < 400) return;
            try {
                $this->logger->warning('ShiRE Config-Upload fehlgeschlagen', [
                    'app' => 'shi_re', 'http_status' => $status,
                    'before' => $before, 'after' => $this->snapshot($storage, $relative),
                ]);
            } catch (\Throwable) {
                // Diagnostics must not change the upload response.
            }
        });
    }

    private function snapshot(?IStorage $storage, string $path): array {
        if ($storage === null) return ['mount_available' => false];
        try {
            $cache = $storage->getCache();
            return [
                'mount_available' => true,
                'parent_exists' => $storage->is_dir(dirname($path) === '.' ? '' : dirname($path)),
                'parent_creatable' => $storage->isCreatable(dirname($path) === '.' ? '' : dirname($path)),
                'file_exists' => $storage->file_exists($path),
                'cached_file_id' => $cache->getId($path),
                'cached_root_id' => $cache->getId(''),
            ];
        } catch (\Throwable $e) {
            return ['mount_available' => true, 'inspection_error' => get_class($e)];
        }
    }
}
