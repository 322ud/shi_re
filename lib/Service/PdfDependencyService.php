<?php
declare(strict_types=1);

namespace OCA\ShiRE\Service;

use OCP\IConfig;

class PdfDependencyService {
    public function __construct(
        private IConfig $config,
        private PdfProcessRunner $runner,
        private PdfWorkspace $workspace,
        private InvoiceTemplateService $templates,
        private TemplateConsistencyService $consistency,
        private ?TenantContext $tenant = null,
    ) {}

    public function setPdfEnabled(bool $enabled): void {
        $this->config->setAppValue('shi_re', 'pdf_enabled', $enabled ? 'yes' : 'no');
    }

    public function setXmlEmbedding(bool $enabled): void {
        $this->config->setAppValue('shi_re', 'xml_embedding', $enabled ? 'yes' : 'no');
    }

    public function setPdfValidation(bool $enabled): void {
        $this->config->setAppValue('shi_re', 'pdf_validation', $enabled ? 'yes' : 'no');
    }

    private function configuredTools(): array {
        return [
            'libreoffice' => $this->config->getSystemValueString('shi_re_libreoffice', '/usr/bin/libreoffice'),
            'java' => $this->config->getSystemValueString('shi_re_java', '/usr/bin/java'),
            'mustang' => $this->config->getSystemValueString('shi_re_mustang', '/opt/mustang'),
            'verapdf' => $this->config->getSystemValueString('shi_re_verapdf', '/opt/verapdf'),
        ];
    }

    /** Search only the installation root and its immediate version directories. */
    private function resolveTool(string $key, string $root): string {
        if (!in_array($key, ['mustang', 'verapdf'], true) || $root === '' || !str_starts_with($root, '/')) return $root;
        if (is_file($root)) return $root; // Explicit file paths remain supported.
        $patterns = is_dir($root)
            ? ($key === 'mustang' ? ['/Mustang-CLI*.jar', '/*/Mustang-CLI*.jar'] : ['/verapdf', '/*/verapdf'])
            : ['']; // Also accept an explicit glob pattern.
        $candidates = [];
        foreach ($patterns as $pattern) {
            foreach (glob(rtrim($root, '/') . $pattern, GLOB_NOSORT) ?: [] as $path) {
                if (!is_file($path)) continue;
                $version = $key === 'mustang' ? $this->mustangVersion($path) : 'unbekannt';
                if ($version === 'unbekannt') {
                    $name = $key === 'mustang' ? basename($path, '.jar') : basename(dirname($path));
                    preg_match('/(?:^|[^0-9])(\d+\.\d+(?:\.[0-9]+)*(?:-(?:alpha|beta|RC|rc|SNAPSHOT)[0-9.-]*)?)$/D', $name, $match);
                    $version = $match[1] ?? 'unbekannt';
                }
                // Prefer the actual release; retain the directory version if the launcher fails.
                if ($key === 'verapdf' && is_readable($path) && is_executable($path)) {
                    $dir = $this->workspace->create();
                    try {
                        $output = $this->runner->run([$path, '--version'], $dir, 10);
                        preg_match('/\b\d+\.\d+(?:\.[\w.-]+)*/', $output, $match);
                        $version = $match[0] ?? $version;
                    } catch (\Throwable) {
                        // Keep the candidate so the regular capability check reports its failure.
                    } finally { $this->workspace->remove($dir); }
                }
                $candidates[$path] = $version;
            }
        }
        if (!$candidates) return $root;
        if (count($candidates) > 1 && in_array('unbekannt', $candidates, true)) {
            throw new \RuntimeException("Neueste Version von $key unter $root nicht eindeutig bestimmbar: Versionskennung fehlt.");
        }
        uksort($candidates, static fn (string $a, string $b): int =>
            version_compare($candidates[$b], $candidates[$a]) ?: strcmp($a, $b));
        return array_key_first($candidates);
    }

    public function tools(): array {
        $tools = $this->configuredTools();
        foreach ($tools as $key => $path) $tools[$key] = $this->resolveTool($key, $path);
        foreach ($tools as $name => $path) {
            // Optional tools are selected from their capability checks in status().
            if ($name !== 'libreoffice') continue;
            if (!str_starts_with($path, '/') || !is_file($path) || !is_readable($path)
                || ($name !== 'mustang' && !is_executable($path))) {
                throw new \RuntimeException("PDF-Werkzeug $name fehlt oder ist nicht zugreifbar. Pfad in der Nextcloud-Systemkonfiguration prüfen.");
            }
        }
        if (!class_exists(\ZipArchive::class) || !class_exists(\DOMDocument::class) || !function_exists('proc_open')) {
            throw new \RuntimeException('PDF-Modul benötigt PHP ZIP, DOM und proc_open.');
        }
        return $tools;
    }

    public function status(): array {
        $errors = [];
        $versions = [];
        $bundle = null;
        $checks = [];
        $tools = $this->configuredTools();
        foreach ($tools as $key => $path) {
            $dir = null;
            try {
                $path = $tools[$key] = $this->resolveTool($key, $path);
                if ($path === '' && $key === 'verapdf') {
                    $checks[$key] = ['ok' => false, 'version' => '', 'detail' => 'Optional; nicht eingerichtet.'];
                    continue;
                }
                if (!str_starts_with($path, '/') || !is_file($path) || !is_readable($path)
                    || ($key !== 'mustang' && !is_executable($path))) {
                    throw new \RuntimeException(($key === 'libreoffice' ? '' : 'Optional: ') . "PDF-Werkzeug $key fehlt oder ist nicht zugreifbar ($path). Pfad in der Nextcloud-Systemkonfiguration prüfen.");
                }
                $dir = $this->workspace->create();
                $command = $key === 'mustang' ? [$tools['java'], '-jar', $path, '--help']
                    : [$path, $key === 'java' ? '-version' : '--version'];
                $result = trim($this->runner->run($command, $dir, $key === 'mustang' ? 15 : 10));
                if ($key === 'mustang') {
                    foreach (['combine', 'extract', 'validate', 'no-additional-attachments'] as $feature) {
                        if (!str_contains($result, $feature)) throw new \RuntimeException('MustangCLI unterstützt nicht alle benötigten Parameter: ' . $feature);
                    }
                    $this->runner->run([$tools['java'], '-Djava.awt.headless=true', '-cp',
                        (new PdfMetadataService())->classPath($path), 'ShiRePdfMetadata', '--check'], $dir, 10);
                }
                if ($key === 'mustang') {
                    $versions[$key] = $this->mustangVersion($path);
                } else {
                    preg_match('/\b\d+\.\d+(?:\.[\w.-]+)*/', $result, $match);
                    $versions[$key] = $match[0] ?? mb_substr(strtok($result, "\n") ?: '', 0, 120);
                }
                $checks[$key] = ['ok' => true, 'version' => $versions[$key], 'detail' => 'Ausgewählt: ' . $path];
            } catch (\Throwable $e) {
                if ($key === 'libreoffice') $errors[] = $e->getMessage();
                $checks[$key] = ['ok' => false, 'version' => '', 'detail' => $e->getMessage()];
            } finally {
                if ($dir !== null) $this->workspace->remove($dir);
            }
        }
        if (!class_exists(\ZipArchive::class) || !class_exists(\DOMDocument::class) || !function_exists('proc_open')) {
            $errors[] = 'PDF-Modul benötigt PHP ZIP, DOM und proc_open.';
        }
        if (!$checks['java']['ok']) {
            $checks['mustang']['ok'] = false;
            $checks['mustang']['detail'] .= ' Java: ' . $checks['java']['detail'];
        }
        $pdfEnabled = $checks['libreoffice']['ok']
            && ($this->tenant?->setting('pdf_enabled', 'yes') ?? $this->config->getAppValue('shi_re', 'pdf_enabled', 'yes')) === 'yes';
        $this->templates->setPdfMode($pdfEnabled);
        try {
            $bundle = $this->templates->current();
            if ($pdfEnabled) $this->consistency->check($bundle);
        } catch (\Throwable $e) { $errors[] = $e->getMessage(); }
        $checks['templates'] = $this->templates->customStatus();
        if (!$pdfEnabled) $errors[] = 'PDF-Erzeugung ist deaktiviert.';
        return ['pdf_enabled' => $pdfEnabled, 'enabled' => !$errors, 'errors' => $errors, 'versions' => $versions, 'checks' => $checks, 'tools' => $tools,
            'customTemplatesStatus' => $checks['templates']['detail'],
            'templateVersion' => $bundle['version'] ?? null,
            'xmlEmbedding' => $pdfEnabled && $checks['mustang']['ok'] && $checks['java']['ok']
                && ($this->tenant?->setting('xml_embedding', 'yes') ?? $this->config->getAppValue('shi_re', 'xml_embedding', 'yes')) === 'yes',
            'pdfaVerification' => $pdfEnabled && $checks['verapdf']['ok']
                && ($this->tenant?->setting('pdf_validation', 'yes') ?? $this->config->getAppValue('shi_re', 'pdf_validation', 'yes')) === 'yes'];
    }

    private function mustangVersion(string $path): string {
        // CLI help also contains invoice format versions; these are not release versions.
        if (!class_exists(\ZipArchive::class)) return 'unbekannt';
        $jar = new \ZipArchive();
        if ($jar->open($path) !== true) return 'unbekannt';
        try {
            $properties = $jar->getFromName('META-INF/maven/org.mustangproject/Mustang-CLI/pom.properties');
            if ($properties !== false && preg_match('/^version\s*[=:]\s*(\d+\.\d+(?:\.[\w.-]+)*)\s*$/m', $properties, $match)) {
                return $match[1];
            }
            $manifest = $jar->getFromName('META-INF/MANIFEST.MF');
            if ($manifest !== false) {
                // Unfold continuation lines and inspect only the main manifest section.
                $manifest = preg_replace('/\r?\n /', '', $manifest);
                $main = preg_split('/\r?\n\r?\n/', $manifest, 2)[0];
                if (preg_match('/^Implementation-Version:\s*(\d+\.\d+(?:\.[\w.-]+)*)\s*$/m', $main, $match)) {
                    return $match[1];
                }
            }
            return 'unbekannt';
        } finally {
            $jar->close();
        }
    }
}
