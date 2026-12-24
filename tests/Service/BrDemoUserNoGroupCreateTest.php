<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IGroupManager::class)) {
        interface IGroupManager { public function groupExists($gid); public function createGroup($gid); public function get($gid); }
    }
    if (!interface_exists(IUserManager::class)) {
        interface IUserManager { public function get($uid); public function createUser($uid, $password); }
    }
    if (!interface_exists(IUser::class)) {
        interface IUser { public function getUID(): string; }
    }
    if (!interface_exists(IConfig::class)) {
        interface IConfig { public function getAppValue($appName, $key, $default = ""); }
    }
}

namespace Psr\Log {
    if (!interface_exists(LoggerInterface::class)) {
        interface LoggerInterface {
            public function emergency($message, array $context = []): void;
            public function alert($message, array $context = []): void;
            public function critical($message, array $context = []): void;
            public function error($message, array $context = []): void;
            public function warning($message, array $context = []): void;
            public function notice($message, array $context = []): void;
            public function info($message, array $context = []): void;
            public function debug($message, array $context = []): void;
            public function log($level, $message, array $context = []): void;
        }
    }
}

namespace OCA\BrTop\AppInfo {
    final class Application { public const APP_ID = 'brtop'; }
}

namespace OCA\BrTop\Tests {
    use OCA\BrTop\Service\BrDemoUserProvisioningService;
    use OCA\BrTop\Service\BrGroupsService;
    use OCA\BrTop\Service\BrRoleGateway;
    use OCA\BrTop\Service\BrRosterService;
    use OCA\BrTop\Service\BrtopSettingsService;
    use OCA\BrTop\Vendor\Filzmann\Shared\Service\GroupProvisioningService;
    use OCA\FlzPermissionMatrix\PublicApi\V1\BrRoleSnapshot;
    use OCP\IConfig;
    use OCP\IGroupManager;
    use OCP\IUser;
    use OCP\IUserManager;

    $groupManager = new class implements IGroupManager {
        public array $groups = [];
        public function groupExists($gid): bool { return isset($this->groups[$gid]); }
        public function get($gid): ?object { return $this->groups[$gid] ?? null; }
        public function createGroup($gid): object { throw new \RuntimeException('Demo provisioning darf keine Gruppe anlegen.'); }
        public function addGroup(string $gid): object {
            return $this->groups[$gid] = new class($gid) {
                public array $users = [];
                public function __construct(private string $gid) {}
                public function getGID(): string { return $this->gid; }
                public function inGroup(object $user): bool { return in_array($user, $this->users, true); }
                public function addUser(object $user): void { $this->users[] = $user; }
            };
        }
    };
    $userManager = new class implements IUserManager {
        public array $users = [];
        public function get($uid): ?IUser { return $this->users[$uid] ?? null; }
        public function createUser($uid, $password): IUser {
            return $this->users[$uid] = new class($uid) implements IUser {
                public function __construct(private string $uid) {}
                public function getUID(): string { return $this->uid; }
                public function setDisplayName(string $name): void {}
                public function setEMailAddress(string $mail): void {}
            };
        }
    };
    $legacySettings = new BrtopSettingsService(new class implements IConfig {
        public function getAppValue($appName, $key, $default = ''): string { return (string)$default; }
    });
    $gateway = new class extends BrRoleGateway {
        public function __construct() {}
        public function snapshot(): ?BrRoleSnapshot { return new BrRoleSnapshot(true, 5, 5, 'BR Mitglieder', null, null); }
    };
    $groups = new BrGroupsService(new GroupProvisioningService($groupManager), $gateway, $legacySettings);
    $roster = new BrRosterService();

    $service = new BrDemoUserProvisioningService($userManager, $groupManager, $roster, $groups);

    // Ohne vorhandene BR-Gruppe: keine Anlage, keine Demo-User-Zuordnung.
    $result = $service->ensureDemoUsers();
    assertSameValue([], $groupManager->groups, 'Demo-Provisioning legt keine Gruppe an, wenn keine konfiguriert ist.');
    assertSameValue([], $result['addedToGroup'], 'Ohne BR-Gruppe werden keine Demo-User zugeordnet.');

    // Mit vorhandener BR-Gruppe: Zuordnung erfolgt, weiterhin ohne Neuanlage.
    $groupManager->addGroup('BR Mitglieder');
    $result = $service->ensureDemoUsers();
    assertSameValue(['BR Mitglieder'], array_keys($groupManager->groups), 'Demo-Provisioning nutzt nur die bestehende BR-Gruppe.');
    assertSameValue(true, count($result['addedToGroup']) > 0, 'Demo-User werden der bestehenden BR-Gruppe zugeordnet.');

    echo 'BrDemoUser no-group-create tests passed' . PHP_EOL;
}
