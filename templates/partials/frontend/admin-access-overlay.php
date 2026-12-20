<?php
// Admin-Access-Overlay als shared UI-Element (flz_shared php-runtime, ADR 0004).
// Die frueheren Sub-Partials (admin-access-warning.php, panel-admin-access.php)
// sind hier 1:1 in die Config-Keys warning_html bzw. manage-* inline uebernommen.
echo \OCA\FlzUrlaub\Vendor\Filzmann\Shared\Ui\AdminAccessOverlay::render([
    'id_prefix' => 'flz-vacation',
    'title' => 'Zeitlich begrenzter Admin-Vollzugriff',
    'close_label' => 'Schließen',
    'warning_html' => '<strong>Kein fachlicher Admin-Vollzugriff aktiv.</strong><p>Native Nextcloud-Administration erteilt keinen fachlichen Vollzugriff. Mitglieder der Gruppe Datenschutzbeauftragte können eine app-lokale Freigabe von höchstens 24 Stunden erteilen.</p>',
    'section_class' => 'flz-vacation-admin-access',
    'manage_heading' => 'Freigabesteuerung',
    'manage_text' => 'Nur Mitglieder der Nextcloud-Gruppe Datenschutzbeauftragte dürfen Freigaben für aktive native Administrationskonten verwalten. Maximal 24 Stunden sind zulässig.',
    'field_uid_label' => 'Admin-Benutzerkennung',
    'field_duration_label' => 'Dauer ',
    'duration_options' => ['60' => '1 Stunde', '240' => '4 Stunden', '480' => '8 Stunden', '1440' => '24 Stunden'],
    'field_enabled_label' => 'Vollzugriff für diesen Zeitraum aktivieren',
    'submit_label' => 'Freigabe aktivieren',
    'button_class' => 'primary',
    'table_wrap_class' => 'flz-vacation-table-wrap flz-vacation-admin-access-history flz-table-wrap',
    'table_class' => 'flz-table',
    'table_caption' => 'Protokollierte Admin-Vollzugriffszeiträume',
    'table_headers' => ['Ziel-Admin', 'Freigegeben von', 'Von', 'Geplant bis', 'Tatsächlich bis / Status', 'Aktion'],
    'table_loading' => 'Freigaben werden geladen.',
], (bool)($_['showMissingAdminGrant'] ?? false), (bool)($_['canManageAdminAccess'] ?? false));
