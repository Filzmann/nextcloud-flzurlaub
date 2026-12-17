<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Service;

use InvalidArgumentException;
use OCA\FlzUrlaub\AppInfo\AppId;
use OCP\IAppConfig;

/**
 * App-lokale Konfiguration der Teamsichtbarkeit.
 * Zusammenspiel: Admin-API -> VacationVisibilitySettings -> VacationTeamService/VacationVisibilityPolicy (nur Lesepfade).
 * Vertrag: Sichtbarkeit ist konfigurierbar, erteilt aber niemals Schreib- oder Genehmigungsrechte;
 * die Trennung von Berechtigung (VacationAuthorizationPolicy) und Rolle bleibt unberührt.
 */
final class VacationVisibilitySettings {
    public const MODE_OWN = 'own';
    public const MODE_ORGANIZATION = 'organization';
    private const KEY = 'visibility_settings';
    private const DEFAULT = ['teamMode' => self::MODE_OWN, 'officeLeadAllOfficeTeams' => true];

    public function __construct(private IAppConfig $config) {}

    /** @return array{teamMode:string,officeLeadAllOfficeTeams:bool} */
    public function settings(): array {
        $stored = $this->config->getValueString(AppId::VALUE, self::KEY, '');
        if ($stored === '') return self::DEFAULT;
        try {
            return $this->validate(json_decode($stored, true, flags: JSON_THROW_ON_ERROR));
        } catch (\Throwable) {
            return self::DEFAULT;
        }
    }

    public function teamMode(): string {
        return $this->settings()['teamMode'];
    }

    public function officeLeadSeesAllOfficeTeams(): bool {
        return $this->settings()['officeLeadAllOfficeTeams'];
    }

    /** @param array{teamMode?:string,officeLeadAllOfficeTeams?:bool} $settings @return array{teamMode:string,officeLeadAllOfficeTeams:bool} */
    public function save(array $settings): array {
        $merged = array_merge(self::DEFAULT, $settings);
        $validated = $this->validate($merged);
        $this->config->setValueString(AppId::VALUE, self::KEY, json_encode($validated, JSON_THROW_ON_ERROR));
        return $validated;
    }

    /** @return array{teamMode:string,officeLeadAllOfficeTeams:bool} */
    private function validate(mixed $settings): array {
        if (!is_array($settings)
            || !in_array($settings['teamMode'] ?? null, [self::MODE_OWN, self::MODE_ORGANIZATION], true)
            || !is_bool($settings['officeLeadAllOfficeTeams'] ?? null)
        ) {
            throw new InvalidArgumentException('Die Sichtbarkeits-Einstellungen sind ungültig.');
        }
        return ['teamMode' => $settings['teamMode'], 'officeLeadAllOfficeTeams' => $settings['officeLeadAllOfficeTeams']];
    }
}
