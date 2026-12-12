<?php

declare(strict_types=1);

namespace OCA\BrTop\Service;

use OCA\BrTop\Repository\MeetingRepository;
use OCP\IL10N;

/**
 * Bereitet die Protokollvorlage einer Sitzung vor: Befüllt den TOP „Bericht
 * aus den Sprechstunden“ mit den wichtigen Kurztexten aus dem öffentlichen
 * V1-Vertrag von brsprechstundenbuch (SprechstundenprotokollService,
 * fail-closed ohne Provider). Vorhandene Blöcke des TOPs werden ersetzt, damit
 * eine erneute Vorbereitung nicht dupliziert.
 */
class ProtocolPreparationService
{
    public function __construct(
        private AgendaService $agendaService,
        private MeetingRepository $meetingRepository,
        private ProtocolBlockService $protocolBlockService,
        private SprechstundenprotokollGateway $gateway,
        private ?IL10N $l10n = null,
    )
    {
    }

    private function t(string $text, array $parameters = []): string
    {
        if ($this->l10n !== null)
        {
            return $this->l10n->t($text, $parameters);
        }
        $replacements = [];
        foreach ($parameters as $key => $value)
        {
            $replacements['{' . $key . '}'] = (string)$value;
        }
        return strtr($text, $replacements);
    }

    /**
     * @return int Anzahl der übernommenen wichtigen Einträge (0 ohne Bericht)
     */
    public function prepare(int $meetingId, string $uid): int
    {
        $meeting = $this->meetingRepository->findById($meetingId);
        if ($meeting === null)
        {
            throw new \OutOfBoundsException('Sitzung nicht gefunden.');
        }
        $meetingDate = (string)$meeting['meeting_date'];
        $topId = $this->consultationReportTopId($meetingId);
        $since = $this->previousMeetingDate($meetingDate);

        $this->protocolBlockService->deleteForTop($meetingId, $topId);

        $templates = $this->gateway->templatesBetween($uid, $since, $meetingDate);
        if ($templates === null || ($templates['sprechstunden'] ?? []) === [])
        {
            return 0;
        }

        $imported = 0;
        foreach ($templates['sprechstunden'] as $sprechstunde)
        {
            $this->protocolBlockService->addBlock(
                $meetingId,
                $topId,
                'consultation_heading',
                $this->t('{datum} · {mitglied}', [
                    'datum' => (string)$sprechstunde['date'],
                    'mitglied' => (string)$sprechstunde['member_uid'],
                ])
            );
            foreach ($sprechstunde['eintraege'] ?? [] as $entry)
            {
                $this->protocolBlockService->addBlock(
                    $meetingId,
                    $topId,
                    'text',
                    (string)($entry['kurzinhalt'] ?? '')
                );
                $imported++;
            }
        }

        return $imported;
    }

    private function consultationReportTopId(int $meetingId): int
    {
        foreach ($this->agendaService->itemsForMeeting($meetingId) as $item)
        {
            $data = $item->toRepositoryData();
            if ((string)($data['type'] ?? '') === 'consultation_report')
            {
                return (int)$data['id'];
            }
        }

        return (int)$this->agendaService->addItem(
            $meetingId,
            'consultation_report',
            $this->t('Bericht aus den Sprechstunden'),
            '',
            '',
            '',
            false,
            'report',
            0,
            '',
        );
    }

    /** Datum der letzten Sitzung vor dem gegebenen Datum (Stichtag für den Bericht). */
    private function previousMeetingDate(string $beforeDate): string
    {
        $latest = '1970-01-01';
        foreach ($this->meetingRepository->findRecent(50) as $meeting)
        {
            $date = (string)($meeting['meeting_date'] ?? '');
            if ($date !== '' && $date < $beforeDate && $date > $latest)
            {
                $latest = $date;
            }
        }
        return $latest;
    }
}
