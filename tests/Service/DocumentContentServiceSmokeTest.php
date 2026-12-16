<?php

declare(strict_types=1);


use OCA\BrTop\Model\AgendaItem;
use OCA\BrTop\Model\Meeting;
use OCA\BrTop\Model\ProtocolBlock;
use OCA\BrTop\Service\AgendaAttachmentService;
use OCA\BrTop\Service\AgendaService;
use OCA\BrTop\Service\BrtopSettingsService;
use OCA\BrTop\Service\DocumentContentService;
use OCA\BrTop\Service\DocumentDateFormatter;
use OCA\BrTop\Service\DocumentTemplateProvider;
use OCA\BrTop\Service\InvitationContentService;
use function OCA\BrTop\Tests\assertContainsString;

$agendaService = (new ReflectionClass(AgendaService::class))->newInstanceWithoutConstructor();
$attachmentService = new AgendaAttachmentService();
$dateFormatter = new DocumentDateFormatter();
$invitationContentService = new InvitationContentService($agendaService, $attachmentService, $dateFormatter);
$templates = new class implements DocumentTemplateProvider {
    public function active(string $templateKey): array { return []; }
    public function renderActive(string $templateKey, array $values): array {
        $content = match ($templateKey) {
            'invitation_email' => implode("\n\n", [
                $values['SALUTATION'], $values['INVITATION_INTRO'], $values['MEETING_DETAILS'],
                $values['RECIPIENT_SUMMARY'], "Tagesordnung:\n\n" . $values['AGENDA'],
                $values['CLOSING'] . "\n" . $values['SENDER'],
            ]) . "\n",
            'invitation_markdown' => "# {$values['SUBJECT']}\n\n```text\n{$values['EMAIL_BODY']}\n```\n",
            'protocol_markdown' => $values['PROTOCOL_BODY'],
            'resolution_markdown' => $values['RESOLUTION_BODY'],
            default => throw new InvalidArgumentException('Unexpected template key'),
        };
        return ['templateKey' => $templateKey, 'version' => 0, 'format' => 'text', 'status' => 'built_in', 'content' => $content];
    }
};
$settings = new class extends BrtopSettingsService {
    public function __construct() {}
    public function documentOrganization(): array {
        return [
            'councilName' => 'Betriebsrat', 'councilAddress' => 'Adresse', 'issuePlace' => 'Berlin',
            'committeeCodes' => [], 'invitationSalutation' => 'Liebe Kolleg*innen,',
            'invitationIntroduction' => 'hiermit lade ich euch zur Sitzung ein.',
            'invitationClosing' => 'Viele Grüße', 'invitationSender' => '{{ABSENDER}}',
        ];
    }
};
$contentService = new DocumentContentService($agendaService, $invitationContentService, $dateFormatter, $templates, $settings);

$meeting = new Meeting([
    'id' => 3,
    'title' => 'Ordentliche BR-Sitzung',
    'meeting_date' => '2026-07-07',
    'meeting_time' => '10:00',
    'location' => 'BR-Büro',
]);

$top = new AgendaItem([
    'id' => 7,
    'meeting_id' => 3,
    'position' => 1,
    'type' => 'personnel_99',
    'subject' => 'Einstellung Test',
    'person_name' => 'Test Person',
    'legal_basis' => '§ 99 BetrVG',
    'requires_resolution' => 1,
    'resolution_count' => 2,
    'resolution_text' => "Der Betriebsrat stimmt der Einstellung zu.\nDer Betriebsrat verweigert die Zustimmung.",
    'agenda_number' => '2.1.1',
    'protocol_blocks' => [
        new ProtocolBlock(['content' => 'Der Betriebsrat berät den Vorgang.']),
    ],
]);

$email = $contentService->invitationEmail($meeting, [$top], [
    [
        'snapshot_position' => 1,
        'user_uid' => 'simon',
        'display_name' => 'Simon',
        'email' => 'simon@example.invalid',
        'member_role' => 'regular',
        'invitation_type' => 'absent',
        'list_name' => 'Liste Zukunft',
        'list_seats' => 10,
        'list_rank' => 1,
        'gender' => 'male',
        'minority_gender' => 'female',
        'minority_minimum_seats' => 1,
    ],
    [
        'snapshot_position' => 2,
        'user_uid' => 'nora',
        'display_name' => 'Nora',
        'email' => 'nora@example.invalid',
        'member_role' => 'replacement',
        'invitation_type' => 'replacement',
        'list_name' => 'Liste Zukunft',
        'list_seats' => 10,
        'list_rank' => 11,
        'gender' => 'female',
        'minority_gender' => 'female',
        'minority_minimum_seats' => 1,
        'replacement_for_name' => 'Clara Neumann',
    ],
]);
$protocol = $contentService->protocolTemplate($meeting, [$top]);
$resolution = $contentService->resolutionDocument($meeting, $top, 2);

assertContainsString('Sitzung: Ordentliche BR-Sitzung', $email, 'Invitation email should accept Meeting models.');
assertContainsString('Geladene BR-Mitglieder: 0', $email, 'Invitation email should not count confirmed absent regular members as invited.');
assertContainsString('Geladene Nachrücker*innen: 1', $email, 'Invitation email should count replacements separately.');
assertContainsString('2.1.1. Einstellung Test', $email, 'Invitation email should accept AgendaItem models.');
assertContainsString('2 Beschlüsse vorgesehen', $email, 'Invitation email should show multiple resolutions.');
assertContainsString('## 2.1.1. Einstellung Test', $protocol, 'Protocol template should accept AgendaItem models.');
assertContainsString('Der Betriebsrat berät den Vorgang.', $protocol, 'Protocol template should use protocol blocks from AgendaItem models.');
assertContainsString('1. Der Betriebsrat stimmt der Einstellung zu.', $protocol, 'Protocol template should list the first custom resolution question.');
assertContainsString('2. Der Betriebsrat verweigert die Zustimmung.', $protocol, 'Protocol template should list the second custom resolution question.');
assertContainsString('**Beschluss:** 2 von 2', $resolution, 'Resolution document should accept Meeting and AgendaItem models.');
assertContainsString('Der Betriebsrat verweigert die Zustimmung.', $resolution, 'Resolution document should use the requested resolution question.');

$report = [
    'type' => 'consultation_report',
    'agenda_number' => '4',
    'subject' => 'Bericht aus den Sprechstunden',
    'agenda_item_kind' => 'report',
    'protocol_blocks' => [
        ['block_type' => 'consultation_heading', 'content' => '04.12.2026 – Mitglied A'],
        ['block_type' => 'text', 'content' => "Beispiel ![Bild](https://example.invalid/x)
# Fremdtitel <img>"],
        ['block_type' => 'consultation_heading', 'content' => '05.12.2026 – Mitglied B'],
        ['block_type' => 'text', 'content' => 'Keine wichtigen Ereignisse'],
    ],
];
$markdown = $contentService->protocolTemplate($meeting, [$report]);
assertContainsString('### 04.12.2026 – Mitglied A', $markdown, 'Protokoll braucht eine echte Unterüberschrift.');
assertContainsString('### 05.12.2026 – Mitglied B', $markdown, 'Jede Sprechstunde erhält eine Unterüberschrift.');
assertContainsString('Keine wichtigen Ereignisse', $markdown, 'Leere Sprechstunde muss sichtbar sein.');
assertContainsString('Beispiel', $markdown, 'Wichtiger Kurztext muss erhalten bleiben.');
$invitation = $contentService->invitationEmail($meeting, [$report]);
foreach (['![Bild]', '# Fremdtitel', '<img>'] as $activeMarkup)
{
    if (str_contains($markdown, $activeMarkup) && !str_contains($markdown, '\\' . $activeMarkup))
    {
        throw new RuntimeException('Protokollvorlagen dürfen keine fremden Markdown-Elemente aktivieren.');
    }
}
foreach (['Mitglied A', 'Beispiel', 'Keine wichtigen Ereignisse'] as $privateText)
{
    if (str_contains($invitation, $privateText))
    {
        throw new RuntimeException('Die Einladung darf keine Angaben aus dem Protokoll enthalten.');
    }
}

$report['protocol_blocks'][0]['content'] = "04.12.2026 · [Name](https://example.invalid)\n# Fake";
$escapedHeading = $contentService->protocolTemplate($meeting, [$report]);
assertContainsString('### 04.12.2026 · \[Name]', $escapedHeading, 'Mitgliedsnamen dürfen keine externen Links erzeugen.');
if (str_contains($escapedHeading, "\n# Fake"))
{
    throw new RuntimeException('Der Anzeigename darf keine weiteren Überschriften erzeugen.');
}

$missingQuestionsTop = new AgendaItem([
    'id' => 8,
    'meeting_id' => 3,
    'position' => 2,
    'type' => 'personnel_102',
    'subject' => 'Anhörung Test',
    'person_name' => 'Test Person',
    'legal_basis' => '§ 102 BetrVG',
    'requires_resolution' => 1,
    'resolution_count' => 3,
    'resolution_text' => 'Der Betriebsrat widerspricht der Kündigung.',
    'agenda_number' => '2.1.2',
]);
$missingQuestionsProtocol = $contentService->protocolTemplate($meeting, [$missingQuestionsTop]);
$missingQuestionsResolution = $contentService->resolutionDocument($meeting, $missingQuestionsTop, 3);

assertContainsString('1. Der Betriebsrat widerspricht der Kündigung.', $missingQuestionsProtocol, 'Protocol template should use provided resolution questions first.');
assertContainsString('2. Beschlussfrage 2 ergänzen.', $missingQuestionsProtocol, 'Protocol template should add placeholders for missing questions.');
assertContainsString('3. Beschlussfrage 3 ergänzen.', $missingQuestionsProtocol, 'Protocol template should add all missing placeholders.');
assertContainsString('**Beschluss:** 3 von 3', $missingQuestionsResolution, 'Resolution document should label the selected resolution index.');
assertContainsString('Beschlussfrage 3 ergänzen.', $missingQuestionsResolution, 'Resolution document should use placeholder questions when needed.');

echo 'DocumentContentService smoke tests passed' . PHP_EOL;
