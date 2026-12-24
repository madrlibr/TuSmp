<?php

namespace App\Services\GuruImport;

use App\Models\User;
use App\Support\SchoolProfile;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class GuruImportTemplateBuilder
{
    /**
     * Generate berkas template Excel (.xlsx) Import Data Guru & PTK.
     */
    public function generateXlsx(?User $user = null): string
    {
        $meta = $this->resolveSchoolMetadata($user);
        $headers = GuruImportSchema::HEADERS;
        $sampleRow = GuruImportSchema::SAMPLE_ROW;

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Guru');

        $sheet->setCellValue('A1', 'Daftar Guru & Tenaga Kependidikan');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(11)->getColor()->setARGB('FF000000');

        $sheet->setCellValue('A2', 'Sekolah');
        $sheet->setCellValue('B2', $meta['school_name']);
        $sheet->getStyle('A2')->getFont()->setBold(true)->getColor()->setARGB('FF000000');

        $sheet->setCellValue('A3', 'Alamat');
        $sheet->setCellValue('B3', $meta['school_address']);

        $sheet->setCellValue('A4', 'Tanggal Unduh: '.$meta['download_date']);
        $sheet->setCellValue('D4', "Pengunduh: {$meta['downloader_name']} ({$meta['downloader_email']})");

        $colCount = count($headers);

        for ($c = 1; $c <= $colCount; $c++) {
            $colLetter = Coordinate::stringFromColumnIndex($c);
            $header = $headers[$c - 1];
            $sample = $sampleRow[$c - 1] ?? '';

            $sheet->setCellValue($colLetter.'5', $header);
            $sheet->setCellValueExplicit($colLetter.'6', $sample, DataType::TYPE_STRING);

            $maxLen = max(strlen($header), strlen($sample));
            $sheet->getColumnDimension($colLetter)->setWidth(max(10, min(32, $maxLen + 4)));
        }

        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $headerRange = "A5:{$lastCol}5";

        $sheet->getStyle($headerRange)->getFont()->setBold(true)->setSize(10)->getColor()->setARGB('FF0F172A');
        $sheet->getStyle($headerRange)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFEEF3FF');
        $sheet->getStyle($headerRange)->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);

        $sheet->getStyle($headerRange)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setARGB('FF94A3B8');

        $sheet->getStyle("A6:{$lastCol}6")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setARGB('FFCBD5E1');

        $sheet->freezePane('A6');

        $sheet->getRowDimension(1)->setRowHeight(22);
        $sheet->getRowDimension(2)->setRowHeight(18);
        $sheet->getRowDimension(3)->setRowHeight(18);
        $sheet->getRowDimension(4)->setRowHeight(18);
        $sheet->getRowDimension(5)->setRowHeight(26);
        $sheet->getRowDimension(6)->setRowHeight(20);

        $tempFile = tempnam(sys_get_temp_dir(), 'guru_template_').'.xlsx';
        try {
            $writer = new Xlsx($spreadsheet);
            $writer->setPreCalculateFormulas(false);
            $writer->save($tempFile);
        } finally {
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        }

        return $tempFile;
    }

    /**
     * Generate isi template CSV Import Data Guru dengan UTF-8 BOM.
     */
    public function generateCsv(?User $user = null): string
    {
        $meta = $this->resolveSchoolMetadata($user);

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");

        fputcsv($handle, ['Daftar Guru & Tenaga Kependidikan']);
        fputcsv($handle, ['Sekolah', $meta['school_name']]);
        fputcsv($handle, ['Alamat', $meta['school_address']]);
        fputcsv($handle, ['Tanggal Unduh: '.$meta['download_date'], '', '', "Pengunduh: {$meta['downloader_name']} ({$meta['downloader_email']})"]);
        fputcsv($handle, GuruImportSchema::HEADERS);
        fputcsv($handle, GuruImportSchema::SAMPLE_ROW);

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
        $profil = SchoolProfile::get();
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
