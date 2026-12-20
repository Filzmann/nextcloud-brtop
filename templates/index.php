<?php
use OCA\BrTop\View\UiComponents;

script('brtop', 'shared/api-client');
script('brtop', 'modules/api');
script('brtop', 'shared/overlay');
script('brtop', 'admin-access');
script('brtop', 'shared/tabs');
script('brtop', 'shared/app-shell');
script('brtop', 'shared/components');
script('brtop', 'settings-tabs');
if ($_['canAssignBrDpo'] ?? false) {
    script('brtop', 'br-dpo-settings');
}
if ($_['hasBrTopAccess'] ?? false) {
    script('brtop', 'shared/ui');
    script('brtop', 'modules/ui');
    script('brtop', 'modules/view-router');
    script('brtop', 'modules/persistent-horizontal-scroll');
    script('brtop', 'shared/model');
    script('brtop', 'models/protocol-block');
    script('brtop', 'models/agenda-item');
    script('brtop', 'models/generated-document');
    script('brtop', 'models/meeting');
    script('brtop', 'shared/repository');
    script('brtop', 'repositories/meeting-repository');
    script('brtop', 'repositories/legislature-repository');
    script('brtop', 'components/meeting-list');
    script('brtop', 'components/agenda-list');
    script('brtop', 'components/meeting-detail');
    script('brtop', 'components/protocol-editor');
    script('brtop', 'components/top-form');
    script('brtop', 'components/agenda-editor');
    script('brtop', 'components/legislature-editor');
    script('brtop', 'components/absence-review');
    script('brtop', 'main');
}
style('brtop', 'style');
?>

<div id="brtop-app" class="flz-app-shell">
<?php require __DIR__ . '/partials/frontend/header.php'; ?>
    <?php if ($_['hasBrTopAccess'] ?? false): ?>
<?php require __DIR__ . '/partials/frontend/tabs.php'; ?>
<?php require __DIR__ . '/partials/frontend/panel-settings.php'; ?>
    <?php endif; ?>

    <?php if ($_['hasBrTopAccess'] ?? false): ?>
<?php require __DIR__ . '/partials/frontend/view-sessions.php'; ?>
<?php require __DIR__ . '/partials/frontend/view-meeting-detail.php'; ?>
<?php require __DIR__ . '/partials/frontend/view-protocol.php'; ?>
<?php require __DIR__ . '/partials/frontend/view-legislature.php'; ?>
<?php require __DIR__ . '/partials/frontend/view-absence.php'; ?>
    <?php endif; ?>

    <?php if ($_['hasBrTopAccess'] ?? false): ?></section><?php endif; ?>

    <div class="brtop-persistent-scroll-track" data-persistent-horizontal-scroll-track tabindex="0" role="region" aria-label="Tabelle horizontal scrollen" hidden><div data-persistent-horizontal-scroll-spacer></div></div>
</div>
<?php require __DIR__ . '/partials/frontend/document-overlay.php'; ?>
<?php require __DIR__ . '/partials/frontend/admin-access-overlay.php'; ?>
