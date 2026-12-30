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
    // Nur den Dienst ersetzen. Die echte MoG-Liste kommt aus dem Provider-Repository.
    final class SprechstundenberichtService
    {
        public array $requests = [];
        public bool $hasMog = true;

        public array $mogWrites = [];
        public bool $mogWriteGarbage = false;

        public function monatsgespraechListe(string $requesterUid): array
        {
            $this->requests[] = [$requesterUid];
            if (!$this->hasMog)
            {
                throw new \BadMethodCallException('Methode fehlt am Provider.');
            }
            if ($requesterUid !== 'member')
            {
                throw new \RuntimeException('Vertraulicher Fehlertext');
            }
            return [
                'eintraege' => [['id' => 9, 'date' => '2026-12-05', 'member_uid' => 'member', 'bereich' => 'tel', 'kurzinhalt' => 'Synthetisches MoG-Thema', 'wichtig' => false]],
                'faelle' => [['id' => 3, 'sprechstunden_id' => 7, 'date' => '2026-12-05', 'status' => 'offen', 'thema' => 'Synthetischer MoG-Fall', 'kontakt_name' => 'Max']],
            ];
        }

        public function setMogMarkierung(string $requesterUid, string $typ, int $id, bool $mog): array
        {
            $this->mogWrites[] = [$requesterUid, $typ, $id, $mog];
            if (!$this->hasMog)
            {
                throw new \BadMethodCallException('Methode fehlt am Provider.');
            }
            if ($requesterUid !== 'member')
            {
                throw new \RuntimeException('Vertraulicher Fehlertext');
            }
            if ($this->mogWriteGarbage)
            {
                return ['unexpected' => true];
            }
            return ['typ' => $typ, 'id' => $id, 'mog' => $mog];
        }
    }
}

namespace
{
    use OCA\BrSprechstundenbuch\PublicApi\V1\SprechstundenberichtService;
    use OCA\BrTop\Service\SprechstundenberichtGateway;
    use OCP\App\IAppManager;
    use OCP\Server;
    use Psr\Log\LoggerInterface;
    use function OCA\BrTop\Tests\assertSameValue;

    $apps = new class implements IAppManager
    {
        public bool $enabled = true;

        public function isEnabledForUser(string $appId): bool
        {
            return $this->enabled && $appId === 'brsprechstundenbuch';
        }

        public function getEnabledApps(): array
        {
            return $this->enabled ? ['brsprechstundenbuch'] : [];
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
    Server::$service = new SprechstundenberichtService();
    $gateway = new SprechstundenberichtGateway($apps, $logger);

    // Positiv: die MoG-Liste des V1-Vertrags erreicht den Consumer unverändert
    $result = $gateway->monatsgespraechListe('member');
    assertSameValue([SprechstundenberichtService::class], Server::$requests, 'Nur den öffentlichen V1-Dienst abrufen.');
    assertSameValue([['member']], Server::$service->requests, 'Akteur unverändert übergeben.');
    assertSameValue([
        'eintraege' => [['id' => 9, 'date' => '2026-12-05', 'member_uid' => 'member', 'bereich' => 'tel', 'kurzinhalt' => 'Synthetisches MoG-Thema', 'wichtig' => false]],
        'faelle' => [['id' => 3, 'sprechstunden_id' => 7, 'date' => '2026-12-05', 'status' => 'offen', 'thema' => 'Synthetischer MoG-Fall', 'kontakt_name' => 'Max']],
    ], $result, 'Die MoG-Liste muss den V1-Vertrag unverändert liefern.');

    // Negativ: Provider-App deaktiviert -> fail-closed null
    $apps->enabled = false;
    Server::$requests = [];
    assertSameValue(null, $gateway->monatsgespraechListe('member'), 'Deaktivierter Provider liefert null.');
    assertSameValue([], Server::$requests, 'Bei deaktiviertem Provider keinen Aufruf tätigen.');
    $apps->enabled = true;

    // Negativ: Provider verweigert Fremdzugriff -> null, Warnung ohne vertraulichen Text
    assertSameValue(null, $gateway->monatsgespraechListe('foreign'), 'Provider-Verweigerung muss fail-closed null liefern.');
    assertSameValue(1, count($logger->warnings), 'Verweigerten Zugriff diagnostizieren.');
    assertSameValue(false, str_contains(json_encode($logger->warnings), 'Vertraulicher'), 'Kein freier Fehlertext im Log.');

    // Negativ: inkompatibler Provider (falsche Klasse) -> null
    Server::$service = new \stdClass();
    assertSameValue(null, $gateway->monatsgespraechListe('member'), 'Inkompatible Provider liefern keine Daten.');

    // Positiv: MoG-Markierung über den V1-Vertrag ändern (Entmarkieren in der Sitzung)
    Server::$service = new SprechstundenberichtService();
    $write = $gateway->setMogMarkierung('member', 'eintrag', 9, false);
    assertSameValue(['typ' => 'eintrag', 'id' => 9, 'mog' => false], $write, 'Schreibantwort muss {typ,id,mog} liefern.');
    assertSameValue([['member', 'eintrag', 9, false]], Server::$service->mogWrites, 'Akteur, Typ, ID und Flag unverändert übergeben.');

    // Positiv: Fall entmarkieren
    $writeFall = $gateway->setMogMarkierung('member', 'fall', 3, false);
    assertSameValue(['typ' => 'fall', 'id' => 3, 'mog' => false], $writeFall, 'Fall-Entmarkierung muss gemeldet werden.');

    // Negativ: Provider-App deaktiviert -> fail-closed null, kein Aufruf
    $apps->enabled = false;
    Server::$service = new SprechstundenberichtService();
    Server::$requests = [];
    assertSameValue(null, $gateway->setMogMarkierung('member', 'eintrag', 9, true), 'Deaktivierter Provider darf nicht schreiben.');
    assertSameValue([], Server::$requests, 'Bei deaktiviertem Provider keinen Aufruf tätigen.');
    assertSameValue([], Server::$service->mogWrites, 'Deaktivierter Provider erhält keine Schreibaufrufe.');
    $apps->enabled = true;

    // Negativ: Provider-Verweigerung -> null, Warnung ohne vertraulichen Text
    Server::$service = new SprechstundenberichtService();
    $logger->warnings = [];
    assertSameValue(null, $gateway->setMogMarkierung('foreign', 'eintrag', 9, false), 'Provider-Verweigerung muss fail-closed null liefern.');
    assertSameValue(1, count($logger->warnings), 'Verweigerten Schreibzugriff diagnostizieren.');
    assertSameValue(false, str_contains(json_encode($logger->warnings), 'Vertraulicher'), 'Kein freier Fehlertext im Log.');

    // Negativ: Vertragsverletzung (falsche Antwortform) -> null
    Server::$service = new SprechstundenberichtService();
    Server::$service->mogWriteGarbage = true;
    assertSameValue(null, $gateway->setMogMarkierung('member', 'fall', 3, false), 'Falsche Antwortform muss fail-closed null liefern.');

    // Negativ: Methode am Provider fehlt -> null
    Server::$service = new SprechstundenberichtService();
    Server::$service->hasMog = false;
    assertSameValue(null, $gateway->setMogMarkierung('member', 'eintrag', 9, false), 'Fehlende Provider-Methode muss fail-closed null liefern.');

    echo "SprechstundenberichtGatewayMogTest: OK\n";
}
