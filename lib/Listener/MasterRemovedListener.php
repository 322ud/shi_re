<?php
declare(strict_types=1);
namespace OCA\ShiRE\Listener;
use OCA\ShiRE\Service\TenantContext;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\Group\Events\UserRemovedEvent;
use OCP\Group\Events\UserAddedEvent;
class MasterRemovedListener implements IEventListener {
    public function __construct(private TenantContext $context) {}
    public function handle(Event $event): void {
        if ($event instanceof UserAddedEvent && $event->getGroup()->getGID() === TenantContext::GROUP) {
            $this->context->promoted($event->getUser()->getUID());
        }
        if ($event instanceof UserRemovedEvent && $event->getGroup()->getGID() === TenantContext::GROUP) {
            $this->context->retire($event->getUser()->getUID());
        }
    }
}
