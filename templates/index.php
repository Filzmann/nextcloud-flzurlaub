<?php
\OCP\Util::addScript('flzurlaub', 'shared/api-client');
\OCP\Util::addScript('flzurlaub', 'shared/ui');
\OCP\Util::addScript('flzurlaub', 'shared/overlay');
\OCP\Util::addScript('flzurlaub', 'shared/app-shell');
\OCP\Util::addScript('flzurlaub', 'shared/components');
\OCP\Util::addScript('flzurlaub', 'admin-access');
\OCP\Util::addScript('flzurlaub', 'models/holiday-calendar');
\OCP\Util::addScript('flzurlaub', 'components/vacation-plan');
\OCP\Util::addScript('flzurlaub', 'modules/vacation-app');
\OCP\Util::addScript('flzurlaub', 'main');
\OCP\Util::addStyle('flzurlaub', 'style');
?>
<main id="flzurlaub-app" class="flz-vacation-app flz-app-shell">
    <div class="orgsuite-host" data-orgsuite data-suite="flz" data-current-app="flzurlaub"></div>
<?php require __DIR__ . '/partials/frontend/header.php'; ?>
    <div id="flz-vacation-notice" role="status" aria-live="polite"></div>
    <p id="flz-vacation-integration-status" class="flz-vacation-integration-status" role="status" hidden></p>
<?php require __DIR__ . '/partials/frontend/view-calendar.php'; ?>

    <?php if (($_['showMissingAdminGrant'] ?? false) || ($_['canManageAdminAccess'] ?? false)): ?>
<?php require __DIR__ . '/partials/frontend/admin-access-overlay.php'; ?>
    <?php endif; ?>
</main>
