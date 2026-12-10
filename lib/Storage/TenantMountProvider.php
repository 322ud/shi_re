<?php
declare(strict_types=1);
namespace OCA\ShiRE\Storage;

use OC\Files\Mount\MountPoint;
use OC\Files\Storage\Wrapper\Jail;
use OC\Files\Storage\Wrapper\PermissionsMask;
use OCA\ShiRE\Service\TenantContext;
use OCA\ShiRE\Service\TenantStorage;
use OCP\Files\Config\IMountProvider;
use OCP\Files\Storage\IStorageFactory;
use OCP\IUser;

class TenantMountProvider implements IMountProvider {
    public function __construct(private TenantContext $context, private TenantStorage $storage,
        private ?\OCA\ShiRE\Service\ConfigUploadDiagnostics $diagnostics = null) {}
    public function getMountsForUser(IUser $user, IStorageFactory $loader) {
        $mounts = [];
        foreach ($this->context->mounts($user->getUID()) as $master => $directories) {
            $master = (string)$master;
            foreach ($directories as $directory) {
                try { $node = $this->storage->node($master, $directory); }
                catch (\OCP\Files\NotFoundException) {
                    if ($directory === 'config') $this->diagnostics?->observe($user->getUID(), null);
                    continue;
                }
                $jail = new Jail(['storage' => $node->getStorage(), 'root' => $node->getInternalPath()]);
                // No share permission: a master cannot bypass assignment rules by resharing.
                $masked = new PermissionsMask(['storage' => $jail, 'mask' => $directory === 'config' ? 15 : 1]);
                if ($directory === 'config') $this->diagnostics?->observe($user->getUID(), $masked);
                $mounts[] = new MountPoint($masked,
                    '/' . $user->getUID() . '/files/ShiRE/' . ucfirst($directory),
                    null, $loader, ['previews' => false], null, self::class);
            }
        }
        return $mounts;
    }
}
