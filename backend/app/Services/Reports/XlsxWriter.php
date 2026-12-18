<?php

namespace App\Services\Reports;

use InvalidArgumentException;
use RuntimeException;
use ZipArchive;

/**
 * Minimal dependency-free XLSX (OOXML) writer for report exports. Numeric
 * strings are stored as raw XML numbers without PHP float casts; everything
 * else is stored as inline strings so leading-zero phones stay text and no
 * cell is ever interpreted as a formula.
 */
final class XlsxWriter
{
    /**
     * @param  list<array{name: string, rows: list<list<string|int|null>>}>  $sheets
     */
    public function write(array $sheets): string
    {
        if ($sheets === []) {
            throw new InvalidArgumentException('A workbook needs at least one sheet.');
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'afms-xlsx-');

        if ($tempPath === false) {
            throw new RuntimeException('Unable to create a temporary export file.');
        }

        try {
            $zip = new ZipArchive();

            if ($zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Unable to open the export archive.');
            }

            $sheetCount = count($sheets);
            $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';

            $workbookSheets = '';
            $workbookRels = '';
            $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                .'</Relationships>';

            foreach ($sheets as $index => $sheet) {
                $sheetNumber = $index + 1;
                $sheetName = $this->sheetName($sheet['name'], $sheetNumber);

                $contentTypes .= '<Override PartName="/xl/worksheets/sheet'.$sheetNumber.'.xml"'
                    .' ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
                $workbookSheets .= '<sheet name="'.$this->xml($sheetName).'" sheetId="'.$sheetNumber.'" r:id="rId'.$sheetNumber.'"/>';
                $workbookRels .= '<Relationship Id="rId'.$sheetNumber.'"'
                    .' Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet"'
                    .' Target="worksheets/sheet'.$sheetNumber.'.xml"/>';

                $zip->addFromString(
                    'xl/worksheets/sheet'.$sheetNumber.'.xml',
                    $this->sheetXml($sheet['rows']),
                );
            }

            $contentTypes .= '</Types>';
            $workbookRels .= '<Relationship Id="rId'.($sheetCount + 1).'"'
                .' Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles"'
                .' Target="styles.xml"/></Relationships>';

            $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
                .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                .'<sheets>'.$workbookSheets.'</sheets></workbook>';
            $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .$workbookRels
                .'</Relationships>';

            $zip->addFromString('[Content_Types].xml', $contentTypes);
            $zip->addFromString('_rels/.rels', $rootRels);
            $zip->addFromString('xl/workbook.xml', $workbook);
            $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRelsXml);
            $zip->addFromString('xl/styles.xml', $this->stylesXml());

            if (! $zip->close()) {
                throw new RuntimeException('Unable to finalize the export archive.');
            }

            $contents = file_get_contents($tempPath);

            if ($contents === false) {
                throw new RuntimeException('Unable to read the export archive.');
            }

            return $contents;
        } finally {
            if (is_file($tempPath)) {
                @unlink($tempPath);
            }
        }
    }

    /**
     * @param  list<list<string|int|null>>  $rows
     */
    private function sheetXml(array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach (array_values($rows) as $rowIndex => $row) {
            $rowNumber = $rowIndex + 1;
            $xml .= '<row r="'.$rowNumber.'">';
            $style = $rowNumber === 1 ? ' s="1"' : '';

            foreach (array_values($row) as $columnIndex => $value) {
                $reference = $this->columnLetter($columnIndex).$rowNumber;
                $stringValue = $value === null ? '' : (string) $value;

                if ($stringValue !== '' && preg_match('/^-?(?:0|[1-9][0-9]*)(?:\.[0-9]+)?$/', $stringValue) === 1) {
                    $xml .= '<c r="'.$reference.'"'.$style.'><v>'.$stringValue.'</v></c>';
                } else {
                    $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $stringValue) ?? '';
                    $xml .= '<c r="'.$reference.'" t="inlineStr"'.$style.'><is><t xml:space="preserve">'
                        .$this->xml($clean)
                        .'</t></is></c>';
                }
            }

            $xml .= '</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        $number = $index + 1;

        while ($number > 0) {
            $remainder = ($number - 1) % 26;
            $letter = chr(65 + $remainder).$letter;
            $number = intdiv($number - 1, 26);
        }

        return $letter;
    }

    private function sheetName(string $name, int $index): string
    {
        $clean = str_replace(['[', ']', ':', '*', '?', '/', '\\'], ' ', $name);
        $clean = trim($clean);

        if ($clean === '') {
            $clean = 'Sheet'.$index;
        }

        if (mb_strlen($clean) > 31) {
            $clean = mb_substr($clean, 0, 31);
        }

        return $clean;
    }

    private function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="2">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'</fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }
}
