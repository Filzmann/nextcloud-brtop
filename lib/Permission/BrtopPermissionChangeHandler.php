<?php

declare(strict_types=1);

namespace OCA\BrTop\Permission;

use DomainException;
use OCA\BrTop\Service\BrDpoAssignmentService;
use OCA\FlzPermissionMatrix\PublicApi\V1\DetailedPermissionChangeHandler;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionChangeHandlerDescriptor;

/**
 * Schreib-Durchreichung für die Berechtigungsmatrix (right-change).
 *
 * Native Ablage: AppConfig `br_dpo_group` (die Zuweisungsgruppe der
 * BR-Datenschutzberechtigung). Nur die Zeile `brtop.br_dpo` ist schreibbar;
 * alle übrigen BRTop-Zeilen folgen dem kanonischen BR-Rollenvertrag der Matrix
 * bzw. Admin-/Vorsitz-Bedingungen und bleiben read-only.
 */
final class BrtopPermissionChangeHandler implements DetailedPermissionChangeHandler
{
    private const DPO_PERMISSION = 'brtop.br_dpo';

    public function __construct(
        private BrDpoAssignmentService $dpo,
    ) {
    }

    public function descriptor(): PermissionChangeHandlerDescriptor
    {
        return new PermissionChangeHandlerDescriptor('brtop', 'BR TOP- und Sitzungsverwaltung', '1.0', ['right-change']);
    }

    public function supports(string $objectType, string $object, string $appId): bool
    {
        return $appId === 'brtop';
    }

    public function supportsDetailed(string $objectType, string $object, string $permission, string $appId): bool
    {
        return $appId === 'brtop' && $permission === self::DPO_PERMISSION;
    }

    public function grant(string $object, string $appId, string $group): array
    {
        throw new DomainException('Ohne Permission-Key ist die Zeile nicht eindeutig; Detailed-Methode verwenden.');
    }

    public function revoke(string $object, string $appId, string $group): array
    {
        throw new DomainException('Ohne Permission-Key ist die Zeile nicht eindeutig; Detailed-Methode verwenden.');
    }

    public function grantDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        return $this->dpo->setDpoGroup($group, true);
    }

    public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        return $this->dpo->setDpoGroup($group, false);
    }
}
