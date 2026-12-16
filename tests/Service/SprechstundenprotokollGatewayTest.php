<?php

declare(strict_types=1);

namespace OCP\App
{
    interface IAppManager
    {
        public function isEnabledForUser(string $appId): bool;
        public function getEnabledApps(): array;
    }
}

namespace Psr\Log
{
    interface LoggerInterface
    {
        public function warning(string $message, array $context = []): void;
    }
}

namespace OCP
{
    final class Server
    {
        public static object $service;
        public static array $requests = [];

        public static function get(string $class): object
        {
            self::$requests[] = $class;
            return self::$service;
        }
    }
}

namespace OCA\BrSprechstundenbuch\PublicApi\V1
{
    // Nur den Dienst ersetzen. Der V1-Snapshot kommt aus dem Provider-Repository.
    final class SprechstundenprotokollService
    {
        public array $requests = [];

        public function templatesBetween(string $requesterUid, string $sinceDate, string $throughDate): SprechstundenprotokollSnapshot
        {
            $this->requests[] = [$requesterUid, $sinceDate, $throughDate];
            if ($requesterUid !== 'member')
            {
                throw new \RuntimeException('Vertraulicher Fehlertext');
            }
            return new SprechstundenprotokollSnapshot([
                [
                    'date' => $throughDate,
                    'member_uid' => $requesterUid,
                    'eintraege' => [['kurzinhalt' => 'Synthetische Notiz']],
                ],
            ]);
        }
    }
}

namespace
{
    use OCA\BrSprechstundenbuch\PublicApi\V1\SprechstundenprotokollService;
    use OCA\BrTop\Service\SprechstundenprotokollGateway;
    use OCP\App\IAppManager;
    use OCP\Server;
    use Psr\Log\LoggerInterface;
    use function OCA\BrTop\Tests\assertSameValue;

    $apps = new class implements IAppManager
    {
        public bool $enabledForUser = false;

        public function isEnabledForUser(string $appId): bool
        {
            return $this->enabledForUser && $appId === 'brsprechstundenbuch';
        }

        public function getEnabledApps(): array
        {
            return ['brsprechstundenbuch'];
        }
    };
    $logger = new class implements LoggerInterface
    {
        public array $warnings = [];

        public function warning(string $message, array $context = []): void
        {
            $this->warnings[] = [$message, $context];
        }
    };
    Server::$service = new SprechstundenprotokollService();
    $gateway = new SprechstundenprotokollGateway($apps, $logger);
    $arguments = ['member', '2026-12-01', '2026-12-08'];
    assertSameValue(null, $gateway->templatesBetween(...$arguments), 'Gruppe von der App ausgeschlossen.');
    assertSameValue([], Server::$requests, 'Bei Gruppensperre keinen Provider anfordern.');

    $apps->enabledForUser = true;
    $result = $gateway->templatesBetween(...$arguments);
    assertSameValue([SprechstundenprotokollService::class], Server::$requests, 'Nur den öffentlichen V1-Dienst abrufen.');
    assertSameValue([$arguments], Server::$service->requests, 'Akteur und Datumsgrenzen unverändert übergeben.');
    assertSameValue([
        'sprechstunden' => [[
            'date' => '2026-12-08',
            'member_uid' => 'member',
            'eintraege' => [['kurzinhalt' => 'Synthetische Notiz']],
        ]],
    ], $result, 'Der echte V1-Snapshot erreicht den Consumer.');

    assertSameValue(null, $gateway->templatesBetween('foreign', '2026-12-01', '2026-12-08'), 'Provider verweigert Fremdzugriff.');
    assertSameValue(1, count($logger->warnings), 'Verweigerten Zugriff diagnostizieren.');
    assertSameValue(false, str_contains(json_encode($logger->warnings), 'Vertraulicher'), 'Kein freier Fehlertext im Log.');
    Server::$service = new stdClass();
    assertSameValue(null, $gateway->templatesBetween(...$arguments), 'Inkompatible Provider liefern keine Daten.');
    echo "SprechstundenprotokollGatewayTest: OK\n";
}
