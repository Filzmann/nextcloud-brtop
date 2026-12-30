<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IGroupManager::class)) {
        interface IGroupManager { public function groupExists($gid); public function createGroup($gid); public function get($gid); }
    }
    if (!interface_exists(IConfig::class)) {
        interface IConfig { public function getAppValue($appName, $key, $default = ""); }
    }
    if (!interface_exists(IOutput::class)) {
        interface IOutput { public function info($message); public function warning($message); }
    }
}

namespace OCP\Migration {
    if (!interface_exists(IOutput::class)) {
        interface IOutput { public function info($message); public function warning($message); }
    }
    if (!interface_exists(IRepairStep::class)) {
        interface IRepairStep { public function getName(): string; public function run(IOutput $output): void; }
    }
}

namespace OCA\BrTop\AppInfo {
    final class Application { public const APP_ID = 'brtop'; }
}

namespace OCA\BrTop\Tests {
    use OCA\BrTop\Migration\EnsureBrGroupsStep;
    use OCA\BrTop\Service\BrGroupsService;
    use OCA\BrTop\Service\BrRoleGateway;
    use OCA\BrTop\Service\BrtopSettingsService;
    use OCA\BrTop\Vendor\Filzmann\Shared\Service\BrRoleGroupDetector;
    use OCA\BrTop\Vendor\Filzmann\Shared\Service\GroupProvisioningService;
    use OCA\FlzPermissionMatrix\PublicApi\V1\BrRoleSnapshot;
    use OCP\IConfig;
    use OCP\IGroupManager;
    use OCP\IOutput;

    $newGroupManager = static function (array $membersByGroup): IGroupManager {
        return new class($membersByGroup) implements IGroupManager {
            public array $groups = [];
            public function __construct(array $membersByGroup) {
                foreach ($membersByGroup as $groupId => $uids) $this->groups[$groupId] = $this->group($groupId, $uids);
            }
            public function groupExists($gid): bool { return isset($this->groups[$gid]); }
            public function get($gid): ?object { return $this->groups[$gid] ?? null; }
            public function createGroup($gid): object { return $this->groups[$gid] = $this->group($gid, []); }
            public function search($search = '', $limit = null, $offset = null): array { return array_values($this->groups); }
            private function group(string $gid, array $uids): object {
                return new class($gid) {
                    public function __construct(private string $gid) {}
                    public function getGID(): string { return $this->gid; }
                };
            }
        };
    };
    $legacySettings = static function (string $memberGroup): BrtopSettingsService {
        $config = new class($memberGroup) implements IConfig {
            public function __construct(private string $memberGroup) {}
            public function getAppValue($appName, $key, $default = ''): string {
                return $key === 'member_group_name' ? $this->memberGroup : (string)$default;
            }
        };
        return new BrtopSettingsService($config);
    };
    $gateway = static function (?BrRoleSnapshot $snapshot): BrRoleGateway {
        return new class($snapshot) extends BrRoleGateway {
            public function __construct(private ?BrRoleSnapshot $snapshotValue) {}
            public function snapshot(): ?BrRoleSnapshot { return $this->snapshotValue; }
        };
    };

    // Kerninvariante: Beim ersten Appstart werden Gruppen nur vorgeschlagen, nie automatisch angelegt.
    $groupManager = $newGroupManager(['BR Mitglieder' => ['a']]);
    $service = new BrGroupsService(
        new GroupProvisioningService($groupManager),
        $gateway(new BrRoleSnapshot(true, 5, 5, 'BR Mitglieder', 'BR Vorsitz', 'BR Vize')),
        $legacySettings(''),
    );
    $proposal = $service->proposedGroups();
    assertSameValue(['BR Mitglieder'], $proposal['existing'], 'Vorhandene Gruppen werden als bestehende Kandidaten vorgeschlagen.');
    assertSameValue(['BR Vorsitz', 'BR Vize'], $proposal['missing'], 'Fehlende Rollengruppen werden als Neuanlage-Vorschlag gemeldet.');
    assertSameValue(['BR Mitglieder'], array_keys($groupManager->groups), 'Vorschläge legen keine Gruppe an.');

    // Explizite, bestätigte Anlage einzelner vorgeschlagener Gruppen.
    $created = $service->createProposedGroups(['BR Vorsitz']);
    assertSameValue(['BR Vorsitz'], $created, 'Nur bestätigte Vorschläge werden angelegt.');
    assertSameValue(['BR Mitglieder', 'BR Vorsitz'], array_keys($groupManager->groups), 'Die bestätigte Gruppe existiert danach.');

    // Negativ: nicht vorgeschlagene Gruppen dürfen nicht angelegt werden.
    $threw = false;
    try {
        $service->createProposedGroups(['Unbekannte-Gruppe']);
    } catch (\InvalidArgumentException $e) {
        $threw = true;
    }
    assertSameValue(true, $threw, 'Nicht vorgeschlagene Gruppen dürfen nicht angelegt werden.');
    assertSameValue(['BR Mitglieder', 'BR Vorsitz'], array_keys($groupManager->groups), 'Abgelehnte Anlage verändert nichts.');

    // RepairStep legt keine Gruppen mehr an, sondern meldet nur den Erststart-Hinweis.
    $stepGroups = $newGroupManager([]);
    $step = new EnsureBrGroupsStep(new BrGroupsService(
        new GroupProvisioningService($stepGroups),
        $gateway(new BrRoleSnapshot(true, 5, 5, 'BR Mitglieder', 'BR Vorsitz', 'BR Vize')),
        $legacySettings(''),
    ));
    $output = new class implements \OCP\Migration\IOutput {
        public array $messages = [];
        public function info($message) { $this->messages[] = (string)$message; }
        public function warning($message) { $this->messages[] = (string)$message; }
    };
    $step->run($output);
    assertSameValue([], array_keys($stepGroups->groups), 'Der RepairStep legt keine Gruppen automatisch an.');
    assertSameValue(true, count(array_filter($output->messages, static fn(string $m): bool => str_contains($m, 'Erststart'))) > 0, 'Der RepairStep weist auf den Erststart hin.');

    echo 'BrGroups no-auto-create tests passed' . PHP_EOL;
}
