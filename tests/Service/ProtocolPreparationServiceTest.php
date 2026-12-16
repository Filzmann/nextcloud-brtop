<?php

declare(strict_types=1);

namespace OCP
{
    interface IL10N
    {
        public function t(string $text, array $parameters = []): string;
    }

    interface IUserManager
    {
        public function get(string $uid): ?object;
    }
}

namespace OCP\AppFramework\Utility
{
    interface ITimeFactory
    {
        public function now(): \DateTimeImmutable;
    }
}

namespace
{
    use OCA\BrTop\Exception\AccessDeniedException;
    use OCA\BrTop\Service\BrAccessService;
    use OCA\BrTop\Service\BrPermissionService;
    use OCA\BrTop\Service\DocumentDateFormatter;
    use function OCA\BrTop\Tests\assertThrows;
    use OCA\BrTop\Model\ProtocolBlock;
    use OCA\BrTop\Repository\MeetingRepository;
    use OCA\BrTop\Service\AgendaService;
    use OCA\BrTop\Service\ProtocolPreparationService;
    use OCA\BrTop\Service\SprechstundenprotokollGateway;
    use OCA\BrTop\Store\ProtocolBlockStore;
    use function OCA\BrTop\Tests\assertSameValue;

    $agenda = new class extends AgendaService
    {
        public array $items = [
            ['id' => 1, 'type' => 'protocol'],
            ['id' => 9, 'type' => 'consultation_report', 'level' => 1, 'agenda_number' => '4'],
            ['id' => 12, 'type' => 'other'],
        ];

        public function __construct() {}

        public function itemsForMeeting(int $meetingId): array
        {
            return $this->items;
        }
    };

    $blocks = new class extends ProtocolBlockStore
    {
        public array $saved = [];
        public ?int $failAt = null;

        public function __construct() {}

        public function groupedForMeeting(int $meetingId): array
        {
            return $this->saved;
        }

        public function addBlock(int $meetingId, int $topId, string $blockType, string $content): ProtocolBlock
        {
            if ($this->failAt === count($this->saved[$topId] ?? []))
            {
                throw new RuntimeException('Synthetischer Schreibfehler');
            }
            $block = new ProtocolBlock(compact('meetingId', 'topId', 'blockType', 'content'));
            $this->saved[$topId][] = $block;
            return $block;
        }

        public function deleteForTop(int $meetingId, int $topId): void
        {
            unset($this->saved[$topId]);
        }
    };
    $meetings = new class extends MeetingRepository
    {
        public array $current = [
            'id' => 42,
            'meeting_type' => 'regular_br',
            'meeting_date' => '2026-12-08',
            'status' => 'draft',
            'invitation_status' => 'created',
        ];

        public ?string $previous = '2026-12-01';
        public bool $inTransaction = false;
        public int $locks = 0;

        public function __construct() {}

        public ProtocolBlockStore $blocks;

        public function transactional(callable $callback)
        {
            $before = $this->blocks->saved;
            $this->inTransaction = true;
            try
            {
                return $callback();
            }
            catch (Throwable $e)
            {
                $this->blocks->saved = $before;
                throw $e;
            }
            finally
            {
                $this->inTransaction = false;
            }
        }

        public function lockForProtocol(int $meetingId): ?array
        {
            assertSameValue(true, $this->inTransaction, 'Sitzung nur innerhalb der Transaktion sperren.');
            $this->locks++;
            return $meetingId === 42 ? $this->current : null;
        }

        public function previousInvitedRegularDate(string $before): ?string
        {
            assertSameValue('2026-12-08', $before, 'Stichtag aus gespeicherter Sitzung.');
            return $this->previous;
        }
    };
    $meetings->blocks = $blocks;
    $gateway = new class extends SprechstundenprotokollGateway
    {
        public ?array $response = null;
        public array $calls = [];

        public function __construct() {}

        public function templatesBetween(string $requesterUid, string $sinceDate, string $throughDate): ?array
        {
            $this->calls[] = [$requesterUid, $sinceDate, $throughDate];
            return $this->response;
        }
    };
    $clock = new class implements OCP\AppFramework\Utility\ITimeFactory
    {
        public function now(): DateTimeImmutable
        {
            return new DateTimeImmutable('2026-12-08T10:00:00+01:00');
        }
    };
    $users = new class implements OCP\IUserManager
    {
        public function get(string $uid): ?object
        {
            return $uid !== 'member' ? null : new class
            {
                public function getDisplayName(): string
                {
                    return 'Mitglied A';
                }
            };
        }
    };
    $access = new class extends BrAccessService
    {
        public function __construct() {}

        public function assertPermission(string $uid, string $permission): void
        {
            if ($uid !== 'member' || $permission !== BrPermissionService::SESSION_MANAGE)
            {
                throw new AccessDeniedException();
            }
        }
    };
    $translations = new class implements OCP\IL10N
    {
        public bool $reverse = false;

        public function t(string $text, array $parameters = []): string
        {
            if ($this->reverse && $text === '{datum} · {mitglied}')
            {
                $text = '{mitglied} ({datum})';
            }
            return vsprintf($text, $parameters);
        }
    };
    $service = new ProtocolPreparationService(
        $agenda,
        $meetings,
        $blocks,
        $gateway,
        $access,
        $clock,
        $users,
        new DocumentDateFormatter(),
        $translations,
    );
    assertThrows(static fn() => $service->prepare(42, 'foreign'), AccessDeniedException::class, 'Fehlendes Sitzungsrecht.');
    assertSameValue(0, $meetings->locks, 'Unberechtigte dürfen die Sitzung nicht sperren.');
    assertThrows(static fn() => $service->prepare(404, 'member'), OutOfBoundsException::class, 'Unbekannte Sitzung.');
    $meeting = $meetings->current;
    foreach ([
        ['meeting_type' => 'committee'],
        ['meeting_date' => '2026-12-09'],
        ['invitation_status' => 'planned'],
        ['status' => 'cancelled'],
    ] as $change)
    {
        $meetings->current = $change + $meeting;
        assertSameValue(0, $service->prepare(42, 'member'), 'Kein Abruf außerhalb der geladenen BR-Sitzung.');
    }
    $meetings->current = $meeting;
    $items = $agenda->items;
    $agenda->items = [];
    assertSameValue(0, $service->prepare(42, 'member'), 'Keinen TOP nachträglich erfinden.');
    $agenda->items = $items;
    $meetings->previous = null;
    assertSameValue(0, $service->prepare(42, 'member'), 'Kein unbegrenzter Import bei Ersttermin.');
    $meetings->previous = '2026-12-01';
    assertSameValue([], $gateway->calls, 'Keine sensiblen Daten ohne zulässigen Anlass abrufen.');
    assertSameValue([], $blocks->saved, 'Kein einziger Block ohne gültige Sitzung.');
    $blocks->addBlock(42, 9, 'text', 'Manuell bearbeitet');
    assertSameValue(0, $service->prepare(42, 'member'), 'Ohne Provider nichts importieren.');
    assertSameValue('Manuell bearbeitet', $blocks->saved[9][0]->content, 'Bearbeitungen erhalten.');

    $gateway->response = ['sprechstunden' => [
        ['date' => '2026-12-03', 'member_uid' => 'member', 'eintraege' => [['kurzinhalt' => 'Erste Notiz']]],
        ['date' => '2026-12-03', 'member_uid' => 'member', 'eintraege' => []],
        ['date' => '2026-12-08', 'member_uid' => 'unknown', 'eintraege' => [['kurzinhalt' => '']]],
    ]];
    assertSameValue(3, $service->prepare(42, 'member'), 'Alle drei Sprechstunden berücksichtigen.');
    assertSameValue(
        [
            'Manuell bearbeitet',
            '03.12.2026 · Mitglied A',
            'Erste Notiz',
            '03.12.2026 · Mitglied A',
            'Keine wichtigen Ereignisse',
            '08.12.2026 · unknown',
            'Wichtiges Ereignis ohne Kurzinhalt',
        ],
        array_column($blocks->saved[9], 'content'),
        'Vorlagen erhalten je Sprechstunde einen eigenen Abschnitt.'
    );
    $blocks->saved[9][2]->content = 'Bearbeitung vor Ort';
    assertSameValue(0, $service->prepare(42, 'member'), 'Erneutes Öffnen darf nichts duplizieren.');
    assertSameValue('Bearbeitung vor Ort', $blocks->saved[9][2]->content, 'Bearbeitungen haben Vorrang.');

    assertSameValue([
        ['member', '2026-12-01', '2026-12-08'],
        ['member', '2026-12-01', '2026-12-08'],
    ], $gateway->calls, 'Zeitraum begrenzen, vorhandenen Bericht nicht neu abrufen.');
    assertSameValue(
        ['text', 'consultation_heading', 'text', 'consultation_heading', 'text', 'consultation_heading', 'text'],
        array_column($blocks->saved[9], 'blockType'),
        'Nur die Sprechstunden-Überschriften sind unveränderlich.'
    );
    assertSameValue([9], array_keys($blocks->saved), 'Nur den vorhandenen Berichts-TOP verwenden.');

    $blocks->saved = [];
    $valid = $gateway->response;
    foreach ([
        ['date' => '2026-12-01'],
        ['date' => '2026-12-09'],
        ['date' => '2026-12-05', 'member_uid' => ''],
        ['eintraege' => [['kurzinhalt' => 7]]],
    ] as $invalid)
    {
        $gateway->response['sprechstunden'][1] = $invalid + $valid['sprechstunden'][1];
        assertThrows(static fn() => $service->prepare(42, 'member'), UnexpectedValueException::class, 'Ungültige Vorlage.');
        assertSameValue([], $blocks->saved, 'Keine teilweise Übernahme manipulierter Daten.');
    }
    $gateway->response = $valid;
    $blocks->failAt = 1;
    assertThrows(static fn() => $service->prepare(42, 'member'), RuntimeException::class, 'Fehler beim Einfügen.');
    assertSameValue([], $blocks->saved, 'Fehlgeschlagener Schreibvorgang muss zurückgerollt werden.');
    $blocks->failAt = null;
    $translations->reverse = true;
    $agenda->items[1]['protocol_content'] = 'Vorhandene Vorlage';
    assertSameValue(3, $service->prepare(42, 'member'), 'Wiederholung nach Fehler.');
    assertSameValue('Vorhandene Vorlage', $blocks->saved[9][0]->content, 'Bisherigen Vorlagentext erhalten.');

    assertSameValue('Mitglied A (03.12.2026)', $blocks->saved[9][1]->content, 'Token erst nach Nextcloud-Übersetzung ersetzen.');

    echo "ProtocolPreparationServiceTest: OK\n";
}
