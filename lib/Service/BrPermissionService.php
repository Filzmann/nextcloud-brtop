<?php

declare(strict_types=1);

namespace OCA\BrTop\Service;

use OCA\BrTop\Exception\AccessDeniedException;
use OCA\BrTop\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessChecker;

class BrPermissionService {
    public const SESSION_READ = 'brtop.session.read';
    public const SESSION_MANAGE = 'brtop.session.manage';
    public const DOCUMENT_GENERATE = 'brtop.document.generate';
    public const SETTINGS_MANAGE = 'brtop.settings.manage';
    public const LEGISLATURE_MANAGE = 'brtop.legislature.manage';
    public const ABSENCE_CONFIRM = 'brtop.absence.confirm';
    public const ADMIN_ACCESS_MANAGE = 'brtop.admin_access.manage';
    public const BR_DPO_ASSIGN = 'brtop.br_dpo.assign';

    public const DEFAULT_MEMBER_PERMISSIONS = [
        self::SESSION_READ,
        self::SESSION_MANAGE,
        self::DOCUMENT_GENERATE,
        self::SETTINGS_MANAGE,
        self::LEGISLATURE_MANAGE,
        self::ABSENCE_CONFIRM,
    ];

    // Kanonische Operationen (Vertrag PublicApi V1): read, write, execute, delete.
    public const OPERATION_READ = 'read';
    public const OPERATION_WRITE = 'write';
    public const OPERATION_EXECUTE = 'execute';
    public const OPERATION_DELETE = 'delete';

    // Kanonische Scopes (Vertrag PublicApi V1): own, group, foreign.
    public const SCOPE_OWN = 'own';
    public const SCOPE_GROUP = 'group';
    public const SCOPE_FOREIGN = 'foreign';

    /** @var array<string,string> fachliche Berechtigung => kanonische Operation */
    private const OPERATION_MAP = [
        self::SESSION_READ => self::OPERATION_READ,
        self::SESSION_MANAGE => self::OPERATION_WRITE,
        self::DOCUMENT_GENERATE => self::OPERATION_EXECUTE,
        self::SETTINGS_MANAGE => self::OPERATION_WRITE,
        self::LEGISLATURE_MANAGE => self::OPERATION_WRITE,
        self::ABSENCE_CONFIRM => self::OPERATION_EXECUTE,
        self::ADMIN_ACCESS_MANAGE => self::OPERATION_WRITE,
        self::BR_DPO_ASSIGN => self::OPERATION_EXECUTE,
    ];

    /** @var array<string,string> fachliche Berechtigung => kanonischer Scope */
    private const SCOPE_MAP = [
        self::SESSION_READ => self::SCOPE_GROUP,
        self::SESSION_MANAGE => self::SCOPE_GROUP,
        self::DOCUMENT_GENERATE => self::SCOPE_GROUP,
        self::SETTINGS_MANAGE => self::SCOPE_GROUP,
        self::LEGISLATURE_MANAGE => self::SCOPE_GROUP,
        self::ABSENCE_CONFIRM => self::SCOPE_GROUP,
        self::ADMIN_ACCESS_MANAGE => self::SCOPE_OWN,
        self::BR_DPO_ASSIGN => self::SCOPE_OWN,
    ];

    /** Kanonische Operation (read/write/execute/delete) einer Berechtigung; null bei unbekannter Berechtigung. */
    public function operationOf(string $permission): ?string {
        return self::OPERATION_MAP[$permission] ?? null;
    }

    /** Kanonischer Scope (own/group/foreign) einer Berechtigung; null bei unbekannter Berechtigung. */
    public function scopeOf(string $permission): ?string {
        return self::SCOPE_MAP[$permission] ?? null;
    }

    public function __construct(
        private BrRoleService $roles,
        private BrDpoAssignmentService $dpoAssignments,
        private TemporaryAdminAccessChecker $temporaryAdminAccess,
    ) {}

    public function has(string $uid, string $permission): bool {
        $uid = trim($uid);
        if ($uid === '') {
            return false;
        }
        if ($permission === self::ADMIN_ACCESS_MANAGE) {
            return $this->roles->isChair($uid) || $this->dpoAssignments->isAssigned($uid);
        }
        if ($permission === self::BR_DPO_ASSIGN) {
            return $this->roles->isChair($uid);
        }
        if (!in_array($permission, self::DEFAULT_MEMBER_PERMISSIONS, true)) {
            return false;
        }
        return $this->roles->isMember($uid) || $this->temporaryAdminAccess->hasActiveGrant($uid);
    }

    public function assert(string $uid, string $permission): void {
        if (!$this->has($uid, $permission)) {
            throw new AccessDeniedException('Für diese BRTop-Funktion fehlt die erforderliche Berechtigung.');
        }
    }
}
