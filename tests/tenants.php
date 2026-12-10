<?php
declare(strict_types=1);
// Behavioral tests with an in-memory Nextcloud boundary; no live Files/DAV integration is claimed.
namespace OCP { interface IConfig {} interface IGroupManager {} interface IUserSession {} interface IUserManager {} interface IRequest {} interface IUser {} interface ITempManager {} interface IURLGenerator {}
class Util { public static function addScript(...$args) {} public static function addStyle(...$args) {} } }
namespace OCP\Lock { interface ILockingProvider { const LOCK_EXCLUSIVE = 2; } }
namespace OCP\Files { interface IAppData {} interface IRootFolder {} interface Folder {} interface File {} class NotFoundException extends \RuntimeException {} }
namespace OCP\Files\SimpleFS { interface ISimpleFolder {} }
namespace OCP\Files\Storage { interface IStorageFactory {} }
namespace OCP\Files\Config { interface IMountProvider {} }
namespace OCP\App { interface IAppManager {} }
namespace OCP\Collaboration\Collaborators { interface ISearch {} }
namespace OCP\EventDispatcher { class Event {} interface IEventDispatcher {} interface IEventListener {} }
namespace OCP\Collaboration\AutoComplete {
    class AutoCompleteFilterEvent { public function __construct(public array $results, ...$args) {} public function getResults() { return $this->results; } }
}
namespace OCP\AppFramework {
    class Controller { public function __construct($app, protected $request) {} }
    class Middleware {}
}
namespace OCP\AppFramework\Http {
    class ContentSecurityPolicy { public function addAllowedFrameDomain($domain) {} }
    class TemplateResponse {
        public int $status = 200;
        public function __construct(public string $app, public string $template, public array $params = []) {}
        public function setStatus($status) { $this->status = $status; }
        public function setContentSecurityPolicy($csp) {}
    }
    class JSONResponse { public function __construct(public array $data, public int $status = 200) {} } }
namespace OC\Files\SimpleFS {
    class SimpleFolder implements \OCP\Files\SimpleFS\ISimpleFolder {
        public function __construct(public object $node) {}
        public function getDirectoryListing(): array { return array_values(array_filter($this->node->getDirectoryListing(), fn ($f) => $f instanceof \OCP\Files\File)); }
        public function fileExists($name) { return $this->node->nodeExists($name); }
        public function getFile($name) { return $this->node->get($name); }
        public function newFile($name, $value = '') { return $this->node->newFile($name, $value); }
    }
}
namespace OC\Files\Storage\Wrapper {
    class Jail { public function __construct(public array $parameters) {} }
    class PermissionsMask { public function __construct(public array $parameters) {} }
}
namespace OC\Files\Mount {
    class MountPoint { public function __construct(public object $storage, public string $path, ...$args) {} }
}
namespace OCA\ShiRE\AppInfo { class Application { const APP_ID = 'shi_re'; } }
namespace OCA\ShiRE\Service { class TextEditorLoader { public function load() {} } class KositValidatorService { public function isActive() { return false; } } }
namespace {
    spl_autoload_register(function ($class) {
        $prefix = 'OCA\\ShiRE\\';
        if (str_starts_with($class, $prefix)) {
            $path = __DIR__ . '/../lib/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($path)) require $path;
        }
    });
    function check($ok, $message) { if (!$ok) throw new \RuntimeException($message); }
    function rejects(callable $fn, string $contains) {
        try { $fn(); } catch (\Throwable $e) { check(str_contains($e->getMessage(), $contains), $e->getMessage()); return; }
        throw new \RuntimeException('Expected rejection: ' . $contains);
    }
    class MemoryFile implements \OCP\Files\File {
        public function __construct(private MemoryFolder $folder, public string $name, public string $content) {}
        public function getName() { return $this->name; }
        public function getContent() { return $this->content; }
        public function getSize() { return strlen($this->content); }
        public function putContent($content) { $this->content = $content; }
        public function delete() { unset($this->folder->nodes[$this->name]); }
    }
    class MemoryFolder implements \OCP\Files\Folder {
        public array $nodes = [];
        public function __construct(public string $path = '') {}
        public function nodeExists($path) { try { $this->get($path); return true; } catch (\OCP\Files\NotFoundException) { return false; } }
        public function get($path) {
            $parts = explode('/', trim($path, '/')); $current = $this;
            foreach ($parts as $part) { if (!isset($current->nodes[$part])) throw new \OCP\Files\NotFoundException($path); $current = $current->nodes[$part]; }
            return $current;
        }
        public function newFolder($path) {
            $parts = explode('/', trim($path, '/')); $name = array_pop($parts); $parent = $parts ? $this->get(implode('/', $parts)) : $this;
            if (isset($parent->nodes[$name])) throw new \RuntimeException('Already exists');
            return $parent->nodes[$name] = new self($parent->path . '/' . $name);
        }
        public function newFile($name, $content = '') { return $this->nodes[$name] = new MemoryFile($this, $name, $content); }
        public function getDirectoryListing() { return array_values($this->nodes); }
        public function getInternalPath() { return $this->path; }
        public function getPath() { return $this->path; }
        public function getStorage() { return $this; }
    }
    $root = new class extends MemoryFolder implements \OCP\Files\IRootFolder {
        public array $homes = [];
        public function getUserFolder($uid) { return $this->homes[$uid] ??= new MemoryFolder('/' . $uid . '/files'); }
    };
    $config = new class implements \OCP\IConfig {
        public array $values = [];
        public function getAppValue($app, $key, $default = '') { return $this->values[$key] ?? $default; }
        public function setAppValue($app, $key, $value) { $this->values[$key] = $value; }
        public function getSystemValue($key, $default = '') { return $default; }
        public function getSystemValueString($key, $default = '') { return $key === 'instanceid' ? 'test123' : $default; }
    };
    $groups = new class implements \OCP\IGroupManager {
        public array $masters = ['alice', 'bob'];
        public function isInGroup($uid, $group) { return $group === 'ShiRE Master' && in_array($uid, $this->masters, true); }
    };
    $session = new class implements \OCP\IUserSession {
        public string $uid = 'alice';
        public function getUser() { return $this->uid === '' ? null : new class($this->uid) implements \OCP\IUser {
            public function __construct(private string $uid) {} public function getUID() { return $this->uid; }
        }; }
    };
    $locks = new class implements \OCP\Lock\ILockingProvider {
        public array $held = [];
        public function acquireLock($key, $type) { if (isset($this->held[$key])) throw new \RuntimeException('Already locked'); $this->held[$key] = true; }
        public function releaseLock($key, $type) { unset($this->held[$key]); }
    };
    $users = new class implements \OCP\IUserManager {
        public function get($uid) { return new class { public function isEnabled() { return true; } }; }
    };
    $search = new class implements \OCP\Collaboration\Collaborators\ISearch {
        public function search($query, ...$args) {
            return [['exact' => ['users' => array_map(fn ($uid) => ['label' => $uid, 'value' => ['shareWith' => $uid]], ['carol', 'dave', 'hidden', 'bob'])], 'users' => []], false];
        }
    };
    $events = new class implements \OCP\EventDispatcher\IEventDispatcher {
        public function dispatchTyped($event) { $event->results['exact']['users'] = array_values(array_filter($event->results['exact']['users'], fn ($u) => $u['value']['shareWith'] !== 'hidden')); }
    };
    $apps = new class implements \OCP\App\IAppManager { public function getAppPath($app) { return dirname(__DIR__); } };
    $context = new \OCA\ShiRE\Service\TenantContext($config, $groups, $session, $locks);
    $storage = new \OCA\ShiRE\Service\TenantStorage($root, $config, $context);
    $setup = new \OCA\ShiRE\Service\SetupService($context, $storage, $config, $search, $events, $users, $locks, $apps);
    $context->register(); $storage->initialize('alice');
    $session->uid = 'bob'; $context->register(); $storage->initialize('bob');
    $session->uid = 'alice';
    check(array_column($setup->candidates('a'), 'uid') === ['carol', 'dave'], 'Visibility filter and master exclusion');
    rejects(fn () => $setup->assign('hidden', true), 'nicht sichtbar');
    rejects(fn () => $setup->assign('bob', true), 'nicht sichtbar');
    $setup->assign('carol', true);
    $setup->save(['pdf_enabled' => 'no', 'invoice_mail_recipient' => 'alice@example.org']);
    rejects(fn () => $setup->save(['invoice_mail_recipient' => "a@example.org\r\nBcc: other@example.org"]), 'Mailadresse');
    rejects(fn () => $setup->save(['auto_update_validator' => 'yes']), 'Ungültige');
    $archiveStatus = new \OCA\ShiRE\Service\ArchiveStatusService($storage);
    check(!$archiveStatus->hasEntries(), 'Empty archive hides clear action');
    $storage->getFolder('/')->newFile('old.pdf', 'pdf');
    check($archiveStatus->hasEntries(), 'PDF-only archive offers clear action');
    $storage->getFolder('/')->getFile('old.pdf')->delete();
    $storage->getFolder('/')->newFile('26 001.xml', 'alice invoice');
    $session->uid = 'carol';
    check($context->requireAccess() === 'alice' && $context->setting('pdf_enabled') === 'no', 'Slave inherits master settings');
    check($storage->getFolder('/')->getFile('26 001.xml')->getContent() === 'alice invoice', 'Slave uses master archive');
    rejects(fn () => $setup->save(['pdf_enabled' => 'yes']), 'keine Nutzungsrechte');
    $provider = new \OCA\ShiRE\Storage\TenantMountProvider($context, $storage);
    $factory = new class implements \OCP\Files\Storage\IStorageFactory {};
    $mounts = $provider->getMountsForUser($session->getUser(), $factory);
    check(count($mounts) === 1 && str_ends_with($mounts[0]->path, '/ShiRE/Archiv') && $mounts[0]->storage->parameters['mask'] === 1, 'Slave gets read-only archive mount');
    $session->uid = 'bob';
    check(!$storage->getFolder('/')->fileExists('26 001.xml') && $context->setting('pdf_enabled') === 'yes', 'Tenant isolation and clean defaults');
    rejects(fn () => $setup->assign('carol', true), 'nicht sichtbar');
    $session->uid = 'alice';
    $mounts = $provider->getMountsForUser($session->getUser(), $factory);
    check(count($mounts) === 2 && str_ends_with($mounts[0]->path, '/ShiRE/Config') && str_ends_with($mounts[1]->path, '/ShiRE/Archiv') && $mounts[0]->storage->parameters['mask'] === 15 && $mounts[1]->storage->parameters['mask'] === 1, 'Master config writable without resharing, archive readonly');
    $setup->assign('carol', false); $session->uid = 'carol';
    rejects(fn () => $context->requireAccess(), 'keine Nutzungsrechte definiert');
    check($provider->getMountsForUser($session->getUser(), $factory) === [], 'Disabled slave loses Files mounts');
    $session->uid = 'alice'; $setup->assign('carol', true);
    $groups->masters = ['bob']; $context->retire('alice');
    rejects(fn () => $context->requireAccess(), 'keine Nutzungsrechte');
    check($context->mounts('alice') === ['alice' => ['archiv']] && $context->mounts('carol') === [], 'Retirement keeps only former master archive');
    $groups->masters[] = 'alice'; $context->register();
    check($context->master('carol') === null, 'Rejoining master does not restore revoked slaves');
    // Migration preserves originals, detects conflicts, and remains retryable for its first owner.
    $legacy = $root->newFolder('appdata_test123/shi_re');
    $legacy->newFile('26 001.xml', 'legacy invoice');
    $legacy->newFile('legacy.pdf', 'legacy pdf');
    $config->values['pdf_enabled'] = 'no';
    rejects(fn () => $setup->migrate(), 'Konflikt');
    check($config->values['migration_owner'] === 'alice' && $locks->held === [], 'Failed migration retains ownership and releases locks');
    $session->uid = 'bob'; rejects(fn () => $setup->migrate(), 'anderen Master');
    $session->uid = 'alice'; $storage->getFolder('/')->getFile('26 001.xml')->delete(); $setup->migrate();
    check($legacy->get('26 001.xml')->getContent() === 'legacy invoice', 'Migration preserves recovery source');
    check($storage->getFolder('/')->getFile('legacy.pdf')->getContent() === 'legacy pdf', 'Migration includes legacy PDF filenames');
    check(count($storage->node('alice', 'config')->nodes) === 6 && $context->setting('pdf_enabled') === 'no', 'Migration imports six templates and old settings');
    rejects(fn () => $setup->migrate(), 'abgeschlossen');
    $temp = new class implements \OCP\ITempManager {
        public function getTemporaryFolder($prefix) {
            $path = sys_get_temp_dir() . '/shire-tenant-test-' . bin2hex(random_bytes(6));
            mkdir($path, 0700);
            return $path;
        }
    };
    $consistency = new \OCA\ShiRE\Service\TemplateConsistencyService(new \OCA\ShiRE\Service\OdtInvoiceRenderer(new \OCA\ShiRE\Service\PdfWorkspace($temp)));
    $templates = new \OCA\ShiRE\Service\InvoiceTemplateService($storage, $config, $apps, $consistency, $context, $storage);
    $templates->setPdfMode(false);
    $initial = $templates->current();
    $templates->setPdfMode(true);
    check($templates->current()['version'] === $initial['version'], 'Migrated six-file bundle passes PDF consistency checks');
    $templates->setPdfMode(false);
    $folder = $storage->node('alice', 'config');
    $folder->get('XRechnung.tsv')->delete();
    $templates->setPdfMode(false);
    check($templates->current()['mapping'] === file_get_contents(__DIR__ . '/../config/XRechnung.tsv'), 'Missing individual file falls back to standard');
    $folder->get('XRechnung.xml')->putContent('<invalid/>'); $templates->setPdfMode(false);
    check($templates->current()['xml'] === $initial['xml'], 'Pending invalid upload never replaces active XML');
    check($templates->tenantTemplateStatus()['changed'], 'Pending changes are visible without activation');
    rejects(fn () => $templates->activateTenantTemplates(), 'XRechnung:');
    check($templates->tenantTemplateStatus()['error'] !== '', 'Failed activation enables restore');
    check($templates->current()['xml'] === $initial['xml'], 'Failed activation keeps previous active bundle');
    $templates->restoreTenantTemplates();
    check($folder->get('XRechnung.xml')->getContent() === $initial['xml'], 'Restore overwrites invalid candidate');
    check(!$templates->tenantTemplateStatus()['changed'] && $templates->tenantTemplateStatus()['error'] === '', 'Restore clears pending changes and error');
    $updated = str_replace('</rsm:CrossIndustryInvoice>', '<!-- activation test --></rsm:CrossIndustryInvoice>', $initial['xml']);
    check($updated !== $initial['xml'], 'Valid replacement fixture differs');
    $folder->get('XRechnung.xml')->putContent($updated);
    check($templates->current()['xml'] === $initial['xml'], 'Valid upload also awaits explicit activation');
    $templates->activateTenantTemplates();
    check($templates->current()['xml'] === $updated && !$templates->tenantTemplateStatus()['changed'], 'Successful activation publishes checked bundle');
    $folder->get('XRechnung.xml')->putContent($initial['xml']);
    $templates->activateTenantTemplates();
    $folder->get('XRechnung.xml')->putContent($initial['xml']);
    // Tenant archive endpoints retain explicit confirmation and never touch other tenants.
    $proof = new \OCA\ShiRE\Service\ValidationProofService($storage, $session, $locks, new \OCA\ShiRE\Service\KositValidatorService());
    $request = new class implements \OCP\IRequest { public array $values = []; public function getParam($key) { return $this->values[$key] ?? null; } };
    $controller = new \OCA\ShiRE\Controller\SetupController('shi_re', $request, $context, $storage, $setup, $proof, $templates);
    $folder->get('XRechnung.odt')->putContent('invalid ODT');
    $request->values = ['action' => 'activate_templates'];
    check($controller->save()->status === 400, 'Activation checks ODT even with PDF disabled');
    check(count($setup->messages()) > 0 && array_slice($setup->messages(), -1)[0]['error'], 'Failed checks are logged');
    $request->values = ['action' => 'restore_templates'];
    check($controller->save()->status === 200 && !$templates->tenantTemplateStatus()['changed'], 'Restore endpoint recovers active files');
    $request->values = ['action' => 'skip_number', 'number' => '26 010'];
    check($controller->save()->status === 200 && $storage->getFolder('/')->fileExists('26 010'), 'Skip number persists in tenant archive');
    check($controller->save()->status === 400, 'Repeated number rejected');
    $request->values = ['action' => 'clear_archive'];
    check($controller->save()->status === 400 && $storage->getFolder('/')->fileExists('26 001.xml'), 'Clear requires confirmation');
    $request->values['confirmation'] = 'ja';
    check($controller->save()->status === 200 && !$storage->getFolder('/')->fileExists('26 001.xml'), 'Confirmed clear removes tenant invoices');
    check($legacy->nodeExists('26 001.xml'), 'Clear does not delete migration source');
    $storage->getFolder('/')->newFile('draft.json', json_encode(['lastSeenAt' => time()]));
    check($controller->save()->status === 400, 'Archive cannot be cleared with a draft');
    $session->uid = 'bob'; check($storage->hasActiveDrafts(), 'Validator updates see active drafts in other tenants');
    $session->uid = 'dave';
    $middleware = new \OCA\ShiRE\Middleware\AccessMiddleware($context);
    rejects(fn () => $middleware->beforeController(new \stdClass(), 'download'), 'keine Nutzungsrechte');
    rejects(fn () => $middleware->beforeController($controller, 'save'), 'keine Nutzungsrechte');
    // Actual page controller: first entry, later form, explicit setup and denial.
    $urls = new class implements \OCP\IURLGenerator { public function linkToRoute($route) { return '/nextcloud/index.php/' . $route; } };
    $page = new \OCA\ShiRE\Controller\PageController('shi_re', $request, $urls,
        new \OCA\ShiRE\Service\TextEditorLoader(), $config, $context, $storage, $setup);
    check($page->index()->template === 'denied' && $page->index()->status === 403, 'Unassigned user gets only denial page');
    $session->uid = 'bob'; $request->values = [];
    check($page->index()->template === 'setup', 'First master entry opens setup');
    check($page->index()->template === 'index' && $page->index()->params['setupUrl'] !== '', 'Later entry opens form with setup link');
    $config->values['migration_complete'] = 'no';
    check($page->index()->template === 'setup', 'Pending migration reopens setup even after first visit');
    $request->values = ['view' => 'invoice'];
    check($page->index()->template === 'index', 'Create invoice bypasses pending migration setup');
    $request->values = [];
    check($page->index()->template === 'setup', 'Normal entry still opens setup until migration completes');
    $config->values['migration_complete'] = 'yes';
    check($page->index()->template === 'index', 'Completed migration restores direct form entry');
    $request->values = ['view' => 'setup']; check($page->index()->template === 'setup', 'Explicit setup navigation');
    $setup->assign('dave', true); $session->uid = 'dave';
    check($page->index()->template === 'index' && $page->index()->params['setupUrl'] === '', 'Slave cannot select setup via query parameter');
    $groups->masters = ['alice']; $context->retire('bob'); $session->uid = 'bob';
    check($page->index()->template === 'denied' && $context->mounts('bob') === ['bob' => ['archiv']], 'Former master sees only denial in ShiRE');
    $groups->masters[] = '123'; $session->uid = '123'; $context->register(); $storage->initialize('123');
    check($context->mounts('123') === [123 => ['config', 'archiv']], 'Numeric user IDs remain valid');
    check($locks->held === [], 'All locks released');
    echo "Tenant tests passed: roles, visibility, assignments, isolation, mount masks, retirement, migration, archive operations and API denial.\n";
}
