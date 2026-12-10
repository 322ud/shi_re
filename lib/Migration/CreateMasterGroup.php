<?php
declare(strict_types=1);
namespace OCA\ShiRE\Migration;
use OCA\ShiRE\Service\TenantContext;
use OCP\IGroupManager;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;
class CreateMasterGroup implements IRepairStep {
    public function __construct(private IGroupManager $groups) {}
    public function getName(): string { return 'ShiRE-Master-Gruppe bereitstellen'; }
    public function run(IOutput $output): void {
        if (!$this->groups->groupExists(TenantContext::GROUP) && !$this->groups->createGroup(TenantContext::GROUP)) {
            throw new \RuntimeException('Gruppe ShiRE Master konnte nicht angelegt werden.');
        }
        $output->info('Master bitte der Gruppe ShiRE Master zuordnen. Die Datenübernahme wird in ShiRE ausdrücklich gestartet.');
    }
}
