    <div class="orgsuite-host" data-orgsuite data-suite="br" data-current-app="brtop"></div>
    <div class="brtop-title-row">
        <h1>BR TOP- und Sitzungsverwaltung</h1>
        <?php if ($_['showMissingAdminGrant'] ?? false): ?>
            <button type="button" id="brtop-admin-access-warning" class="flz-shared-warn-trigger" aria-haspopup="dialog" aria-expanded="false" aria-controls="brtop-admin-access-overlay" aria-label="Fehlender fachlicher Admin-Vollzugriff: Freigabesteuerung im Overlay öffnen"><span aria-hidden="true">⚠</span></button>
        <?php endif; ?>
    </div>
    <div id="brtop-notice" class="brtop-notice" role="status" aria-live="polite" hidden></div>

