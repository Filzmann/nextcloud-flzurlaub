<?php

declare(strict_types=1);

namespace OCP
{
    interface IAppConfig
    {
        public function getValueString(string $appId, string $key, string $default = ''): string;
        public function setValueString(string $appId, string $key, string $value): void;
    }
}

namespace
{
    use OCA\FlzUrlaub\Service\VacationVisibilitySettings;

    $config = new class implements \OCP\IAppConfig
    {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string
        {
            return $this->values[$appId][$key] ?? $default;
        }
        public function setValueString(string $appId, string $key, string $value): void
        {
            $this->values[$appId][$key] = $value;
        }
    };

    $assert = static function (bool $condition, string $message): void {
        if (!$condition) throw new RuntimeException($message);
    };

    $settings = new VacationVisibilitySettings($config);

    // Default: nur eigene Teams; Büroleitung sieht alle Teams des eigenen Büros.
    $assert($settings->settings() === ['teamMode' => 'own', 'officeLeadAllOfficeTeams' => true], 'Default-Einstellungen fehlen.');
    $assert($settings->teamMode() === VacationVisibilitySettings::MODE_OWN, 'Default-Modus ist nicht "own".');
    $assert($settings->officeLeadSeesAllOfficeTeams() === true, 'Default-BL-Flag ist nicht aktiv.');

    // Persistenz: organization-Modus und deaktiviertes BL-Flag werden gespeichert und gelesen.
    $saved = $settings->save(['teamMode' => 'organization', 'officeLeadAllOfficeTeams' => false]);
    $assert($saved === ['teamMode' => 'organization', 'officeLeadAllOfficeTeams' => false], 'Speichern liefert die Einstellungen nicht zurück.');
    $assert($settings->teamMode() === 'organization', 'Gespeicherter Modus wird nicht gelesen.');
    $assert($settings->officeLeadSeesAllOfficeTeams() === false, 'Gespeichertes BL-Flag wird nicht gelesen.');

    // Teilweise Angaben werden mit Defaults gemerged.
    $settings->save(['teamMode' => 'own']);
    $assert($settings->settings() === ['teamMode' => 'own', 'officeLeadAllOfficeTeams' => true], 'Teilweises Speichern merge-t Defaults nicht.');

    // Ungültige Werte werden abgelehnt und ändern nichts.
    foreach ([['teamMode' => 'all'], ['teamMode' => 'own', 'officeLeadAllOfficeTeams' => 'ja'], ['teamMode' => 1]] as $invalid) {
        try {
            $settings->save($invalid);
            throw new RuntimeException('Ungültige Sichtbarkeits-Einstellungen wurden akzeptiert: ' . json_encode($invalid));
        } catch (InvalidArgumentException) {
        }
    }
    $assert($settings->teamMode() === 'own', 'Ungültige Eingaben dürfen die gespeicherten Einstellungen nicht verändern.');

    // Korrupte gespeicherte Daten fallen auf Defaults zurück.
    $config->values['flzurlaub']['visibility_settings'] = '{kaputt';
    $assert($settings->settings() === ['teamMode' => 'own', 'officeLeadAllOfficeTeams' => true], 'Korrupte Einstellungen fallen nicht auf Defaults zurück.');

    echo "VacationVisibilitySettingsTest: OK\n";
}
