<?php

declare(strict_types=1);

namespace OCA\BrTop\Service;

use OCA\BrSprechstundenbuch\PublicApi\V1\SprechstundenprotokollService;
use OCP\App\IAppManager;
use OCP\Server;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Fail-closed Consumer des öffentlichen V1-Vertrags von brsprechstundenbuch
 * (SprechstundenprotokollService). Fehlende/deaktivierte Provider-Apps oder
 * kompatibilitätsverletzende Stände liefern null — ein gültiger
 * Standalone-Zustand ohne Protokollvorlage.
 */
class SprechstundenprotokollGateway
{
    private const PROVIDER_APP_ID = 'brsprechstundenbuch';

    public function __construct(
        private IAppManager $apps,
        private LoggerInterface $logger,
    )
    {
    }

    /**
     * @return array{sprechstunden: list<array{date: string, member_uid: string, eintraege: list<array{kurzinhalt: string}>}>}|null
     */
    public function templatesBetween(string $requesterUid, string $sinceDate, string $throughDate): ?array
    {
        try
        {
            if (!$this->apps->isEnabledForUser(self::PROVIDER_APP_ID))
            {
                return null;
            }
            if (!class_exists(SprechstundenprotokollService::class))
            {
                return null;
            }
            $service = Server::get(SprechstundenprotokollService::class);
            if (!$service instanceof SprechstundenprotokollService)
            {
                return null;
            }
            return $service->templatesBetween($requesterUid, $sinceDate, $throughDate)->toArray();
        }
        catch (Throwable $error)
        {
            $this->logger->warning('Sprechstundenprotokoll nicht verfügbar', [
                'app' => 'brtop',
                'provider' => self::PROVIDER_APP_ID,
                'exceptionClass' => $error::class,
            ]);
            return null;
        }
    }
}
