<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Service;

use DateTimeImmutable;
use OCA\FlzUrlaub\AppInfo\Application;
use OCA\FlzUrlaub\Model\Vacation;
use OCA\FlzUrlaub\Repository\VacationRepository;
use OCA\FlzUrlaub\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCA\FlzUrlaub\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;
use OCP\IAppConfig;

/**
 * Zweck: Installiert synthetische Urlaubsfälle für jede konfigurierte FLZ-Fachgruppe und räumt sie vollständig wieder auf.
 * Vertrag: Es werden ausschließlich registrierte Suite-Demokonten verwendet; reale Gruppenmitglieder werden nie ausgewählt.
 * Demo-Content-Vertrag V1 (DC-01): install()/cleanup() wirken ausschließlich auf app-eigene Daten und die über die gemeinsame
 * Suite-Demokonto-Registry registrierten Demokonten; setActive() setzt nur den app-eigenen AppConfig-Status.
 */
final class VacationDemoPackService implements DemoContentPackInterface {
    public const PACK_ID = 'flzurlaub-demo';
    private const ACTIVE_KEY = 'demo_content_active';

    public function __construct(
        private DemoAccountProvisioningService $accounts,
        private VacationDemoFixtureCatalog $fixtures,
        private VacationRepository $vacations,
        private IAppConfig $config,
    ) {}

    public function packId(): string {
        return self::PACK_ID;
    }

    /** @return array{accounts:array,coveredGroups:int,createdVacations:int,skippedVacations:int} */
    public function install(): array {
        $fixtures = $this->fixtures->all();
        $accounts = $this->accounts->provision(self::PACK_ID, $fixtures);
        $monday = new DateTimeImmutable('monday next week');
        $coveredGroups = count(array_unique(array_merge(...array_column($fixtures, 'groups'))));
        $createdVacations = 0;
        $skippedVacations = 0;
        foreach ($fixtures as $index => $fixture) {
            if ($this->vacations->existsForEmployee($fixture['uid'])) {
                $skippedVacations++;
                continue;
            }
            $day = $monday->modify('+' . ($index % 5) . ' days')->format('Y-m-d');
            $status = $index % 2 === 0 ? Vacation::STATUS_PLANNED : Vacation::STATUS_APPROVED;
            $this->vacations->save(Vacation::get([
                'employeeUid' => $fixture['uid'],
                'startDate' => $day,
                'endDate' => $day,
                'status' => $status,
                'note' => 'Neutraler Demo-Urlaub',
            ]), 'demo-seed');
            $createdVacations++;
        }
        $this->setActive(true);
        return compact('accounts', 'coveredGroups', 'createdVacations', 'skippedVacations');
    }

    /**
     * Entfernt die app-eigenen Demo-Urlaube der registrierten Demokonten und ruft das
     * Cleanup der Demokonten/Demo-Gruppen des Packs auf. Idempotent; Fremddaten werden
     * weder hier noch im Provisioning-Service angefasst.
     *
     * @return array{deletedVacations:int,deletedUsers:int,deletedGroups:int,keptGroups:list<string>}
     */
    public function cleanup(): array {
        $deletedVacations = 0;
        foreach ($this->fixtures->all() as $fixture) {
            $deletedVacations += $this->vacations->deleteByEmployeeUid($fixture['uid']);
        }
        $accounts = $this->accounts->cleanup(self::PACK_ID);
        $this->setActive(false);
        return ['deletedVacations' => $deletedVacations] + $accounts;
    }

    public function isActive(): bool {
        return $this->config->getValueBool(Application::APP_ID, self::ACTIVE_KEY, false);
    }

    public function setActive(bool $active): void {
        $this->config->setValueBool(Application::APP_ID, self::ACTIVE_KEY, $active);
    }
}
