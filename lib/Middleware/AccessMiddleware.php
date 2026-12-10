<?php
declare(strict_types=1);
namespace OCA\ShiRE\Middleware;
use OCA\ShiRE\Controller\PageController;
use OCA\ShiRE\Controller\SetupController;
use OCA\ShiRE\Controller\ValidatorAdminController;
use OCA\ShiRE\Service\TenantContext;
use OCP\AppFramework\Middleware;
use OCP\AppFramework\Http\JSONResponse;
class AccessMiddleware extends Middleware {
    public function __construct(private TenantContext $context) {}
    public function beforeController($controller, $methodName) {
        if ($controller instanceof PageController) return; // index renders the dedicated error page.
        if ($controller instanceof SetupController) { $this->context->requireMaster(); return; }
        if ($controller instanceof ValidatorAdminController && $methodName !== 'status') return;
        if ($controller instanceof \OCA\ShiRE\Controller\PdfAdminController) return; // Native Nextcloud admin checks remain active.
        $this->context->requireAccess();
    }
    public function afterException($controller, $methodName, \Exception $exception) {
        if ($exception->getCode() !== 403) throw $exception;
        return new JSONResponse(['success' => false, 'error' => 'keine Nutzungsrechte definiert'], 403);
    }
}
