<?php

declare(strict_types=1);

namespace OCA\BrTop\Service;

use OCP\IL10N;
use OCP\IUser;

/** Nur kontobezogene Sichtbarkeit, ohne das Laden einzelner Fachdaten. */
final class SuiteViewProvider
{
    public function __construct(
        private BrAccessService $access,
        private IL10N $l10n,
    )
    {
    }

    /** @return array{visible:bool,sections:list<array{label:string,controls:list<string>}>,complete:bool} */
    public function view(IUser $target, bool $includeControls): array
    {
        $uid = $target->getUID();
        $sections = [];
        $visible = $this->access->canUse($uid);
        if ($visible && $includeControls)
        {
            $actions = [];
            if ($this->access->can($uid, BrPermissionService::LEGISLATURE_MANAGE))
            {
                $actions[] = $this->l10n->t('Legislatur verwalten');
            }
            if ($this->access->can($uid, BrPermissionService::SESSION_MANAGE))
            {
                $actions[] = $this->l10n->t('Neue Sitzung');
            }
            $sections[] = ['label' => $this->l10n->t('Sitzungen'), 'controls' => $actions];
            $assign = $this->access->can($uid, BrPermissionService::BR_DPO_ASSIGN);
            if ($this->access->can($uid, BrPermissionService::SETTINGS_MANAGE) || $assign)
            {
                $sections[] = [
                    'label' => $this->l10n->t('Einstellungen'),
                    'controls' => $assign ? [$this->l10n->t('BR-Datenschutzberechtigung')] : [],
                ];
            }
            if ($this->access->can($uid, BrPermissionService::ADMIN_ACCESS_MANAGE))
            {
                $sections[] = ['label' => $this->l10n->t('Admin-Vollzugriff verwalten'), 'controls' => []];
            }
        }

        return [
            'visible' => $visible,
            'sections' => $sections,
            'complete' => !$visible || !$includeControls,
        ];
    }
}
