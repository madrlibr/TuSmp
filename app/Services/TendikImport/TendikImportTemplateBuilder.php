<?php

namespace App\Services\TendikImport;

use App\Models\ProfilSekolah;
use App\Models\User;
use App\Support\StudentSpreadsheetHelper;

class TendikImportTemplateBuilder
{
    /**
     * Generate berkas template Excel (.xlsx) Import Data Tendik.
     */
    public function generateXlsx(?User $user = null): string
    {
        $meta = $this->resolveSchoolMetadata($user);
        $headers = TendikImportSchema::HEADERS;
        $sampleRow = TendikImportSchema::SAMPLE_ROW;

        $rows = [
            ['Daftar Tenaga Kependidikan (Tendik)'],
            ['Sekolah', $meta['school_name']],
            ['Alamat', $meta['school_address']],
            ['Tanggal Unduh: '.$meta['download_date'], '', '', "Pengunduh: {$meta['downloader_name']} ({$meta['downloader_email']})"],
            $headers,
            $sampleRow,
        ];

        $path = StudentSpreadsheetHelper::createXlsxFile($rows, 4);
        $finalPath = $path.'.xlsx';
        rename($path, $finalPath);

        return $finalPath;
    }

    /**
     * Generate isi template CSV Import Data Tendik dengan UTF-8 BOM.
     */
    public function generateCsv(?User $user = null): string
    {
        $meta = $this->resolveSchoolMetadata($user);

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");

        fputcsv($handle, ['Daftar Tenaga Kependidikan (Tendik)']);
        fputcsv($handle, ['Sekolah', $meta['school_name']]);
        fputcsv($handle, ['Alamat', $meta['school_address']]);
        fputcsv($handle, ['Tanggal Unduh: '.$meta['download_date'], '', '', "Pengunduh: {$meta['downloader_name']} ({$meta['downloader_email']})"]);
        fputcsv($handle, TendikImportSchema::HEADERS);
        fputcsv($handle, TendikImportSchema::SAMPLE_ROW);

        rewind($handle);
        $csvContent = stream_get_contents($handle) ?: '';
        fclose($handle);

        return $csvContent;
    }

    /**
     * @return array{school_name: string, school_address: string, downloader_name: string, downloader_email: string, download_date: string}
     */
    protected function resolveSchoolMetadata(?User $user = null): array
    {
        $profil = ProfilSekolah::first();
        $currentUser = $user ?? auth()->user();

        return [
            'school_name' => $profil?->nama_sekolah ?: 'Sekolah',
            'school_address' => $profil?->alamat_lengkap ?: ($profil?->lokasi ?: '-'),
            'downloader_name' => $currentUser?->name ?? 'Administrator',
            'downloader_email' => $currentUser?->email ?? 'admin@sekolah.sch.id',
            'download_date' => now()->format('Y-m-d H:i:s'),
        ];
    }
}
