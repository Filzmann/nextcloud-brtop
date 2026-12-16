<?php

declare(strict_types=1);

use OCA\BrTop\Service\AgendaTreeService;
use OCA\BrTop\Service\OdtTemplateRenderer;
use function OCA\BrTop\Tests\assertSameValue;
use function OCA\BrTop\Tests\assertContainsString;

$method = new ReflectionMethod(OdtTemplateRenderer::class, 'renderProtocol');
if ($method->getNumberOfParameters() < 4) {
    throw new RuntimeException('ODT rendering must receive the selected template bytes and organization settings.');
}
$validatorSource = (string)file_get_contents(dirname(__DIR__, 2) . '/lib/Service/OdtTemplateValidator.php');
foreach (['MAX_ARCHIVE_ENTRIES', 'MAX_UNCOMPRESSED_BYTES', 'OFFICE_NAMESPACE', 'SCRIPT_NAMESPACE', 'XLINK_NAMESPACE', 'DOMDocument', 'ALLOWED_PLACEHOLDERS', 'Nicht erlaubter ODT-Platzhalter'] as $securityContract) {
    assertContainsString($securityContract, $validatorSource, 'ODT validation must reject active content and decompression abuse.');
}

$meeting = ['meeting_date' => '2026-10-27'];
$tops = (new AgendaTreeService())->numberedItems([
    ['id' => 1, 'type' => 'protocol', 'subject' => 'Protokolle', 'agenda_item_kind' => 'section'],
    ['id' => 2, 'type' => 'organisation', 'subject' => 'Arbeitsorganisatorisches'],
    ['id' => 3, 'type' => 'organisation', 'subject' => 'Nächste Sitzung', 'parent_id' => 2, 'level' => 2],
    ['id' => 4, 'type' => 'personnel', 'subject' => 'Personelle Einzelmaßnahmen', 'agenda_item_kind' => 'section'],
    ['id' => 5, 'type' => 'personnel_99', 'subject' => '§ 99', 'parent_id' => 4, 'level' => 2, 'agenda_item_kind' => 'section'],
    [
        'id' => 6,
        'type' => 'personnel_99',
        'subject' => 'Einstellung',
        'parent_id' => 5,
        'level' => 3,
        'requires_resolution' => 1,
        'person_name' => 'Person A',
    ],
    ['id' => 7, 'type' => 'personnel_100', 'subject' => '§ 100', 'parent_id' => 4, 'level' => 2, 'agenda_item_kind' => 'section'],
    ['id' => 8, 'type' => 'personnel_102', 'subject' => '§ 102', 'parent_id' => 4, 'level' => 2, 'agenda_item_kind' => 'section'],
    [
        'id' => 9,
        'type' => 'consultation_report',
        'subject' => 'Bericht aus den Sprechstunden',
        'protocol_content' => 'Alte Vorlage',
        'protocol_blocks' => [
            ['block_type' => 'consultation_heading', 'content' => '21.10.2026 · Mitglied <A>'],
            ['block_type' => 'text', 'content' => "Beitrag $1 & <text:tab/>\r\nNeue Zeile"],
            ['block_type' => 'text', 'content' => 'Ergänzung'],
            ['block_type' => 'consultation_heading', 'content' => '21.10.2026 · Mitglied B'],
            ['block_type' => 'text', 'content' => 'Keine wichtigen Ereignisse'],
        ],
    ],
    [
        'id' => 10,
        'type' => 'other',
        'subject' => 'Zusatz & Termine',
        'protocol_content' => 'Freier Text',
        'requires_resolution' => 1,
        'resolution_text' => 'Termin bestätigen?',
    ],
]);

$renderer = new OdtTemplateRenderer();
$templatePath = dirname(__DIR__, 2) . '/templates/odt/protokoll-template.odt';
if (class_exists(ZipArchive::class))
{
    $rendered = $renderer->renderProtocol(
        $meeting,
        $tops,
        (string)file_get_contents($templatePath),
        [
            'councilName' => 'Betriebsrat Beispiel & Partner',
            'councilAddress' => 'Beispielweg 1 <Hof>',
            'issuePlace' => 'Beispielstadt',
        ]
    );

    $path = tempnam(sys_get_temp_dir(), 'brtop-odt-test-');
    if ($path === false || file_put_contents($path, $rendered) === false)
    {
        throw new RuntimeException('Rendered ODT could not be inspected.');
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true)
    {
        throw new RuntimeException('Rendered ODT is not a valid ZIP archive.');
    }
    $styles = (string)$zip->getFromName('styles.xml');
    $content = (string)$zip->getFromName('content.xml');
    $zip->close();
    unlink($path);

    assertContainsString('Betriebsrat Beispiel &amp; Partner', $styles, 'Configured council names should be XML-escaped in ODT styles.');
    assertContainsString('Beispielweg 1 &lt;Hof&gt;', $styles, 'Configured addresses should be XML-escaped in ODT styles.');
}
else
{
    // Ohne ext-zip prüfen wir die echte XML-Erzeugung und das Einsetzen in die mitgelieferte Vorlage.
    $template = new PharData($templatePath);
    $officeText = (new ReflectionMethod($renderer, 'buildProtocolOfficeText'))->invoke($renderer, $meeting, $tops);
    $content = (new ReflectionMethod($renderer, 'replaceOfficeText'))->invoke($renderer, $template['content.xml']->getContent(), $officeText);
    echo 'ODT: XML only, ZIP runtime unavailable' . PHP_EOL;
}

assertContainsString('Anwesenheit und ordnungsgemäße Einladung', $content, 'Fixed protocol semantics must remain code-owned in ODT output.');
$dom = new DOMDocument();
assertSameValue(true, $dom->loadXML($content, LIBXML_NONET), 'Das erzeugte ODT muss gültiges XML enthalten.');
$xpath = new DOMXPath($dom);
$headings = [];
foreach ($xpath->query('//office:text/text:h') as $heading)
{
    $headings[] = [$heading->getAttribute('text:outline-level'), $heading->textContent];
}
assertSameValue([
    ['1', '1. Protokolle'],
    ['1', '2. Arbeitsorganisatorisches'],
    ['2', '2.1. Nächste Sitzung'],
    ['1', '3. Personelle Einzelmaßnahmen'],
    ['2', '3.1. § 99'],
    ['3', '3.1.1. Einstellung'],
    ['2', '3.2. § 100'],
    ['2', '3.3. § 102'],
    ['1', '4. Bericht aus den Sprechstunden'],
    ['2', '21.10.2026 · Mitglied <A>'],
    ['2', '21.10.2026 · Mitglied B'],
    ['1', '5. Zusatz & Termine'],
], $headings, 'ODT muss die Gliederung der Ladung und pro Sprechstunde eine eigene Unterüberschrift enthalten.');

$index = [];
foreach ($xpath->query('//text:index-body/text:p') as $entry)
{
    $index[] = $entry->firstChild->textContent;
}
assertSameValue(array_column($headings, 1), $index, 'Das Inhaltsverzeichnis muss exakt die Überschriften in Sitzungsreihenfolge enthalten.');
$firstEntry = '//office:text/text:h[10]/following-sibling::*[1]';
assertSameValue('Beitrag $1 & <text:tab/>Neue Zeile', $xpath->evaluate("string($firstEntry)"), 'Kurztext muss als reiner Text erhalten bleiben.');
assertSameValue(1, $xpath->query("$firstEntry/text:line-break")->length, 'Zeilenumbrüche bleiben im ODT sichtbar.');
assertSameValue(0, $xpath->query("$firstEntry/text:tab")->length, 'Fremder Text darf keine XML-Elemente erzeugen.');
assertSameValue('Ergänzung', $xpath->evaluate('string(//office:text/text:h[10]/following-sibling::*[2])'), 'Weitere Ereignisse unter derselben Überschrift.');
assertSameValue('Keine wichtigen Ereignisse', $xpath->evaluate('string(//office:text/text:h[11]/following-sibling::*[1])'), 'Leere Sprechstunde muss erkennbar sein.');
assertSameValue(false, str_contains($content, 'Alte Vorlage'), 'Bearbeitete Blöcke ersetzen den alten Vorlagentext.');
assertSameValue(2, $xpath->query('//table:table[@table:style-name="VoteTableFull"]')->length, 'Starre und variable Beschlusspunkte behalten ihren jeweiligen Kasten.');
foreach (['Vorbereitung:', 'Person: Person A', 'Termin bestätigen?', 'Freier Text'] as $preserved)
{
    assertContainsString($preserved, $content, 'Aufgaben, Personaldetails und variable TOPs bleiben erhalten.');
}
echo 'ODT template renderer tests passed' . PHP_EOL;
