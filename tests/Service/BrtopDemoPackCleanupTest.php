<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IAppConfig::class)) {
        interface IAppConfig {
            public function getValueString(string $app, string $key, string $default = ''): string;
            public function setValueString(string $app, string $key, string $value): void;
            public function deleteKey(string $app, string $key): void;
            public function getValueBool(string $app, string $key, bool $default = false): bool;
            public function setValueBool(string $app, string $key, bool $value): void;
        }
    }
    if (!interface_exists(IUser::class)) {
        interface IUser {
            public function getUID(): string;
            public function getBackendClassName(): string;
            public function canChangePassword(): bool;
            public function canChangeDisplayName(): bool;
            public function setPassword(string $password): bool;
            public function setDisplayName(string $displayName): void;
            public function delete(): bool;
        }
    }
    if (!interface_exists(IUserManager::class)) {
        interface IUserManager {
            public function get(string $userId): ?IUser;
            public function createUser(string $uid, string $password): ?IUser;
        }
    }
    if (!interface_exists(IGroup::class)) {
        interface IGroup {
            public function getGID(): string;
            public function canAddUser(): bool;
            public function canRemoveUser(): bool;
            public function addUser(IUser $user): void;
            public function removeUser(IUser $user): void;
            public function inGroup(IUser $user): bool;
            public function getUsers(): array;
            public function delete(): bool;
        }
    }
    if (!interface_exists(IGroupManager::class)) {
        interface IGroupManager {
            public function get(string $gid): ?IGroup;
            public function createGroup(string $gid): ?IGroup;
        }
    }
}

namespace OCA\BrTop\AppInfo {
    if (!class_exists(Application::class, false)) {
        final class Application { public const APP_ID = 'brtop'; }
    }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\BrTop\Service\AgendaMutationService;
    use OCA\BrTop\Service\BrDemoUserProvisioningService;
    use OCA\BrTop\Service\BrRosterService;
    use OCA\BrTop\Service\BrtopDemoPackService;
    use OCA\BrTop\Service\DemoDataService;
    use OCA\BrTop\Service\MeetingService;
    use OCA\BrTop\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
    use OCA\BrTop\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;
    use OCP\IAppConfig;
    use OCP\IGroup;
    use OCP\IGroupManager;
    use OCP\IUser;
    use OCP\IUserManager;

    final class FakeAppConfig implements IAppConfig {
        /** @var array<string, array<string, mixed>> */
        public array $values = [];
        public function getValueString(string $app, string $key, string $default = ''): string {
            return (string)($this->values[$app][$key] ?? $default);
        }
        public function setValueString(string $app, string $key, string $value): void {
            $this->values[$app][$key] = $value;
        }
        public function deleteKey(string $app, string $key): void {
            unset($this->values[$app][$key]);
        }
        public function getValueBool(string $app, string $key, bool $default = false): bool {
            return (bool)($this->values[$app][$key] ?? $default);
        }
        public function setValueBool(string $app, string $key, bool $value): void {
            $this->values[$app][$key] = $value;
        }
    }

    final class FakeUser implements IUser {
        public bool $deleted = false;
        public function __construct(public string $uid) {}
        public function getUID(): string { return $this->uid; }
        public function getBackendClassName(): string { return 'Database'; }
        public function canChangePassword(): bool { return true; }
        public function canChangeDisplayName(): bool { return true; }
        public function setPassword(string $password): bool { return true; }
        public function setDisplayName(string $displayName): void {}
        public function delete(): bool { $this->deleted = true; return true; }
    }

    final class FakeUserManager implements IUserManager {
        /** @var array<string, FakeUser> */
        public array $users = [];
        public function get(string $userId): ?IUser {
            $user = $this->users[$userId] ?? null;
            return $user === null || $user->deleted ? null : $user;
        }
        public function createUser(string $uid, string $password): ?IUser {
            $user = new FakeUser($uid);
            $this->users[$uid] = $user;
            return $user;
        }
    }

    final class FakeGroup implements IGroup {
        /** @var array<string, IUser> */
        public array $members = [];
        public bool $deleted = false;
        public function __construct(public string $gid) {}
        public function getGID(): string { return $this->gid; }
        public function canAddUser(): bool { return true; }
        public function canRemoveUser(): bool { return true; }
        public function addUser(IUser $user): void { $this->members[$user->getUID()] = $user; }
        public function removeUser(IUser $user): void { unset($this->members[$user->getUID()]); }
        public function inGroup(IUser $user): bool { return isset($this->members[$user->getUID()]); }
        public function getUsers(): array { return array_values($this->members); }
        public function delete(): bool { $this->deleted = true; return true; }
    }

    final class FakeGroupManager implements IGroupManager {
        /** @var array<string, FakeGroup> */
        public array $groups = [];
        public function get(string $gid): ?IGroup {
            $group = $this->groups[$gid] ?? null;
            return $group === null || $group->deleted ? null : $group;
        }
        public function createGroup(string $gid): ?IGroup {
            $group = new FakeGroup($gid);
            $this->groups[$gid] = $group;
            return $group;
        }
    }

    $meetingService = new class extends MeetingService {
        public array $created = [];
        /** @var list<int> */
        public array $deleted = [];
        public function __construct() {}
        public function create(string $uid, string $title, string $meetingDate, string $meetingTime, string $location, string $meetingType, string $committeeCode): int {
            $this->created[] = compact('uid', 'title', 'meetingDate', 'meetingTime', 'location', 'meetingType', 'committeeCode');
            return 41;
        }
        public function delete(int $meetingId): void {
            $this->deleted[] = $meetingId;
        }
    };

    $agendaMutationService = new class extends AgendaMutationService {
        public array $items = [];
        public function __construct() {}
        public function addItem(int $meetingId, string $type, string $subject, string $personName, string $legalBasis, string $resolutionText, bool $requiresResolution, string $agendaItemKind, int $parentId, string $protocolContent, string $invitationNote, string $attachmentPaths, int $resolutionCount): int {
            $this->items[] = compact('meetingId', 'type', 'subject', 'requiresResolution', 'agendaItemKind', 'resolutionCount');
            return count($this->items);
        }
    };

    $legacyProvisioning = new class extends BrDemoUserProvisioningService {
        public function __construct() {}
        public function ensureDemoUsers(): array {
            throw new \RuntimeException('Das DC-01-Demo-Pack darf die legacy BrDemoUserProvisioningService nicht verwenden.');
        }
    };

    $config = new FakeAppConfig();
    $users = new FakeUserManager();
    $groups = new FakeGroupManager();
    // Fremde Daten, die der Demo-Pack niemals anrühren darf.
    $foreignUser = $users->createUser('real-user', 'secret');
    $foreignGroup = $groups->createGroup('fremde-gruppe');
    $foreignGroup->addUser($foreignUser);

    $demoData = new DemoDataService($meetingService, $agendaMutationService, new BrRosterService(), $legacyProvisioning);
    $pack = new BrtopDemoPackService(
        new DemoAccountProvisioningService($users, $groups, $config),
        $demoData,
        $meetingService,
        $config,
    );

    if (!$pack instanceof DemoContentPackInterface) {
        throw new RuntimeException('BrtopDemoPackService muss den gemeinsamen Demo-Content-Vertrag V1 implementieren.');
    }
    if ($pack->packId() !== 'brtop-demo') {
        throw new RuntimeException('Die Pack-ID muss stabil "brtop-demo" sein.');
    }
    if ($pack->isActive()) {
        throw new RuntimeException('Ohne Installation darf der Demo-Content nicht aktiv gemeldet werden.');
    }

    $pack->setActive(true);
    if (!$pack->isActive() || $config->getValueBool('brtop', 'demo_content_active', false) !== true) {
        throw new RuntimeException('setActive(true) muss den app-eigenen AppConfig-Status setzen.');
    }
    $pack->setActive(false);
    if ($pack->isActive()) {
        throw new RuntimeException('setActive(false) muss den app-eigenen AppConfig-Status zuruecksetzen.');
    }

    $installed = $pack->install();
    $meetingId = $installed['meetingId'] ?? 0;
    if ($meetingId !== 41 || ($installed['tops'] ?? 0) !== 7) {
        throw new RuntimeException('install() muss die synthetische Demo-Sitzung mit sieben Demo-TOPs anlegen.');
    }
    if ($users->get('flz-demo-brtop-vorsitz') === null) {
        throw new RuntimeException('install() muss das Demokonto flz-demo-brtop-vorsitz über die Suite-Registry provisionieren.');
    }
    if ($groups->get('flz-demo-brtop') !== null) {  // nie automatisch angelegt, bleibt abwesend
        throw new RuntimeException('install() darf die Demo-Gruppe flz-demo-brtop nicht automatisch anlegen.');
    }
    if (!in_array('flz-demo-brtop', $installed['accounts']['proposedGroups'] ?? [], true)) {
        throw new RuntimeException('Die Demo-Gruppe flz-demo-brtop muss als Neuanlage-Vorschlag gemeldet werden.');
    }
    if (count($meetingService->created) !== 1 || $meetingService->created[0]['uid'] !== 'flz-demo-brtop-vorsitz') {
        throw new RuntimeException('Die Demo-Sitzung muss dem Demokonto gehören.');
    }
    if (count($agendaMutationService->items) !== 7 || $agendaMutationService->items[0]['meetingId'] !== 41) {
        throw new RuntimeException('install() muss die Demo-TOPs der Demo-Sitzung anlegen.');
    }
    $resolutionTops = array_filter($agendaMutationService->items, static fn($item) => $item['requiresResolution'] === true);
    if (count($resolutionTops) < 3) {
        throw new RuntimeException('Die Demo-Sitzung muss mehrere synthetische Beschluss-TOPs enthalten.');
    }
    if (!$pack->isActive()) {
        throw new RuntimeException('Nach install() muss der Demo-Content aktiv gemeldet werden.');
    }

    $cleaned = $pack->cleanup();
    if (($cleaned['deletedUsers'] ?? 0) !== 1 || ($cleaned['deletedGroups'] ?? 0) !== 0) {
        throw new RuntimeException('cleanup() muss das Demokonto entfernen; die nie angelegte Demo-Gruppe wird nicht gelöscht.');
    }
    if ($users->get('flz-demo-brtop-vorsitz') !== null) {
        throw new RuntimeException('Das Demokonto flz-demo-brtop-vorsitz wurde nicht entfernt.');
    }
    if ($groups->get('flz-demo-brtop') !== null) {  // nie automatisch angelegt, bleibt abwesend
        throw new RuntimeException('Die Demogruppe flz-demo-brtop wurde nicht entfernt.');
    }
    if ($meetingService->deleted !== [41]) {
        throw new RuntimeException('cleanup() muss genau die registrierte Demo-Sitzung entfernen.');
    }
    if ($users->get('real-user') === null || $foreignUser->deleted) {
        throw new RuntimeException('Fremde Konten duerfen durch das Cleanup niemals entfernt werden.');
    }
    if ($groups->get('fremde-gruppe') === null || $foreignGroup->deleted || !$foreignGroup->inGroup($foreignUser)) {
        throw new RuntimeException('Fremde Gruppen duerfen durch das Cleanup niemals entfernt oder geleert werden.');
    }
    if ($pack->isActive()) {
        throw new RuntimeException('Nach cleanup() darf der Demo-Content nicht mehr aktiv gemeldet werden.');
    }

    $again = $pack->cleanup();
    if (($again['deletedUsers'] ?? 1) !== 0 || ($again['deletedGroups'] ?? 1) !== 0 || ($again['meetings'] ?? [1]) !== []) {
        throw new RuntimeException('Ein wiederholtes cleanup() muss idempotent sein und nichts weiter entfernen.');
    }
    if ($meetingService->deleted !== [41]) {
        throw new RuntimeException('Auch das idempotente Cleanup darf keine weiteren Sitzungen entfernen.');
    }
    if ($users->get('real-user') === null || $groups->get('fremde-gruppe') === null) {
        throw new RuntimeException('Auch das idempotente Cleanup darf Fremddaten nicht beruehren.');
    }

    echo 'Brtop demo pack cleanup tests passed' . PHP_EOL;
}
