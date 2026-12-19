    <div id="flz-vacation-admin-access-overlay" class="flz-shared-overlay" hidden>
        <div class="flz-shared-overlay__panel" role="dialog" aria-modal="true" aria-labelledby="flz-vacation-admin-access-overlay-title">
            <div class="flz-shared-overlay__head">
                <h2 id="flz-vacation-admin-access-overlay-title">Zeitlich begrenzter Admin-Vollzugriff</h2>
                <button type="button" id="flz-vacation-admin-access-overlay-close" aria-label="Schließen" title="Schließen">×</button>
            </div>
            <div class="flz-shared-overlay__content">
                <?php if ($_['showMissingAdminGrant'] ?? false): ?>
<?php require __DIR__ . '/admin-access-warning.php'; ?>
                <?php endif; ?>
                <?php if ($_['canManageAdminAccess'] ?? false): ?>
<?php require __DIR__ . '/panel-admin-access.php'; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
