<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

class SpreadsheetWriterService
{
    /**
     * Write rows to a UTF-8 CSV file with Excel-friendly BOM and formula neutralization.
     *
     * @param  list<string>  $headers
     * @param  list<list<string|int|float|null>>  $rows
     */
    public function writeCsv(string $path, array $headers, array $rows): void
    {
        $this->ensureDirectory($path);
        $handle = fopen($path, 'wb');
        if ($handle === false) {
            throw new RuntimeException('Gagal membuat file ekspor CSV.');
        }

        try {
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers, ',', '"', '\\');

            foreach ($rows as $row) {
                $sanitized = array_map(fn ($val) => $this->neutralizeFormula((string) ($val ?? '')), $row);
                fputcsv($handle, $sanitized, ',', '"', '\\');
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * Write rows to a minimal XLSX archive using inline string cells (zero external deps).
     *
     * @param  list<string>  $headers
     * @param  list<list<string|int|float|null>>  $rows
     */
    public function writeXlsx(string $path, array $headers, array $rows, string $sheetTitle = 'Batch'): void
    {
        $this->ensureDirectory($path);

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat arsip XLSX.');
        }

        $safeTitle = preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', ' ', $sheetTitle) ?: 'Batch';
        $safeTitle = mb_substr(trim($safeTitle), 0, 31);

        $sheetBody = $this->buildRowXml(1, $headers);
        $rowIndex = 2;
        foreach ($rows as $row) {
            $sheetBody .= $this->buildRowXml($rowIndex, $row);
            $rowIndex++;
        }

        $nsMain = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $nsRel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $nsPkgRel = 'http://schemas.openxmlformats.org/package/2006/relationships';
        $nsCt = 'http://schemas.openxmlformats.org/package/2006/content-types';

        $contentTypes = '<?xml version="1.0" encoding="UTF-8"?>'
            ."<Types xmlns=\"{$nsCt}\">"
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>';

        $rootRels = '<?xml version="1.0" encoding="UTF-8"?>'
            ."<Relationships xmlns=\"{$nsPkgRel}\">"
            ."<Relationship Id=\"rId1\" Type=\"{$nsRel}/officeDocument\" Target=\"xl/workbook.xml\"/>"
            .'</Relationships>';

        $workbook = '<?xml version="1.0" encoding="UTF-8"?>'
            ."<workbook xmlns=\"{$nsMain}\" xmlns:r=\"{$nsRel}\">"
            .'<sheets><sheet name="'.$this->escapeXml($safeTitle).'" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';

        $workbookRels = '<?xml version="1.0" encoding="UTF-8"?>'
            ."<Relationships xmlns=\"{$nsPkgRel}\">"
            ."<Relationship Id=\"rId1\" Type=\"{$nsRel}/worksheet\" Target=\"worksheets/sheet1.xml\"/>"
            .'</Relationships>';

        $worksheet = '<?xml version="1.0" encoding="UTF-8"?>'
            ."<worksheet xmlns=\"{$nsMain}\"><sheetData>{$sheetBody}</sheetData></worksheet>";

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rootRels);
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet);
        $zip->close();
    }

    /**
     * @param  list<string|int|float|null>  $values
     */
    private function buildRowXml(int $rowNumber, array $values): string
    {
        $cells = '';
        foreach (array_values($values) as $colIndex => $rawValue) {
            $ref = $this->indexToColumnLetters($colIndex).$rowNumber;
            $text = $this->neutralizeFormula((string) ($rawValue ?? ''));
            $escaped = $this->escapeXml($text);
            $cells .= "<c r=\"{$ref}\" t=\"inlineStr\"><is><t xml:space=\"preserve\">{$escaped}</t></is></c>";
        }

        return "<row r=\"{$rowNumber}\">{$cells}</row>";
    }

    private function indexToColumnLetters(int $index): string
    {
        $letters = '';
        $num = $index + 1;

        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letters = chr(65 + $mod).$letters;
            $num = intdiv($num - 1, 26);
        }

        return $letters;
    }

    private function neutralizeFormula(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }

        return $value;
    }

    private function escapeXml(string $value): string
    {
        // Strip illegal XML 1.0 control chars before escaping
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? '';

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function ensureDirectory(string $path): void
    {
        $dir = dirname($path);
        if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new RuntimeException("Gagal membuat direktori ekspor: {$dir}");
        }
    }
}
