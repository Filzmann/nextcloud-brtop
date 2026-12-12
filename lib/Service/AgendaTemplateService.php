<?php

declare(strict_types=1);

namespace OCA\BrTop\Service;
use OCP\IL10N;

class AgendaTemplateService {
    private const ALLOWED_KINDS = ['section', 'report', 'discussion', 'resolution'];
    private AgendaAttachmentService $attachmentService;

    public function __construct(private BrtopSettingsService $settings,
        ?AgendaAttachmentService $attachmentService = null,
        private ?IL10N $l10n = null) {
        $this->attachmentService = $attachmentService ?? new AgendaAttachmentService();
    }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    public function regularBrMeetingItems(): array {
        $json = $this->settings->regularAgendaTemplateJson();
        if ($json !== '') {
            return $this->decodeTemplateJson($json);
        }

        return $this->defaultRegularBrMeetingItems();
    }

    public function jsonForSettings(): string {
        return $this->encodeTemplateJson($this->regularBrMeetingItems());
    }

    public function normalizeJsonForStorage(string $json): string {
        $json = trim($json);
        if ($json === '') {
            return '';
        }

        return $this->encodeTemplateJson($this->decodeTemplateJson($json));
    }

    public function normalizeKind(string $kind, string $type, bool $requiresResolution): string {
        $kind = trim($kind);
        if ($requiresResolution) {
            return 'resolution';
        }

        if (in_array($kind, self::ALLOWED_KINDS, true)) {
            return $kind;
        }

        return $this->defaultKindForType($type);
    }

    private function defaultRegularBrMeetingItems(): array {
        $item = static fn(array $overrides): array => $overrides + [
            'key' => '',
            'type' => 'other',
            'subject' => '',
            'personName' => '',
            'legalBasis' => '',
            'requiresResolution' => false,
            'resolutionText' => '',
            'level' => 1,
            'parent' => '',
            'agendaItemKind' => 'discussion',
            'protocolContent' => '',
        ];

        return [
            $item([
                'key' => 'protocols',
                'type' => 'protocol',
                'subject' => 'Protokolle',
                'agendaItemKind' => 'section',
            ]),
            $item([
                'type' => 'protocol',
                'subject' => $this->t('Änderungswünsche und Korrekturen'),
                'level' => 2,
                'parent' => 'protocols',
                'agendaItemKind' => 'discussion',
            ]),
            $item([
                'type' => 'protocol',
                'subject' => $this->t('Protokoll der letzten Sitzung'),
                'requiresResolution' => true,
                'resolutionText' => $this->t('Wer stimmt dem Protokoll der letzten Sitzung zu?'),
                'level' => 2,
                'parent' => 'protocols',
                'agendaItemKind' => 'resolution',
            ]),
            $item([
                'key' => 'organisation',
                'type' => 'organisation',
                'subject' => 'Arbeitsorganisatorisches',
                'agendaItemKind' => 'discussion',
            ]),
            $item([
                'type' => 'organisation',
                'subject' => $this->t('Nächste Sitzung'),
                'level' => 2,
                'parent' => 'organisation',
            ]),
            $item([
                'type' => 'organisation',
                'subject' => $this->t('TOPs nächste Sitzung'),
                'level' => 2,
                'parent' => 'organisation',
            ]),
            $item([
                'type' => 'organisation',
                'subject' => $this->t('Klärung von Terminen'),
                'level' => 2,
                'parent' => 'organisation',
            ]),
            $item([
                'type' => 'organisation',
                'subject' => $this->t('Mini-Themen'),
                'level' => 2,
                'parent' => 'organisation',
            ]),
            $item([
                'key' => 'personnel',
                'type' => 'personnel',
                'subject' => $this->t('Personelle Einzelmaßnahmen'),
                'agendaItemKind' => 'section',
            ]),
            $item([
                'key' => 'personnel_99',
                'type' => 'personnel_99',
                'subject' => $this->t('Personelle Einzelmaßnahmen nach § 99 BetrVG'),
                'legalBasis' => $this->t('§ 99 BetrVG'),
                'level' => 2,
                'parent' => 'personnel',
                'agendaItemKind' => 'section',
            ]),
            $item([
                'key' => 'personnel_100',
                'type' => 'personnel_100',
                'subject' => $this->t('Vorläufige personelle Maßnahmen nach § 100 BetrVG'),
                'legalBasis' => $this->t('§ 100 BetrVG'),
                'level' => 2,
                'parent' => 'personnel',
                'agendaItemKind' => 'section',
            ]),
            $item([
                'key' => 'personnel_102',
                'type' => 'personnel_102',
                'subject' => $this->t('Anhörungen zu Kündigungen nach § 102 BetrVG'),
                'legalBasis' => $this->t('§ 102 BetrVG'),
                'level' => 2,
                'parent' => 'personnel',
                'agendaItemKind' => 'section',
            ]),
            $item([
                'type' => 'consultation_report',
                'subject' => $this->t('Bericht aus den Sprechstunden'),
                'agendaItemKind' => 'report',
            ]),
        ];
    }

    private function decodeTemplateJson(string $json): array {
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            throw new \InvalidArgumentException('Die Standard-TOP-Vorlage muss ein JSON-Array sein.');
        }

        return $this->normalizeItems($decoded);
    }

    private function normalizeItems(array $items): array {
        $normalized = [];
        $knownKeys = [];

        foreach ($items as $index => $item) {
            if (!is_array($item)) {
                throw new \InvalidArgumentException('TOP-Vorlage Eintrag ' . ($index + 1) . ' ist kein Objekt.');
            }

            $subject = trim((string)($item['subject'] ?? ''));
            if ($subject === '') {
                throw new \InvalidArgumentException('TOP-Vorlage Eintrag ' . ($index + 1) . ' hat keine Überschrift.');
            }

            $type = trim((string)($item['type'] ?? 'other'));
            if ($type === '') {
                $type = 'other';
            }

            $requiresResolution = (bool)($item['requiresResolution'] ?? false);
            $kind = $this->normalizeKind((string)($item['agendaItemKind'] ?? ''), $type, $requiresResolution);
            $requiresResolution = $kind === 'resolution';

            $level = (int)($item['level'] ?? 1);
            if ($level < 1 || $level > 3) {
                throw new \InvalidArgumentException('TOP-Vorlage Eintrag ' . ($index + 1) . ' muss Ebene 1, 2 oder 3 haben.');
            }

            $parent = trim((string)($item['parent'] ?? ''));
            if ($parent !== '' && $level === 1) {
                throw new \InvalidArgumentException('TOP-Vorlage Eintrag ' . ($index + 1) . ' hat einen Parent, aber Ebene 1.');
            }
            if ($parent !== '' && !isset($knownKeys[$parent])) {
                throw new \InvalidArgumentException('TOP-Vorlage Eintrag ' . ($index + 1) . ' verweist auf einen unbekannten Parent.');
            }

            $key = trim((string)($item['key'] ?? ''));
            if ($key !== '' && isset($knownKeys[$key])) {
                throw new \InvalidArgumentException('TOP-Vorlage Eintrag ' . ($index + 1) . ' verwendet einen doppelten Key.');
            }

            $normalized[] = [
                'key' => $key,
                'type' => substr($type, 0, 64),
                'subject' => substr($subject, 0, 255),
                'personName' => substr(trim((string)($item['personName'] ?? '')), 0, 255),
                'legalBasis' => substr(trim((string)($item['legalBasis'] ?? '')), 0, 255),
                'requiresResolution' => $requiresResolution,
                'resolutionText' => trim((string)($item['resolutionText'] ?? '')),
                'level' => $level,
                'parent' => $parent,
                'agendaItemKind' => $kind,
                'protocolContent' => trim((string)($item['protocolContent'] ?? '')),
                'invitationNote' => $this->attachmentService->normalizeInvitationNote((string)($item['invitationNote'] ?? '')),
                'attachmentPaths' => $this->attachmentService->normalizeAttachmentPaths((string)($item['attachmentPaths'] ?? '')),
                'resolutionCount' => $requiresResolution ? max(1, (int)($item['resolutionCount'] ?? 1)) : 0,
            ];

            if ($key !== '') {
                $knownKeys[$key] = true;
            }
        }

        return $normalized;
    }

    private function encodeTemplateJson(array $items): string {
        $json = json_encode($this->normalizeItems($items), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new \InvalidArgumentException('Die Standard-TOP-Vorlage konnte nicht als JSON gespeichert werden.');
        }

        return $json;
    }

    private function defaultKindForType(string $type): string {
        return match ($type) {
            'consultation_report' => 'report',
            default => 'discussion',
        };
    }
}
