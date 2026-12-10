<?php
declare(strict_types=1);
namespace OCA\ShiRE\AppInfo;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCA\ShiRE\Service\TenantStorage;
class Application extends App implements IBootstrap {
    public const APP_ID = 'shi_re';
    public function __construct() { parent::__construct(self::APP_ID); }
    public function register(IRegistrationContext $context): void {
        $context->registerServiceAlias(\OCP\Files\IAppData::class, TenantStorage::class);
        $context->registerEventListener(\OCP\Group\Events\UserAddedEvent::class, \OCA\ShiRE\Listener\MasterRemovedListener::class);
        $context->registerMiddleware(\OCA\ShiRE\Middleware\AccessMiddleware::class);
        $context->registerEventListener(\OCP\Group\Events\UserRemovedEvent::class, \OCA\ShiRE\Listener\MasterRemovedListener::class);
    }
    public function boot(IBootContext $context): void {
        $context->injectFn(function (\OCP\Files\Config\IMountProviderCollection $mounts,
            \OCA\ShiRE\Storage\TenantMountProvider $provider): void { $mounts->registerProvider($provider); });
    }
}
