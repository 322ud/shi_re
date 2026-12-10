<?php
declare(strict_types=1);
namespace OCA\ShiRE\Service;

use OCA\ShiRE\AppInfo\Application;
use OCA\ShiRE\Config\AppFiles;
use OCP\Files\IRootFolder;
use OCP\IConfig;

/** Caller holds the shared invoice lock and has checked the validation proof. */
class InvoiceArchiveService {
    public function __construct(private IRootFolder $root, private IConfig $config, private ?TenantStorage $tenantStorage = null) {}

    public function renameDraft(string $filename): void {
        if (!preg_match('/^\d{2} \d{3}\.xml$/D', $filename)) {
            throw new \InvalidArgumentException('Ungültiger Archivname.');
        }
        $instanceId = $this->config->getSystemValueString('instanceid', '');
        if (!is_string($instanceId) || $instanceId === '' || !preg_match('/^[a-zA-Z0-9]+$/D', $instanceId)) {
            throw new \RuntimeException('Nextcloud-Instanzkennung fehlt oder ist ungültig.');
        }
        // Same virtual path as IAppData; Node::move also updates Nextcloud's file cache.
        $folder = $this->tenantStorage?->archiveNode() ?? $this->root->get('appdata_' . $instanceId . '/' . Application::APP_ID);
        if ($folder->nodeExists($filename) || $folder->nodeExists(substr($filename, 0, -4) . '.pdf')) {
            throw new \RuntimeException('Diese Rechnungsnummer ist bereits archiviert und darf nicht überschrieben werden.', 409);
        }
        $folder->get(AppFiles::DraftXmlFile)->move($folder->getPath() . '/' . $filename);
    }
}
