<?php

namespace App\Services\TendikImport;

use App\Services\GuruImport\GuruSpreadsheetParser;

class TendikSpreadsheetParser extends GuruSpreadsheetParser
{
    /**
     * @param  array<int, string>  $rawHeaders
     * @return array<string, int>
     */
    public function mapHeaders(array $rawHeaders): array
    {
        $lookup = TendikImportSchema::aliasLookup();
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
        $extracted = TendikImportSchema::DEFAULT_ROW_DATA;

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
        $nameSet = TendikImportSchema::nameMarkerSet();
        $markerSet = TendikImportSchema::tendikMarkerSet();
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

    public function isFooterOrSignatureRow(string $namaLengkap): bool
    {
        $namaLower = strtolower($namaLengkap);
        foreach (TendikImportSchema::IGNORED_NAME_PREFIXES as $prefix) {
            if (str_starts_with($namaLower, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
