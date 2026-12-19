<?php

declare(strict_types=1);

$template = \OCA\BrTop\Tests\brtop_template_source(dirname(__DIR__, 2));
$info = file_get_contents(__DIR__ . '/../../appinfo/info.xml');
$css = file_get_contents(__DIR__ . '/../../css/style.css');
if ($template === false || $info === false || $css === false) throw new RuntimeException('BRTop-Vertragsdatei konnte nicht gelesen werden.');
if (str_contains($info, '<app>')) throw new RuntimeException('BRTop darf keine harten App-Abhängigkeiten mehr deklarieren (optional fail-closed).');
if (!str_contains($info, '<php min-version="8.3"/>') || str_contains($info, '<navigations>')) throw new RuntimeException('PHP-/Nextcloud-Basisvertrag fehlt.');
if (!str_contains($info, '<version>0.1.36</version>')) throw new RuntimeException('Die Dokumentvorlagen-Migration benötigt eine neue App-Version.');
foreach (["script('orgsuite'", "style('orgsuite'"] as $forbidden) {
    if (str_contains($template, $forbidden)) throw new RuntimeException("Harte OrgSuite-Asset-Abhängigkeit noch im Template: {$forbidden}");
}
if (!str_contains($template, 'data-orgsuite data-suite="br" data-current-app="brtop"')) throw new RuntimeException('Suite-Navigationsvertrag fehlt: orgsuite-host-div');
if (!file_exists(__DIR__ . '/../../lib/Listener/StandaloneNavigationListener.php')) throw new RuntimeException('StandaloneNavigationListener fehlt.');
if (str_contains($css, '#content')) throw new RuntimeException('BRTop überschreibt weiterhin den globalen Nextcloud-Inhaltscontainer.');
if (preg_match('/#brtop-app\s*\{[^}]*width:\s*100%[^}]*max-width:\s*none[^}]*height:\s*100%[^}]*min-height:\s*0[^}]*overflow-y:\s*auto[^}]*background:\s*var\(--color-main-background\)/s', $css) !== 1) {
    throw new RuntimeException('BRTop-App-Root erfüllt den Vollbreiten- und Scrollvertrag nicht.');
}
echo "BRTop suite navigation smoke test passed\n";
