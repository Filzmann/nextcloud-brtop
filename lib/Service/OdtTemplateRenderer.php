<?php

declare(strict_types=1);

namespace OCA\BrTop\Service;

use OCA\BrTop\Model\AgendaItem;
use OCP\IL10N;
use RuntimeException;
use ZipArchive;

class OdtTemplateRenderer {
    public function __construct(private ?IL10N $l10n = null) {}

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }
    public function renderProtocol(array $meeting, array $tops, string $templateContent, array $organization): string {
        if ($templateContent === '') {
            throw new RuntimeException('ODT-Template ist leer.');
        }

        $replacements = [
            '{{GREMIENNAME}}' => (string)($organization['councilName'] ?? ''),
            '{{GREMIUM_ADRESSE}}' => (string)($organization['councilAddress'] ?? ''),
            '{{AUSSTELLUNGSORT}}' => (string)($organization['issuePlace'] ?? ''),
        ];

        $templatePath = tempnam(sys_get_temp_dir(), 'brtop-odt-source-');
        if ($templatePath === false || file_put_contents($templatePath, $templateContent) === false) {
            throw new RuntimeException('Temporäre ODT-Vorlage konnte nicht erzeugt werden.');
        }

        $zip = new ZipArchive();
        if ($zip->open($templatePath) !== true) {
            unlink($templatePath);
            throw new RuntimeException('ODT-Template konnte nicht geöffnet werden.');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'brtop-odt-');
        if ($tmp === false) {
            $zip->close();
            unlink($templatePath);
            throw new RuntimeException('Temporäre ODT-Datei konnte nicht erzeugt werden.');
        }

        $out = new ZipArchive();
        if ($out->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $zip->close();
            unlink($templatePath);
            throw new RuntimeException('ODT-Zieldatei konnte nicht geschrieben werden.');
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === false) {
                continue;
            }

            $data = $zip->getFromName($name);
            if ($data === false) {
                continue;
            }

            if ($name === 'content.xml') {
                $data = $this->replaceOfficeText($data, $this->buildProtocolOfficeText($meeting, $tops));
            }

            if ($name === 'styles.xml') {
                $data = str_replace(
                    array_keys($replacements),
                    array_map([$this, 'xml'], array_values($replacements)),
                    $data
                );
            }

            $out->addFromString($name, $data);
        }

        if ($out->locateName('mimetype') !== false) {
            $out->setCompressionName('mimetype', ZipArchive::CM_STORE);
        }

        $zip->close();
        $out->close();
        unlink($templatePath);

        $result = file_get_contents($tmp);
        @unlink($tmp);

        if ($result === false) {
            throw new RuntimeException('ODT-Zieldatei konnte nicht gelesen werden.');
        }

        return $result;
    }

    private function replaceOfficeText(string $contentXml, string $officeText): string
    {
        $pattern = '/<office:text\b[^>]*>.*?<\/office:text>/s';

        if (!preg_match($pattern, $contentXml, $matches, PREG_OFFSET_CAPTURE))
        {
            throw new RuntimeException('office:text wurde in content.xml nicht gefunden.');
        }

        // Freitext darf keine regulären Ersatzsequenzen wie $1 auslösen.
        return substr_replace($contentXml, $officeText, $matches[0][1], strlen($matches[0][0]));
    }

    private function buildProtocolOfficeText(array $meeting, array $tops): string
    {
        $date = $this->formatGermanDate((string)($meeting['meeting_date'] ?? ''));

        $xml = [];

        $xml[] = '<office:text>';
        $xml[] = $this->p($this->t('BR-Sitzung ') . $date, 'TitleCenter');

        $xml[] = '<table:table table:name="Anwesenheit" table:style-name="BoxTableFull">';
        $xml[] = '<table:table-column table:style-name="ColFull"/>';
        $xml[] = '<table:table-row><table:table-cell table:style-name="BoxCell">';
        $xml[] = $this->pSpan('Anwesend:', '{{ANWESEND}}', 'SmallTight');
        $xml[] = $this->pSpan('Entschuldigt:', '{{ENTSCHULDIGT}}', 'SmallTight');
        $xml[] = $this->pSpan('Unentschuldigt:', '{{UNENTSCHULDIGT}}', 'SmallTight');
        $xml[] = '</table:table-cell></table:table-row></table:table>';

        $xml[] = $this->emptyP();
        $xml[] = $this->p($this->t('Moderation: {{MODERATION}}'), 'SmallTight');
        $xml[] = $this->p($this->t('Protokoll: {{PROTOKOLL}}'), 'SmallTight');
        $xml[] = $this->emptyP();
        $xml[] = $this->p($this->t('Anwesenheit und ordnungsgemäße Einladung zu den Tagesordnungspunkten werden festgestellt. Der Betriebsrat ist beschlussfähig.'), 'SmallTight');
        $xml[] = $this->emptyP();

        $this->appendAgenda($xml, $tops);

        $xml[] = $this->emptyP();
        $xml[] = $this->signaturesTable();
        $xml[] = '</office:text>';

        return implode("\n", $xml);
    }

    public function beschlusskasten(string $frage, string $name = 'Beschlusskasten'): string {
        return implode("\n", [
            '<table:table table:name="' . $this->xml($name) . '" table:style-name="VoteTableFull">',
            '<table:table-column table:style-name="VoteColFull"/>',
            '<table:table-column table:style-name="VoteColFull"/>',
            '<table:table-column table:style-name="VoteColFull"/>',
            '<table:table-row>',
            '<table:table-cell table:style-name="VoteCell" table:number-columns-spanned="3">',
            '<text:p text:style-name="SmallTight">Nach Erörterung stimmt der BR ab:<text:line-break/><text:span text:style-name="T_Bold">' . $this->xml($frage) . '</text:span></text:p>',
            '</table:table-cell><table:covered-table-cell/><table:covered-table-cell/></table:table-row>',
            '<table:table-row>',
            '<table:table-cell table:style-name="VoteCell">' . $this->p($this->t('Ja-Stimmen: ?'), 'SmallTight') . '</table:table-cell>',
            '<table:table-cell table:style-name="VoteCell">' . $this->p($this->t('Enthaltungen: ?'), 'SmallTight') . '</table:table-cell>',
            '<table:table-cell table:style-name="VoteCell">' . $this->p($this->t('Nein-Stimmen: ?'), 'SmallTight') . '</table:table-cell>',
            '</table:table-row>',
            '</table:table>',
        ]);
    }

    private function tocTable(array $entries): string
    {
        return implode("\n", [
            '<table:table table:name="Inhaltsverzeichnis" table:style-name="TocTableFull">',
            '<table:table-column table:style-name="ColFull"/>',
            '<table:table-row><table:table-cell table:style-name="TocTitleCell">',
            $this->p($this->t('Inhaltsverzeichnis'), 'TocTitle'),
            '</table:table-cell></table:table-row>',
            '<table:table-row><table:table-cell table:style-name="TocBodyCell">',
            '<text:table-of-content text:name="Inhaltsverzeichnis1" text:protected="false">',
            '<text:table-of-content-source text:outline-level="3" text:use-outline-level="true">',
            '<text:table-of-content-entry-template text:outline-level="1" text:style-name="TocEntry1"><text:index-entry-text/><text:index-entry-tab-stop style:type="right" style:leader-char="."/><text:index-entry-page-number/></text:table-of-content-entry-template>',
            '<text:table-of-content-entry-template text:outline-level="2" text:style-name="TocEntry2"><text:index-entry-text/><text:index-entry-tab-stop style:type="right" style:leader-char="."/><text:index-entry-page-number/></text:table-of-content-entry-template>',
            '<text:table-of-content-entry-template text:outline-level="3" text:style-name="TocEntry3"><text:index-entry-text/><text:index-entry-tab-stop style:type="right" style:leader-char="."/><text:index-entry-page-number/></text:table-of-content-entry-template>',
            '</text:table-of-content-source>',
            '<text:index-body>',
            ...$entries,
            '</text:index-body>',
            '</text:table-of-content>',
            '</table:table-cell></table:table-row>',
            '</table:table>',
        ]);
    }

    private function signaturesTable(): string {
        return implode("\n", [
            '<table:table table:name="Unterschriften" table:style-name="SigOuterFull">',
            '<table:table-column table:style-name="SigColFull"/>',
            '<table:table-column table:style-name="SigGapFull"/>',
            '<table:table-column table:style-name="SigColFull"/>',
            '<table:table-row>',
            '<table:table-cell table:style-name="SigCell">',
            $this->p('X', 'SigX'),
            $this->p('Betriebsratsvorsitzender', 'SigLabel'),
            '</table:table-cell>',
            '<table:table-cell table:style-name="NoBorderCell"/>',
            '<table:table-cell table:style-name="SigCell">',
            $this->p('X', 'SigX'),
            $this->p('Protokollant', 'SigLabel'),
            '</table:table-cell>',
            '</table:table-row>',
            '</table:table>',
        ]);
    }

    private function h(string $text, int $level): string {
        $style = match ($level) {
            1 => 'Heading_20_1',
            2 => 'Heading_20_2',
            default => 'Heading_20_3',
        };

        return '<text:h text:outline-level="' . $level . '" text:style-name="' . $style . '">' . $this->xml($text) . '</text:h>';
    }

    private function p(string $text, string $style = 'Standard'): string
    {
        $content = str_replace(["\r\n", "\r", "\n"], '<text:line-break/>', $this->xml($text));
        return '<text:p text:style-name="' . $this->xml($style) . '">' . $content . '</text:p>';
    }

    private function emptyP(): string {
        return '<text:p text:style-name="Standard"/>';
    }

    private function pSpan(string $label, string $value, string $style): string {
        return '<text:p text:style-name="' . $this->xml($style) . '"><text:span text:style-name="T_Bold">' . $this->xml($label) . '</text:span> ' . $this->xml($value) . '</text:p>';
    }

    /**
     * Ladung und Protokoll verwenden dieselben nummerierten TOPs. Das Verzeichnis
     * wird zusammen mit den Überschriften aufgebaut, damit auch Ergänzungen und
     * individuelle Sitzungsvorlagen dieselbe Reihenfolge behalten.
     */
    private function appendAgenda(array &$xml, array $tops): void
    {
        $body = [];
        $entries = [];
        foreach ($tops as $index => $data)
        {
            $top = new AgendaItem($data, null, $this->l10n);
            $subject = trim($top->subject) !== '' ? $top->subject : $this->t('TOP ergänzen');
            $this->appendHeading($body, $entries, $top->number() . '. ' . $subject, $top->level);

            if ($top->type === 'organisation' && $top->level === 2 && str_ends_with($top->agendaNumber, '.1'))
            {
                foreach ([
                    $this->t('Vorbereitung:'),
                    $this->t('Nachbereitung:'),
                    $this->t('Moderation:'),
                    $this->t('Protokoll:'),
                    $this->t('Nextcloud:'),
                    $this->t('TOPs:'),
                ] as $task)
                {
                    $body[] = $this->p($task, 'SmallTight');
                }
            }

            if ($top->protocolBlocks === [] && trim($top->protocolContent) !== '')
            {
                $body[] = $this->p($top->protocolContent, 'Text_20_body');
            }
            foreach ($top->protocolBlocks as $block)
            {
                if (trim($block->content) === '')
                {
                    continue;
                }
                if ($block->blockType === 'consultation_heading' && in_array($top->type, ['consultation_report', 'sprechstunden'], true))
                {
                    $this->appendHeading($body, $entries, $block->content, $top->level + 1);
                }
                else
                {
                    $body[] = $this->p($block->content, 'Text_20_body');
                }
            }

            if ($top->kind() !== 'section')
            {
                $this->appendResolutionDetails($body, $top, $index + 1);
            }
            elseif (($tops[$index + 1]['level'] ?? 1) <= $top->level && !$top->protocolBlocks && trim($top->protocolContent) === '')
            {
                $empty = match ($top->type) {
                    'protocol', 'protokolle' => $this->t('Keine Protokolle eingetragen.'),
                    'personnel_99' => $this->t('Keine personellen Einzelmaßnahmen nach § 99 BetrVG eingetragen.'),
                    'personnel_100' => $this->t('Keine vorläufigen personellen Maßnahmen nach § 100 BetrVG eingetragen.'),
                    'personnel_102' => $this->t('Keine Anhörungen zu Kündigungen nach § 102 BetrVG eingetragen.'),
                    default => '',
                };
                if ($empty !== '')
                {
                    $body[] = $this->p($empty, 'Text_20_body');
                }
            }
            $body[] = $this->emptyP();
        }

        $xml[] = $this->tocTable($entries);
        $xml[] = $this->emptyP();
        array_push($xml, ...$body);
    }

    private function appendHeading(array &$body, array &$entries, string $title, int $level): void
    {
        $body[] = $this->h($title, $level);
        $entries[] = $this->p($title, 'TocEntry' . min(3, $level));
    }

    private function appendResolutionDetails(array &$body, AgendaItem $top, int $position): void
    {
        $conclusion = match ($top->type) {
            'personnel_99', 'personelle_einzelmassnahme', 'pe_einstellung', 'pe_sonstige'
                => $this->t('Damit ist die Zustimmung verweigert / nicht verweigert. Es geht ein Schreiben / kein Schreiben an GF.'),
            'personnel_100'
                => $this->t('Damit ist die Dringlichkeit bestritten / nicht bestritten. Es geht ein Schreiben / kein Schreiben an GF.'),
            'personnel_102', 'kuendigung', 'pe_kuendigung'
                => $this->t('Damit ist der beabsichtigten Kündigung widersprochen / nicht widersprochen. Es geht ein Schreiben / kein Schreiben an GF.'),
            default => '',
        };
        if ($conclusion !== '')
        {
            $person = trim($top->personName) !== '' ? $top->personName : $top->subject;
            $body[] = $this->p($this->t('Person: ') . $person, 'SmallTight');
            $body[] = $this->p($this->t('(Schreiben der GF vom {{GF_SCHREIBEN_VOM}}, empfangsbestätigt am {{EMPFANGSBESTAETIGT_AM}}).'), 'SmallTight');
        }
        elseif ($top->legalBasis !== '')
        {
            $body[] = $this->p($this->t('Rechtsgrundlage: ') . $top->legalBasis, 'SmallTight');
        }

        if ($conclusion === '' && !$top->isResolutionItem())
        {
            return;
        }

        $question = trim($top->resolutionText) !== '' ? $top->resolutionText : $top->defaultResolutionText();
        $body[] = $this->beschlusskasten($question, 'BeschlusskastenTop' . $position);
        if ($conclusion !== '')
        {
            $body[] = $this->p($conclusion, 'SmallTight');
        }
    }

    private function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_COMPAT | ENT_SUBSTITUTE | ENT_DISALLOWED, 'UTF-8');
    }

    private function formatGermanDate(string $date): string {
        $ts = strtotime($date);
        if ($ts === false) {
            return $date;
        }

        return date('d.m.Y', $ts);
    }
}
