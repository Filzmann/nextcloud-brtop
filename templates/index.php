<?php
use OCA\BrTop\View\UiComponents;

script('brtop', 'shared/api-client');
script('brtop', 'modules/api');
script('orgsuite', 'suite-navigation');
script('brtop', 'shared/overlay');
script('brtop', 'admin-access');
script('brtop', 'shared/tabs');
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
style('orgsuite', 'suite-navigation');
?>

<div id="brtop-app">
    <div class="orgsuite-host" data-orgsuite data-suite="br" data-current-app="brtop"></div>
    <div class="brtop-title-row">
        <h1>BR TOP- und Sitzungsverwaltung</h1>
        <?php if ($_['showMissingAdminGrant'] ?? false): ?>
            <button type="button" id="brtop-admin-access-warning" class="flz-shared-warn-trigger" aria-haspopup="dialog" aria-expanded="false" aria-controls="brtop-admin-access-overlay" aria-label="Fehlender fachlicher Admin-Vollzugriff: Freigabesteuerung im Overlay öffnen"><span aria-hidden="true">⚠</span></button>
        <?php endif; ?>
    </div>
    <div id="brtop-notice" class="brtop-notice" role="status" aria-live="polite" hidden></div>

    <?php if ($_['hasBrTopAccess'] ?? false): ?>
        <nav class="brtop-tabs" role="tablist" aria-label="BRTop-Bereiche">
            <button id="brtop-sessions-tab" type="button" role="tab" aria-selected="true" aria-controls="brtop-sessions-panel" data-brtop-tab>Sitzungen</button>
            <?php if ($_['canAccessSettings'] ?? false): ?><button id="brtop-settings-tab" type="button" role="tab" aria-selected="false" aria-controls="brtop-settings-panel" data-brtop-tab tabindex="-1">Einstellungen</button><?php endif; ?>
        </nav>
        <?php if ($_['canAccessSettings'] ?? false): ?>
        <section id="brtop-settings-panel" class="brtop-settings-panel" role="tabpanel" aria-labelledby="brtop-settings-tab" hidden>
            <?php if ($_['canManageSettings'] ?? false): ?><?php require __DIR__ . '/admin.php'; ?><?php endif; ?>
            <?php if ($_['canAssignBrDpo'] ?? false): ?>
                <section class="brtop-card" aria-labelledby="brtop-br-dpo-heading">
                    <h2 id="brtop-br-dpo-heading">BR-Datenschutzberechtigung</h2>
                    <p>Der BR-Vorsitz kann diese einzelne Berechtigung ausschließlich aktuellen Betriebsratsmitgliedern übertragen. Sie erlaubt die Steuerung zeitlich begrenzter Adminfreigaben, aber keine Weiterdelegation.</p>
                    <form id="brtop-br-dpo-form">
                        <label for="brtop-br-dpo-member-select">Berechtigte BR-Mitglieder</label>
                        <select id="brtop-br-dpo-member-select" name="memberUids" multiple size="6" aria-describedby="brtop-br-dpo-help"></select>
                        <small id="brtop-br-dpo-help">Mehrere Personen können mit Strg beziehungsweise Cmd ausgewählt werden.</small>
                        <button type="submit" class="primary">Berechtigung speichern</button>
                    </form>
                    <p id="brtop-br-dpo-status" role="status" aria-live="polite"></p>
                </section>
            <?php endif; ?>

        </section>
        <?php endif; ?>
        <section id="brtop-sessions-panel" role="tabpanel" aria-labelledby="brtop-sessions-tab">
    <?php endif; ?>

    <?php if ($_['hasBrTopAccess'] ?? false): ?>
    <section id="sessions-view" class="brtop-card brtop-view is-active" aria-hidden="false">
        <div class="brtop-section-head">
            <h2>Sitzungen</h2>
            <div class="brtop-actions">
                <button id="manage-legislature" type="button" hidden>Legislatur verwalten</button>
                <?= UiComponents::preset('newMeeting', ['id' => 'new-meeting']) ?>
            </div>
        </div>
        <div id="state"></div>
    </section>

    <section id="meeting-detail-view" class="brtop-card brtop-view" aria-hidden="true" hidden>
        <div class="brtop-section-head">
            <h2 id="meeting-detail-heading">Sitzung</h2>
            <div class="brtop-actions">
                <?= UiComponents::preset('backSessions', ['id' => 'back-to-sessions']) ?>
                <button id="review-absences" type="button" hidden>Verhinderungen prüfen</button>
                <?= UiComponents::preset('createInvitation', ['id' => 'detail-create-invitation']) ?>
                <?= UiComponents::preset('editProtocol', ['id' => 'detail-edit-protocol']) ?>
            </div>
        </div>

        <div id="meeting-detail-content"></div>

        <?php require __DIR__ . '/partials/top-form.php'; ?>

        <div id="meeting-documents"></div>
    </section>

    <section id="protocol-view" class="brtop-card brtop-view" aria-hidden="true" hidden>
        <div class="brtop-section-head">
            <h2 id="protocol-heading">Protokoll bearbeiten</h2>
            <div class="brtop-actions">
                <?= UiComponents::preset('backDetail', ['id' => 'back-to-detail']) ?>
                <?= UiComponents::preset('generateProtocolDocument', ['id' => 'generate-protocol-document']) ?>
            </div>
        </div>
        <div id="protocol-editor"></div>
    </section>

    <section id="legislature-view" class="brtop-card brtop-view" aria-hidden="true" hidden>
        <div class="brtop-section-head">
            <h2>Legislatur verwalten</h2>
            <button id="back-from-legislature" type="button">Zurück zu den Sitzungen</button>
        </div>
        <div id="legislature-editor"></div>
    </section>

    <section id="absence-view" class="brtop-card brtop-view" aria-hidden="true" hidden>
        <div class="brtop-section-head">
            <h2>Verhinderungen bestätigen</h2>
            <button id="back-from-absences" type="button">Zurück zur Sitzung</button>
        </div>
        <div id="absence-review"></div>
    </section>

    <?php endif; ?>

    <?php if ($_['hasBrTopAccess'] ?? false): ?></section><?php endif; ?>

    <div class="brtop-persistent-scroll-track" data-persistent-horizontal-scroll-track tabindex="0" role="region" aria-label="Tabelle horizontal scrollen" hidden><div data-persistent-horizontal-scroll-spacer></div></div>
</div>

<?php if ($_['hasBrTopAccess'] ?? false): ?>
<div id="document-overlay" class="brtop-document-overlay" hidden>
    <div class="brtop-document-overlay-panel" role="dialog" aria-modal="true" aria-labelledby="document-overlay-title">
        <div class="brtop-document-overlay-head">
            <h2 id="document-overlay-title">Dokument</h2>
            <?= UiComponents::preset('close', ['id' => 'document-overlay-close']) ?>
        </div>
        <iframe id="document-overlay-frame" title="Dokumentvorschau"></iframe>
    </div>
</div>
<?php endif; ?>

<?php if (($_['showMissingAdminGrant'] ?? false) || ($_['canManageAdminAccess'] ?? false)): ?>
<div id="brtop-admin-access-overlay" class="flz-shared-overlay" hidden>
    <div class="flz-shared-overlay__panel" role="dialog" aria-modal="true" aria-labelledby="brtop-admin-access-overlay-title">
        <div class="flz-shared-overlay__head">
            <h2 id="brtop-admin-access-overlay-title">Zeitlich begrenzter Admin-Vollzugriff</h2>
            <?= UiComponents::preset('close', ['id' => 'brtop-admin-access-overlay-close']) ?>
        </div>
        <div class="flz-shared-overlay__content">
            <?php if ($_['showMissingAdminGrant'] ?? false): ?>
                <div class="flz-shared-overlay__warning">
                    <strong>Kein zeitlich begrenzter fachlicher Vollzugriff aktiv.</strong>
                    <p>Native Nextcloud-Administration reicht nicht aus. Der BR-Vorsitz oder ein aktuell persönlich berechtigtes BR-Mitglied kann eine app-lokale Freigabe von höchstens 24 Stunden erteilen.</p>
                </div>
            <?php endif; ?>
            <?php if ($_['canManageAdminAccess'] ?? false): ?>
                <section id="brtop-full-access" class="brtop-access-card" aria-labelledby="brtop-full-access-heading">
                    <h3 id="brtop-full-access-heading">Freigabesteuerung</h3>
                    <p>Der BR-Vorsitz oder ein aktuell persönlich berechtigtes BR-Mitglied darf aktuellen Nextcloud-Administrationskonten fachlichen Vollzugriff erteilen. Maximal 24 Stunden sind zulässig.</p>
                    <form id="brtop-full-access-form"><label>Admin-Benutzerkennung <input name="targetUid" required maxlength="64" autocomplete="off"></label><label>Dauer <select name="durationMinutes" required><option value="60">1 Stunde</option><option value="240">4 Stunden</option><option value="480">8 Stunden</option><option value="1440">24 Stunden</option></select></label><label><input id="brtop-full-access-enabled" name="enabled" type="checkbox" required> Vollzugriff für diesen Zeitraum aktivieren</label><button type="submit" class="primary">Freigabe aktivieren</button></form>
                    <p id="brtop-full-access-status" role="status" aria-live="polite"></p>
                    <div class="brtop-table-wrap" data-persistent-horizontal-scroll tabindex="0" role="region" aria-label="Protokollierte Admin-Vollzugriffszeiträume"><table><caption>Protokollierte Admin-Vollzugriffszeiträume</caption><thead><tr><th>Ziel-Admin</th><th>Freigegeben von</th><th>Von</th><th>Geplant bis</th><th>Tatsächlich bis / Status</th><th>Aktion</th></tr></thead><tbody id="brtop-full-access-history"><tr><td colspan="6">Freigaben werden geladen.</td></tr></tbody></table></div>
                </section>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>
