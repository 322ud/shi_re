<?php
declare(strict_types=1);
namespace OCP { interface IRequest {} }
namespace OCP\Files { interface IAppData {} }
namespace OCP\AppFramework {
    class Controller { public function __construct($name, protected $request) {} }
}
namespace OCP\AppFramework\Http {
    class JSONResponse { public function __construct(public array $data, public int $status = 200) {} }
}
namespace OCA\ShiRE\Service {
    class InvoiceTemplateService {
        public bool $enabled = false;
        public bool $invalid = false;
        public array $files = [];
        public function usesCustomTemplates(): bool { return $this->enabled; }
        public function upload($files, $names): void {
            if ($this->invalid) throw new \InvalidArgumentException('Ungültige Vorlage.');
            $this->files = $files;
        }
        public function setCustomTemplates(bool $enabled): void { $this->enabled = $enabled; }
        public function disable($reason): void {}
    }
    class PdfDependencyService { public function status(): array { return ['pdf_enabled' => false]; } }
    class OdtInvoiceRenderer { public const MAX_ODT = 10485760; }
    class ValidationProofService {}
}
namespace OCA\ShiRE\Controller {
    // The HTTP upload boundary is simulated; this does not test a Nextcloud installation.
    function is_uploaded_file($path): bool { return is_file($path); }
}
namespace {
    require __DIR__ . '/../lib/Controller/PdfAdminController.php';
    $path = tempnam(sys_get_temp_dir(), 'shire-upload-');
    file_put_contents($path, '<xml/>');
    try {
        $request = new class($path) implements \OCP\IRequest {
            public bool $empty = false;
            public function __construct(private string $path) {}
            public function getParam($key) { return 'yes'; }
            public function getUploadedFile($key) {
                return !$this->empty && $key === 'xml'
                    ? ['error' => UPLOAD_ERR_OK, 'tmp_name' => $this->path, 'name' => 'invoice.xml'] : null;
            }
        };
        $templates = new \OCA\ShiRE\Service\InvoiceTemplateService();
        $controller = new \OCA\ShiRE\Controller\PdfAdminController('shi_re', $request, $templates,
            new \OCA\ShiRE\Service\PdfDependencyService(), new class implements \OCP\Files\IAppData {},
            new \OCA\ShiRE\Service\ValidationProofService());
        foreach (['NoAdminRequired', 'NoCSRFRequired'] as $attribute) {
            if ((new \ReflectionMethod($controller, 'upload'))->getAttributes('OCP\\AppFramework\\Http\\Attribute\\' . $attribute)) {
                throw new \RuntimeException('Upload protection disabled');
            }
        }
        foreach ([false, true] as $enabled) {
            $templates->enabled = $enabled;
            if ($controller->upload()->status !== 200 || !$templates->enabled || $templates->files !== ['xml' => '<xml/>']) {
                throw new \RuntimeException('Installation or replacement failed');
            }
        }
        $templates->enabled = false;
        $templates->invalid = true;
        if ($controller->upload()->status !== 400 || $templates->enabled) throw new \RuntimeException('Invalid upload activated');
        $request->empty = true;
        if ($controller->upload()->status !== 400 || $templates->enabled) throw new \RuntimeException('Empty upload activated');
        echo "Template upload: installation, replacement, invalid and empty uploads passed.\n";
    } finally { unlink($path); }
}
