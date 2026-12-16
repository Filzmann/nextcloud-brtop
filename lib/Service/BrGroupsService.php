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

    /** @return list<string> */
    public function ensureRequiredGroups(): array {
        return $this->groups->ensureGroups(array_values($this->requiredGroups()));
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
