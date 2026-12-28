<?php

namespace App\Helpers;

use ZipArchive;
use SimpleXMLElement;

class SimpleXlsx
{
    /**
     * Parse the first worksheet of an .xlsx file into a 2D array of strings.
     *
     * @param string $filePath
     * @return array<int, array<int, string>>
     * @throws \RuntimeException
     */
    public static function parse(string $filePath): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new \RuntimeException('Ekstensi PHP ZipArchive tidak tersedia.');
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new \RuntimeException('Gagal membuka file Excel (.xlsx). Pastikan file valid dan tidak terproteksi password.');
        }

        try {
            $sharedStrings = self::readSharedStrings($zip);
            $sheetPath = self::resolveFirstSheetPath($zip);
            $sheetXml = $zip->getFromName($sheetPath);
            if ($sheetXml === false) {
                throw new \RuntimeException('Worksheet pertama tidak ditemukan di dalam file Excel.');
            }

            $xml = self::loadXml($sheetXml);
            $rows = [];

            if (!isset($xml->sheetData->row)) {
                return [];
            }

            foreach ($xml->sheetData->row as $rowNode) {
                $rowIndex = isset($rowNode['r']) ? ((int) $rowNode['r'] - 1) : count($rows);
                $rowData = [];
                $autoCol = 0;

                foreach ($rowNode->c as $cell) {
                    $ref = (string) ($cell['r'] ?? '');
                    if ($ref !== '' && preg_match('/^([A-Z]+)\d+$/i', $ref, $m)) {
                        $colIndex = self::colLettersToIndex($m[1]);
                    } else {
                        $colIndex = $autoCol;
                    }
                    $autoCol = $colIndex + 1;

                    while (count($rowData) < $colIndex) {
                        $rowData[] = '';
                    }

                    $rowData[$colIndex] = self::extractCellValue($cell, $sharedStrings);
                }

                while (count($rows) < $rowIndex) {
                    $rows[] = [];
                }
                $rows[$rowIndex] = $rowData;
            }

            return array_values($rows);
        } finally {
            $zip->close();
        }
    }

    /**
     * Build an .xlsx file in a temporary path and return the path.
     *
     * Each sheet item:
     * [
     *   'name' => 'Sheet Name',
     *   'rows' => [ [ ['value' => '...', 'style' => 0], ... ], ... ],
     *   'colWidths' => [18, 28, ...],
     *   'freeze' => ['col' => 2, 'row' => 3] // optional
     * ]
     *
     * @param array<int, array<string, mixed>> $sheets
     * @return string Path to generated temporary .xlsx file
     * @throws \RuntimeException
     */
    public static function build(array $sheets): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new \RuntimeException('Ekstensi PHP ZipArchive tidak tersedia.');
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_');
        if ($tmpFile === false) {
            throw new \RuntimeException('Gagal membuat file sementara untuk Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpFile);
            throw new \RuntimeException('Gagal membuat arsip Excel (.xlsx).');
        }

        try {
            $zip->addFromString('[Content_Types].xml', self::buildContentTypesXml(count($sheets)));
            $zip->addFromString('_rels/.rels', self::buildRootRelsXml());
            $zip->addFromString('xl/workbook.xml', self::buildWorkbookXml($sheets));
            $zip->addFromString('xl/_rels/workbook.xml.rels', self::buildWorkbookRelsXml(count($sheets)));
            $zip->addFromString('xl/styles.xml', self::buildStylesXml());

            foreach (array_values($sheets) as $idx => $sheet) {
                $sheetNum = $idx + 1;
                $zip->addFromString("xl/worksheets/sheet{$sheetNum}.xml", self::buildSheetXml($sheet));
            }
        } finally {
            $zip->close();
        }

        return $tmpFile;
    }

    private static function readSharedStrings(ZipArchive $zip): array
    {
        $content = $zip->getFromName('xl/sharedStrings.xml');
        if ($content === false) {
            return [];
        }

        $xml = self::loadXml($content);
        $strings = [];

        foreach ($xml->si as $si) {
            if (isset($si->t)) {
                $strings[] = (string) $si->t;
            } elseif (isset($si->r)) {
                $text = '';
                foreach ($si->r as $run) {
                    $text .= (string) ($run->t ?? '');
                }
                $strings[] = $text;
            } else {
                $strings[] = '';
            }
        }

        return $strings;
    }

    private static function resolveFirstSheetPath(ZipArchive $zip): string
    {
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbookXml !== false && $relsXml !== false) {
            $wb = self::loadXml($workbookXml);
            $rels = self::loadXml($relsXml);

            $relMap = [];
            foreach ($rels->Relationship as $rel) {
                $relMap[(string) $rel['Id']] = (string) $rel['Target'];
            }

            if (isset($wb->sheets->sheet[0])) {
                $attrs = $wb->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $rid = (string) ($attrs['id'] ?? '');
                if ($rid !== '' && isset($relMap[$rid])) {
                    $target = ltrim($relMap[$rid], '/');
                    if (strpos($target, 'xl/') !== 0) {
                        $target = 'xl/' . $target;
                    }
                    return $target;
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    private static function extractCellValue(SimpleXMLElement $cell, array $sharedStrings): string
    {
        $type = (string) ($cell['t'] ?? '');

        if ($type === 's') {
            $idx = (int) ($cell->v ?? -1);
            return $sharedStrings[$idx] ?? '';
        }

        if ($type === 'inlineStr') {
            if (isset($cell->is->t)) {
                return (string) $cell->is->t;
            }
            if (isset($cell->is->r)) {
                $text = '';
                foreach ($cell->is->r as $run) {
                    $text .= (string) ($run->t ?? '');
                }
                return $text;
            }
            return '';
        }

        return isset($cell->v) ? (string) $cell->v : '';
    }

    private static function loadXml(string $xmlContent): SimpleXMLElement
    {
        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlContent);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if ($xml === false) {
            throw new \RuntimeException('File XML di dalam Excel tidak dapat dibaca.');
        }

        return $xml;
    }

    private static function colLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return $index - 1;
    }

    private static function indexToColLetters(int $index): string
    {
        $letters = '';
        $num = $index + 1;
        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letters = chr(65 + $mod) . $letters;
            $num = intdiv($num - 1, 26);
        }
        return $letters;
    }

    private static function xmlEscape(string $value): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? '';
        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function buildContentTypesXml(int $sheetCount): string
    {
        $overrides = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $overrides
            . '</Types>';
    }

    private static function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function buildWorkbookXml(array $sheets): string
    {
        $sheetNodes = '';
        foreach (array_values($sheets) as $idx => $sheet) {
            $id = $idx + 1;
            $rawName = (string) ($sheet['name'] ?? ('Sheet' . $id));
            $safeName = preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', ' ', $rawName);
            $safeName = mb_substr(trim($safeName), 0, 31) ?: ('Sheet' . $id);
            $sheetNodes .= '<sheet name="' . self::xmlEscape($safeName) . '" sheetId="' . $id . '" r:id="rId' . $id . '"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheetNodes . '</sheets>'
            . '</workbook>';
    }

    private static function buildWorkbookRelsXml(int $sheetCount): string
    {
        $rels = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        }
        $styleId = $sheetCount + 1;
        $rels .= '<Relationship Id="rId' . $styleId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rels
            . '</Relationships>';
    }

    private static function buildStylesXml(): string
    {
        // Styles:
        // 0: Default
        // 1: Title (Bold 12pt)
        // 2: Header (Bold white on #1E3A5F, centered, bordered)
        // 3: Sub-header (Bold #1E3A5F on #E8F0FE, centered, bordered)
        // 4: Text left-aligned, bordered, Text format (@)
        // 5: OFF cell (Bold #B91C1C on #FEE2E2, centered, bordered, Text format)
        // 6: Shift cell (Centered, bordered, Text format)
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="4">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="12"/><color rgb="FF1E3A5F"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFB91C1C"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="5">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1E3A5F"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE8F0FE"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="7">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="49" fontId="2" fillId="2" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="49" fontId="0" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="49" fontId="3" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    private static function buildSheetXml(array $sheet): string
    {
        $sheetViews = '<sheetViews><sheetView workbookViewId="0">';
        if (!empty($sheet['freeze'])) {
            $xSplit = (int) ($sheet['freeze']['col'] ?? 0);
            $ySplit = (int) ($sheet['freeze']['row'] ?? 0);
            $topLeft = self::indexToColLetters($xSplit) . ($ySplit + 1);
            $sheetViews .= '<pane xSplit="' . $xSplit . '" ySplit="' . $ySplit . '" topLeftCell="' . $topLeft . '" activePane="bottomRight" state="frozen"/>';
        }
        $sheetViews .= '</sheetView></sheetViews>';

        $colsXml = '';
        if (!empty($sheet['colWidths'])) {
            $colsXml = '<cols>';
            foreach (array_values($sheet['colWidths']) as $idx => $width) {
                $colNum = $idx + 1;
                $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . (float) $width . '" customWidth="1"/>';
            }
            $colsXml .= '</cols>';
        }

        $rowsXml = '';
        foreach (array_values($sheet['rows'] ?? []) as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $rowsXml .= '<row r="' . $rowNum . '">';
            foreach (array_values($row) as $cIdx => $cell) {
                $val = is_array($cell) ? (string) ($cell['value'] ?? '') : (string) $cell;
                $style = is_array($cell) ? (int) ($cell['style'] ?? 0) : 0;
                $ref = self::indexToColLetters($cIdx) . $rowNum;
                $rowsXml .= '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . self::xmlEscape($val) . '</t></is></c>';
            }
            $rowsXml .= '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $sheetViews
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . '</worksheet>';
    }
}
