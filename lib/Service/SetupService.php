<?php
declare(strict_types=1);
namespace OCA\ShiRE\Service;

use OCP\IConfig;
use OCP\IUserManager;
use OCP\Collaboration\Collaborators\ISearch;
use OCP\Collaboration\AutoComplete\AutoCompleteFilterEvent;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\Lock\ILockingProvider;
use OCP\App\IAppManager;

class SetupService {
    public function __construct(private TenantContext $context, private TenantStorage $storage,
        private IConfig $config, private ISearch $search, private IEventDispatcher $events,
        private IUserManager $users, private ILockingProvider $locks, private IAppManager $apps) {}
    public function messages(): array { return $this->context->registry()[$this->context->requireMaster()]['messages'] ?? []; }
    public function log(string $message, bool $error = false): void {
        $master = $this->context->requireMaster();
        $this->context->mutate(function (&$records) use ($master, $message, $error) {
            $records[$master]['messages'][] = ['time' => gmdate('c'), 'message' => mb_substr($message, 0, 4000), 'error' => $error];
            $records[$master]['messages'] = array_slice($records[$master]['messages'], -100);
        });
    }
    public function candidates(string $query): array {
        $master = $this->context->requireMaster();
        [$result] = $this->search->search($query, [0], false, 50, 0);
        $event = new AutoCompleteFilterEvent($result, $query, 'file', null, null, [0], 50);
        $this->events->dispatchTyped($event);
        $result = $event->getResults();
        $candidates = [];
        foreach (array_merge($result['exact']['users'] ?? [], $result['users'] ?? []) as $entry) {
            $uid = $entry['value']['shareWith'] ?? '';
            if (!is_string($uid) || $uid === '' || $this->context->isMaster($uid)) continue;
            $assigned = $this->context->master($uid);
            if ($assigned !== null && $assigned !== $master) continue;
            $user = $this->users->get($uid);
            if ($user === null || !$user->isEnabled()) continue;
            $candidates[$uid] = ['uid' => $uid, 'label' => $entry['label'] ?? $uid];
        }
        return array_values($candidates);
    }
    public function assign(string $uid, bool $enabled): void {
        $master = $this->context->requireMaster();
        if ($enabled && !in_array($uid, array_column($this->candidates($uid), 'uid'), true)) {
            throw new \InvalidArgumentException('Dieser Nutzer ist nicht sichtbar oder bereits zugeordnet.');
        }
        if ($enabled) $this->storage->container($uid, $master);
        $this->context->mutate(function (&$records) use ($uid, $enabled, $master) {
            if ($enabled && $this->context->isMaster($uid)) throw new \InvalidArgumentException('Master können keine Slaves sein.');
            foreach ($records as $id => $record) {
                if ($enabled && (string)$id !== $master && in_array($uid, $record['slaves'] ?? [], true)) {
                    if (!($record['active'] ?? false) || !$this->context->isMaster((string)$id)) {
                        $records[$id]['slaves'] = array_values(array_diff($record['slaves'], [$uid]));
                        continue;
                    }
                    throw new \InvalidArgumentException('Dieser Nutzer ist bereits zugeordnet.');
                }
            }
            $slaves = array_values(array_diff($records[$master]['slaves'] ?? [], [$uid]));
            if ($enabled) $slaves[] = $uid;
            $records[$master]['slaves'] = $slaves;
        });
    }
    public function save(array $settings): void {
        $master = $this->context->requireMaster();
        foreach ($settings as $key => $value) {
            if (!array_key_exists($key, TenantContext::DEFAULTS) || !is_string($value)) throw new \InvalidArgumentException('Ungültige Einstellung.');
            if ($key === 'invoice_mail_recipient') {
                if ($value !== '' && (strlen($value) > 254 || !filter_var($value, FILTER_VALIDATE_EMAIL))) throw new \InvalidArgumentException('Ungültige Mailadresse.');
            } elseif (!in_array($value, ['yes', 'no'], true)) throw new \InvalidArgumentException('Ungültiger Schalterwert.');
        }
        $this->context->mutate(function (&$records) use ($master, $settings) {
            $records[$master]['settings'] = array_replace($records[$master]['settings'], $settings);
        });
    }
    public function migrationAvailable(): bool {
        $owner = $this->config->getAppValue('shi_re', 'migration_owner', '');
        return ($owner === '' || $owner === $this->context->uid())
            && $this->config->getAppValue('shi_re', 'migration_complete', 'no') !== 'yes';
    }
    public function migrate(): void {
        $master = $this->context->requireMaster();
        // Same lock as all invoice/archive operations, including old global drafts.
        $this->locks->acquireLock('shi_re/review', ILockingProvider::LOCK_EXCLUSIVE);
        try {
            $this->context->mutate(function (&$records) use ($master) {
                if (!$this->migrationAvailable()) throw new \RuntimeException('Die Übernahme wurde bereits einem anderen Master zugeordnet oder abgeschlossen.');
                $source = null;
                try { $source = $this->storage->legacy(); } catch (\OCP\Files\NotFoundException) {}
                $target = $this->storage->node($master, 'archiv');
                foreach (array_filter([$source, $target]) as $folder) {
                    if ($folder->nodeExists('draft.json')) {
                        $draft = json_decode($folder->get('draft.json')->getContent(), true, 512, JSON_THROW_ON_ERROR);
                        if (!is_array($draft) || !isset($draft['lastSeenAt']) || $draft['lastSeenAt'] + 300 >= time()) {
                            throw new \RuntimeException('Bitte aktive Entwürfe vor der Übernahme abschließen.');
                        }
                    }
                }
                if ($source?->nodeExists('validator-update.json')) throw new \RuntimeException('Validator-Update zuerst abschließen.');
                $this->config->setAppValue('shi_re', 'migration_owner', $master);
                // Copy idempotently; keep source files as a recovery copy. Never overwrite conflicts.
                foreach ($source?->getDirectoryListing() ?? [] as $file) {
                    $name = $file->getName();
                    if (!($file instanceof \OCP\Files\File) || !(str_ends_with($name, '.pdf') || preg_match('/^\d{2} \d{3}(?:\.xml)?$/D', $name))) continue;
                    $this->copy($target, $name, $file->getContent());
                }
                $version = $this->config->getAppValue('shi_re', 'pdf_template_version', '');
                $bundle = [];
                if ($version !== '') {
                    if (!preg_match('/^[a-f0-9]{64}$/D', $version) || $source === null) throw new \RuntimeException('Vorlagenversion ungültig.');
                    $json = $source->get('pdf-templates/' . $version . '.json')->getContent();
                    if (!hash_equals($version, hash('sha256', $json))) throw new \RuntimeException('Vorlagensatz beschädigt.');
                    $bundle = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
                }
                $folder = $this->storage->node($master, 'config');
                foreach (InvoiceTemplateService::FILES as $key => $name) {
                    $value = $bundle[$key] ?? null;
                    if ($value !== null && str_ends_with($key, 'odt')) $value = base64_decode($value, true);
                    if ($value === null) $value = file_get_contents($this->defaultPath() . '/' . $name);
                    if (!is_string($value)) throw new \RuntimeException('Vorlage nicht lesbar: ' . $name);
                    $this->copy($folder, $name, $value);
                }
                foreach (TenantContext::DEFAULTS as $key => $default) {
                    $records[$master]['settings'][$key] = $this->config->getAppValue('shi_re', $key, $default);
                }
                $records[$master]['migrated'] = true;
            });
            // Written after the registry commit: a failed commit remains safely retryable.
            $this->config->setAppValue('shi_re', 'migration_complete', 'yes');
        } finally { $this->locks->releaseLock('shi_re/review', ILockingProvider::LOCK_EXCLUSIVE); }
    }
    public function defaultPath(): string {
        return rtrim($this->config->getSystemValueString('shi_re_config', $this->apps->getAppPath('shi_re') . '/config'), '/');
    }
    private function copy(\OCP\Files\Folder $folder, string $name, string $content): void {
        if ($folder->nodeExists($name)) {
            if ($folder->get($name)->getContent() !== $content) throw new \RuntimeException('Übernahme-Konflikt: ' . $name . ' existiert mit anderem Inhalt.');
        } else { $folder->newFile($name, $content); }
    }
}
