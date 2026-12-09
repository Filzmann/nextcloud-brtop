<?php

declare(strict_types=1);

namespace OCA\BrTop\Service;

use OCA\BrTop\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManagerPolicy;

/**
 * App-lokale Entscheidung, wer Admin-Freigaben verwalten darf:
 * BR-Vorsitz oder explizit zugewiesene BR-Datenschutzberechtigung.
 */
class BrAdminAccessManagerPolicy implements TemporaryAdminAccessManagerPolicy {
    public function __construct(private BrRoleService $roles, private BrDpoAssignmentService $assignments) {}

    public function canManageGrants(string $uid): bool {
        return $this->roles->isChair($uid) || $this->assignments->isAssigned($uid);
    }
}
