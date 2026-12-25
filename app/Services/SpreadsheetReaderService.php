<?php

namespace App\Services;

use Carbon\Carbon;
use InvalidArgumentException;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class SpreadsheetReaderService
{
    private const MAX_XLSX_ENTRY_BYTES = 15 * 1024 * 1024; // 15 MB per XML entry guard

    /**
     * Read tabular rows from a CSV or XLSX file as 1-based spreadsheet row numbers.
     *
     * @return array{source_type: string, headers: list<string>, rows: list<array{row_number: int, data: array<string, string>}>}
     */
    public function read(string $path, ?string $originalExtension = null): array
    {
        if (! is_file($path)) {
            throw new InvalidArgumentException('File impor tidak ditemukan.');
        }

        $extension = strtolower($originalExtension ?: pathinfo($path, PATHINFO_EXTENSION));

        return match ($extension) {
            'csv', 'txt' => $this->readCsv($path),
            'xlsx' => $this->readXlsx($path),
            default => throw new InvalidArgumentException('Format file tidak didukung. Gunakan file CSV atau XLSX.'),
        };
    }

    /**
     * @return array{source_type: string, headers: list<string>, rows: list<array{row_number: int, data: array<string, string>}>}
     */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Gagal membuka file CSV untuk dibaca.');
        }

        try {
            $firstLine = fgets($handle);
            if ($firstLine === false) {
                throw new InvalidArgumentException('File CSV kosong.');
            }

            $firstLine = $this->stripUtf8Bom($firstLine);
            $delimiter = $this->detectCsvDelimiter($firstLine);

            rewind($handle);
            $rawHeaders = fgetcsv($handle, 0, $delimiter, '"', '\\');
            if (! is_array($rawHeaders) || $rawHeaders === []) {
                throw new InvalidArgumentException('Header kolom pada file CSV tidak ditemukan.');
            }

            $rawHeaders[0] = $this->stripUtf8Bom((string) $rawHeaders[0]);
            $headers = $this->normalizeHeaders($rawHeaders);

            if (array_filter($headers) === []) {
                throw new InvalidArgumentException('Header kolom pada file CSV kosong.');
            }

            $rows = [];
            $rowNumber = 1;

            while (($values = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
                $rowNumber++;

                if ($this->isEmptyRow($values)) {
                    continue;
                }

                $mapped = [];
                foreach ($headers as $index => $header) {
                    if ($header === '') {
                        continue;
                    }
                    $mapped[$header] = $this->normalizeCellValue((string) ($values[$index] ?? ''), $header);
                }

                $rows[] = [
                    'row_number' => $rowNumber,
                    'data' => $mapped,
                ];
            }

            return [
                'source_type' => 'csv',
                'headers' => array_values(array_filter($headers)),
                'rows' => $rows,
            ];
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return array{source_type: string, headers: list<string>, rows: list<array{row_number: int, data: array<string, string>}>}
     */
    private function readXlsx(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new InvalidArgumentException('File XLSX tidak valid atau rusak.');
        }

        try {
            $sharedStrings = $this->readXlsxSharedStrings($zip);
            $sheetEntry = $this->resolveFirstWorksheetPath($zip);
            $sheetXml = $this->readZipEntrySafely($zip, $sheetEntry);

            $xml = $this->parseXml($sheetXml);
            $sheetData = $xml->sheetData ?? null;
            if ($sheetData === null) {
                throw new InvalidArgumentException('Worksheet pertama pada file XLSX kosong.');
            }

            $headers = [];
            $rows = [];

            foreach ($sheetData->row as $rowNode) {
                $rowNumber = (int) ($rowNode['r'] ?? (count($rows) + ($headers === [] ? 1 : 2)));
                $indexedValues = $this->extractXlsxRowValues($rowNode, $sharedStrings);

                if ($this->isEmptyRow($indexedValues)) {
                    continue;
                }

                if ($headers === []) {
                    $maxCol = max(array_keys($indexedValues));
                    $rawHeaders = [];
                    for ($i = 0; $i <= $maxCol; $i++) {
                        $rawHeaders[$i] = $indexedValues[$i] ?? '';
                    }
                    $headers = $this->normalizeHeaders($rawHeaders);

                    continue;
                }

                $mapped = [];
                foreach ($headers as $index => $header) {
                    if ($header === '') {
                        continue;
                    }
                    $rawValue = $indexedValues[$index] ?? '';
                    $mapped[$header] = $this->normalizeCellValue($rawValue, $header);
                }

                $rows[] = [
                    'row_number' => $rowNumber,
                    'data' => $mapped,
                ];
            }

            if ($headers === [] || array_filter($headers) === []) {
                throw new InvalidArgumentException('Header kolom pada file XLSX tidak ditemukan.');
            }

            return [
                'source_type' => 'xlsx',
                'headers' => array_values(array_filter($headers)),
                'rows' => $rows,
            ];
        } finally {
            $zip->close();
        }
    }

    /**
     * @return list<string>
     */
    private function readXlsxSharedStrings(ZipArchive $zip): array
    {
        $content = $this->readZipEntrySafely($zip, 'xl/sharedStrings.xml', required: false);
        if ($content === null) {
            return [];
        }

        $xml = $this->parseXml($content);
        $strings = [];

        foreach ($xml->si as $si) {
            if (isset($si->t)) {
                $strings[] = (string) $si->t;
            } else {
                $text = '';
                foreach ($si->r as $run) {
                    $text .= (string) ($run->t ?? '');
                }
                $strings[] = $text;
            }
        }

        return $strings;
    }

    private function resolveFirstWorksheetPath(ZipArchive $zip): string
    {
        $workbookContent = $this->readZipEntrySafely($zip, 'xl/workbook.xml', required: false);
        $relsContent = $this->readZipEntrySafely($zip, 'xl/_rels/workbook.xml.rels', required: false);

        if ($workbookContent !== null && $relsContent !== null) {
            $workbook = $this->parseXml($workbookContent);
            $rels = $this->parseXml($relsContent);

            $sheetNode = $workbook->sheets->sheet[0] ?? null;
            if ($sheetNode !== null) {
                $relAttrs = $sheetNode->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $rid = (string) ($relAttrs['id'] ?? '');

                if ($rid !== '') {
                    foreach ($rels->Relationship as $rel) {
                        if ((string) $rel['Id'] === $rid) {
                            $target = ltrim(str_replace('\\', '/', (string) $rel['Target']), '/');

                            return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
                        }
                    }
                }
            }
        }

        if ($zip->locateName('xl/worksheets/sheet1.xml') !== false) {
            return 'xl/worksheets/sheet1.xml';
        }

        throw new InvalidArgumentException('Worksheet tidak ditemukan di dalam file XLSX.');
    }

    /**
     * @param  list<string>  $sharedStrings
     * @return array<int, string>
     */
    private function extractXlsxRowValues(SimpleXMLElement $rowNode, array $sharedStrings): array
    {
        $values = [];
        $fallbackIndex = 0;

        foreach ($rowNode->c as $cell) {
            $ref = (string) ($cell['r'] ?? '');
            $colIndex = $ref !== '' ? $this->columnRefToIndex($ref) : $fallbackIndex;
            $fallbackIndex = $colIndex + 1;

            $type = (string) ($cell['t'] ?? '');
            $val = '';

            if ($type === 's') {
                $stringIndex = (int) ($cell->v ?? -1);
                $val = $sharedStrings[$stringIndex] ?? '';
            } elseif ($type === 'inlineStr') {
                if (isset($cell->is->t)) {
                    $val = (string) $cell->is->t;
                } elseif (isset($cell->is->r)) {
                    foreach ($cell->is->r as $run) {
                        $val .= (string) ($run->t ?? '');
                    }
                }
            } elseif ($type === 'b') {
                $val = ((string) ($cell->v ?? '0')) === '1' ? '1' : '0';
            } else {
                $val = (string) ($cell->v ?? '');
            }

            $values[$colIndex] = $val;
        }

        return $values;
    }

    private function readZipEntrySafely(ZipArchive $zip, string $entryName, bool $required = true): ?string
    {
        $stat = $zip->statName($entryName);
        if ($stat === false) {
            if ($required) {
                throw new InvalidArgumentException("Bagian wajib file XLSX tidak ditemukan ({$entryName}).");
            }

            return null;
        }

        if (($stat['size'] ?? 0) > self::MAX_XLSX_ENTRY_BYTES) {
            throw new InvalidArgumentException('Ukuran konten XLSX melebihi batas aman (15 MB per sheet).');
        }

        $content = $zip->getFromName($entryName);
        if ($content === false) {
            throw new RuntimeException("Gagal membaca komponen XLSX ({$entryName}).");
        }

        return $content;
    }

    private function parseXml(string $xmlString): SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $xml = simplexml_load_string($xmlString, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
            if ($xml === false) {
                throw new InvalidArgumentException('Struktur XML di dalam file XLSX tidak valid.');
            }

            return $xml;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function columnRefToIndex(string $cellRef): int
    {
        $letters = preg_replace('/[^A-Za-z]/', '', strtoupper($cellRef)) ?? '';
        $index = 0;
        $length = strlen($letters);

        for ($i = 0; $i < $length; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    /**
     * @param  array<int, string|null>  $rawHeaders
     * @return list<string>
     */
    private function normalizeHeaders(array $rawHeaders): array
    {
        $headers = [];
        foreach ($rawHeaders as $header) {
            $normalized = strtolower(trim((string) $header));
            $normalized = preg_replace('/\s+/', '_', $normalized) ?? $normalized;
            $headers[] = $normalized;
        }

        return $headers;
    }

    private function normalizeCellValue(string $value, string $header): string
    {
        $value = trim($value);

        // Strip leading single quote often added by Excel to preserve leading zeros
        if (in_array($header, ['nisn', 'nik', 'student_number'], true) && str_starts_with($value, "'")) {
            $value = trim(substr($value, 1));
        }

        // Convert Excel serial date number on birth_date (e.g. 39945 -> 2009-05-12)
        if ($header === 'birth_date' && $value !== '' && is_numeric($value)) {
            $serial = (int) floor((float) $value);
            if ($serial >= 1 && $serial <= 100000) {
                return Carbon::create(1899, 12, 30)->addDays($serial)->toDateString();
            }
        }

        return $value;
    }

    private function detectCsvDelimiter(string $firstLine): string
    {
        $commaCount = substr_count($firstLine, ',');
        $semicolonCount = substr_count($firstLine, ';');

        return $semicolonCount > $commaCount ? ';' : ',';
    }

    private function stripUtf8Bom(string $text): string
    {
        return str_starts_with($text, "\xEF\xBB\xBF") ? substr($text, 3) : $text;
    }

    /**
     * @param  array<int, string|null>  $values
     */
    private function isEmptyRow(array $values): bool
    {
        foreach ($values as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }
}
