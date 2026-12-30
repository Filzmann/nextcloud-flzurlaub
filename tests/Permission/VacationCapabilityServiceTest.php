<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Service
{
    // Test-Double: exakt die vom VacationCapabilityService genutzten Methoden.
    class VacationAccessService
    {
        public function canView(): bool
        {
            return true;
        }

        public function isVisibleEmployee(string $employeeUid): bool
        {
            return $employeeUid !== 'hidden';
        }

        public function canManageStatus(string $employeeUid, string $status): bool
        {
            return $status !== 'approved' || $employeeUid === 'boss-target';
        }

        public function canApprove(string $employeeUid): bool
        {
            return $employeeUid === 'boss-target';
        }

        public function hasFullAdminAccess(): bool
        {
            return false;
        }
    }
}

namespace
{
    use OCA\FlzUrlaub\Permission\VacationCapability;
    use OCA\FlzUrlaub\Permission\VacationCapabilityService;
    use OCA\FlzUrlaub\Service\VacationAccessService;

    /*
     * Invariante: Die Capability-Schicht kapselt die Runtime-Prüfungen je Aktion —
     * lesen (canView/canReadEmployee), schreiben (canWrite), löschen (canDelete,
     * eigene Capability am Lösch-Endpunkt) und genehmigen (canApprove). Die
     * Schlüssel in VacationCapability entsprechen den Provider-Zeilen.
     */
    function assertCapSame(mixed $expected, mixed $actual, string $message): void
    {
        if ($expected !== $actual)
        {
            throw new RuntimeException($message);
        }
    }

    $caps = new VacationCapabilityService(new VacationAccessService());
    assertCapSame(true, $caps->canView(), 'canView muss an den AccessService delegieren.');
    assertCapSame(true, $caps->canReadEmployee('alice'), 'Sichtbarer Mitarbeiter muss lesbar sein.');
    assertCapSame(false, $caps->canReadEmployee('hidden'), 'Versteckter Mitarbeiter darf nicht lesbar sein.');
    assertCapSame(true, $caps->canWrite('alice', 'planned'), 'Geplanter Urlaub muss schreibbar sein.');
    assertCapSame(false, $caps->canWrite('alice', 'approved'), 'Genehmigter Urlaub braucht Genehmigungsrecht für write.');
    assertCapSame(true, $caps->canWrite('boss-target', 'approved'), 'Genehmigter Urlaub des Chefs ist mit Genehmigungsrecht schreibbar.');
    assertCapSame(false, $caps->canDelete('alice', 'approved'), 'Löschen genehmigter Urlaube braucht Genehmigungsrecht.');
    assertCapSame(true, $caps->canDelete('alice', 'planned'), 'Geplante Urlaube müssen löschbar sein.');
    assertCapSame(true, $caps->canApprove('boss-target'), 'canApprove muss an canApprove delegieren.');
    assertCapSame(false, $caps->canApprove('alice'), 'Eigen genehmigen bleibt gesperrt.');
    assertCapSame(false, $caps->canManageAll(), 'Ohne aktive Adminfreigabe darf kein Vollzugriff möglich sein.');

    // Provider- und Runtime-Schlüssel müssen identisch sein.
    assertCapSame('vacation.manage-own.write', VacationCapability::MANAGE_OWN_WRITE, 'Capability-Schlüssel write.');
    assertCapSame('vacation.manage-own.delete', VacationCapability::MANAGE_OWN_DELETE, 'Capability-Schlüssel delete.');
    assertCapSame('vacation.approve-subordinate.execute', VacationCapability::APPROVE_SUBORDINATE_EXECUTE, 'Capability-Schlüssel approve execute.');

    echo "VacationCapabilityServiceTest: OK\n";
}
