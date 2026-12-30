<?php

declare(strict_types=1);

namespace OCA\BrTop\Service;

use OCA\BrSprechstundenbuch\PublicApi\V1\SprechstundenberichtService;
use OCP\App\IAppManager;
use OCP\Server;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Fail-closed Consumer des öffentlichen V1-Vertrags von brsprechstundenbuch
 * (SprechstundenberichtService). Fehlende/deaktivierte Provider-Apps oder
 * kompatibilitätsverletzende Stände liefern null — ein gültiger
 * Standalone-Zustand ohne Bericht.
 */
class SprechstundenberichtGateway
{
    private const PROVIDER_APP_ID = 'brsprechstundenbuch';

    public function __construct(
        private IAppManager $apps,
        private LoggerInterface $logger,
    )
    {
    }

    /**
     * @return array{since_date: string, sprechstunden: list<array{date: string, member_uid: string, eintraege: int, wichtige: int, faelle: int}>}|null
     */
    public function snapshotSince(string $requesterUid, string $sinceDate): ?array
    {
        try
        {
            if (!in_array(self::PROVIDER_APP_ID, $this->apps->getEnabledApps(), true))
            {
                return null;
            }
            if (!class_exists(SprechstundenberichtService::class))
            {
                return null;
            }
            $service = Server::get(SprechstundenberichtService::class);
            if (!$service instanceof SprechstundenberichtService)
            {
                return null;
            }
            return $service->snapshotSince($requesterUid, $sinceDate)->toArray();
        }
        catch (Throwable $error)
        {
            $this->logger->warning('Sprechstundenbericht nicht verfügbar', [
                'app' => 'brtop',
                'provider' => self::PROVIDER_APP_ID,
                'exceptionClass' => $error::class,
            ]);
            return null;
        }
    }

    /**
     * MoG-Liste (Monatsgespräch BR/GF) aus dem öffentlichen V1-Vertrag: alle im
     * Sprechstundenbuch mit MoG markierten Einträge und Einzelfälle.
     * @return array{eintraege: list<array<string, mixed>>, faelle: list<array<string, mixed>>}|null
     */
    public function monatsgespraechListe(string $requesterUid): ?array
    {
        try
        {
            if (!in_array(self::PROVIDER_APP_ID, $this->apps->getEnabledApps(), true))
            {
                return null;
            }
            if (!class_exists(SprechstundenberichtService::class))
            {
                return null;
            }
            if (!method_exists(SprechstundenberichtService::class, 'monatsgespraechListe'))
            {
                return null;
            }
            $service = Server::get(SprechstundenberichtService::class);
            if (!$service instanceof SprechstundenberichtService)
            {
                return null;
            }
            $liste = $service->monatsgespraechListe($requesterUid);
            if (!is_array($liste)
                || !isset($liste['eintraege']) || !is_array($liste['eintraege'])
                || !isset($liste['faelle']) || !is_array($liste['faelle']))
            {
                return null;
            }
            return [
                'eintraege' => array_values($liste['eintraege']),
                'faelle' => array_values($liste['faelle']),
            ];
        }
        catch (Throwable $error)
        {
            $this->logger->warning('MoG-Liste nicht verfügbar', [
                'app' => 'brtop',
                'provider' => self::PROVIDER_APP_ID,
                'exceptionClass' => $error::class,
            ]);
            return null;
        }
    }

    /**
     * Setzt oder entfernt die MoG-Markierung (Monatsgespräch BR/GF) über den
     * öffentlichen V1-Vertrag — für das Entmarkieren in der Sitzung (TOP
     * „Bericht aus den Sprechstunden"). Fail-closed: null bei fehlendem oder
     * inkompatiblem Provider sowie bei Verweigerung durch den Provider.
     *
     * @return array{typ: string, id: int, mog: bool}|null
     */
    public function setMogMarkierung(string $requesterUid, string $typ, int $id, bool $mog): ?array
    {
        try
        {
            if (!in_array(self::PROVIDER_APP_ID, $this->apps->getEnabledApps(), true))
            {
                return null;
            }
            if (!class_exists(SprechstundenberichtService::class))
            {
                return null;
            }
            if (!method_exists(SprechstundenberichtService::class, 'setMogMarkierung'))
            {
                return null;
            }
            $service = Server::get(SprechstundenberichtService::class);
            if (!$service instanceof SprechstundenberichtService)
            {
                return null;
            }
            $result = $service->setMogMarkierung($requesterUid, $typ, $id, $mog);
            if (!is_array($result)
                || !isset($result['typ'], $result['id'], $result['mog'])
                || !is_string($result['typ'])
                || !is_int($result['id'])
                || !is_bool($result['mog']))
            {
                return null;
            }
            return ['typ' => $result['typ'], 'id' => $result['id'], 'mog' => $result['mog']];
        }
        catch (Throwable $error)
        {
            $this->logger->warning('MoG-Markierung nicht änderbar', [
                'app' => 'brtop',
                'provider' => self::PROVIDER_APP_ID,
                'exceptionClass' => $error::class,
            ]);
            return null;
        }
    }
}
