<?php

declare(strict_types=1);

namespace OCA\BrTop\Service;

use OCA\BrTop\Vendor\Filzmann\Shared\Service\BrRoleGroupDetector;
use OCA\BrTop\Vendor\Filzmann\Shared\Service\GroupProvisioningService;

class BrGroupsService {
    private const DEFAULT_GROUPS = [
        'member' => 'Betriebsrat',
        'chair' => 'Betriebsrat-Vorsitzende',
        'deputy' => 'Betriebsrat-Stellvertreter',
    ];

    public function __construct(
        private GroupProvisioningService $groups,
        private BrRoleGateway $roles,
        private BrtopSettingsService $legacySettings,
        private ?BrRoleGroupDetector $roleGroupDetector = null,
    ) {
    }

    /** @return array<string,string> */
    public function requiredGroups(): array {
        $snapshot = $this->roles->snapshot();
        if ($snapshot !== null) {
            return [
                'member' => (string)$snapshot->memberGroupId(),
                'chair' => (string)$snapshot->chairGroupId(),
                'deputy' => (string)$snapshot->deputyGroupId(),
            ];
        }

        // Fallback ohne Vertrags-Snapshot: vorhandene passende Gruppen erkennen
        // (statt Duplikate anzulegen), sonst Legacy-Mitgliedergruppe, sonst Defaults.
        $detected = $this->roleGroupDetector?->detect() ?? [];
        $legacy = $this->legacySettings->legacyMemberGroupName();

        return [
            'member' => $detected['member'] ?? ($legacy !== '' ? $legacy : self::DEFAULT_GROUPS['member']),
            'chair' => $detected['chair'] ?? self::DEFAULT_GROUPS['chair'],
            'deputy' => $detected['deputy'] ?? self::DEFAULT_GROUPS['deputy'],
        ];
    }

    /**
     * Schlägt beim ersten Appstart die Rollengruppen vor, ohne eine anzulegen:
     * vorhandene Gruppen als bestehende Kandidaten, fehlende als Neuanlage-Vorschlag.
     *
     * @return array{existing:list<string>,missing:list<string>}
     */
    public function proposedGroups(): array {
        $required = array_values(array_unique(array_filter(array_values($this->requiredGroups()), static fn(string $name): bool => $name !== '')));
        $existing = [];
        $missing = [];
        foreach ($required as $name) {
            if ($this->groups->groupExists($name)) {
                $existing[] = $name;
            } else {
                $missing[] = $name;
            }
        }

        return ['existing' => $existing, 'missing' => $missing];
    }

    /**
     * Legt nur explizit bestätigte Vorschläge an; nicht vorgeschlagene Namen sind unzulässig.
     *
     * @param list<string> $names
     * @return list<string>
     */
    public function createProposedGroups(array $names): array {
        $proposal = $this->proposedGroups();
        $allowed = array_merge($proposal['existing'], $proposal['missing']);
        $created = [];
        foreach ($names as $name) {
            $name = trim((string)$name);
            if (!in_array($name, $allowed, true)) {
                throw new \InvalidArgumentException(str_replace('{group}', $name, 'Gruppe {group} wurde nicht vorgeschlagen und wird nicht angelegt.'));
            }
            if ($this->groups->groupExists($name)) {
                continue;
            }
            $created[] = $name;
        }

        return $this->groups->ensureGroups($created);
    }

    public function memberGroupName(): string {
        return $this->requiredGroups()['member'];
    }

    public function chairGroupName(): string {
        return $this->requiredGroups()['chair'];
    }

    public function deputyGroupName(): string {
        return $this->requiredGroups()['deputy'];
    }
}
