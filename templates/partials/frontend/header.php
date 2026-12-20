    <header class="flz-vacation-header">
        <div class="flz-vacation-title-row">
            <h1>Filzmann Urlaubsplanung</h1>
            <?php if ($_['showMissingAdminGrant'] ?? false): ?>
                <button type="button" id="flz-vacation-admin-access-warning" class="flz-shared-warn-trigger" aria-haspopup="dialog" aria-expanded="false" aria-controls="flz-vacation-admin-access-overlay" aria-label="Fehlender fachlicher Admin-Vollzugriff: Freigabesteuerung im Overlay öffnen"><span aria-hidden="true">⚠</span></button>
            <?php endif; ?>
        </div>
        <div class="flz-vacation-controls">
            <label>Team <select id="flz-vacation-team"></select></label>
            <label>Jahr <input id="flz-vacation-year" type="number" min="2000" max="2100" step="1"></label>
        </div>
    </header>
