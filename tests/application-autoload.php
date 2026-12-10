<?php
declare(strict_types=1);

namespace OCP\AppFramework\Bootstrap {
    interface IRegistrationContext {}
    interface IBootContext {}
    interface IBootstrap {
        public function register(IRegistrationContext $context): void;
        public function boot(IBootContext $context): void;
    }
}
namespace OCP\AppFramework {
    class App {
        public function __construct(public string $appId) {}
    }
}

namespace {
    // Nextcloud ordnet OCA\ShiRE\ dem lib/-Verzeichnis der App zu.
    spl_autoload_register(static function (string $class): void {
        $prefix = 'OCA\\ShiRE\\';
        if (!str_starts_with($class, $prefix)) return;
        $file = __DIR__ . '/../lib/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) require_once $file;
    });
    $app = new \OCA\ShiRE\AppInfo\Application();
    if ($app->appId !== 'shi_re' || $app::APP_ID !== 'shi_re') {
        throw new \RuntimeException('Application must initialize the correct Nextcloud app ID.');
    }
    $registration = new class implements \OCP\AppFramework\Bootstrap\IRegistrationContext {
        public array $aliases = [];
        public array $listeners = [];
        public array $middleware = [];
        public function registerServiceAlias($name, $target): void { $this->aliases[$name] = $target; }
        public function registerEventListener($event, $listener): void { $this->listeners[$event] = $listener; }
        public function registerMiddleware($class): void { $this->middleware[] = $class; }
    };
    $app->register($registration);
    if (($registration->aliases['OCP\\Files\\IAppData'] ?? '') !== 'OCA\\ShiRE\\Service\\TenantStorage'
        || count($registration->listeners) !== 2
        || $registration->middleware !== ['OCA\\ShiRE\\Middleware\\AccessMiddleware']) {
        throw new \RuntimeException('Tenant storage, group events and access middleware must be registered.');
    }
    $info = simplexml_load_file(__DIR__ . '/../appinfo/info.xml');
    if ($info === false || !isset($info->types->filesystem)) {
        throw new \RuntimeException('Filesystem app type is required to register mounts during WebDAV requests.');
    }
    echo "Application loads through the Nextcloud namespace-to-lib mapping.\n";
}
