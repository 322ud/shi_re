<?php
declare(strict_types=1);
// Minimal storage/cache boundary: verify scanner ownership, isolation and cache recovery.
namespace OCP\Files\Cache { interface IScanner {} }
namespace OCP\Files\Storage { interface IStorage {} }
namespace OC\Files\Cache {
    class Scanner implements \OCP\Files\Cache\IScanner {
        public function __construct(public $storage) {}
        public function scan(string $path): void {
            if ($this->storage->file_exists($path)) $this->storage->cacheEntries[$this->storage->root . '/' . $path] = true;
        }
    }
}
namespace OC\Files\Storage\Wrapper {
    class Jail implements \OCP\Files\Storage\IStorage {
        public $scanner = null;
        public array $cacheEntries = [];
        public function __construct(public string $root, public array $files) {}
        public function getScanner(string $path = '', ?\OCP\Files\Storage\IStorage $storage = null): \OCP\Files\Cache\IScanner {
            throw new \RuntimeException('Must not inherit the root storage scanner');
        }
        public function file_exists(string $path): bool { return isset($this->files[$this->root . '/' . $path]); }
    }
}
namespace {
    require __DIR__ . '/../lib/Storage/TenantJail.php';
    function check($condition, $message): void { if (!$condition) throw new \RuntimeException($message); }
    $config = new \OCA\ShiRE\Storage\TenantJail('appdata_test/shi_re_alice/config', [
        'appdata_test/shi_re_alice/config/myXRechnung.xml' => true,
    ]);
    $archive = new \OCA\ShiRE\Storage\TenantJail('appdata_test/shi_re_alice/archiv', []);
    $scanner = $config->getScanner('myXRechnung.xml');
    check($scanner->storage === $config, 'Scanner operates on the jail, not the unbounded underlying storage');
    check($config->getScanner() === $scanner, 'Reuse one scanner per mount');
    check($archive->getScanner() !== $scanner, 'Independent scanner for each jail');
    $scanner->scan('myXRechnung.xml');
    check(isset($config->cacheEntries['appdata_test/shi_re_alice/config/myXRechnung.xml']), 'Existing uncached relative file can be recovered');
    check($archive->cacheEntries === [], 'Config scan does not populate archive cache');
    echo "Tenant jail scanner tests passed.\n";
}
