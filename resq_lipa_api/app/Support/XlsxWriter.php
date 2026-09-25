<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Minimal .xlsx writer (an .xlsx is a zip of XML files). Only needs PHP's
 * zip extension, unlike PhpSpreadsheet which also needs GD.
 *
 * Supports several sheets, a styled header row with filter buttons and a
 * frozen top, bold title rows, column widths, numbers and wrapped text.
 *
 *   $xlsx = new XlsxWriter();
 *   $xlsx->addSheet('Reports', [['Ref', 'Count'], ['RQL-1', 3]], widths: [18, 10]);
 *   $bytes = $xlsx->toString();
 */
class XlsxWriter
{
    // Style indexes into styles.xml's cellXfs.
    public const STYLE_TEXT = 0;
    public const STYLE_HEADER = 1;
    public const STYLE_TITLE = 2;
    public const STYLE_BOLD = 3;
    public const STYLE_WRAP = 4;
    public const STYLE_MUTED = 5;

    /** @var array<int, array{name: string, rows: array, widths: array, headerRow: ?int, styles: array}> */
    private array $sheets = [];

    /**
     * @param  array<int, array<int, mixed>>  $rows  cells: strings, numbers or null
     * @param  array<int, float>  $widths  column widths in characters
     * @param  int|null  $headerRow  1-based row that gets header styling, a filter and frozen panes
     * @param  array<int, int>  $rowStyles  1-based row => STYLE_* for every cell in that row
     */
    public function addSheet(string $name, array $rows, array $widths = [], ?int $headerRow = 1, array $rowStyles = []): void
    {
        $this->sheets[] = [
            'name' => $this->uniqueName($name),
            'rows' => $rows,
            'widths' => $widths,
            'headerRow' => $headerRow,
            'styles' => $rowStyles,
        ];
    }

    public function toString(): string
    {
        if (! $this->sheets) {
            $this->addSheet('Sheet1', [[]], [], null);
        }

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the Excel file.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/workbook.xml', $this->workbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRels());
        $zip->addFromString('xl/styles.xml', $this->styles());

        foreach ($this->sheets as $i => $sheet) {
            $zip->addFromString('xl/worksheets/sheet' . ($i + 1) . '.xml', $this->sheetXml($sheet));
        }

        $zip->close();
        $bytes = (string) file_get_contents($path);
        @unlink($path);

        return $bytes;
    }

    private function sheetXml(array $sheet): string
    {
        $rows = $sheet['rows'];
        $maxCols = max(1, ...array_map(fn ($r) => count($r), $rows ?: [[]]));
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';

        if ($sheet['headerRow']) {
            $h = $sheet['headerRow'];
            $xml .= '<sheetViews><sheetView workbookViewId="0"><pane ySplit="' . $h . '" topLeftCell="A' . ($h + 1) . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
        }

        if ($sheet['widths']) {
            $xml .= '<cols>';
            foreach ($sheet['widths'] as $i => $width) {
                $xml .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . (float) $width . '" customWidth="1"/>';
            }
            $xml .= '</cols>';
        }

        $xml .= '<sheetData>';
        foreach ($rows as $r => $row) {
            $rowNumber = $r + 1;
            $style = $rowNumber === $sheet['headerRow'] ? self::STYLE_HEADER : ($sheet['styles'][$rowNumber] ?? null);
            $xml .= '<row r="' . $rowNumber . '">';
            foreach (array_values($row) as $c => $value) {
                $xml .= $this->cell($this->columnLetter($c) . $rowNumber, $value, $style);
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData>';

        if ($sheet['headerRow'] && count($rows) > $sheet['headerRow']) {
            $h = $sheet['headerRow'];
            $xml .= '<autoFilter ref="A' . $h . ':' . $this->columnLetter($maxCols - 1) . count($rows) . '"/>';
        }

        return $xml . '<pageMargins left="0.5" right="0.5" top="0.75" bottom="0.75" header="0.3" footer="0.3"/></worksheet>';
    }

    private function cell(string $ref, mixed $value, ?int $rowStyle): string
    {
        if ($value === null || $value === '') {
            return $rowStyle ? '<c r="' . $ref . '" s="' . $rowStyle . '"/>' : '';
        }

        if (is_int($value) || is_float($value)) {
            $s = $rowStyle ? ' s="' . $rowStyle . '"' : '';
            return '<c r="' . $ref . '"' . $s . '><v>' . $value . '</v></c>';
        }

        $text = (string) $value;
        $style = $rowStyle ?? (str_contains($text, "\n") || mb_strlen($text) > 60 ? self::STYLE_WRAP : null);
        $s = $style ? ' s="' . $style . '"' : '';

        return '<c r="' . $ref . '" t="inlineStr"' . $s . '><is><t xml:space="preserve">' . $this->escape($text) . '</t></is></c>';
    }

    private function workbook(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
        foreach ($this->sheets as $i => $sheet) {
            $xml .= '<sheet name="' . $this->escape($sheet['name']) . '" sheetId="' . ($i + 1) . '" r:id="rId' . ($i + 1) . '"/>';
        }
        $xml .= '</sheets>';

        // Filter buttons need a defined name per sheet in some Excel versions.
        $names = '';
        foreach ($this->sheets as $i => $sheet) {
            if ($sheet['headerRow'] && count($sheet['rows']) > $sheet['headerRow']) {
                $maxCols = max(1, ...array_map(fn ($r) => count($r), $sheet['rows']));
                $names .= '<definedName name="_xlnm._FilterDatabase" localSheetId="' . $i . '" hidden="1">\''
                    . $this->escape(str_replace("'", "''", $sheet['name'])) . '\'!$A$' . $sheet['headerRow'] . ':$'
                    . $this->columnLetter($maxCols - 1) . '$' . count($sheet['rows']) . '</definedName>';
            }
        }

        return $xml . ($names ? '<definedNames>' . $names . '</definedNames>' : '') . '</workbook>';
    }

    private function workbookRels(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        foreach ($this->sheets as $i => $sheet) {
            $xml .= '<Relationship Id="rId' . ($i + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . ($i + 1) . '.xml"/>';
        }
        $styles = count($this->sheets) + 1;

        return $xml . '<Relationship Id="rId' . $styles . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
    }

    private function contentTypes(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        foreach ($this->sheets as $i => $sheet) {
            $xml .= '<Override PartName="/xl/worksheets/sheet' . ($i + 1) . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return $xml . '</Types>';
    }

    // Order of <xf> entries matches the STYLE_* constants.
    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="4">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="14"/><color rgb="FF6B0013"/><name val="Calibri"/></font>'
            . '<font><sz val="10"/><color rgb="FF64748B"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF7F1024"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="6">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment vertical="top"/></xf>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment vertical="top"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    // Excel sheet names: max 31 characters, none of []:*?/\ and unique.
    private function uniqueName(string $name): string
    {
        $base = mb_substr(trim(preg_replace('/[\[\]:*?\/\\\\]/', ' ', $name)) ?: 'Sheet', 0, 31);
        $candidate = $base;
        $n = 2;
        $taken = array_map(fn ($s) => mb_strtolower($s['name']), $this->sheets);
        while (in_array(mb_strtolower($candidate), $taken, true)) {
            $suffix = " ({$n})";
            $candidate = mb_substr($base, 0, 31 - mb_strlen($suffix)) . $suffix;
            $n++;
        }

        return $candidate;
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        for ($i = $index + 1; $i > 0; $i = intdiv($i - 1, 26)) {
            $letter = chr(65 + (($i - 1) % 26)) . $letter;
        }

        return $letter;
    }

    private function escape(string $text): string
    {
        // Drop control characters XML can't hold (keeps tab and newline).
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $text) ?? '';

        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
