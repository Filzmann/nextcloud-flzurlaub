<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Permission;

use DomainException;
use InvalidArgumentException;
use OCA\FlzPermissionMatrix\PublicApi\V1\DetailedPermissionChangeHandler;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionChangeHandlerDescriptor;
use OCA\FlzUrlaub\Service\OrganizationDefinitionGateway;

/**
 * Schreib-Durchreichung für die Berechtigungsmatrix (right-change).
 *
 * Reicht ausschließlich in die kanonische Autorisierung von flz_organization
 * durch (AuthorizationChangeService V1); es gibt keine app-lokale Zweitablage.
 * Peer-Zeilen landen im Scope vacation.edit bzw. vacation.approve. Zeilen
 * anderer Apps sowie eigene/Admin-/Demo-/DPO-/hierarchiegeleitete Zeilen
 * (VIEW_SCOPE, APPROVE_TEAM, APPROVE_SUBORDINATE_*) bleiben read-only.
 */
final class VacationPermissionChangeHandler implements DetailedPermissionChangeHandler
{
    private const APP_ID = 'flzurlaub';

    private const SCOPE_VACATION_EDIT = 'vacation.edit';
    private const SCOPE_VACATION_APPROVE = 'vacation.approve';

    private const SCOPE_BY_PERMISSION = [
        VacationCapability::EDIT_PEER => self::SCOPE_VACATION_EDIT,
        VacationCapability::EDIT_ASN_PEER => self::SCOPE_VACATION_EDIT,
        VacationCapability::APPROVE_PEER => self::SCOPE_VACATION_APPROVE,
        VacationCapability::APPROVE_ASN_PEER => self::SCOPE_VACATION_APPROVE,
    ];

    public function __construct(
        private OrganizationDefinitionGateway $organization,
    ) {
    }

    public function descriptor(): PermissionChangeHandlerDescriptor
    {
        return new PermissionChangeHandlerDescriptor(self::APP_ID, 'Urlaubsplanung', '1.0', ['right-change']);
    }

    public function supports(string $objectType, string $object, string $appId): bool
    {
        return $appId === self::APP_ID;
    }

    public function supportsDetailed(string $objectType, string $object, string $permission, string $appId): bool
    {
        return $appId === self::APP_ID
            && isset(self::SCOPE_BY_PERMISSION[$permission]);
    }

    public function grant(string $object, string $appId, string $group): array
    {
        throw new DomainException('Ohne Permission-Key ist die Zeile nicht eindeutig; Detailed-Methode verwenden.');
    }

    public function revoke(string $object, string $appId, string $group): array
    {
        throw new DomainException('Ohne Permission-Key ist die Zeile nicht eindeutig; Detailed-Methode verwenden.');
    }

    public function grantDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        return $this->change($objectType, $object, $permission, $appId, $group, true);
    }

    public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        return $this->change($objectType, $object, $permission, $appId, $group, false);
    }

    /** @return array{before: string, after: string} */
    private function change(string $objectType, string $object, string $permission, string $appId, string $group, bool $grant): array
    {
        if (!$this->supportsDetailed($objectType, $object, $permission, $appId)) {
            throw new InvalidArgumentException('Unbekannte Berechtigungszeile.');
        }
        $scope = self::SCOPE_BY_PERMISSION[$permission];
        $result = $grant
            ? $this->organization->grantPeerGroup($scope, $group)
            : $this->organization->revokePeerGroup($scope, $group);
        if ($result === null) {
            throw new DomainException('flz_organization V1 (AuthorizationChangeService) ist nicht verfügbar; die Zeile bleibt unverändert.');
        }
        return $result;
    }
}
