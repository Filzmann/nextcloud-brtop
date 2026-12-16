<?php

declare(strict_types=1);

namespace OCA\BrTop\Service;

use OCA\BrTop\Repository\MeetingRepository;
use OCA\BrTop\Store\ProtocolBlockStore;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\IL10N;
use OCP\IUserManager;

/** Die erste Übernahme wird Teil des Protokolls. Spätere Änderungen bleiben lokal. */
class ProtocolPreparationService
{
    public function __construct(
        private AgendaService $agendaService,
        private MeetingRepository $meetingRepository,
        private ProtocolBlockStore $blocks,
        private SprechstundenprotokollGateway $gateway,
        private BrAccessService $access,
        private ITimeFactory $clock,
        private IUserManager $users,
        private DocumentDateFormatter $dates,
        private ?IL10N $l10n = null,
    )
    {
    }

    private function t(string $text, array $parameters = []): string
    {
        $translated = $this->l10n?->t($text) ?? $text;
        $replacements = [];
        foreach ($parameters as $key => $value)
        {
            $replacements['{' . $key . '}'] = (string)$value;
        }
        return strtr($translated, $replacements);
    }

    /** @return int Anzahl neu übernommener Sprechstunden. */
    public function prepare(int $meetingId, string $uid): int
    {
        $this->access->assertPermission($uid, BrPermissionService::SESSION_MANAGE);
        return $this->meetingRepository->transactional(function () use ($meetingId, $uid): int
        {
            // Der Editor und der direkte Export können gleichzeitig geöffnet werden.
            $meeting = $this->meetingRepository->lockForProtocol($meetingId);
            if ($meeting === null)
            {
                throw new \OutOfBoundsException('Sitzung nicht gefunden.');
            }
            $through = (string)$meeting['meeting_date'];
            if ($meeting['meeting_type'] !== 'regular_br'
                || $meeting['invitation_status'] !== 'created'
                || !in_array($meeting['status'], MeetingRepository::PROTOCOL_STATUSES, true)
                || !$this->isDate($through)
                || $through > $this->clock->now()->format('Y-m-d'))
            {
                return 0;
            }

            $top = $this->reportTop($meetingId);
            if ($top === null)
            {
                return 0;
            }
            $topId = (int)$top['id'];
            $existing = $this->blocks->groupedForMeeting($meetingId)[$topId] ?? [];
            foreach ($existing as $block)
            {
                if ($block->blockType === 'consultation_heading')
                {
                    return 0;
                }
            }

            $since = $this->meetingRepository->previousInvitedRegularDate($through);
            if ($since === null || !$this->isDate($since) || $since >= $through)
            {
                return 0;
            }
            $snapshot = $this->gateway->templatesBetween($uid, $since, $through);
            if ($snapshot === null || ($snapshot['sprechstunden'] ?? null) === [])
            {
                return 0;
            }

            $sessions = $snapshot['sprechstunden'] ?? null;
            if (!is_array($sessions) || !array_is_list($sessions))
            {
                throw new \UnexpectedValueException('Ungültige Sprechstundenvorlage.');
            }
            // Sobald Blöcke vorliegen, ersetzt ihre Darstellung das einfache Vorlagenfeld.
            if ($existing === [] && trim((string)($top['protocol_content'] ?? '')) !== '')
            {
                $this->blocks->addBlock($meetingId, $topId, 'text', $top['protocol_content']);
            }
            foreach ($sessions as $session)
            {
                $this->appendSession($meetingId, $topId, $session, $since, $through);
            }
            return count($sessions);
        });
    }

    private function reportTop(int $meetingId): ?array
    {
        foreach ($this->agendaService->itemsForMeeting($meetingId) as $top)
        {
            if ((int)($top['level'] ?? 0) === 1
                && in_array($top['type'], ['consultation_report', 'sprechstunden'], true))
            {
                return $top;
            }
        }
        return null;
    }

    private function appendSession(int $meetingId, int $topId, mixed $session, string $since, string $through): void
    {
        $date = $session['date'] ?? null;
        $uid = $session['member_uid'] ?? null;
        $entries = $session['eintraege'] ?? null;
        if (!is_string($date) || !$this->isDate($date) || $date <= $since || $date > $through
            || !is_string($uid) || trim($uid) === ''
            || !is_array($entries) || !array_is_list($entries))
        {
            throw new \UnexpectedValueException('Ungültige Sprechstundenvorlage.');
        }

        $name = trim((string)$this->users->get($uid)?->getDisplayName());
        $heading = $this->t('{datum} · {mitglied}', [
            'datum' => $this->dates->germanDate($date),
            'mitglied' => $name !== '' ? $name : $uid,
        ]);
        $this->blocks->addBlock($meetingId, $topId, 'consultation_heading', $heading);

        if ($entries === [])
        {
            $this->blocks->addBlock($meetingId, $topId, 'text', $this->t('Keine wichtigen Ereignisse'));
        }
        foreach ($entries as $entry)
        {
            $text = $entry['kurzinhalt'] ?? null;
            if (!is_string($text))
            {
                throw new \UnexpectedValueException('Ungültige Sprechstundenvorlage.');
            }
            $this->blocks->addBlock(
                $meetingId,
                $topId,
                'text',
                trim($text) !== '' ? $text : $this->t('Wichtiges Ereignis ohne Kurzinhalt')
            );
        }
    }

    private function isDate(string $date): bool
    {
        $parsed = str_contains($date, "\0") ? false : \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
