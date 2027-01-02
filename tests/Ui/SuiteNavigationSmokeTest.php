<?php

declare(strict_types=1);

$template = \OCA\BrTop\Tests\brtop_template_source(dirname(__DIR__, 2));
$info = file_get_contents(__DIR__ . '/../../appinfo/info.xml');
$css = file_get_contents(__DIR__ . '/../../css/style.css');
$appShell = file_get_contents(__DIR__ . '/../../js/shared/app-shell.js');
if ($template === false || $info === false || $css === false || $appShell === false) throw new RuntimeException('BRTop-Vertragsdatei konnte nicht gelesen werden.');
if (str_contains($info, '<app>')) throw new RuntimeException('BRTop darf keine harten App-Abhängigkeiten mehr deklarieren (optional fail-closed).');
if (!str_contains($info, '<php min-version="8.3"/>') || str_contains($info, '<navigations>')) throw new RuntimeException('PHP-/Nextcloud-Basisvertrag fehlt.');
if (!preg_match('/<version>([^<]+)<\/version>/', $info, $m) || version_compare($m[1], '0.1.36', '<')) throw new RuntimeException('Die Dokumentvorlagen-Migration benötigt eine neue App-Version (ab 0.1.36).');
foreach (["script('orgsuite'", "style('orgsuite'"] as $forbidden) {
    if (str_contains($template, $forbidden)) throw new RuntimeException("Harte OrgSuite-Asset-Abhängigkeit noch im Template: {$forbidden}");
}
if (!str_contains($template, 'data-orgsuite data-suite="br" data-current-app="brtop"')) throw new RuntimeException('Suite-Navigationsvertrag fehlt: orgsuite-host-div');
if (!file_exists(__DIR__ . '/../../lib/Listener/StandaloneNavigationListener.php')) throw new RuntimeException('StandaloneNavigationListener fehlt.');
if (str_contains($css, '#content')) throw new RuntimeException('BRTop überschreibt weiterhin den globalen Nextcloud-Inhaltscontainer.');
foreach (['class="flz-app-shell"', 'flz-tabs" role="tablist"', "script('brtop', 'shared/app-shell')"] as $contract) {
    if (!str_contains($template, $contract)) throw new RuntimeException("App-Shell-/Tab-Basisklassenvertrag fehlt: {$contract}");
}
foreach (['.flz-app-shell{', 'width:100%', 'max-width:none', 'height:100%', 'min-height:0', 'overflow-y:auto', 'overflow-x:hidden', 'background:var(--color-main-background)', '.flz-tabs{', '.flz-tabs [role="tab"]:focus-visible'] as $contract) {
    if (!str_contains($appShell, $contract)) throw new RuntimeException("BRTop-App-Root-Vertrag fehlt in shared/app-shell.js: {$contract}");
}
echo "BRTop suite navigation smoke test passed\n";
