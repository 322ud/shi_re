<?php
declare(strict_types=1);
namespace OCA\ShiRE\Storage;

use OC\Files\Cache\Scanner;
use OC\Files\Storage\Wrapper\Jail;
use OCP\Files\Cache\IScanner;
use OCP\Files\Storage\IStorage;

/** Scan mount-relative paths through the jail, not through LocalRootScanner's root-path filter. */
class TenantJail extends Jail {
    public function getScanner(string $path = '', ?IStorage $storage = null): IScanner {
        // Jail supplies the translated cache and metadata. Never inherit a scanner
        // from the underlying appdata storage: it rejects relative template names.
        return $this->scanner ??= new Scanner($this);
    }
}
