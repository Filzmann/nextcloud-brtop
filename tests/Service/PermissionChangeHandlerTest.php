<?php
declare(strict_types=1);
namespace OCP {
    interface IUser { public function getUID(): string; }
    if (!interface_exists(IGroupManager::class)) {
        interface IGroupManager { public function isAdmin($uid); public function isInGroup($uid, $gid); public function groupExists($gid); public function get($gid); public function createGroup($gid); }
    }
    if (!interface_exists(IUserManager::class)) {
        interface IUserManager { public function get($uid); }
    }
    if (!interface_exists(IConfig::class)) {
        interface IConfig { public function getAppValue($app, $key, $default = ''); public function setAppValue($app, $key, $value); }
    }
}
namespace OCP\EventDispatcher { if (!class_exists(Event::class)) { class Event {} } if (!interface_exists(IEventListener::class)) { interface IEventListener{public function handle(Event $event):void;} } }
namespace OCA\BrTop\AppInfo {
    final class Application { public const APP_ID = 'brtop'; }
}
namespace OCA\FlzPermissionMatrix\PublicApi\V1 {
    if (!interface_exists(PermissionChangeHandler::class)) {
        interface PermissionChangeHandler {
            public function descriptor(): PermissionChangeHandlerDescriptor;
            public function supports(string $objectType, string $object, string $appId): bool;
            public function grant(string $object, string $appId, string $group): array;
            public function revoke(string $object, string $appId, string $group): array;
        }
    }
    if (!interface_exists(DetailedPermissionChangeHandler::class)) {
        interface DetailedPermissionChangeHandler extends PermissionChangeHandler {
            public function supportsDetailed(string $objectType, string $object, string $permission, string $appId): bool;
            public function grantDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
            public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
        }
    }
    if (!class_exists(PermissionChangeHandlerDescriptor::class)) {
        final class PermissionChangeHandlerDescriptor {
            public function __construct(private string $appId, private string $displayName, private string $contractVersion, private array $capabilities) {}
            public function appId(): string { return $this->appId; }
            public function capabilities(): array { return $this->capabilities; }
        }
    }
    if (!class_exists(RegisterPermissionChangeHandlersEvent::class)) {
        final class RegisterPermissionChangeHandlersEvent extends \OCP\EventDispatcher\Event {
            public array $registered = [];
            public function register(PermissionChangeHandler $handler): void { $this->registered[$handler->descriptor()->appId()] = $handler; }
            public function handlers(): array { return $this->registered; }
        }
    }
}
namespace OCA\BrTop\Tests {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\BrTop\Permission\BrtopPermissionChangeHandler;
    use OCA\BrTop\Permission\BrtopPermissionChangeHandlerListener;
    use OCA\BrTop\Service\BrDpoAssignmentService;
    use OCA\BrTop\Service\BrRoleGateway;
    use OCA\BrTop\Service\BrRoleService;
    use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionChangeHandlersEvent;
    use OCP\EventDispatcher\Event;
    use OCP\IConfig;
    use OCP\IGroupManager;
    use OCP\IUserManager;

    $fail = static function (string $message): void { throw new RuntimeException($message); };
    $assertTrue = static function (bool $cond, string $message) use ($fail): void { if (!$cond) $fail($message); };
    $assertSame = static function ($expected, $actual, string $message) use ($fail): void {
        if ($expected !== $actual) $fail($message . ' | erwartet: ' . var_export($expected, true) . ', erhalten: ' . var_export($actual, true));
    };

    $config = new class implements IConfig {
        public array $values = [];
        public function getAppValue($app, $key, $default = ''): string { return $this->values[$key] ?? (string)$default; }
        public function setAppValue($app, $key, $value): void { $this->values[$key] = (string)$value; }
    };
    $groups = new class implements IGroupManager {
        public function isAdmin($uid): bool { return false; }
        public function isInGroup($uid, $gid): bool { return false; }
        public function groupExists($gid): bool { return in_array($gid, ['Datenschutzbeauftragte', 'BR-DSB'], true); }
        public function get($gid): ?object { return $this->groupExists($gid) ? (object)['gid' => $gid] : null; }
        public function createGroup($gid): ?object { return null; }
    };
    $userManager = new class implements IUserManager {
        public function get($uid): ?object { return null; }
    };
    $gateway = new class extends BrRoleGateway {
        public function __construct() {}
    };
    $service = new BrDpoAssignmentService($config, new BrRoleService($gateway, $groups), $groups, $userManager);
    $handler = new BrtopPermissionChangeHandler($service);

    // Descriptor + Supports
    $assertSame('brtop', $handler->descriptor()->appId(), 'Descriptor-App-ID');
    $assertSame(['right-change'], $handler->descriptor()->capabilities(), 'Descriptor-Capability');
    $assertTrue($handler->supports('Administration', 'BR-Datenschutzberechtigung', 'brtop'), 'supports eigene App');
    $assertTrue(!$handler->supports('Administration', 'BR-Datenschutzberechtigung', 'flz_dpa'), 'supports fremde App abgelehnt');
    $assertTrue($handler->supportsDetailed('Administration', 'BR-Datenschutzberechtigung', 'brtop.br_dpo', 'brtop'), 'supportsDetailed DPO-Zeile');
    $assertTrue(!$handler->supportsDetailed('Administration', 'BR-Datenschutzberechtigung verwalten', 'brtop.br_dpo.assign', 'brtop'), 'Vorsitz-Zeile bleibt read-only');
    $assertTrue(!$handler->supportsDetailed('Sitzung', 'Sitzungen', 'brtop.session.manage', 'brtop'), 'Mitglieder-Zeile bleibt read-only (kanonischer Rollenvertrag)');

    // Base grant/revoke ohne Permission-Key -> DomainException
    foreach (['grant', 'revoke'] as $method) {
        try {
            $handler->{$method}('BR-Datenschutzberechtigung', 'brtop', 'BR-DSB');
            $fail('Base ' . $method . ' muss DomainException werfen');
        } catch (\DomainException $e) {
            $assertTrue(true, '');
        }
    }

    // Default: Datenschutzbeauftragte
    $assertSame(['Datenschutzbeauftragte'], [$service->dpoGroupId()], 'Default-DPO-Gruppe');

    // Grant BR-DSB -> native AppConfig gesetzt
    $result = $handler->grantDetailed('Administration', 'BR-Datenschutzberechtigung', 'brtop.br_dpo', 'brtop', 'BR-DSB');
    $assertSame(['Datenschutzbeauftragte'], $result['before'], 'grant before');
    $assertSame(['BR-DSB'], $result['after'], 'grant after');
    $assertSame('BR-DSB', $config->values['br_dpo_group'], 'grant persistiert nativ');

    // Revoke -> Default wiederhergestellt
    $result = $handler->revokeDetailed('Administration', 'BR-Datenschutzberechtigung', 'brtop.br_dpo', 'brtop', 'BR-DSB');
    $assertSame(['BR-DSB'], $result['before'], 'revoke before');
    $assertSame(['Datenschutzbeauftragte'], $result['after'], 'revoke after default');
    $assertSame('Datenschutzbeauftragte', $config->values['br_dpo_group'], 'revoke persistiert default');

    // Unbekannte Gruppe -> InvalidArgumentException, keine Änderung
    $beforeStore = $config->values['br_dpo_group'];
    try {
        $handler->grantDetailed('Administration', 'BR-Datenschutzberechtigung', 'brtop.br_dpo', 'brtop', 'Unbekannt');
        $fail('Unbekannte Gruppe muss InvalidArgumentException werfen');
    } catch (\InvalidArgumentException $e) {
        $assertTrue(true, '');
    }
    $assertSame($beforeStore, $config->values['br_dpo_group'], 'Fehlerfall schreibt nicht');

    // Listener registriert den Handler am Event
    $event = new RegisterPermissionChangeHandlersEvent();
    $listener = new BrtopPermissionChangeHandlerListener($handler);
    $assertTrue($listener instanceof \OCP\EventDispatcher\IEventListener, 'Listener erfüllt Eventvertrag');
    $listener->handle(new Event());
    $assertSame([], $event->handlers(), 'fremde Events werden ignoriert');
    $listener->handle($event);
    $assertSame($handler, $event->handlers()['brtop'] ?? null, 'Handler wird am right-change-Event registriert');

    echo "BRTop permission change handler tests passed\n";
}
