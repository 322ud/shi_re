<?php
declare(strict_types=1);

namespace OCA\ShiRE\Controller;

use OCA\ShiRE\Service\InvoiceTemplateService;
use OCA\ShiRE\Service\PdfDependencyService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\Route;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\Files\IAppData;
use OCA\ShiRE\Service\ValidationProofService;

/** Administratorzugriff und CSRF-Schutz bleiben für alle Methoden aktiv. */
class PdfAdminController extends Controller {
    public function __construct(string $appName, IRequest $request,
        private InvoiceTemplateService $templates, private PdfDependencyService $dependencies,
        private IAppData $appData, private ValidationProofService $proof,
    ) { parent::__construct($appName, $request); }

    #[Route(Route::TYPE_FRONTPAGE, verb: 'POST', url: '/admin/archive/clear')]
    public function clearArchive(): JSONResponse {
        return new JSONResponse(['success' => false, 'error' => 'Diese Funktion wurde nach ShiRE einrichten verschoben.'], 410);
    }


    #[Route(Route::TYPE_FRONTPAGE, verb: 'POST', url: '/admin/pdf/status')]
    public function status(): JSONResponse {
        return new JSONResponse(['success' => true, 'status' => $this->dependencies->status()]);
    }

    #[Route(Route::TYPE_FRONTPAGE, verb: 'POST', url: '/admin/pdf/settings')]
    public function saveSettings(): JSONResponse {
        return new JSONResponse(['success' => false, 'error' => 'Diese Funktion wurde nach ShiRE einrichten verschoben.'], 410);
    }

    #[Route(Route::TYPE_FRONTPAGE, verb: 'POST', url: '/admin/pdf/templates/discard')]
    public function discard(): JSONResponse {
        return new JSONResponse(['success' => false, 'error' => 'Diese Funktion wurde nach ShiRE einrichten verschoben.'], 410);
    }

    #[Route(Route::TYPE_FRONTPAGE, verb: 'POST', url: '/admin/pdf/templates')]
    public function upload(): JSONResponse {
        return new JSONResponse(['success' => false, 'error' => 'Diese Funktion wurde nach ShiRE einrichten verschoben.'], 410);
    }
}
