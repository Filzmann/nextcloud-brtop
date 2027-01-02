<?php

declare(strict_types=1);

namespace OCA\BrTop\AppInfo;

use OCA\BrTop\Listener\SuiteViewListener;
use OCA\OrgSuite\PublicApi\V1\RegisterSuiteViewProvidersEvent;
use OCA\BrTop\Listener\DemoContentStateChangedListener;
use OCA\BrTop\Listener\StandaloneNavigationListener;
use OCA\BrTop\Middleware\BrAccessMiddleware;
use OCA\BrTop\Privacy\BrTopPrivacyProviderListener;
use OCA\BrTop\Privacy\BrTopProcessingMetadataProviderListener;
use OCA\BrTop\Permission\BrtopPermissionChangeHandlerListener;
use OCA\BrTop\Permission\BrTopPermissionProviderListener;
use OCA\BrTop\Permission\BrTopPermissionSourceInterface;
use OCA\BrTop\Permission\NextcloudBrTopPermissionSource;
use OCA\BrTop\Repository\DocumentTemplateRepository;
use OCA\BrTop\Repository\DocumentTemplateRepositoryInterface;
use OCA\BrTop\Service\BrAdminAccessManagerPolicy;
use OCA\BrTop\Service\DocumentTemplateProvider;
use OCA\BrTop\Service\DocumentTemplateService;
use OCA\BrTop\Vendor\Filzmann\Shared\AdminAccess\DbTemporaryAdminAccessRepository;
use OCA\BrTop\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessChecker;
use OCA\BrTop\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManager;
use OCA\BrTop\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManagerPolicy;
use OCA\BrTop\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessRepositoryInterface;
use OCA\BrTop\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessService;
use OCA\BrTop\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterPersonalDataProvidersEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent;
use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionChangeHandlersEvent;
use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\IDBConnection;
use OCP\Lock\ILockingProvider;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

class Application extends App implements IBootstrap {
    public const APP_ID = 'brtop';

    public function __construct(array $urlParams = []) {
        require_once dirname(__DIR__, 2) . '/vendor/flz-shared/php/vendor/autoload.php';
        parent::__construct(self::APP_ID, $urlParams);
    }

    public function register(IRegistrationContext $context): void {
        $context->registerEventListener(RegisterSuiteViewProvidersEvent::class, SuiteViewListener::class);
        $context->registerCapability(\OCA\BrTop\Capability\ProductFamilyCapability::class);
        $context->registerMiddleware(BrAccessMiddleware::class);
        $context->registerEventListener(LoadAdditionalEntriesEvent::class, StandaloneNavigationListener::class);
        $context->registerEventListener(RegisterPersonalDataProvidersEvent::class, BrTopPrivacyProviderListener::class);
        $context->registerEventListener(RegisterProcessingMetadataProvidersEvent::class, BrTopProcessingMetadataProviderListener::class);
        $context->registerEventListener(RegisterPermissionProvidersEvent::class, BrTopPermissionProviderListener::class);
        $context->registerEventListener(RegisterPermissionChangeHandlersEvent::class, BrtopPermissionChangeHandlerListener::class);
        // Gemeinsamer Demo-Content-Vertrag V1 (DC-01): zentraler Aktiv-/Deaktivierungs-Status wird app-eigen abgebildet.
        $context->registerEventListener(DemoContentStateChangedEvent::class, DemoContentStateChangedListener::class);
        $context->registerServiceAlias(BrTopPermissionSourceInterface::class, NextcloudBrTopPermissionSource::class);
        // App-lokaler Admin-Vollzugriff (ADR 0004) kommt aus dem Kategorie-A-Bundle;
        // Tabelle bleibt app-lokal konfiguriert, die Manager-Policy ist die app-eigene
        // BR-Rollen-Policy (Vorsitz bzw. zugewiesene BR-Datenschutzberechtigung).
        $context->registerService(DbTemporaryAdminAccessRepository::class, static fn($c): DbTemporaryAdminAccessRepository => new DbTemporaryAdminAccessRepository($c->get(IDBConnection::class), 'brt_admin_access', $c->get(ILockingProvider::class)));
        $context->registerServiceAlias(TemporaryAdminAccessRepositoryInterface::class, DbTemporaryAdminAccessRepository::class);
        $context->registerServiceAlias(TemporaryAdminAccessManagerPolicy::class, BrAdminAccessManagerPolicy::class);
        $context->registerServiceAlias(TemporaryAdminAccessChecker::class, TemporaryAdminAccessService::class);
        $context->registerServiceAlias(TemporaryAdminAccessManager::class, TemporaryAdminAccessService::class);
        $context->registerServiceAlias(DocumentTemplateRepositoryInterface::class, DocumentTemplateRepository::class);
        $context->registerServiceAlias(DocumentTemplateProvider::class, DocumentTemplateService::class);
    }

    public function boot(IBootContext $context): void {
    }
}
