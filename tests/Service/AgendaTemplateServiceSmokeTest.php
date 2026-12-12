<?php

declare(strict_types=1);


use OCA\BrTop\Service\AgendaTemplateService;
use OCA\BrTop\Service\BrtopSettingsService;
use function OCA\BrTop\Tests\assertContainsString;
use function OCA\BrTop\Tests\assertSameValue;
use function OCA\BrTop\Tests\assertThrows;

$emptySettings = new class extends BrtopSettingsService {
    public function __construct() {
    }

    public function regularAgendaTemplateJson(): string {
        return '';
    }
};

$service = new AgendaTemplateService($emptySettings);
$defaultItems = $service->regularBrMeetingItems();

$rootItems = array_values(array_filter($defaultItems, static fn(array $item): bool => $item['level'] === 1));
assertSameValue(
    ['protocol', 'organisation', 'personnel', 'consultation_report'],
    array_column($rootItems, 'type'),
    'Die Ladung muss Organisation vor den personellen Einzelmaßnahmen führen.'
);
assertSameValue(
    ['Protokolle', 'Arbeitsorganisatorisches', 'Personelle Einzelmaßnahmen', 'Bericht aus den Sprechstunden'],
    array_column($rootItems, 'subject'),
    'Die vier festen TOPs müssen der Sitzungsreihenfolge entsprechen.'
);
assertSameValue('report', $rootItems[3]['agendaItemKind'], 'Der Sprechstundenbericht bleibt ein Bericht.');
$children = static fn(string $parent): array => array_values(array_filter(
    $defaultItems,
    static fn(array $item): bool => $item['parent'] === $parent
));
assertSameValue(
    ['Nächste Sitzung', 'TOPs nächste Sitzung', 'Klärung von Terminen', 'Mini-Themen'],
    array_column($children('organisation'), 'subject'),
    'Die organisatorischen Aufgaben und Themen brauchen getrennte Unterpunkte.'
);
assertSameValue(
    ['personnel_99', 'personnel_100', 'personnel_102'],
    array_column($children('personnel'), 'type'),
    'Die drei Personalverfahren bleiben getrennt.'
);
assertSameValue('Änderungswünsche und Korrekturen', $children('protocols')[0]['subject'], 'Korrekturen vor der Abstimmung');
assertSameValue(true, $children('protocols')[1]['requiresResolution'], 'Abstimmung zum letzten Protokoll erhalten.');

$customJson = json_encode([
    [
        'key' => 'root',
        'type' => 'organisation',
        'subject' => 'Root TOP',
        'level' => 1,
        'agendaItemKind' => 'section',
    ],
    [
        'type' => 'personnel_99',
        'subject' => 'Einstellung',
        'parent' => 'root',
        'level' => 2,
        'requiresResolution' => true,
        'resolutionCount' => 3,
        'resolutionText' => 'Beschlussfrage',
        'invitationNote' => " Bitte lesen \n\n vorab ",
        'attachmentPaths' => " /BR/Fall.pdf \n/BR/Fall.pdf ",
    ],
], JSON_THROW_ON_ERROR);

$customSettings = new class($customJson) extends BrtopSettingsService {
    public function __construct(private string $json) {
    }

    public function regularAgendaTemplateJson(): string {
        return $this->json;
    }
};

$customService = new AgendaTemplateService($customSettings);
$customItems = $customService->regularBrMeetingItems();

assertSameValue('root', $customItems[1]['parent'], 'Custom template parents should be preserved.');
assertSameValue('resolution', $customItems[1]['agendaItemKind'], 'Resolution templates should force resolution kind.');
assertSameValue(true, $customItems[1]['requiresResolution'], 'Resolution templates should require resolutions.');
assertSameValue(3, $customItems[1]['resolutionCount'], 'Resolution count should survive template normalization.');
assertSameValue("Bitte lesen\nvorab", $customItems[1]['invitationNote'], 'Invitation notes should survive template normalization.');
assertSameValue('/BR/Fall.pdf', $customItems[1]['attachmentPaths'], 'Attachment paths should be normalized and deduplicated.');

$normalizedJson = $customService->normalizeJsonForStorage($customJson);
assertContainsString('"resolutionCount": 3', $normalizedJson, 'Stored template JSON should keep resolution count.');
assertContainsString('"invitationNote": "Bitte lesen\nvorab"', $normalizedJson, 'Stored template JSON should keep invitation notes.');
assertContainsString('"attachmentPaths": "/BR/Fall.pdf"', $normalizedJson, 'Stored template JSON should keep attachment paths.');

assertThrows(
    static fn() => $service->normalizeJsonForStorage('[{"subject":"Kind","parent":"missing","level":2}]'),
    \InvalidArgumentException::class,
    'Templates with unknown parents should be rejected.'
);

echo 'AgendaTemplateService smoke tests passed' . PHP_EOL;
