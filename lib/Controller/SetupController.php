<?php
declare(strict_types=1);
namespace OCA\ShiRE\Controller;
use OCA\ShiRE\Service\TenantContext;
use OCA\ShiRE\Service\TenantStorage;
use OCA\ShiRE\Service\SetupService;
use OCA\ShiRE\Service\ArchiveStatusService;
use OCA\ShiRE\Service\ValidationProofService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\Route;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
class SetupController extends Controller {
    public function __construct(string $appName, IRequest $request, private TenantContext $context,
        private TenantStorage $storage, private SetupService $setup, private ValidationProofService $proof,
        private ?\OCA\ShiRE\Service\InvoiceTemplateService $templates = null) {
        parent::__construct($appName, $request);
    }
    #[NoAdminRequired]
    #[Route(Route::TYPE_FRONTPAGE, verb: 'POST', url: '/setup')]
    public function save(): JSONResponse {
        $master = $this->context->requireMaster();
        $action = (string)$this->request->getParam('action');
        $labels = ['settings' => 'Einstellungen speichern', 'assign' => 'Nutzerzuordnung ändern',
            'migrate' => 'Bisherige Daten übernehmen', 'clear_archive' => 'Archiv leeren', 'skip_number' => 'Nummer überspringen',
            'activate_templates' => 'Vorlagen prüfen und aktivieren', 'restore_templates' => 'Geltende Vorlagen wiederherstellen'];
        try {
            $this->context->register();
            $this->storage->initialize($master);
            switch ($this->request->getParam('action')) {
                case 'activate_templates':
                case 'restore_templates':
                    $this->setup->log($labels[$action] . ': gestartet.');
                    $this->proof->locked(function () use ($action) {
                        if ($this->storage->getFolder('/')->fileExists('draft.json')) throw new \RuntimeException('Bitte zuerst den Entwurf abschließen oder löschen.');
                        if ($this->templates === null) throw new \RuntimeException('Vorlagendienst nicht verfügbar.');
                        if ($action === 'activate_templates') $this->templates->activateTenantTemplates();
                        else $this->templates->restoreTenantTemplates();
                    });
                    break;
                case 'search': return new JSONResponse(['success' => true, 'users' => $this->setup->candidates((string)$this->request->getParam('query'))]);
                case 'assign':
                    $enabled = $this->request->getParam('enabled');
                    if (!is_bool($enabled)) throw new \InvalidArgumentException('Ungültige Zuordnung.');
                    $this->setup->assign((string)$this->request->getParam('uid'), $enabled); break;
                case 'settings':
                    $settings = $this->request->getParam('settings');
                    if (!is_array($settings)) throw new \InvalidArgumentException('Einstellungen fehlen.');
                    $this->setup->save($settings); break;
                case 'migrate': $this->setup->migrate(); break;
                case 'clear_archive':
                case 'skip_number':
                    $this->proof->locked(function () {
                        $folder = $this->storage->getFolder('/');
                        if ($folder->fileExists('draft.json')) throw new \RuntimeException('Bitte zuerst den Entwurf abschließen oder löschen.');
                        if ($this->request->getParam('action') === 'clear_archive') {
                            if ($this->request->getParam('confirmation') !== 'ja') throw new \InvalidArgumentException('Bestätigung mit "ja" erforderlich.');
                            foreach ($folder->getDirectoryListing() as $file) {
                                if (str_ends_with($file->getName(), '.pdf') || preg_match('/^\d{2} \d{3}(?:\.xml)?$/D', $file->getName())) $file->delete();
                            }
                        } else {
                            $number = $this->request->getParam('number');
                            $highest = (new ArchiveStatusService($this->storage))->highestNumber();
                            if (!is_string($number) || !preg_match('/^\d{2} \d{3}$/D', $number) || ($highest !== null && strcmp($number, $highest) <= 0)) throw new \InvalidArgumentException('Nummer ungültig oder zu klein.');
                            $folder->newFile($number, '');
                        }
                    }); break;
                default: throw new \InvalidArgumentException('Unbekannte Aktion.');
            }
            $detail = match ($action) {
                'settings' => ' (' . json_encode($this->request->getParam('settings'), JSON_UNESCAPED_UNICODE) . ')',
                'assign' => ' (' . (string)$this->request->getParam('uid') . ': ' . ($this->request->getParam('enabled') ? 'zugeordnet' : 'entfernt') . ')',
                'skip_number' => ' (' . (string)$this->request->getParam('number') . ')',
                default => '',
            };
            $this->setup->log(($labels[$action] ?? $action) . $detail . ': erfolgreich.');
            return new JSONResponse(['success' => true, 'messages' => $this->setup->messages()]);
        } catch (\Throwable $e) {
            $this->setup->log(($labels[$action] ?? 'Aktion') . ': ' . $e->getMessage(), true);
            return new JSONResponse(['success' => false, 'error' => $e->getMessage(), 'messages' => $this->setup->messages()], 400);
        }
    }
}
