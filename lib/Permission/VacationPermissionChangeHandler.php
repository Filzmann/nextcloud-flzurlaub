<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Permission;

use DomainException;
use InvalidArgumentException;
use OCA\FlzPermissionMatrix\PublicApi\V1\DetailedPermissionChangeHandler;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionChangeHandlerDescriptor;
use OCA\FlzUrlaub\Service\VacationPermissionOverrideService;

/**
 * Schreib-Durchreichung für die Berechtigungsmatrix (right-change).
 *
 * Schreibt ausschließlich die app-lokalen Gruppen-Overrides
 * (permission_group_overrides in AppConfig). Zeilen anderer Apps sowie
 * eigene/Admin-/Demo-/DPO-Zeilen und unbekannte Capability-Keys bleiben
 * read-only bzw. werden abgelehnt.
 */
final class VacationPermissionChangeHandler implements DetailedPermissionChangeHandler
{
    private const APP_ID = 'flzurlaub';

    public function __construct(
        private VacationPermissionOverrideService $overrides,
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
            && in_array($permission, VacationPermissionOverrideService::CONFIGURABLE, true);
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
        if (!$this->supportsDetailed($objectType, $object, $permission, $appId)) {
            throw new InvalidArgumentException('Unbekannte Berechtigungszeile.');
        }
        $result = $this->overrides->setGroupAssigned($permission, $group, true);

        return ['before' => $this->encode($result['before']), 'after' => $this->encode($result['after'])];
    }

    public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        if (!$this->supportsDetailed($objectType, $object, $permission, $appId)) {
            throw new InvalidArgumentException('Unbekannte Berechtigungszeile.');
        }
        $result = $this->overrides->setGroupAssigned($permission, $group, false);

        return ['before' => $this->encode($result['before']), 'after' => $this->encode($result['after'])];
    }

    /** @param list<string> $groups */
    private function encode(array $groups): string
    {
        return (string)json_encode(array_values($groups), JSON_UNESCAPED_UNICODE);
    }
}
