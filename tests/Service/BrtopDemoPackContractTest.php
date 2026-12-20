<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$service = @file_get_contents($root . '/lib/Service/BrtopDemoPackService.php');
$command = @file_get_contents($root . '/lib/Command/SeedDemoCommand.php');
$cleanupCommand = @file_get_contents($root . '/lib/Command/CleanupDemoCommand.php');
$controller = @file_get_contents($root . '/lib/Controller/DemoAdminController.php');
$routes = file_get_contents($root . '/appinfo/routes.php');
$info = file_get_contents($root . '/appinfo/info.xml');
$application = file_get_contents($root . '/lib/AppInfo/Application.php');
$listener = @file_get_contents($root . '/lib/Listener/DemoContentStateChangedListener.php');
$adminTemplate = file_get_contents($root . '/templates/admin.php');
$panel = @file_get_contents($root . '/templates/partials/backend/admin-demo-panel.php');
$adminJs = @file_get_contents($root . '/js/admin-demo.js');
if (in_array(false, [$service, $command, $cleanupCommand, $controller, $listener, $panel, $adminJs], true)) throw new RuntimeException('BRTop-Demo-Pack ist unvollständig.');
foreach (['DemoAccountProvisioningService', 'DemoContentPackInterface', "PACK_ID = 'brtop-demo'", 'provision(self::PACK_ID', 'cleanup(self::PACK_ID)', "'flz-demo-brtop-vorsitz'", "'flz-demo-brtop'", 'demo_content_active', 'createDemoMeetingForOwner'] as $contract) if (!str_contains($service, $contract)) throw new RuntimeException("BRTop-Demo-Vertrag fehlt: {$contract}");
foreach (['function packId(', 'function install(', 'function cleanup(', 'function isActive(', 'function setActive('] as $contract) if (!str_contains($service, $contract)) throw new RuntimeException("DemoContentPackInterface-Vertrag fehlt: {$contract}");
foreach (['BrtopDemoPackService', '->install()', 'brtop:demo:seed'] as $contract) if (!str_contains($command, $contract)) throw new RuntimeException("Demo-Seed-Command delegiert nicht: {$contract}");
foreach (['BrtopDemoPackService', '->cleanup()', 'brtop:demo:cleanup'] as $contract) if (!str_contains($cleanupCommand, $contract)) throw new RuntimeException("Demo-Cleanup-Command delegiert nicht: {$contract}");
foreach (['/api/admin/demo-pack/install', '/api/admin/demo-pack/cleanup', "'verb' => 'POST'"] as $contract) if (!str_contains($routes, $contract)) throw new RuntimeException("Demo-Route fehlt: {$contract}");
foreach (['DemoContentStateChangedEvent', 'DemoContentStateChangedListener'] as $contract) if (!str_contains($application, $contract)) throw new RuntimeException("DemoContentStateChangedEvent-Listener-Registrierung fehlt: {$contract}");
foreach (['DemoContentStateChangedEvent', 'setActive('] as $contract) if (!str_contains($listener, $contract)) throw new RuntimeException("Demo-Event-Listener fehlt: {$contract}");
foreach (['<command>OCA\\BrTop\\Command\\SeedDemoCommand</command>', '<command>OCA\\BrTop\\Command\\CleanupDemoCommand</command>'] as $contract) if (!str_contains($info, $contract)) throw new RuntimeException("Command-Registrierung fehlt: {$contract}");
foreach (['private function isAdmin()', '$this->groups->isAdmin(', 'Http::STATUS_FORBIDDEN', 'function install(', 'function cleanup(', '$confirmed !== true'] as $contract) if (!str_contains($controller, $contract)) throw new RuntimeException("Adminschutz fehlt: {$contract}");
if (str_contains($controller, 'NoCSRFRequired')) throw new RuntimeException('Demo-Installation umgeht CSRF.');
if (str_contains($controller, 'temporaryAdminAccess')) throw new RuntimeException('Der ausschließlich synthetische Demo-Pack darf keine fachliche Adminfreigabe verlangen.');
foreach (['admin-demo-panel', 'admin-demo'] as $contract) if (!str_contains($adminTemplate, $contract)) throw new RuntimeException("Demo-Adminoberfläche fehlt in templates/admin.php: {$contract}");
foreach (['id="brtop-demo-confirm"', 'id="brtop-demo-install"', 'id="brtop-demo-cleanup-confirm"', 'id="brtop-demo-cleanup"', 'id="brtop-demo-status"', 'role="status"'] as $contract) if (!str_contains($panel, $contract)) throw new RuntimeException("Demo-Adminoberfläche fehlt im Partial: {$contract}");
foreach (['/api/admin/demo-pack/install', '/api/admin/demo-pack/cleanup', '{"confirmed":true}'] as $contract) if (!str_contains($adminJs, $contract)) throw new RuntimeException("Demo-Admin-JS fehlt: {$contract}");

echo "BrtopDemoPackContractTest: OK\n";
