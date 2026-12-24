<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IConfig::class)) {
        interface IConfig { public function getAppValue($appName, $key, $default = ""); }
    }
}

namespace OCA\BrTop\AppInfo {
    final class Application { public const APP_ID = 'brtop'; }
}

namespace OCA\BrTop\Tests {
    use OCA\BrTop\Service\BrPermissionService;
    use OCA\BrTop\Service\BrRoleService;
    use OCA\BrTop\Service\BrDpoAssignmentService;
    use OCA\BrTop\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessChecker;

    // operationOf/scopeOf sind reine Mapping-Methoden ohne Abhängigkeiten.
    $service = (new \ReflectionClass(BrPermissionService::class))->newInstanceWithoutConstructor();

    // Kanonische Operationen: lesen, schreiben, ausfuehren, loeschen
    assertSameValue('read', $service->operationOf(BrPermissionService::SESSION_READ), 'SESSION_READ ist eine Lese-Operation.');
    assertSameValue('write', $service->operationOf(BrPermissionService::SESSION_MANAGE), 'SESSION_MANAGE ist eine Schreib-Operation.');
    assertSameValue('execute', $service->operationOf(BrPermissionService::DOCUMENT_GENERATE), 'DOCUMENT_GENERATE ist eine Ausfuehr-Operation.');
    assertSameValue('write', $service->operationOf(BrPermissionService::SETTINGS_MANAGE), 'SETTINGS_MANAGE ist eine Schreib-Operation.');
    assertSameValue('write', $service->operationOf(BrPermissionService::LEGISLATURE_MANAGE), 'LEGISLATURE_MANAGE ist eine Schreib-Operation.');
    assertSameValue('execute', $service->operationOf(BrPermissionService::ABSENCE_CONFIRM), 'ABSENCE_CONFIRM ist eine Ausfuehr-Operation.');
    assertSameValue('execute', $service->operationOf(BrPermissionService::BR_DPO_ASSIGN), 'BR_DPO_ASSIGN ist eine Ausfuehr-Operation.');
    assertSameValue('write', $service->operationOf(BrPermissionService::ADMIN_ACCESS_MANAGE), 'ADMIN_ACCESS_MANAGE ist eine Schreib-Operation.');
    assertSameValue(null, $service->operationOf('brtop.unbekannt'), 'Unbekannte Berechtigung hat keine Operation (fail-closed).');

    // Kanonische Scopes: eigene, gruppe, fremde
    assertSameValue('group', $service->scopeOf(BrPermissionService::SESSION_READ), 'BR-Sitzungen liegen im Gruppen-Scope.');
    assertSameValue('group', $service->scopeOf(BrPermissionService::SESSION_MANAGE), 'Sitzungsverwaltung betrifft Gruppenobjekte.');
    assertSameValue('group', $service->scopeOf(BrPermissionService::DOCUMENT_GENERATE), 'Dokumente werden gruppenweit erzeugt.');
    assertSameValue('own', $service->scopeOf(BrPermissionService::ADMIN_ACCESS_MANAGE), 'Admin-Freigaben werden fuer die eigene Person verwaltet.');
    assertSameValue(null, $service->scopeOf('brtop.unbekannt'), 'Unbekannte Berechtigung hat keinen Scope (fail-closed).');

    echo 'BrPermission operation/scope tests passed' . PHP_EOL;
}
