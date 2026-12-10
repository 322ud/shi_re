<?php
declare(strict_types=1);
namespace OCA\ShiRE\Service;

use OCP\IConfig;
use OCP\IGroupManager;
use OCP\IUserSession;
use OCP\Lock\ILockingProvider;

/** Server-owned assignments; filesystem permissions never grant application access. */
class TenantContext {
    public const GROUP = 'ShiRE Master';
    public const DEFAULTS = ['validation_enabled' => 'yes', 'pdf_enabled' => 'yes',
        'xml_embedding' => 'yes', 'pdf_validation' => 'yes',
        'invoice_mail_enabled' => 'yes', 'invoice_mail_recipient' => ''];
    public function __construct(private IConfig $config, private IGroupManager $groups,
        private IUserSession $session, private ILockingProvider $locks, private ?\OCP\IAppConfig $appConfig = null) {}
    public function uid(): string { return $this->session->getUser()?->getUID() ?? ''; }
    public function isMaster(?string $uid = null): bool {
        $uid ??= $this->uid();
        return $uid !== '' && $this->groups->isInGroup($uid, self::GROUP);
    }
    public function registry(): array {
        return json_decode($this->config->getAppValue('shi_re', 'tenants', '{}'), true, 512, JSON_THROW_ON_ERROR);
    }
    public function master(?string $uid = null): ?string {
        $uid ??= $this->uid();
        if ($this->isMaster($uid)) return $uid;
        foreach ($this->registry() as $master => $record) {
            $master = (string)$master;
            if (($record['active'] ?? false) && $this->isMaster($master)
                && in_array($uid, $record['slaves'] ?? [], true)) return $master;
        }
        return null;
    }
    public function requireMaster(): string {
        if (!$this->isMaster()) throw new \RuntimeException('keine Nutzungsrechte definiert', 403);
        return $this->uid();
    }
    public function requireAccess(): string {
        return $this->master() ?? throw new \RuntimeException('keine Nutzungsrechte definiert', 403);
    }
    public function setting(string $key, string $default = ''): string {
        if (!array_key_exists($key, self::DEFAULTS)) return $this->config->getAppValue('shi_re', $key, $default);
        $master = $this->master();
        return $master === null ? self::DEFAULTS[$key] : ($this->registry()[$master]['settings'][$key] ?? self::DEFAULTS[$key]);
    }
    public function mutate(callable $action): mixed {
        $this->locks->acquireLock('shi_re/tenants', ILockingProvider::LOCK_EXCLUSIVE);
        try {
            // Authorization may already have populated Nextcloud's request-local appconfig cache.
            $this->appConfig?->clearCache(true);
            $records = $this->registry();
            $result = $action($records);
            $this->config->setAppValue('shi_re', 'tenants', json_encode($records, JSON_THROW_ON_ERROR));
            return $result;
        } finally { $this->locks->releaseLock('shi_re/tenants', ILockingProvider::LOCK_EXCLUSIVE); }
    }
    public function register(): void {
        $master = $this->requireMaster();
        $this->mutate(function (&$records) use ($master) {
            $records[$master] ??= ['settings' => self::DEFAULTS, 'slaves' => [], 'seen' => false];
            $records[$master]['active'] = true;
            foreach ($records as $id => &$record) {
                if ((string)$id !== $master) $record['slaves'] = array_values(array_diff($record['slaves'] ?? [], [$master]));
            }
        });
    }
    public function promoted(string $uid): void {
        $this->mutate(function (&$records) use ($uid) {
            foreach ($records as &$record) $record['slaves'] = array_values(array_diff($record['slaves'] ?? [], [$uid]));
        });
    }
    public function retire(string $uid): void {
        $this->mutate(function (&$records) use ($uid) {
            if (isset($records[$uid])) {
                $records[$uid]['active'] = false;
                $records[$uid]['slaves'] = [];
            }
        });
    }
    public function mounts(string $uid): array {
        $result = [];
        foreach ($this->registry() as $master => $record) {
            $master = (string)$master;
            $active = ($record['active'] ?? false) && $this->isMaster($master);
            if ($uid === $master) {
                $result[$master] = $active ? ['config', 'archiv'] : ['archiv'];
            } elseif ($active && !$this->isMaster($uid) && in_array($uid, $record['slaves'] ?? [], true)) {
                $result[$master] = ['archiv'];
            }
        }
        return $result;
    }
}
