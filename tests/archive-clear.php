<?php
declare(strict_types=1);
namespace OCP { interface IRequest {} }
namespace OCP\Files { interface IAppData {} }
namespace OCP\Lock { interface ILockingProvider { public const LOCK_EXCLUSIVE = 2; } }
namespace OCP\AppFramework {
    class Controller { public function __construct($name, protected $request) {} }
}
namespace OCP\AppFramework\Http {
    class JSONResponse { public function __construct(public array $data, public int $status = 200) {} }
}
namespace OCA\ShiRE\Service { class KositValidatorService { public function isActive(): bool { return true; } } class InvoiceTemplateService {} class PdfDependencyService {} }
namespace {
    require __DIR__ . '/proof-fixtures.php';
    require __DIR__ . '/../lib/Controller/PdfAdminController.php';
    require __DIR__ . '/../lib/Service/ArchiveStatusService.php';
    $request = new class implements \OCP\IRequest {
        public mixed $confirmation = null;
        public string $action = 'clear_archive';
        public mixed $number = null;
        public function getParam($key) { return match ($key) { 'action' => $this->action, 'number' => $this->number, default => $this->confirmation }; }
    };
    $storage = new class implements \OCP\Files\IAppData {
        public array $names = ['26 121.xml', '26 121.pdf', 'draft.xml', 'draft.json', 'tmp.xml', 'legacy.pdf', 'validation-proof.json'];
        public function newFile($name, $content) {
            if ($content !== '' || $this->fileExists($name)) throw new \RuntimeException('Invalid marker write');
            $this->names[] = $name;
        }
        public function fileExists($name): bool { return in_array($name, $this->names, true); }
        public function getFolder($name) { return $this; }
        public function getDirectoryListing() {
            return array_map(fn ($name) => new class($this, $name) {
                public function __construct(private object $storage, private string $name) {}
                public function getName() { return $this->name; }
                public function delete() { $this->storage->names = array_values(array_diff($this->storage->names, [$this->name])); }
            }, $this->names);
        }
    };
    $locking = new class implements \OCP\Lock\ILockingProvider {
        public bool $locked = false;
        public function acquireLock($key, $type) { $this->locked = true; }
        public function releaseLock($key, $type) { $this->locked = false; }
    };
    $proof = new \OCA\ShiRE\Service\ValidationProofService($storage, proofUsers(), $locking, new \OCA\ShiRE\Service\KositValidatorService());
    $controller = new \OCA\ShiRE\Controller\PdfAdminController('shi_re', $request,
        new \OCA\ShiRE\Service\InvoiceTemplateService(), new \OCA\ShiRE\Service\PdfDependencyService(), $storage, $proof);
    foreach (['saveSettings', 'clearArchive'] as $method) {
        $reflection = new \ReflectionMethod($controller, $method);
        foreach (['NoAdminRequired', 'NoCSRFRequired'] as $attribute) {
            if ($reflection->getAttributes('OCP\\AppFramework\\Http\\Attribute\\' . $attribute)) {
                throw new \RuntimeException('Admin or CSRF protection disabled');
            }
        }
    }
    $before = $storage->names;
    foreach ([null, 'nein', 'ja'] as $confirmation) {
        $request->confirmation = $confirmation;
        foreach (['saveSettings', 'clearArchive'] as $method) {
            if ($controller->$method()->status !== 410 || $storage->names !== $before) throw new \RuntimeException('Legacy route still mutates the archive');
        }
    }
    echo "Legacy archive routes reject mutations; tenant archive operations are covered in tenants.php.\n";
}
