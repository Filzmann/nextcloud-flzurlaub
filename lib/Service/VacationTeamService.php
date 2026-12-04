<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Service;

use OCA\FlzUrlaub\Model\VacationTeam;
use OCP\IGroupManager;

/**
 * Zweck: Führt Assistenzteam-Gruppen und organisatorische Fachgruppen in einem Urlaubsteam-Katalog zusammen.
 * Zusammenspiel: VacationAccessService liefert den sichtbaren Personenausschnitt; die Organisationsdefinition beschreibt dynamische Teams.
 * Vertrag: Teamzuordnung filtert die Ansicht auf die eigenen Teams (ASN-Mitgliedschaft oder Bürozuordnung);
 * die Büroleitung sieht alle Teams des eigenen Büros. Beide Regeln sind app-lokal konfigurierbar
 * (VacationVisibilitySettings) und erteilen niemals Schreibrechte; diese bleiben im VacationAccessService.
 */
final class VacationTeamService {
    public function __construct(
        private IGroupManager $groups,
        private VacationAccessService $access,
        private VacationViewDefinitionService $views,
        private VacationVisibilityPolicy $visibility,
        private VacationVisibilitySettings $visibilitySettings,
        private OrganizationDefinitionGateway $organization,
    ) {}

    /** @return list<VacationTeam> */
    public function all(): array {
        $employees = $this->access->visibleEmployees();
        // Standalone ohne installierten/aktiven Org-Provider (beauftragt Simon, 04.12.2026):
        // ein Team "Alle" mit dem gesamten sichtbaren Personenkreis. Providerfehler bleiben
        // fail-closed (kein Team).
        $providerMissing = $this->organization->definition() === null
            && in_array($this->organization->status(), [
                OrganizationDefinitionGateway::MISSING,
                OrganizationDefinitionGateway::DISABLED,
            ], true);
        if ($providerMissing)
        {
            return [VacationTeam::get([
                'id' => 'all',
                'code' => 'all',
                'displayName' => 'Alle',
                'category' => 'organization',
                'employees' => $employees,
                'sortOrder' => 0,
            ])];
        }
        $actorGroups = $this->access->currentUserGroups();
        // Konfigurierbar: Modus "organization" zeigt wieder alle Organigrammansichten; Admin-Freigabe ebenso.
        $showAllTeams = $this->access->hasFullAdminAccess()
            || $this->visibilitySettings->teamMode() === VacationVisibilitySettings::MODE_ORGANIZATION;
        $teams = $this->asnTeams($employees, $actorGroups, $showAllTeams);
        foreach ($this->views->all() as $definition) {
            if (!$showAllTeams && !$this->isVisibleOrganizationTeam($definition, $actorGroups)) continue;
            $members = array_values(array_filter(
                $employees,
                fn(array $employee): bool => $this->matchesOrganizationTeam($employee, $definition),
            ));
            if ($members !== []) {
                $teams[] = VacationTeam::get($definition + ['employees' => $members]);
            }
        }
        usort($teams, static function (VacationTeam $a, VacationTeam $b): int {
            $category = ($a->toArray()['category'] <=> $b->toArray()['category']);
            if ($category !== 0) return $category;

            $order = $a->sortOrder() <=> $b->sortOrder();
            return $order !== 0 ? $order : strnatcasecmp($a->displayName(), $b->displayName());
        });

        return $teams;
    }

    public function get(string $id): ?VacationTeam {
        foreach ($this->all() as $team) {
            if ($team->id() === $id) return $team;
        }

        return null;
    }

    /**
     * ASN-Teams: nur eigene Teammitgliedschaften; die Büroleitung sieht zusätzlich
     * alle ASN-Teams, deren zuständige EB im eigenen Büro ist.
     *
     * @param list<array{uid:string,displayName:string,roles:list<string>,areas:list<string>,canManage:bool,canApprove:bool}> $employees
     * @param list<string> $actorGroups
     * @return list<VacationTeam>
     */
    private function asnTeams(array $employees, array $actorGroups, bool $showAllTeams): array {
        $employeeMap = array_column($employees, null, 'uid');
        $result = [];
        $definition = $this->organization->definition();
        if ($definition === null) return [];
        $prefix = $definition->teamGroupPrefix();
        $ownCodes = $this->asnTeamCodes($actorGroups);
        foreach ($this->groups->search($prefix) as $group) {
            $groupId = (string)$group->getGID();
            if (!str_starts_with($groupId, $prefix) || $groupId === $prefix) continue;
            try {
                $code = $definition->normalizeTeamCode(substr($groupId, strlen($prefix)));
            } catch (\InvalidArgumentException) {
                continue;
            }
            if (!$showAllTeams
                && !in_array($code, $ownCodes, true)
                && !$this->visibility->asnTeamInActorAreas($actorGroups, $groupId)
            ) continue;
            $members = [];
            foreach ($group->getUsers() as $user) {
                if (isset($employeeMap[$user->getUID()])) {
                    $members[] = $employeeMap[$user->getUID()];
                }
            }
            if ($members === []) continue;

            usort($members, static fn(array $a, array $b): int => strnatcasecmp($a['displayName'], $b['displayName']));
            $result[] = VacationTeam::get([
                'id' => 'asn-' . $code,
                'code' => $code,
                'displayName' => $definition->teamLabelPrefix() . ' ' . $code,
                'category' => 'asn',
                'employees' => $members,
            ]);
        }

        return $result;
    }

    /**
     * Organisationsansichten: eigene Zuordnung über Rolle und Büro (Bereich);
     * die Büroleitung sieht zusätzlich alle bereichsbezogenen Teams des eigenen Büros.
     *
     * @param array{id:string,code:string,displayName:string,category:string,sortOrder:int,areas:list<string>,roles:list<string>} $definition
     * @param list<string> $actorGroups
     */
    private function isVisibleOrganizationTeam(array $definition, array $actorGroups): bool {
        $organization = $this->organization->definition();
        if ($organization === null) return false;
        $actorRoles = array_intersect($organization->roleGroupIds(), $actorGroups);
        $actorAreas = array_intersect($organization->areaGroupIds(), $actorGroups);
        if (array_intersect($actorRoles, $definition['roles']) !== []
            && ($definition['areas'] === [] || array_intersect($actorAreas, $definition['areas']) !== [])
        ) {
            return true;
        }
        // Konfigurierbar: Büroleitung sieht alle bereichsbezogenen Teams des eigenen Büros nur bei aktivem BL-Flag.
        return $this->visibilitySettings->teamMode() === VacationVisibilitySettings::MODE_OWN
            && $this->visibilitySettings->officeLeadSeesAllOfficeTeams()
            && $this->visibility->hasOfficeLeadRole($actorGroups)
            && $definition['areas'] !== []
            && array_intersect($actorAreas, $definition['areas']) !== [];
    }



    /** @param list<string> $groups @return list<string> */
    private function asnTeamCodes(array $groups): array {
        $definition = $this->organization->definition();
        if ($definition === null) return [];
        $prefix = $definition->teamGroupPrefix();
        $codes = [];
        foreach ($groups as $group) {
            $group = (string)$group;
            if (!str_starts_with($group, $prefix) || $group === $prefix) continue;
            try {
                $codes[] = $definition->normalizeTeamCode(substr($group, strlen($prefix)));
            } catch (\InvalidArgumentException) {
            }
        }
        return array_values(array_unique($codes));
    }

    private function matchesOrganizationTeam(array $employee, array $definition): bool {
        if (array_intersect($employee['roles'], $definition['roles']) === []) return false;
        return $definition['areas'] === [] || array_intersect($employee['areas'], $definition['areas']) !== [];
    }

    private function definition() {
        return $this->organization->definition();
    }
}
