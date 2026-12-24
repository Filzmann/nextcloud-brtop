<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IGroupManager::class)) {
        interface IGroupManager { public function groupExists($gid); public function createGroup($gid); public function get($gid); }
    }
    if (!interface_exists(IConfig::class)) {
        interface IConfig { public function getAppValue($appName, $key, $default = ""); }
    }
}

namespace OCA\BrTop\AppInfo {
    final class Application { public const APP_ID = 'brtop'; }
}

namespace OCA\BrTop\Tests {
    use OCA\BrTop\Service\BrGroupsService;
    use OCA\BrTop\Service\BrRoleGateway;
    use OCA\BrTop\Service\BrtopSettingsService;
    use OCA\BrTop\Vendor\Filzmann\Shared\Service\BrRoleGroupDetector;
    use OCA\BrTop\Vendor\Filzmann\Shared\Service\GroupProvisioningService;
    use OCA\FlzPermissionMatrix\PublicApi\V1\BrRoleSnapshot;
    use OCP\IConfig;
    use OCP\IGroupManager;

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
                $users = array_map(static fn(string $uid): object => new class($uid) {
                    public function __construct(public string $uid) {}
                }, $uids);
                return new class($gid, $users) {
                    public function __construct(private string $gid, private array $users) {}
                    public function getGID(): string { return $this->gid; }
                    public function getUsers(): array { return $this->users; }
                    public function inGroup(object $user): bool {
                        foreach ($this->users as $candidate) if ($candidate->uid === $user->uid) return true;
                        return false;
                    }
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

    // Kanonischer Vertrag aus flz_permission_matrix: Gruppennamen kommen aus dem V1-Snapshot.
    $groupManager = $newGroupManager(['BR Mitglieder' => ['a'], 'BR Vorsitz' => ['a']]);
    $provisioning = new GroupProvisioningService($groupManager);
    $service = new BrGroupsService(
        $provisioning,
        $gateway(new BrRoleSnapshot(true, 5, 5, 'BR Mitglieder', 'BR Vorsitz', 'BR Vize')),
        $legacySettings('BR Custom'),
    );
    assertSameValue(['BR Mitglieder', 'BR Vorsitz', 'BR Vize'], array_values($service->requiredGroups()), 'Runtime group names must come from the canonical BR role V1 snapshot.');
    $proposal = $service->proposedGroups();
    assertSameValue(['BR Mitglieder', 'BR Vorsitz'], $proposal['existing'], 'Existing role groups are proposed as existing candidates.');
    assertSameValue(['BR Vize'], $proposal['missing'], 'Missing role groups are proposed for creation, not auto-created.');
    assertSameValue(['BR Mitglieder', 'BR Vorsitz'], array_keys($groupManager->groups), 'Proposing must not create any group.');
    assertSameValue(['BR Vize'], $service->createProposedGroups(['BR Vize']), 'Only explicitly confirmed proposals are created.');
    assertSameValue([], $service->createProposedGroups([]), 'Creating nothing stays a no-op.');
    assertSameValue('BR Mitglieder', $service->memberGroupName(), 'Access checks must receive the configured BR member group.');
    assertSameValue('BR Vorsitz', $service->chairGroupName(), 'Access checks must receive the configured BR chair group.');
    assertSameValue('BR Vize', $service->deputyGroupName(), 'Access checks must receive the configured BR deputy group.');

    // Fallback ohne Provider: Legacy-Mitgliedergruppe plus Standard-Rollengruppen.
    $fallbackGroups = $newGroupManager(['BR Custom' => ['chair'], 'Betriebsrat-Vorsitzende' => ['chair']]);
    $fallbackService = new BrGroupsService(new GroupProvisioningService($fallbackGroups), $gateway(null), $legacySettings('BR Custom'));
    assertSameValue(['BR Custom', 'Betriebsrat-Vorsitzende', 'Betriebsrat-Stellvertreter'], array_values($fallbackService->requiredGroups()), 'Without a provider the legacy member group and default role groups must be used.');
    $fallbackProposal = $fallbackService->proposedGroups();
    assertSameValue(['BR Custom', 'Betriebsrat-Vorsitzende'], $fallbackProposal['existing'], 'Fallback proposes existing groups without creating.');
    assertSameValue(['Betriebsrat-Stellvertreter'], $fallbackProposal['missing'], 'Fallback proposes the missing deputy group for explicit creation only.');
    assertSameValue(['BR Custom', 'Betriebsrat-Vorsitzende'], array_keys($fallbackGroups->groups), 'Fallback proposal must not create groups.');

    // Detection: vorhandene passende Gruppen gewinnen vor Legacy/Default und
    // es werden keine Duplikate angelegt.
    $detectGroups = $newGroupManager(['BR-Mitglieder' => ['a'], 'BR-Vorsitzende' => ['a'], 'ASN-C' => []]);
    $detector = new BrRoleGroupDetector($detectGroups);
    $detectService = new BrGroupsService(new GroupProvisioningService($detectGroups), $gateway(null), $legacySettings('BR Custom'), $detector);
    assertSameValue(['BR-Mitglieder', 'BR-Vorsitzende', 'Betriebsrat-Stellvertreter'], array_values($detectService->requiredGroups()), 'Detected existing groups must win over legacy member group and defaults.');
    $detectProposal = $detectService->proposedGroups();
    assertSameValue(['BR-Mitglieder', 'BR-Vorsitzende'], $detectProposal['existing'], 'Detection proposes existing groups without creating duplicates.');
    assertSameValue(['Betriebsrat-Stellvertreter'], $detectProposal['missing'], 'Only the missing deputy group is proposed for explicit creation.');
    assertSameValue(['BR-Mitglieder', 'BR-Vorsitzende', 'ASN-C'], array_keys($detectGroups->groups), 'Detection proposal must not create any group.');

    echo 'BrGroupsService smoke tests passed' . PHP_EOL;
}
