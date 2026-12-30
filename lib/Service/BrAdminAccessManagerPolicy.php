<?php

declare(strict_types=1);

namespace OCA\BrTop\Service;

use OCA\BrTop\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessHistoryViewerPolicy;
use OCA\BrTop\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManagerPolicy;

/**
 * App-lokale Entscheidung, wer Admin-Freigaben verwalten darf:
 * BR-Vorsitz oder explizit zugewiesene BR-Datenschutzberechtigung.
 * Die Freigabe-Historie darf dieselbe Personenkreis einsehen; eine
 * feinere Trennung von Lese- und Verwaltungsrecht ist hier nicht
 * separat konfigurierbar.
 */
class BrAdminAccessManagerPolicy implements TemporaryAdminAccessManagerPolicy, TemporaryAdminAccessHistoryViewerPolicy {
    public function __construct(private BrRoleService $roles, private BrDpoAssignmentService $assignments) {}

    public function canManageGrants(string $uid): bool {
        return $this->roles->isChair($uid) || $this->assignments->isAssigned($uid);
    }

    public function canViewGrantHistory(string $uid): bool {
        return $this->canManageGrants($uid);
    }
}
