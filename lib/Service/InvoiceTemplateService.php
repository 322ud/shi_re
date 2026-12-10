<?php
declare(strict_types=1);

namespace OCA\ShiRE\Service;

use OCA\ShiRE\AppInfo\Application;
use OCP\App\IAppManager;
use OCP\Files\IAppData;
use OCP\IConfig;

/** Unveränderliche Vorlagensätze; erst nach vollständigem Schreiben den Zeiger umschalten. */
class InvoiceTemplateService {
    private ?array $snapshot = null;
    private ?bool $pdfMode = null;
    private string $tenantError = '';
    public const FILES = ['xml' => 'XRechnung.xml', 'odt' => 'XRechnung.odt', 'mapping' => 'XRechnung.tsv',
        'storno_xml' => 'Storno.xml', 'storno_odt' => 'Storno.odt', 'storno_mapping' => 'Storno.tsv'];

    public function __construct(
        private IAppData $appData,
        private IConfig $config,
        private IAppManager $apps,
        private TemplateConsistencyService $consistency,
        private ?TenantContext $tenant = null,
        private ?TenantStorage $tenantStorage = null,
    ) {}

    public function pdfTemplatesEnabled(): bool {
        if ($this->pdfMode !== null) return $this->pdfMode;
        $path = $this->config->getSystemValueString('shi_re_libreoffice', '/usr/bin/libreoffice');
        return ($this->tenant?->setting('pdf_enabled', 'yes') ?? $this->config->getAppValue(Application::APP_ID, 'pdf_enabled', 'yes')) === 'yes'
            && is_file($path) && is_readable($path) && is_executable($path);
    }

    /** Use the actual tool probe when available, before resolving the current bundle. */
    public function setPdfMode(bool $enabled): void {
        $this->pdfMode = $enabled;
        $this->snapshot = null;
        $this->syncCheckMode();
    }

    private function syncCheckMode(): void {
        if ($this->tenant !== null) return;
        $mode = $this->pdfTemplatesEnabled() ? 'pdf' : 'xml';
        if ($this->config->getAppValue(Application::APP_ID, 'pdf_template_check_mode', 'pdf') === $mode) return;
        $this->snapshot = null;
        $this->config->setAppValue(Application::APP_ID, 'pdf_template_check_mode', $mode);
        $version = $this->config->getAppValue(Application::APP_ID, 'pdf_template_version', '');
        if ($version === '') return;
        try {
            $this->checkBundle($this->loadStored($version));
            $this->config->setAppValue(Application::APP_ID, 'pdf_template_checked_version', $version);
            $this->config->setAppValue(Application::APP_ID, 'pdf_template_error', '');
        } catch (\Throwable $e) {
            $this->config->setAppValue(Application::APP_ID, 'pdf_template_checked_version', '');
            $this->disable($e->getMessage());
        }
    }

    public function current(): array {
        if ($this->tenant !== null) return $this->tenantBundle();
        $this->syncCheckMode();
        if ($this->snapshot !== null) return $this->snapshot;
        $version = $this->config->getAppValue(Application::APP_ID, 'pdf_template_version', '');
        if (!$this->usesCustomTemplates() || $this->error() !== '') $version = '';
        if ($version !== '') {
            try {
                $bundle = $this->loadStored($version);
                $this->checkBundle($bundle);
            } catch (\Throwable $e) {
                $this->disable($e->getMessage());
                $version = '';
            }
        }
        // Fall back once; an exception without a message must never recurse.
        if ($version === '') {
            $base = $this->apps->getAppPath(Application::APP_ID) . '/config/';
            $bundle = [];
            foreach (self::FILES as $key => $name) {
                $content = @file_get_contents($base . $name);
                if ($content === false) throw new \RuntimeException("Vorlage fehlt: $name");
                $bundle[$key] = $content;
            }
        }
        $bundle['version'] = $version ?: hash('sha256', implode('', array_intersect_key($bundle, self::FILES)));
        return $this->snapshot = $bundle;
    }

    private function candidateBundle(bool $defaultsOnly = false): array {
        $base = rtrim($this->config->getSystemValueString('shi_re_config', $this->apps->getAppPath(Application::APP_ID) . '/config'), '/');
        $master = $this->tenant->master();
        $folder = !$defaultsOnly && $master !== null && isset($this->tenant->registry()[$master]) ? $this->tenantStorage->node($master, 'config') : null;
        $bundle = [];
        foreach (self::FILES as $key => $name) {
            $limit = str_ends_with($name, '.odt') ? 10485760 : (str_ends_with($name, '.xml') ? 2097152 : 262144);
            $file = $folder !== null && $folder->nodeExists($name) ? $folder->get($name) : null;
            if (($file !== null ? $file->getSize() : @filesize($base . '/' . $name)) > $limit) throw new \RuntimeException('Vorlage zu groß: ' . $name);
            $content = $file !== null ? $file->getContent() : @file_get_contents($base . '/' . $name);
            if (!is_string($content)) throw new \RuntimeException('Vorlage fehlt: ' . $name);
            if (strlen($content) > $limit) throw new \RuntimeException('Vorlage zu groß: ' . $name);
            $bundle[$key] = $content;
            if ($folder !== null && $folder->nodeExists($name)) {
                $info = method_exists($file, 'getFileInfo') ? $file->getFileInfo() : $file;
                $uploaded = method_exists($info, 'getUploadTime') ? $info->getUploadTime() : 0;
                $bundle['files'][$key] = ['name' => $name, 'date' => $uploaded ? gmdate('d.m.Y H:i', $uploaded) . ' UTC' : 'nicht bekannt'];
            }
        }
        $bundle['version'] = hash('sha256', serialize(array_intersect_key($bundle, self::FILES)));
        return $bundle;
    }

    private function tenantBundle(): array {
        if ($this->snapshot !== null) return $this->snapshot;
        $master = $this->tenant->requireAccess();
        $record = $this->tenant->registry()[$master] ?? [];
        $version = $record['active_templates'] ?? '';
        if ($version === '') {
            // One-time adoption preserves templates already used before activation was introduced.
            try { $bundle = $this->candidateBundle(); $this->validateActivation($bundle); }
            catch (\Throwable) { $bundle = $this->candidateBundle(true); $this->validateActivation($bundle); }
            $this->storeActive($master, $bundle, true);
            $version = $this->tenant->registry()[$master]['active_templates'];
        }
        $json = $this->tenantStorage->templateStore($master)->get($version . '.json')->getContent();
        if (!hash_equals($version, hash('sha256', $json))) throw new \RuntimeException('Aktiver Vorlagensatz ist beschädigt.');
        $bundle = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        foreach (self::FILES as $key => $name) {
            $bundle[$key] = base64_decode($bundle[$key], true);
            if (!is_string($bundle[$key])) throw new \RuntimeException('Aktive Vorlage beschädigt: ' . $name);
        }
        $this->checkBundle($bundle);
        $bundle['version'] = $version;
        return $this->snapshot = $bundle;
    }

    private function validateActivation(array $bundle, bool $report = false): void {
        foreach (['' => 'XRechnung', 'storno_' => 'Storno'] as $prefix => $label) {
            try {
                $this->consistency->checkXml($bundle[$prefix . 'xml'], $prefix === '' ? null : $bundle['xml']);
                if ($report) $this->templateLog($label . ': XML-Verarbeitung erfolgreich geprüft.');
                $this->consistency->check(['xml' => $bundle[$prefix . 'xml'], 'odt' => $bundle[$prefix . 'odt'],
                    'mapping' => $bundle[$prefix . 'mapping']], templateCheck: $prefix !== '');
                if ($report) $this->templateLog($label . ': ODT, TSV und Feldzuordnung erfolgreich geprüft.');
            } catch (\Throwable $e) { throw new \RuntimeException($label . ': ' . $e->getMessage(), 0, $e); }
        }
    }

    private function templateLog(string $message): void {
        $master = $this->tenant->requireMaster();
        $this->tenant->mutate(function (&$records) use ($master, $message) {
            $records[$master]['messages'][] = ['time' => gmdate('c'), 'message' => $message, 'error' => false];
            $records[$master]['messages'] = array_slice($records[$master]['messages'], -100);
        });
    }

    private function storeActive(string $master, array $bundle, bool $initial = false): void {
        $stored = ['files' => $bundle['files'] ?? [], 'checked_at' => gmdate('c')];
        foreach (self::FILES as $key => $name) $stored[$key] = base64_encode($bundle[$key]);
        $json = json_encode($stored, JSON_THROW_ON_ERROR);
        $version = hash('sha256', $json);
        $folder = $this->tenantStorage->templateStore($master);
        if (!$folder->nodeExists($version . '.json')) {
            try { $folder->newFile($version . '.json', $json); }
            catch (\OCP\Files\NotPermittedException $e) { if (!$folder->nodeExists($version . '.json')) throw $e; }
        }
        $this->tenant->mutate(function (&$records) use ($master, $version, $initial) {
            if ($initial && !empty($records[$master]['active_templates'])) return;
            $records[$master]['active_templates'] = $version;
            $records[$master]['template_error'] = '';
        });
        $this->snapshot = null;
    }

    public function activateTenantTemplates(): void {
        $master = $this->tenant->requireMaster();
        $this->tenantBundle();
        try {
            $bundle = $this->candidateBundle();
            $this->validateActivation($bundle, true);
            $this->storeActive($master, $bundle);
        } catch (\Throwable $e) {
            $this->tenant->mutate(function (&$records) use ($master, $e) { $records[$master]['template_error'] = $e->getMessage(); });
            throw $e;
        }
    }

    public function restoreTenantTemplates(): void {
        $master = $this->tenant->requireMaster();
        $bundle = $this->tenantBundle();
        $folder = $this->tenantStorage->node($master, 'config');
        foreach (self::FILES as $key => $name) {
            if ($folder->nodeExists($name)) {
                if ($folder->get($name)->getContent() !== $bundle[$key]) $folder->get($name)->putContent($bundle[$key]);
            } else $folder->newFile($name, $bundle[$key]);
        }
        $this->tenant->mutate(function (&$records) use ($master) { $records[$master]['template_error'] = ''; });
    }

    public function tenantTemplateStatus(): array {
        $active = $this->tenantBundle();
        $rows = []; $changed = false;
        try { $candidate = $this->candidateBundle(); }
        catch (\Throwable) { $candidate = []; $changed = true; }
        foreach (self::FILES as $key => $name) {
            $different = !isset($candidate[$key]) || $candidate[$key] !== $active[$key];
            $changed = $changed || $different;
            $rows[] = ['name' => $name, 'source' => isset($active['files'][$key]) ? 'Eigene Vorlage' : 'Standardvorlage',
                'date' => $active['files'][$key]['date'] ?? 'nicht bekannt', 'changed' => $different];
        }
        return ['rows' => $rows, 'changed' => $changed, 'checked' => $active['checked_at'] ?? '',
            'error' => $this->tenant->registry()[$this->tenant->requireMaster()]['template_error'] ?? ''];
    }

    /** Read stored contents even when the set is inactive, for later corrections. */
    private function loadStored(string $version): array {
        if (!preg_match('/^[a-f0-9]{64}$/D', $version)) throw new \RuntimeException('Ungültige Vorlagenversion.');
        $json = $this->appData->getFolder('pdf-templates')->getFile($version . '.json')->getContent();
        if (!hash_equals($version, hash('sha256', $json))) throw new \RuntimeException('Vorlagensatz ist beschädigt.');
        $bundle = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        foreach (self::FILES as $key => $name) {
            // Existing saved sets predate Storno uploads: complete them from defaults.
            if (!array_key_exists($key, $bundle) && str_starts_with($key, 'storno_')) {
                $bundle[$key] = @file_get_contents($this->apps->getAppPath(Application::APP_ID) . '/config/' . $name);
            } elseif (str_ends_with($key, 'odt')) {
                $bundle[$key] = base64_decode($bundle[$key] ?? '', true);
            }
        }
        foreach (self::FILES as $key => $_) {
            if (!isset($bundle[$key]) || !is_string($bundle[$key])) throw new \RuntimeException('Unvollständiger Vorlagensatz.');
        }
        return $bundle;
    }

    /** Status of the saved custom set, independent of the currently selected defaults. */
    public function customStatus(): array {
        if ($this->tenant !== null) {
            try { $bundle = $this->current(); }
            catch (\Throwable $e) { return ['ok' => false, 'version' => '', 'detail' => 'Vorlagenfehler', 'error' => $e->getMessage()]; }
            return ['ok' => $this->tenantError === '', 'version' => substr($bundle['version'], 0, 12),
                'detail' => 'aktiver geprüfter Vorlagensatz', 'error' => $this->tenantError];
        }
        $this->syncCheckMode();
        $version = $this->config->getAppValue(Application::APP_ID, 'pdf_template_version', '');
        $result = ['ok' => false, 'version' => $version === '' ? '' : substr($version, 0, 12), 'detail' => 'inaktiv'];
        $result['error'] = $this->config->getAppValue(Application::APP_ID, 'pdf_template_error', '');
        $failed = $result['error'] !== '';
        if ($failed) $result['detail'] = 'inaktiv';
        if ($version === '') return $result;
        try {
            if (!preg_match('/^[a-f0-9]{64}$/D', $version)) throw new \RuntimeException('Ungültige Version');
            $json = $this->appData->getFolder('pdf-templates')->getFile($version . '.json')->getContent();
            if (!hash_equals($version, hash('sha256', $json))) throw new \RuntimeException('Beschädigte Vorlagen');
            $bundle = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
            $result['files'] = $bundle['files'] ?? [];
            // Older bundles have no upload metadata. Only identify a default
            // when its contents match; missing metadata alone is not evidence.
            foreach (self::FILES as $key => $name) {
                if (isset($result['files'][$key])) continue;
                $default = @file_get_contents($this->apps->getAppPath(Application::APP_ID) . '/config/' . $name);
                $content = str_ends_with($key, 'odt') ? base64_decode($bundle[$key] ?? '', true) : ($bundle[$key] ?? null);
                if ($default !== false && $content === $default) {
                    $result['files'][$key] = ['name' => $name, 'source' => 'default'];
                }
            }
        } catch (\OCP\Files\NotFoundException) {
            return $result;
        } catch (\Throwable) {
            $result['detail'] = 'inaktiv';
            return $result;
        }
        if ($failed || !$this->usesCustomTemplates()) return $result;
        $result['ok'] = $this->config->getAppValue(Application::APP_ID, 'pdf_template_checked_version', '') === $version;
        $result['detail'] = $result['ok'] ? 'geprüft' : 'nicht geprüft';
        return $result;
    }

    public function usesCustomTemplates(): bool {
        if ($this->tenant !== null) return $this->tenant->master() !== null;
        return $this->config->getAppValue(Application::APP_ID, 'custom_templates', 'no') === 'yes';
    }

    public function setCustomTemplates(bool $enabled): void {
        $this->config->setAppValue(Application::APP_ID, 'custom_templates', $enabled ? 'yes' : 'no');
        $this->snapshot = null;
    }

    public function error(): string {
        if ($this->tenant !== null) return $this->tenantError;
        if (!$this->usesCustomTemplates()) return '';
        return $this->config->getAppValue(Application::APP_ID, 'pdf_template_error', '');
    }

    /** Fehlgeschlagene Uploads schalten XML und PDF auf Standardvorlagen zurück. */
    public function upload(array $replacements, array $filenames = []): array {
        $this->syncCheckMode();
        if (!$this->pdfTemplatesEnabled()) {
            $replacements = array_intersect_key($replacements, array_flip(['xml', 'storno_xml']));
        }
        if (!$replacements) throw new \InvalidArgumentException('Bitte mindestens eine neue Vorlage auswählen.');
        try {
            $savedVersion = $this->config->getAppValue(Application::APP_ID, 'pdf_template_version', '');
            $bundle = $savedVersion === '' ? $this->current() : $this->loadStored($savedVersion);
            foreach (self::FILES as $key => $_) {
                if (isset($replacements[$key])) {
                    $bundle[$key] = $replacements[$key];
                    $bundle['files'][$key] = [
                        'name' => basename(str_replace('\\', '/', $filenames[$key] ?? $_)),
                        'date' => gmdate('d.m.Y H:i') . ' UTC',
                    ];
                }
            }
            $stored = [];
            foreach (self::FILES as $key => $_) {
                $stored[$key] = str_ends_with($key, 'odt') ? base64_encode($bundle[$key]) : $bundle[$key];
            }
            if (isset($bundle['files'])) $stored['files'] = $bundle['files'];
            $json = json_encode($stored, JSON_THROW_ON_ERROR);
            $version = hash('sha256', $json);
            try {
                $folder = $this->appData->getFolder('pdf-templates');
            } catch (\OCP\Files\NotFoundException) {
                $folder = $this->appData->newFolder('pdf-templates');
            }
            if (!$folder->fileExists($version . '.json')) $folder->newFile($version . '.json', $json);
            // Persist the candidate before validation, but never expose it as active.
            $this->disable('Vorlagensatz noch nicht erfolgreich geprüft.');
            $this->config->setAppValue(Application::APP_ID, 'pdf_template_checked_version', '');
            $this->config->setAppValue(Application::APP_ID, 'pdf_template_version', $version);
            $this->checkBundle($bundle);
            $this->config->setAppValue(Application::APP_ID, 'pdf_template_checked_version', $version);
            $this->config->setAppValue(Application::APP_ID, 'pdf_template_error', '');
            $this->snapshot = null;
            return $this->current();
        } catch (\Throwable $e) {
            $this->disable($e->getMessage());
            throw $e;
        }
    }

    private function checkBundle(array $bundle): void {
        foreach (['' => 'XRechnung', 'storno_' => 'Storno'] as $prefix => $label) {
            if ($prefix !== '' && !array_filter(['storno_odt', 'storno_xml', 'storno_mapping'],
                fn ($key) => isset($bundle['files'][$key]) && ($bundle['files'][$key]['source'] ?? '') !== 'default')) continue;
            try {
                if (!$this->pdfTemplatesEnabled()) {
                    $this->consistency->checkXml($bundle[$prefix . 'xml'], $prefix === '' ? null : $bundle['xml']);
                    continue;
                }
                $this->consistency->check(['odt' => $bundle[$prefix . 'odt'],
                    'xml' => $bundle[$prefix . 'xml'], 'mapping' => $bundle[$prefix . 'mapping']], templateCheck: $prefix !== '');
            } catch (\Throwable $e) {
                throw new \InvalidArgumentException($label . ': ' . $e->getMessage(), 0, $e);
            }
        }
    }

    public function discard(): void {
        $this->config->setAppValue(Application::APP_ID, 'pdf_template_version', '');
        $this->config->setAppValue(Application::APP_ID, 'pdf_template_checked_version', '');
        $this->config->setAppValue(Application::APP_ID, 'pdf_template_error', '');
        $this->setCustomTemplates(false);
    }

    public function disable(string $reason): void {
        $this->snapshot = null;
        $this->config->setAppValue(Application::APP_ID, 'pdf_template_error', mb_substr(trim($reason) !== '' ? $reason : 'Eigene Vorlagen konnten nicht geladen oder geprüft werden.', 0, 4000));
    }
}
