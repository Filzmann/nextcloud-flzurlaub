<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Service;

use OCA\FlzUrlaub\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessChecker;
use OCP\IGroupManager;
use OCP\IUser;
use OCP\IUserManager;
use OCP\IUserSession;

/**
 * Zweck: Erzwingt Sichtbarkeit sowie getrennte eigene, direkte Leitungs- und Peer-Aktionsrechte.
 * Zusammenspiel: API -> VacationAccessService -> Sichtbarkeits- und Aktionspolicy sowie persönliche Adminfreigaben.
 * Vertrag: Deny by default; Organigrammzugehörigkeit allein erteilt kein Schreib- oder Genehmigungsrecht.
 */
final class VacationAccessService {
    public function __construct(
        private IGroupManager $groups,
        private IUserSession $session,
        private IUserManager $users,
        private VacationVisibilityPolicy $visibility,
        private VacationAuthorizationPolicy $authorization,
        private VacationSettingsService $settings,
        private TemporaryAdminAccessChecker $temporaryAdminAccess,
        private OrganizationDefinitionGateway $organization,
        private ?VacationPermissionOverrideService $permissionOverrides = null,
    ) {}

    public function currentUser(): ?IUser {
        return $this->session->getUser();
    }

    /** @return list<string> Gruppen-IDs des aktuellen Akteurs; leer für anonyme Sessions. */
    public function currentUserGroups(): array {
        $actor = $this->currentUser();
        return $actor === null ? [] : $this->groupIds($actor);
    }

    public function hasFullAdminAccess(): bool {
        $actor = $this->currentUser();
        return $actor !== null && $this->hasActiveAdminGrant($actor->getUID());
    }

    public function canView(): bool
    {
        return $this->canViewFor($this->currentUser());
    }

    public function canViewFor(?IUser $user): bool
    {
        return $user !== null;
    }

    public function canPlanOwnVacationFor(IUser $user): bool
    {
        return $this->decideFor($user, $user, $user->getUID(), false);
    }

    public function canManage(string $employeeUid): bool {
        return $this->decide($employeeUid, false);
    }

    public function canApprove(string $employeeUid): bool {
        return $this->decide($employeeUid, true);
    }

    public function canManageStatus(string $employeeUid, string $status): bool {
        return $status === 'approved'
            ? $this->canApprove($employeeUid)
            : $this->canManage($employeeUid);
    }

    public function isVisibleEmployee(string $employeeUid): bool {
        $actor = $this->currentUser();
        $target = $this->users->get($employeeUid);
        if ($actor === null || $target === null) return false;

        // Override der Organigramm-Sichtbarkeit (vacation.view-scope) aus der Berechtigungsmatrix.
        if ($this->permissionOverrides?->hasAnyCapability($this->groupIds($actor), [\OCA\FlzUrlaub\Permission\VacationCapability::VIEW_SCOPE]) === true) return true;
        return $this->visibility->canView(
            $actor->getUID(),
            $this->hasActiveAdminGrant($actor->getUID()),
            $this->groupIds($actor),
            $target->getUID(),
            $this->groupIds($target),
        );
    }

    /** @return list<array{uid:string,displayName:string,roles:list<string>,areas:list<string>,canManage:bool,canApprove:bool}> */
    public function visibleEmployees(): array {
        $actor = $this->currentUser();
        if ($actor === null) return [];
        $actorGroups = $this->groupIds($actor);
        $isAdmin = $this->hasActiveAdminGrant($actor->getUID());
        $users = [];
        $definition = $this->organization->definition();
        if ($definition === null)
        {
            // Standalone ohne installierten/aktiven Org-Provider (beauftragt Simon, 04.12.2026):
            // alle Konten sind sichtbar; die Einschränkung erfolgt über Nextcloud-App-Gruppen.
            // Ein vorhandener, aber fehlerhafter Provider bleibt fail-closed (leere Liste).
            if (in_array($this->organization->status(), [
                OrganizationDefinitionGateway::MISSING,
                OrganizationDefinitionGateway::DISABLED,
            ], true))
            {
                foreach ($this->users->search('') as $user)
                {
                    $users[$user->getUID()] = $user;
                }
            }
        }
        else
        {
            $roleGroups = $definition->roleGroupIds();
            foreach ($roleGroups as $role) {
                foreach ($this->groups->get($role)?->getUsers() ?? [] as $user) {
                    $users[$user->getUID()] = $user;
                }
            }

            $teamPrefix = $definition->teamGroupPrefix();
            foreach ($this->groups->search($teamPrefix) as $group) {
                $groupId = (string)$group->getGID();
                if (!str_starts_with($groupId, $teamPrefix) || $groupId === $teamPrefix) continue;
                try {
                    $definition->normalizeTeamCode(substr($groupId, strlen($teamPrefix)));
                } catch (\InvalidArgumentException) {
                    continue;
                }
                foreach ($group->getUsers() as $user) {
                    $users[$user->getUID()] = $user;
                }
            }
        }

        $result = [];
        foreach ($users as $user) {
            $ids = array_map('strval', $this->groups->getUserGroupIds($user));
            if (!$this->visibility->canView($actor->getUID(), $isAdmin, $actorGroups, $user->getUID(), $ids)) continue;

            $roles = $definition === null ? [] : array_values(array_intersect($definition->roleGroupIds(), $ids));
            $areas = $definition === null ? [] : (
                array_filter($roles, $definition->roleIsAreaScopedByGroup(...)) !== []
                    ? array_values(array_intersect($definition->areaGroupIds(), $ids))
                    : []
            );
            $result[] = [
                'uid' => $user->getUID(),
                'displayName' => $user->getDisplayName(),
                'roles' => $roles,
                'areas' => $areas,
                'canManage' => $this->canManage($user->getUID()),
                'canApprove' => $this->canApprove($user->getUID()),
            ];
        }
        usort($result, static fn(array $a, array $b): int => strnatcasecmp($a['displayName'], $b['displayName']));

        return $result;
    }

    private function decide(string $employeeUid, bool $approval): bool {
        $actor = $this->currentUser();
        $target = $this->users->get($employeeUid);
        if ($actor === null || $target === null) return false;
        return $this->decideFor($actor, $target, $employeeUid, $approval);
    }

    private function decideFor(IUser $actor, IUser $target, string $employeeUid, bool $approval): bool
    {
        $actorGroups = $this->groupIds($actor);
        $targetGroups = $this->groupIds($target);
        if ($this->hasActiveAdminGrant($actor->getUID())) return true;

        // App-lokale Gruppen-Overrides aus der Berechtigungsmatrix (Selbstgenehmigung bleibt verboten).
        if ($this->permissionOverrides !== null && !($approval && $actor->getUID() === $employeeUid)) {
            $capabilities = $approval
                ? VacationPermissionOverrideService::APPROVE_CAPABILITIES
                : VacationPermissionOverrideService::EDIT_CAPABILITIES;
            if ($this->permissionOverrides->hasAnyCapability($actorGroups, $capabilities)) return true;
        }

        if ($approval) {
            return $this->authorization->canApprove(
                $actor->getUID(),
                $actorGroups,
                $employeeUid,
                $targetGroups,
                $this->settings->enabledPeerApprovalGroups(),
            );
        }

        return $this->authorization->canManagePlanned(
            $actor->getUID(),
            $actorGroups,
            $employeeUid,
            $targetGroups,
            $this->settings->enabledPeerEditGroups(),
        );
    }

    private function groupIds(IUser $user): array {
        return array_map('strval', $this->groups->getUserGroupIds($user));
    }

    private function hasActiveAdminGrant(string $uid): bool {
        return $this->groups->isAdmin($uid) && $this->temporaryAdminAccess->hasActiveGrant($uid);
    }

    private function definition() {
        return $this->organization->definition();
    }
}
