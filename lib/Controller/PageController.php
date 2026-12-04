<?php

declare(strict_types=1);

namespace OCA\BrTop\Controller;

use OCA\BrTop\AppInfo\Application;
use OCA\BrTop\Service\BrAccessService;
use OCA\BrTop\Service\BrPermissionService;
use OCA\BrTop\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManager;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IRequest;
use OCP\IUserSession;

class PageController extends Controller {
    public function __construct(
        IRequest $request,
        private IUserSession $session,
        private BrAccessService $access,
        private TemporaryAdminAccessManager $temporaryAdminAccess,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    public function index(): TemplateResponse {
        $uid = $this->session->getUser()?->getUID() ?? '';
        $canManageAdminAccess = $this->temporaryAdminAccess->canManageGrants();
        // Das Temp-Admin-Warn-Overlay darf nur gerendert werden, wenn die Privacy-App
        // flz_data_protection mit bestätigter Datenschutzrolle verfügbar ist.
        $dpActive = false;
        try {
            $caps = \OCP\Server::get('\\OC\\CapabilitiesManager')->getCapabilities();
            $dp = $caps['flz_data_protection'] ?? null;
            $dpActive = is_array($dp) && ($dp['available'] ?? false) === true && ($dp['dpo_configured'] ?? false) === true;
        } catch (\Throwable $e) { $dpActive = false; }
        $showMissingAdminGrant = $dpActive && $this->temporaryAdminAccess->currentAdminNeedsGrant();
        $hasBrTopAccess = $this->access->canUse($uid);
        $canManageSettings = $this->access->can($uid, BrPermissionService::SETTINGS_MANAGE);
        $canAssignBrDpo = $this->access->can($uid, BrPermissionService::BR_DPO_ASSIGN);
        $canAccessSettings = $canManageSettings || $canAssignBrDpo;
        if (!$hasBrTopAccess && !$canManageAdminAccess && !$showMissingAdminGrant) {
            return new TemplateResponse('core', '403', [], 'guest', Http::STATUS_FORBIDDEN);
        }
        return new TemplateResponse(Application::APP_ID, 'index', [
            'canManageAdminAccess' => $canManageAdminAccess,
            'showMissingAdminGrant' => $showMissingAdminGrant,
            'showAdminAccessLink' => $canManageAdminAccess && $showMissingAdminGrant,
            'hasBrTopAccess' => $hasBrTopAccess,
            'canManageSettings' => $canManageSettings,
            'canAssignBrDpo' => $canAssignBrDpo,
            'canAccessSettings' => $canAccessSettings,
        ]);
    }
}
