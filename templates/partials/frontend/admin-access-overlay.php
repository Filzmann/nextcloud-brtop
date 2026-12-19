<?php if (($_['showMissingAdminGrant'] ?? false) || ($_['canManageAdminAccess'] ?? false)): ?>
<?php
// Admin-Access-Overlay als shared UI-Element (flz_shared php-runtime 0.9.0, ADR 0004).
// Texte, IDs und Klassen bleiben app-spezifisch und werden hier als Config uebergeben.
// Der Schliessen-Button entspricht exakt \OCA\BrTop\View\UiComponents::preset('close', ['id' => 'brtop-admin-access-overlay-close']).
echo \OCA\BrTop\Vendor\Filzmann\Shared\Ui\AdminAccessOverlay::render([
    'id_prefix' => 'brtop',
    'title' => 'Zeitlich begrenzter Admin-Vollzugriff',
    'close_label' => 'Schließen',
    'close_button_class' => 'brtop-icon-button',
    'close_icon_html' => '<span class="brtop-icon" aria-hidden="true">&times;</span><span class="brtop-button-label">Schließen</span>',
    'heading_level' => 2,
    'section_heading_level' => 3,
    'warning_html' => '<strong>Kein zeitlich begrenzter fachlicher Vollzugriff aktiv.</strong><p>Native Nextcloud-Administration reicht nicht aus. Der BR-Vorsitz oder ein aktuell persönlich berechtigtes BR-Mitglied kann eine app-lokale Freigabe von höchstens 24 Stunden erteilen.</p>',
    'section_class' => 'brtop-access-card',
    'manage_heading' => 'Freigabesteuerung',
    'manage_text' => 'Der BR-Vorsitz oder ein aktuell persönlich berechtigtes BR-Mitglied darf aktuellen Nextcloud-Administrationskonten fachlichen Vollzugriff erteilen. Maximal 24 Stunden sind zulässig.',
    'field_uid_label' => 'Admin-Benutzerkennung',
    'field_duration_label' => 'Dauer',
    'duration_options' => ['60' => '1 Stunde', '240' => '4 Stunden', '480' => '8 Stunden', '1440' => '24 Stunden'],
    'field_enabled_label' => 'Vollzugriff für diesen Zeitraum aktivieren',
    'submit_label' => 'Freigabe aktivieren',
    'button_class' => 'primary',
    'table_wrap_class' => 'brtop-table-wrap',
    'table_wrap_extra_attrs' => ' data-persistent-horizontal-scroll tabindex="0" role="region" aria-label="Protokollierte Admin-Vollzugriffszeiträume"',
    'table_class' => '',
    'table_caption' => 'Protokollierte Admin-Vollzugriffszeiträume',
    'table_headers' => ['Ziel-Admin', 'Freigegeben von', 'Von', 'Geplant bis', 'Tatsächlich bis / Status', 'Aktion'],
    'table_loading' => 'Freigaben werden geladen.',
    'status_position' => 'before_table',
], (bool)($_['showMissingAdminGrant'] ?? false), (bool)($_['canManageAdminAccess'] ?? false)); ?>
<?php endif; ?>
