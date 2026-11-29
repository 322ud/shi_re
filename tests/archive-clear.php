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
    foreach ([null, 'nein', 'JA', true] as $answer) {
        $request->confirmation = $answer;
        if ($controller->saveSettings()->status !== 400 || count($storage->names) !== 7) throw new \RuntimeException('Confirmation bypass');
    }
    $request->confirmation = 'ja';
    if (!$controller->saveSettings()->data['success'] || $locking->locked
        || $storage->names !== ['draft.xml', 'draft.json', 'tmp.xml', 'validation-proof.json']) {
        throw new \RuntimeException('Archive deletion or preservation failed');
    }
    if (!$controller->saveSettings()->data['success']) throw new \RuntimeException('Empty archive failed');
    $storage->names = ['26 121.xml', '26 130', '26 999.pdf'];
    $request->action = 'skip_number';
    foreach ([['26 130.xml', 'unzulässiges Format'], ['26 131 ', 'unzulässiges Format'], [null, 'unzulässiges Format'], ['26 130', 'Nummer zu klein'], ['26 129', 'Nummer zu klein'], ['25 999', 'Nummer zu klein']] as [$number, $error]) {
        $before = $storage->names;
        $request->number = $number;
        $response = $controller->saveSettings();
        if ($response->status !== 400 || $response->data['error'] !== $error || $storage->names !== $before || $locking->locked) throw new \RuntimeException('Invalid skip changed archive');
    }
    $request->number = '26 131';
    $response = $controller->saveSettings();
    if (!$response->data['success'] || $response->data['archiveStatus'] !== 'bis 26 131' || !$storage->fileExists('26 131') || $locking->locked) throw new \RuntimeException('Skip failed');
    if ($controller->saveSettings()->status !== 400) throw new \RuntimeException('Repeated number accepted');
    $request->action = 'clear_archive';
    $response = $controller->saveSettings();
    if ($storage->names !== [] || $response->data['archiveStatus'] !== 'leer') throw new \RuntimeException('Clear must delete XML, PDF and markers and report empty archive');
    $storage->names = [];
    $request->action = 'skip_number';
    if (!$controller->saveSettings()->data['success']) throw new \RuntimeException('Skip in empty archive failed');
    echo "Archive skip validation and creation passed.\n";
    echo "Archive deletion passed: confirmation, preservation, repeated deletion, lock release.\n";
}
