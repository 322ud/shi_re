<?php
declare(strict_types=1);
namespace OCA\ShiRE\Service;

use OC\Files\SimpleFS\SimpleFolder;
use OCP\Files\Folder;
use OCP\Files\IAppData;
use OCP\Files\IRootFolder;
use OCP\Files\NotFoundException;
use OCP\Files\SimpleFS\ISimpleFolder;
use OCP\IConfig;

/** Native Nextcloud nodes keep application writes and Files mounts in one file cache. */
class TenantStorage implements IAppData {
    public function __construct(private IRootFolder $root, private IConfig $config, private TenantContext $context) {}
    public static function name(string $master): string {
        // Keep the user ID in one unambiguous path component, including unusual IDs.
        return 'shi_re_' . rawurlencode($master);
    }
    public function path(string $master): string {
        $instance = $this->config->getSystemValueString('instanceid', '');
        if (!preg_match('/^[a-zA-Z0-9]+$/D', $instance)) throw new \RuntimeException('Ungültige Instanzkennung.');
        return 'appdata_' . $instance . '/' . self::name($master);
    }
    public function node(string $master, string $directory): Folder {
        if (!in_array($directory, ['config', 'archiv'], true)) throw new \InvalidArgumentException('Ungültiges Verzeichnis.');
        return $this->root->get($this->path($master) . '/' . $directory);
    }
    public function initialize(string $master): void {
        $path = $this->path($master);
        foreach ([dirname($path), $path, $path . '/config', $path . '/archiv'] as $directory) {
            if (!$this->root->nodeExists($directory)) {
                try { $this->root->newFolder($directory); }
                catch (\OCP\Files\NotPermittedException $e) {
                    if (!$this->root->nodeExists($directory)) throw $e;
                }
            }
        }
        $this->container($master, $master);
    }
    public function container(string $uid, string $master): void {
        $home = $this->root->getUserFolder($uid);
        $name = 'ShiRE';
        if (!$home->nodeExists($name)) $home->newFolder($name);
        elseif (!($home->get($name) instanceof Folder)) throw new \RuntimeException('Der Ablageordner ist durch eine Datei belegt.');
    }
    public function templateStore(string $master): Folder {
        $path = $this->path($master) . '/active-templates';
        if (!$this->root->nodeExists($path)) $this->root->newFolder($path);
        return $this->root->get($path);
    }
    public function archiveNode(): Folder { return $this->node($this->context->requireAccess(), 'archiv'); }
    public function getFolder(string $name): ISimpleFolder {
        $folder = $this->archiveNode();
        if ($name !== '/') $folder = $folder->get($name);
        return new SimpleFolder($folder);
    }
    public function newFolder(string $name): ISimpleFolder { return new SimpleFolder($this->archiveNode()->newFolder($name)); }
    public function getDirectoryListing(): array {
        return array_map(fn ($node) => new SimpleFolder($node), array_values(array_filter(
            $this->archiveNode()->getDirectoryListing(), fn ($node) => $node instanceof Folder)));
    }
    public function systemFolder(): ISimpleFolder {
        $path = dirname($this->path('unused')) . '/shi_re';
        if (!$this->root->nodeExists(dirname($path))) $this->root->newFolder(dirname($path));
        if (!$this->root->nodeExists($path)) $this->root->newFolder($path);
        return new SimpleFolder($this->root->get($path));
    }
    public function hasActiveDrafts(): bool {
        $folders = [$this->systemFolder()];
        foreach ($this->context->registry() as $master => $_) {
            $master = (string)$master;
            try { $folders[] = new SimpleFolder($this->node($master, 'archiv')); }
            catch (NotFoundException) { continue; }
        }
        foreach ($folders as $folder) {
            if (!$folder->fileExists('draft.json')) continue;
            $draft = json_decode($folder->getFile('draft.json')->getContent(), true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($draft) || !isset($draft['lastSeenAt'])) throw new \RuntimeException('Entwurfsstatus kann nicht sicher geprüft werden.');
            if ($draft['lastSeenAt'] + 300 >= time()) return true;
        }
        return false;
    }
    public function legacy(): Folder {
        return $this->root->get(dirname($this->path('unused')) . '/shi_re');
    }
}
