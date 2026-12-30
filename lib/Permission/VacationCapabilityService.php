<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Permission;

use OCA\FlzUrlaub\Service\VacationAccessService;

/**
 * Serverseitige Durchsetzung der Urlaubs-Capabilities. Kapselt die
 * status- und objektbezogene Prüfung aus VacationAccessService je Aktion:
 * lesen (Sichtbarkeit), schreiben (planen/ändern), löschen und genehmigen
 * (ausführen) sind getrennte Capability-Prüfungen, die den gleichnamigen
 * Matrix-Zeilen entsprechen. Genehmigte Urlaube benötigen für write/delete
 * das Genehmigungsrecht (statusabhängig in VacationAccessService).
 */
final class VacationCapabilityService
{
    public function __construct(private VacationAccessService $access)
    {
    }

    /** Lesen: allgemeiner App-Zugriff (view-scope/view-team). */
    public function canView(): bool
    {
        return $this->access->canView();
    }

    /** Lesen eines konkreten Mitarbeiters (Sichtbarkeit des Personenausschnitts). */
    public function canReadEmployee(string $employeeUid): bool
    {
        return $this->access->isVisibleEmployee($employeeUid);
    }

    /** Schreiben: eigene/geplante oder foreign freigeschaltete Urlaube anlegen/ändern. */
    public function canWrite(string $employeeUid, string $status): bool
    {
        return $this->access->canManageStatus($employeeUid, $status);
    }

    /** Löschen: eigene Planung löschen (fachlich gleiche Regel wie write, eigene Capability). */
    public function canDelete(string $employeeUid, string $status): bool
    {
        return $this->access->canManageStatus($employeeUid, $status);
    }

    /** Ausführen: genehmigen (approve-subordinate/approve-team/approve-peer). */
    public function canApprove(string $employeeUid): bool
    {
        return $this->access->canApprove($employeeUid);
    }

    /** Voller Admin-Vollzugriff über aktive app-lokale Freigabe (manage-all). */
    public function canManageAll(): bool
    {
        return $this->access->hasFullAdminAccess();
    }
}
