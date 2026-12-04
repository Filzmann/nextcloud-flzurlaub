<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Service;

use OCP\IGroupManager;

/**
 * Zweck: Begrenzt lesbare Urlaubspersonen auf das Organigramm sowie gemeinsame Assistenzteams.
 * Zusammenspiel: VacationAccessService liefert Gruppenprofile; VacationTeamService und API-Endpunkte erhalten nur den erlaubten Ausschnitt.
 * Vertrag: Organigramm-Mitglieder sehen die umschaltbaren Organigrammansichten; AS und EB sehen gemeinsame ASN-Teams.
 * Die Büroleitung (BL/Stv. BL) sieht zusätzlich alle ASN-Teams des eigenen Büros samt Mitgliedern,
 * sofern die app-lokale Sichtbarkeits-Konfiguration (Modus "own" + BL-Flag) aktiv ist.
 * Ohne relevante Mitgliedschaft entsteht keine Selbstsicht. Sichtbarkeit erteilt keine Schreibrechte.
 */
final class VacationVisibilityPolicy {
    public function __construct(
        private OrganizationDefinitionGateway $organization,
        private IGroupManager $groups,
        private VacationVisibilitySettings $visibilitySettings,
    ) {}

    public function canView(string $actorUid, bool $isAdmin, array $actorGroups, string $targetUid, array $targetGroups): bool {
        if ($isAdmin) return true;
        // Standalone ohne installierten/aktiven Org-Provider (beauftragt Simon, 04.12.2026):
        // alle sehen alle Urlaubsdaten; die Einschränkung erfolgt über Nextcloud-App-Gruppen.
        // Ein vorhandener, aber fehlerhafter Provider bleibt fail-closed.
        if ($this->definition() === null) return $this->providerMissing();
        if (!$this->hasRelevantMembership($actorGroups)) return false;
        if ($actorUid === $targetUid) return true;
        if ($this->hasOrganizationRole($actorGroups) && $this->hasOrganizationRole($targetGroups)) return true;
        if ($this->organization->canManage($actorUid, $actorGroups, $targetUid, $targetGroups, 'vacation.edit', false)) return true;
        // Fail-closed bei vorhandem, aber (inzwischen) fehlerhaftem Provider.
        if ($this->definition() === null) return false;
        if (array_intersect($this->asnTeamCodes($actorGroups), $this->asnTeamCodes($targetGroups)) !== []) return true;
        foreach ($this->definition()->organizationTeams() as $team) {
            if ($this->belongsToOrganizationTeam($actorGroups, $team) && $this->belongsToOrganizationTeam($targetGroups, $team)) return true;
        }
        foreach ($this->asnTeamGroupIds($targetGroups) as $groupId) {
            if ($this->asnTeamInActorAreas($actorGroups, $groupId)) return true;
        }
        return false;
    }

    /**
     * Büroleitung liest ein ASN-Team des eigenen Büros: Massgeblich ist die zuständige
     * EB des Teams (EB-Rolle mit Bereich der Büroleitung).
     *
     * @param list<string> $actorGroups
     */
    public function asnTeamInActorAreas(array $actorGroups, string $asnGroupId): bool {
        // Konfigurierbar: nur im Modus "own" und mit aktivem BL-Flag liest die Büroleitung fremde ASN-Teams des Büros.
        if ($this->visibilitySettings->teamMode() !== VacationVisibilitySettings::MODE_OWN
            || !$this->visibilitySettings->officeLeadSeesAllOfficeTeams()
        ) {
            return false;
        }
        if (!$this->hasOfficeLeadRole($actorGroups)) return false;
        $definition = $this->definition();
        if ($definition === null) return false;
        $actorAreas = array_intersect($definition->areaGroupIds(), $actorGroups);
        if ($actorAreas === []) return false;
        $ebGroup = $definition->roleGroupId('eb');
        if ($ebGroup === null) return false;
        $team = $this->groups->get($asnGroupId);
        if ($team === null) return false;
        $areaGroups = $definition->areaGroupIds();
        foreach ($team->getUsers() as $user) {
            $userGroups = array_map('strval', $this->groups->getUserGroupIds($user));
            if (in_array($ebGroup, $userGroups, true)
                && array_intersect($areaGroups, $userGroups, $actorAreas) !== []
            ) {
                return true;
            }
        }
        return false;
    }

    /** @param list<string> $groups */
    public function hasOfficeLeadRole(array $groups): bool {
        $definition = $this->definition();
        if ($definition === null) return false;
        foreach (['bl', 'deputy_bl'] as $roleKey) {
            $groupId = $definition->roleGroupId($roleKey);
            if ($groupId !== null && in_array($groupId, $groups, true)) return true;
        }
        return false;
    }

    private function hasRelevantMembership(array $groups): bool {
        if ($this->hasOrganizationRole($groups)) return true;
        return $this->asnTeamCodes($groups) !== [];
    }

    private function hasOrganizationRole(array $groups): bool {
        return array_intersect($this->definition()->roleGroupIds(), $groups) !== [];
    }

    /** @return list<string> */
    private function asnTeamCodes(array $groups): array {
        $definition = $this->definition();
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

    /** @param list<string> $groups @return list<string> */
    private function asnTeamGroupIds(array $groups): array {
        $definition = $this->definition();
        if ($definition === null) return [];
        $prefix = $definition->teamGroupPrefix();
        $result = [];
        foreach ($groups as $group) {
            $group = (string)$group;
            if (!str_starts_with($group, $prefix) || $group === $prefix) continue;
            try {
                $definition->normalizeTeamCode(substr($group, strlen($prefix)));
                $result[] = $group;
            } catch (\InvalidArgumentException) {
            }
        }
        return array_values(array_unique($result));
    }

    private function belongsToOrganizationTeam(array $groups, array $team): bool {
        $definition = $this->definition();
        $roles = array_values(array_filter(array_map($definition->roleGroupId(...), $team['roles'])));
        if (array_intersect($roles, $groups) === []) return false;
        $areas = array_values(array_filter(array_map($definition->areaGroupId(...), $team['areas'])));
        return $areas === [] || array_intersect($areas, $groups) !== [];
    }

    private function definition(): ?VacationOrganizationDefinition {
        return $this->organization->definition();
    }

    private function providerMissing(): bool {
        return in_array($this->organization->status(), [
            OrganizationDefinitionGateway::MISSING,
            OrganizationDefinitionGateway::DISABLED,
        ], true);
    }
}
