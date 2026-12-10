<?php
declare(strict_types=1);

namespace OCA\ShiRE\Service;

/** Arbeitsverzeichnisse im Master-Archiv; Aufrufer entfernen sie im finally-Block. */
class PdfWorkspace {
    public function __construct(private \OCP\ITempManager $temp, private ?TenantContext $tenant = null, private ?TenantStorage $storage = null) {}

    public function create(): string {
        if ($this->tenant?->master() !== null && isset($this->tenant->registry()[$this->tenant->master()])) {
            $folder = $this->storage->archiveNode();
            if (!$folder->getStorage()->instanceOfStorage(\OC\Files\Storage\Local::class)) throw new \RuntimeException('Lokaler Archivspeicher für PDF-Erzeugung erforderlich.');
            $local = $folder->getStorage()->getLocalFile($folder->getInternalPath());
            if (!is_string($local) || !is_dir($local)) throw new \RuntimeException('Lokaler Archivspeicher für PDF-Erzeugung erforderlich.');
            $path = rtrim($local, '/') . '/tmp-' . bin2hex(random_bytes(12));
            if (!mkdir($path, 0700)) throw new \RuntimeException('Arbeitsverzeichnis konnte nicht erstellt werden.');
        } else {
            $path = rtrim($this->temp->getTemporaryFolder('myx-pdf'), '/');
        }
        if (!is_dir($path) || !is_writable($path) || !chmod($path, 0700)) {
            throw new \RuntimeException('PDF-Arbeitsverzeichnis ist nicht beschreibbar.');
        }
        return $path;
    }

    public function remove(string $path): void {
        if (is_dir($path) && !is_link($path)) {
            foreach (new \FilesystemIterator($path) as $entry) {
                $this->remove($entry->getPathname());
            }
            rmdir($path);
        } elseif (file_exists($path) || is_link($path)) {
            unlink($path);
        }
    }
}
