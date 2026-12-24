<?php

namespace App\Services\GuruImport;

use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use ZipArchive;

class GuruSpreadsheetParser
{
    /**
     * Baca baris mentah dari berkas berdasarkan ekstensi (.xlsx, .xls, .csv).
     *
     * @return array<int, array<int, string>>
     */
    public function readRawRows(UploadedFile|string $file): array
    {
        $filePath = $file instanceof UploadedFile ? $file->getRealPath() : $file;
        $originalName = $file instanceof UploadedFile ? $file->getClientOriginalName() : $file;
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if ($extension === 'xlsx') {
            return $this->parseXlsxFast($filePath);
        }

        if ($extension === 'xls') {
            return $this->parseWithPhpSpreadsheet($filePath);
        }

        return $this->parseCsv($filePath);
    }

    /**
     * Baca berkas .xlsx langsung melalui XML di dalam ZipArchive dengan fallback PhpSpreadsheet.
     *
     * @return array<int, array<int, string>>
     */
    public function parseXlsxFast(string $filePath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            return $this->parseWithPhpSpreadsheet($filePath);
        }

        try {
            $sharedStrings = [];
            $stringsXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($stringsXml !== false) {
                $xml = @simplexml_load_string($stringsXml);
                if ($xml) {
                    foreach ($xml->si as $val) {
                        if (isset($val->t)) {
                            $sharedStrings[] = (string) $val->t;
                        } elseif (isset($val->r)) {
                            $str = '';
                            foreach ($val->r as $run) {
                                $str .= (string) $run->t;
                            }
                            $sharedStrings[] = $str;
                        } else {
                            $sharedStrings[] = '';
                        }
                    }
                }
            }

            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            if ($sheetXml === false) {
                for ($i = 1; $i <= 5; $i++) {
                    $sheetXml = $zip->getFromName("xl/worksheets/sheet{$i}.xml");
                    if ($sheetXml !== false) {
                        break;
                    }
                }
            }
        } finally {
            $zip->close();
        }

        if ($sheetXml === false) {
            return $this->parseWithPhpSpreadsheet($filePath);
        }

        $xml = @simplexml_load_string($sheetXml);
        if (! $xml || ! isset($xml->sheetData)) {
            return $this->parseWithPhpSpreadsheet($filePath);
        }

        $rows = [];
        foreach ($xml->sheetData->row as $row) {
            $rowData = [];
            $hasNonEmpty = false;

            foreach ($row->c as $cell) {
                $type = (string) $cell['t'];
                $val = isset($cell->v) ? (string) $cell->v : '';

                if ($type === 's') {
                    $cellValue = $sharedStrings[(int) $val] ?? '';
                } elseif ($type === 'inlineStr') {
                    if (isset($cell->is->t)) {
                        $cellValue = (string) $cell->is->t;
                    } elseif (isset($cell->is->r)) {
                        $cellValue = '';
                        foreach ($cell->is->r as $run) {
                            $cellValue .= (string) $run->t;
                        }
                    } else {
                        $cellValue = '';
                    }
                } else {
                    $cellValue = $val;
                }

                $trimmed = trim($cellValue);
                if ($trimmed !== '') {
                    $hasNonEmpty = true;
                }

                $cellRef = (string) $cell['r'];
                $colLetters = preg_replace('/[0-9]+/', '', $cellRef);
                $colIndex = $colLetters !== ''
                    ? $this->columnLetterToIndex($colLetters)
                    : count($rowData);

                $rowData[$colIndex] = $trimmed;
            }

            if ($hasNonEmpty && ! empty($rowData)) {
                $maxIndex = max(array_keys($rowData));
                $normalizedRow = [];
                for ($c = 0; $c <= $maxIndex; $c++) {
                    $normalizedRow[$c] = $rowData[$c] ?? '';
                }
                $rows[] = $normalizedRow;
            }
        }

        return $rows;
    }

    /**
     * Baca berkas .xls atau fallback .xlsx menggunakan PhpSpreadsheet ReadDataOnly.
     *
     * @return array<int, array<int, string>>
     */
    public function parseWithPhpSpreadsheet(string $filePath): array
    {
        $reader = IOFactory::createReaderForFile($filePath);
        if (method_exists($reader, 'setReadDataOnly')) {
            $reader->setReadDataOnly(true);
        }
        if (method_exists($reader, 'setReadEmptyCells')) {
            $reader->setReadEmptyCells(false);
        }

        $spreadsheet = $reader->load($filePath);
        try {
            $rawSheetRows = $spreadsheet->getActiveSheet()->toArray('', false, false, false);
        } finally {
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        }

        $rows = [];
        foreach ($rawSheetRows as $row) {
            $normalized = array_map(static function ($cell): string {
                if ($cell === null || $cell === '') {
                    return '';
                }
                if (is_float($cell) && floor($cell) == $cell) {
                    return number_format($cell, 0, '', '');
                }

                return trim((string) $cell);
            }, $row);

            if (! $this->isEmptyRow($normalized)) {
                $rows[] = $normalized;
            }
        }

        return $rows;
    }

    /**
     * Baca berkas CSV dengan deteksi otomatis UTF-8 BOM dan pemisah (koma, titik koma, tab).
     *
     * @return array<int, array<int, string>>
     */
    public function parseCsv(string $filePath): array
    {
        $handle = fopen($filePath, 'r');
        if (! $handle) {
            throw new \RuntimeException('Tidak dapat membuka berkas CSV.');
        }

        try {
            $sampleChunk = fread($handle, 8192) ?: '';
            rewind($handle);

            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") {
                rewind($handle);
            }

            $delimiter = $this->detectCsvDelimiter($sampleChunk);

            $rows = [];
            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $normalized = array_map(static fn ($cell) => trim((string) $cell), $row);
                if (! $this->isEmptyRow($normalized)) {
                    $rows[] = $normalized;
                }
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    protected function detectCsvDelimiter(string $sample): string
    {
        $cleaned = preg_replace('/"[^"]*"/', '', $sample) ?? $sample;
        $commaCount = substr_count($cleaned, ',');
        $semicolonCount = substr_count($cleaned, ';');
        $tabCount = substr_count($cleaned, "\t");

        if ($tabCount > $commaCount && $tabCount > $semicolonCount) {
            return "\t";
        }

        if ($semicolonCount > $commaCount && $semicolonCount > $tabCount) {
            return ';';
        }

        return ',';
    }

    /**
     * Deteksi baris judul tabel guru secara otomatis (melewati baris kop sekolah di atas).
     *
     * @param  array<int, array<int, string>>  $rows
     * @return array{0: array<string, int>, 1: array<int, array<int, string>>, 2: int}
     */
    public function resolveHeadersAndData(array $rows): array
    {
        if (empty($rows)) {
            return [[], [], 0];
        }

        $headerIndex = -1;
        $maxScan = min(count($rows), 30);

        for ($i = 0; $i < $maxScan; $i++) {
            if ($this->isMainHeaderCandidate($rows[$i])) {
                $headerIndex = $i;
                break;
            }
        }

        if ($headerIndex === -1) {
            for ($i = 0; $i < $maxScan; $i++) {
                if (! $this->isEmptyRow($rows[$i])) {
                    $headerIndex = $i;
                    break;
                }
            }
        }

        if ($headerIndex === -1) {
            $headerIndex = 0;
        }

        $headerRow = $rows[$headerIndex];
        $headerOffset = $headerIndex + 1;
        $dataRows = array_slice($rows, $headerIndex + 1);

        return [$this->mapHeaders($headerRow), $dataRows, $headerOffset];
    }

    /**
     * @param  array<int, string>  $rawHeaders
     * @return array<string, int>
     */
    public function mapHeaders(array $rawHeaders): array
    {
        $lookup = GuruImportSchema::aliasLookup();
        $map = [];

        foreach ($rawHeaders as $index => $raw) {
            $cleaned = preg_replace('/[^a-z0-9]/', '', strtolower(trim((string) $raw))) ?? '';
            if ($cleaned !== '' && isset($lookup[$cleaned]) && ! isset($map[$lookup[$cleaned]])) {
                $map[$lookup[$cleaned]] = $index;
            }
        }

        return $map;
    }

    /**
     * @param  array<int, string>  $row
     * @param  array<string, int>  $headerMap
     * @return array<string, string>
     */
    public function extractRowData(array $row, array $headerMap): array
    {
        $extracted = GuruImportSchema::DEFAULT_ROW_DATA;

        foreach ($headerMap as $key => $index) {
            if (isset($row[$index])) {
                $extracted[$key] = trim((string) $row[$index]);
            }
        }

        return $extracted;
    }

    /**
     * @param  array<int, string>  $row
     */
    protected function isMainHeaderCandidate(array $row): bool
    {
        $nameSet = GuruImportSchema::nameMarkerSet();
        $markerSet = GuruImportSchema::guruMarkerSet();
        $hasNameColumn = false;
        $markerMatches = 0;

        foreach ($row as $cell) {
            $cellClean = preg_replace('/[^a-z0-9]/', '', strtolower(trim((string) $cell))) ?? '';
            if ($cellClean === '') {
                continue;
            }

            if (isset($nameSet[$cellClean])) {
                $hasNameColumn = true;
            }

            if (isset($markerSet[$cellClean])) {
                $markerMatches++;
            }
        }

        return $hasNameColumn && $markerMatches >= 1;
    }

    /**
     * @param  array<int, mixed>  $row
     */
    public function isEmptyRow(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    public function isFooterOrSignatureRow(string $namaLengkap): bool
    {
        $namaLower = strtolower($namaLengkap);
        foreach (GuruImportSchema::IGNORED_NAME_PREFIXES as $prefix) {
            if (str_starts_with($namaLower, $prefix)) {
                return true;
            }
        }

        return false;
    }

    protected function columnLetterToIndex(string $col): int
    {
        $col = strtoupper($col);
        $len = strlen($col);
        $index = 0;

        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($col[$i]) - 64);
        }

        return max(0, $index - 1);
    }
}
