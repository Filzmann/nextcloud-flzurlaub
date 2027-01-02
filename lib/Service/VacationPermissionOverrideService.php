<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Service;

use OCA\FlzUrlaub\AppInfo\Application;
use OCA\FlzUrlaub\Permission\VacationCapability;
use OCP\IAppConfig;
use OCP\IGroupManager;

/**
 * App-lokale Gruppen-Overrides für die Berechtigungsmatrix (right-change).
 *
 * Native Ablage: AppConfig-Schlüssel permission_group_overrides (JSON v1,
 * capability => list<string> groupIds). Overrides erweitern die aus dem
 * Organigramm abgeleiteten Rechte; eigene Planung, Admin-/Demo-/DPO-Zeilen
 * bleiben read-only. Selbstgenehmigung bleibt auch mit Override verboten.
 */
final class VacationPermissionOverrideService
{
    public const KEY = 'permission_group_overrides';

    public const CONFIGURABLE = [
        VacationCapability::VIEW_SCOPE,
        VacationCapability::APPROVE_SUBORDINATE_EXECUTE,
        VacationCapability::APPROVE_SUBORDINATE_WRITE,
        VacationCapability::APPROVE_TEAM,
        VacationCapability::APPROVE_ASN_PEER,
        VacationCapability::APPROVE_PEER,
        VacationCapability::EDIT_ASN_PEER,
        VacationCapability::EDIT_PEER,
    ];

    public const APPROVE_CAPABILITIES = [
        VacationCapability::APPROVE_SUBORDINATE_EXECUTE,
        VacationCapability::APPROVE_SUBORDINATE_WRITE,
        VacationCapability::APPROVE_TEAM,
        VacationCapability::APPROVE_ASN_PEER,
        VacationCapability::APPROVE_PEER,
    ];

    public const EDIT_CAPABILITIES = [
        VacationCapability::EDIT_ASN_PEER,
        VacationCapability::EDIT_PEER,
    ];

    public function __construct(
        private IAppConfig $config,
        private IGroupManager $groups,
    ) {
    }

    /** @return array<string, list<string>> capability => Gruppen */
    public function overrides(): array
    {
        $raw = $this->config->getValueString(Application::APP_ID, self::KEY, '');
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || ($decoded['version'] ?? null) !== 1 || !is_array($decoded['overrides'] ?? null)) {
            return [];
        }
        $result = [];
        foreach ($decoded['overrides'] as $capability => $groupIds) {
            if (!is_string($capability) || !in_array($capability, self::CONFIGURABLE, true) || !is_array($groupIds)) {
                continue;
            }
            $result[$capability] = array_values(array_unique(array_map('strval', $groupIds)));
        }
        return $result;
    }

    /** @param list<string> $actorGroups @return list<string> capabilities, die für diese Gruppen über Overrides erteilt sind */
    public function capabilitiesForGroups(array $actorGroups): array
    {
        $groups = array_fill_keys(array_map('strval', $actorGroups), true);
        $result = [];
        foreach ($this->overrides() as $capability => $groupIds) {
            foreach ($groupIds as $groupId) {
                if (isset($groups[$groupId])) {
                    $result[$capability] = true;
                    break;
                }
            }
        }
        $list = array_keys($result);
        sort($list, SORT_STRING);
        return $list;
    }

    /** @param list<string> $actorGroups */
    public function hasAnyCapability(array $actorGroups, array $capabilities): bool
    {
        $granted = array_fill_keys($this->capabilitiesForGroups($actorGroups), true);
        foreach ($capabilities as $capability) {
            if (isset($granted[$capability])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Schreibzugriff der Berechtigungsmatrix: trägt die Gruppe für die Capability ein bzw. aus.
     *
     * @return array{before: list<string>, after: list<string>}
     */
    public function setGroupAssigned(string $capability, string $groupId, bool $grant): array
    {
        if (!in_array($capability, self::CONFIGURABLE, true)) {
            throw new \InvalidArgumentException('Unbekannte Urlaubs-Berechtigung.');
        }
        if ($groupId === '' || $this->groups->get($groupId) === null) {
            throw new \InvalidArgumentException('Die Gruppe existiert nicht in Nextcloud.');
        }
        $overrides = $this->overrides();
        $before = $overrides[$capability] ?? [];
        $set = array_fill_keys($before, true);
        if ($grant) {
            $set[$groupId] = true;
        } else {
            unset($set[$groupId]);
        }
        $overrides[$capability] = array_keys($set);
        ksort($overrides);
        $this->config->setValueString(
            Application::APP_ID,
            self::KEY,
            (string)json_encode(['version' => 1, 'overrides' => $overrides], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        );
        return ['before' => array_values($before), 'after' => array_values($overrides[$capability])];
    }
}
