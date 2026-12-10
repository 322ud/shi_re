<?php

namespace OCA\ShiRE\Controller;

use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\Route;
use OCP\AppFramework\Http\ContentSecurityPolicy;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IRequest;
use OCP\Util;

class PageController extends Controller {

    public function __construct(
        string $appName,
        IRequest $request,
        private \OCP\IURLGenerator $urls,
        private \OCA\ShiRE\Service\TextEditorLoader $textEditorLoader,
        private \OCP\IConfig $config,
        private \OCA\ShiRE\Service\TenantContext $tenant,
        private \OCA\ShiRE\Service\TenantStorage $storage,
        private \OCA\ShiRE\Service\SetupService $setup,
        private ?\OCA\ShiRE\Service\InvoiceTemplateService $templates = null,
        private ?\OCA\ShiRE\Service\DomService $domService = null
    ) {
        parent::__construct($appName, $request);
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    #[Route(Route::TYPE_FRONTPAGE, verb: 'GET', url: '/')]
    public function index(): TemplateResponse {
        if ($this->tenant->master() === null) { $denied = new TemplateResponse('shi_re', 'denied'); $denied->setStatus(403); return $denied; }
        if ($this->tenant->isMaster()) {
            $this->tenant->register();
            $this->storage->initialize($this->tenant->uid());
            $record = $this->tenant->registry()[$this->tenant->uid()];
            if (!($record['seen'] ?? false) || $this->request->getParam('view') === 'setup'
                || ($this->config->getAppValue('shi_re', 'migration_complete', 'no') !== 'yes'
                    && $this->request->getParam('view') !== 'invoice')) {
                $this->tenant->mutate(function (&$records) { $records[$this->tenant->uid()]['seen'] = true; });
                Util::addScript('shi_re', 'setup');
                Util::addScript('shi_re', 'readme');
                Util::addStyle('shi_re', 'readme');
                Util::addStyle('shi_re', 'setup');
                $nextNumber = ''; $numberError = '';
                try { $nextNumber = $this->domService?->nextInvoiceNumber() ?? ''; }
                catch (\Throwable $e) { $numberError = $e->getMessage(); }
                return new TemplateResponse('shi_re', 'setup', [
                    'configUrl' => $this->urls->linkToRoute('files.view.index', ['dir' => '/ShiRE/Config']),
                    'nextNumber' => $nextNumber, 'numberError' => $numberError,
                    'templateStatus' => $this->templates?->tenantTemplateStatus(),
                    'messages' => $this->setup->messages(),
                    'readmeUrl' => $this->urls->linkToRoute('shi_re.page.readme'),
                    'helpDocument' => 'master',
                    'settings' => $record['settings'], 'slaves' => $record['slaves'],
                    'migrationAvailable' => $this->setup->migrationAvailable(),
                    'archiveHasEntries' => (new \OCA\ShiRE\Service\ArchiveStatusService($this->storage))->hasEntries(),
                    'archiveUrl' => $this->urls->linkToRoute('files.view.index', ['dir' => '/ShiRE/Archiv']),
                    'archiveStatus' => (new \OCA\ShiRE\Service\ArchiveStatusService($this->storage))->summary(),
                    'systemMailEnabled' => \OCA\ShiRE\Service\InvoiceMailService::systemEnabled($this->config),
                    'folder' => 'ShiRE',
                    'appUrl' => $this->urls->linkToRoute('shi_re.page.index', ['view' => 'invoice']),
                    'saveUrl' => $this->urls->linkToRoute('shi_re.setup.save'),
                ]);
            }
        }
        $this->textEditorLoader->load();
        Util::addScript('shi_re', 'readme');
        // Gemeinsames Layout der App laden.
        Util::addStyle('shi_re', 'style');
        Util::addStyle('shi_re', 'readme');
        Util::addStyle('shi_re', 'validation-actions');

        // Reihenfolge ist wichtig:
        // 1. state stellt window.ShiRE und den gemeinsamen Zustand bereit.
        // 2. dom enthält DOM-Hilfsfunktionen.
        // 3. api nutzt den Zustand und kapselt Serveraufrufe/Heartbeat.
        // 4. calc berechnet Netto/USt/Summe.
        // 5. views bauen die Oberflächen.
        // 6. main startet die App.
        Util::addScript('shi_re', 'state');
        Util::addScript('shi_re', 'dom');
        Util::addScript('shi_re', 'validation-actions');
        Util::addScript('shi_re', 'api');
        Util::addScript('shi_re', 'progress');
        Util::addScript('shi_re', 'calc');
        Util::addScript('shi_re', 'draft');
        Util::addScript('shi_re', 'views/form');
        Util::addScript('shi_re', 'views/create-xml-invoice');
        Util::addScript('shi_re', 'main');

        $response = new TemplateResponse('shi_re', 'index', [
            'setupUrl' => $this->tenant->isMaster() ? $this->urls->linkToRoute('shi_re.page.index', ['view' => 'setup']) : '',
            'readmeUrl' => $this->urls->linkToRoute('shi_re.page.readme'),
            'invoiceMailEnabled' => \OCA\ShiRE\Service\InvoiceMailService::enabled($this->config, $this->tenant)
                && trim($this->tenant->setting('invoice_mail_recipient', '')) !== '',
            'invoiceMailRecipient' => \OCA\ShiRE\Service\InvoiceMailService::enabled($this->config, $this->tenant)
                ? trim($this->tenant->setting('invoice_mail_recipient', '')) : '',
            'messageArea' => $this->config->getAppValue('shi_re', 'message_area', 'yes') === 'yes',
        ]);
        // Die PDF-Vorschau lädt das empfangene PDF als Blob in einem iframe.
        $csp = new ContentSecurityPolicy();
        $csp->addAllowedFrameDomain('blob:');
        $response->setContentSecurityPolicy($csp);
        return $response;
    }
    #[NoAdminRequired]
    #[NoCSRFRequired]
    #[Route(Route::TYPE_FRONTPAGE, verb: 'GET', url: '/readme')]
    public function readme(string $document = 'readme'): TemplateResponse {
        $this->textEditorLoader->load();
        Util::addStyle('shi_re', 'readme');
        Util::addStyle('shi_re', 'readme-page');
        Util::addScript('shi_re', 'readme');
        return new TemplateResponse('shi_re', 'readme', [
            'readmeUrl' => $this->urls->linkToRoute('shi_re.page.readme'),
            'appUrl' => $this->urls->linkToRoute('shi_re.page.index', ['view' => 'invoice']),
            'document' => in_array($document, ['admin', 'user', 'master', 'developer'], true) ? $document : 'readme',
        ], TemplateResponse::RENDER_AS_BASE);
    }
}
