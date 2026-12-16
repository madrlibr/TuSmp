<?php

namespace App\Support;

use App\Models\Kelas;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Generator;
use Illuminate\Support\Collection;
use RuntimeException;
use SimpleXMLElement;
use XMLReader;
use ZipArchive;

class StudentSpreadsheetHelper
{
    public const EXPORT_HEADER_ROW_INDEX = 4;

    public const EXPORT_HEADER_ROW_COUNT = 2;

    /**
     * Exact Dapodik "Daftar Peserta Didik" template & export column schema (66 columns: No + 65 data cols).
     *
     * @var list<array{label: string, group: ?string, subLabel: ?string, field: ?string, width: int}>
     */
    public const TEMPLATE_LAYOUT = [
        ['label' => 'No', 'group' => null, 'subLabel' => null, 'field' => '_no', 'width' => 6],
        ['label' => 'Nama', 'group' => null, 'subLabel' => null, 'field' => 'nama', 'width' => 28],
        ['label' => 'NIPD', 'group' => null, 'subLabel' => null, 'field' => 'nipd', 'width' => 15],
        ['label' => 'JK', 'group' => null, 'subLabel' => null, 'field' => 'jenis_kelamin', 'width' => 6],
        ['label' => 'NISN', 'group' => null, 'subLabel' => null, 'field' => 'nisn', 'width' => 15],
        ['label' => 'Tempat Lahir', 'group' => null, 'subLabel' => null, 'field' => 'tempat_lahir', 'width' => 18],
        ['label' => 'Tanggal Lahir', 'group' => null, 'subLabel' => null, 'field' => 'tanggal_lahir', 'width' => 15],
        ['label' => 'NIK', 'group' => null, 'subLabel' => null, 'field' => 'nik', 'width' => 20],
        ['label' => 'Agama', 'group' => null, 'subLabel' => null, 'field' => 'agama', 'width' => 15],
        ['label' => 'Alamat', 'group' => null, 'subLabel' => null, 'field' => 'alamat', 'width' => 28],
        ['label' => 'RT', 'group' => null, 'subLabel' => null, 'field' => 'rt', 'width' => 6],
        ['label' => 'RW', 'group' => null, 'subLabel' => null, 'field' => 'rw', 'width' => 6],
        ['label' => 'Dusun', 'group' => null, 'subLabel' => null, 'field' => 'dusun', 'width' => 16],
        ['label' => 'Kelurahan', 'group' => null, 'subLabel' => null, 'field' => 'kelurahan', 'width' => 18],
        ['label' => 'Kecamatan', 'group' => null, 'subLabel' => null, 'field' => 'kecamatan', 'width' => 18],
        ['label' => 'Kode Pos', 'group' => null, 'subLabel' => null, 'field' => 'kode_pos', 'width' => 11],
        ['label' => 'Jenis Tinggal', 'group' => null, 'subLabel' => null, 'field' => 'tinggal_dengan', 'width' => 18],
        ['label' => 'Alat Transportasi', 'group' => null, 'subLabel' => null, 'field' => 'alat_transportasi', 'width' => 18],
        ['label' => 'Telepon', 'group' => null, 'subLabel' => null, 'field' => null, 'width' => 15],
        ['label' => 'HP', 'group' => null, 'subLabel' => null, 'field' => 'no_telepon', 'width' => 16],
        ['label' => 'E-Mail', 'group' => null, 'subLabel' => null, 'field' => 'email', 'width' => 22],
        ['label' => 'SKHUN', 'group' => null, 'subLabel' => null, 'field' => null, 'width' => 16],
        ['label' => 'Penerima KPS', 'group' => null, 'subLabel' => null, 'field' => null, 'width' => 14],
        ['label' => 'No. KPS', 'group' => null, 'subLabel' => null, 'field' => null, 'width' => 16],

        // Data Ayah (cols 24..29)
        ['label' => 'Data Ayah', 'group' => 'Data Ayah', 'subLabel' => 'Nama', 'field' => 'ayah_nama', 'width' => 22],
        ['label' => '', 'group' => 'Data Ayah', 'subLabel' => 'Tahun Lahir', 'field' => 'ayah_tahun_lahir', 'width' => 13],
        ['label' => '', 'group' => 'Data Ayah', 'subLabel' => 'Jenjang Pendidikan', 'field' => 'ayah_pendidikan', 'width' => 20],
        ['label' => '', 'group' => 'Data Ayah', 'subLabel' => 'Pekerjaan', 'field' => 'ayah_pekerjaan', 'width' => 18],
        ['label' => '', 'group' => 'Data Ayah', 'subLabel' => 'Penghasilan', 'field' => 'ayah_penghasilan_per_bulan', 'width' => 18],
        ['label' => '', 'group' => 'Data Ayah', 'subLabel' => 'NIK', 'field' => 'ayah_nik', 'width' => 19],

        // Data Ibu (cols 30..35)
        ['label' => 'Data Ibu', 'group' => 'Data Ibu', 'subLabel' => 'Nama', 'field' => 'ibu_nama', 'width' => 22],
        ['label' => '', 'group' => 'Data Ibu', 'subLabel' => 'Tahun Lahir', 'field' => 'ibu_tahun_lahir', 'width' => 13],
        ['label' => '', 'group' => 'Data Ibu', 'subLabel' => 'Jenjang Pendidikan', 'field' => 'ibu_pendidikan', 'width' => 20],
        ['label' => '', 'group' => 'Data Ibu', 'subLabel' => 'Pekerjaan', 'field' => 'ibu_pekerjaan', 'width' => 18],
        ['label' => '', 'group' => 'Data Ibu', 'subLabel' => 'Penghasilan', 'field' => 'ibu_penghasilan_per_bulan', 'width' => 18],
        ['label' => '', 'group' => 'Data Ibu', 'subLabel' => 'NIK', 'field' => 'ibu_nik', 'width' => 19],

        // Data Wali (cols 36..41)
        ['label' => 'Data Wali', 'group' => 'Data Wali', 'subLabel' => 'Nama', 'field' => 'wali_nama', 'width' => 22],
        ['label' => '', 'group' => 'Data Wali', 'subLabel' => 'Tahun Lahir', 'field' => 'wali_tahun_lahir', 'width' => 13],
        ['label' => '', 'group' => 'Data Wali', 'subLabel' => 'Jenjang Pendidikan', 'field' => 'wali_pendidikan', 'width' => 20],
        ['label' => '', 'group' => 'Data Wali', 'subLabel' => 'Pekerjaan', 'field' => 'wali_pekerjaan', 'width' => 18],
        ['label' => '', 'group' => 'Data Wali', 'subLabel' => 'Penghasilan', 'field' => 'wali_penghasilan_per_bulan', 'width' => 18],
        ['label' => '', 'group' => 'Data Wali', 'subLabel' => 'NIK', 'field' => 'wali_nik', 'width' => 19],

        ['label' => 'Rombel Saat Ini', 'group' => null, 'subLabel' => null, 'field' => 'kelas', 'width' => 16],
        ['label' => 'No Peserta Ujian Nasional', 'group' => null, 'subLabel' => null, 'field' => null, 'width' => 24],
        ['label' => 'No Seri Ijazah', 'group' => null, 'subLabel' => null, 'field' => 'nomor_sttb', 'width' => 18],
        ['label' => 'Penerima KIP', 'group' => null, 'subLabel' => null, 'field' => 'penerima_kip', 'width' => 14],
        ['label' => 'Nomor KIP', 'group' => null, 'subLabel' => null, 'field' => 'nomor_kip', 'width' => 16],
        ['label' => 'Nama di KIP', 'group' => null, 'subLabel' => null, 'field' => 'nama_di_kip', 'width' => 20],
        ['label' => 'Nomor KKS', 'group' => null, 'subLabel' => null, 'field' => null, 'width' => 16],
        ['label' => 'No Registrasi Akta Lahir', 'group' => null, 'subLabel' => null, 'field' => 'no_registrasi_akta_lahir', 'width' => 22],
        ['label' => 'Bank', 'group' => null, 'subLabel' => null, 'field' => 'bank', 'width' => 14],
        ['label' => 'Nomor Rekening Bank', 'group' => null, 'subLabel' => null, 'field' => 'nomor_rekening_bank', 'width' => 20],
        ['label' => 'Rekening Atas Nama', 'group' => null, 'subLabel' => null, 'field' => 'rekening_atas_nama', 'width' => 20],
        ['label' => 'Layak PIP (usulan dari sekolah)', 'group' => null, 'subLabel' => null, 'field' => 'layak_pip', 'width' => 24],
        ['label' => 'Alasan Layak PIP', 'group' => null, 'subLabel' => null, 'field' => 'alasan_layak_pip', 'width' => 20],
        ['label' => 'Kebutuhan Khusus', 'group' => null, 'subLabel' => null, 'field' => 'kelainan_jasmani', 'width' => 18],
        ['label' => 'Sekolah Asal', 'group' => null, 'subLabel' => null, 'field' => 'tamatan_sd_mi', 'width' => 20],
        ['label' => 'Anak ke-berapa', 'group' => null, 'subLabel' => null, 'field' => 'anak_ke', 'width' => 15],
        ['label' => 'Lintang', 'group' => null, 'subLabel' => null, 'field' => null, 'width' => 14],
        ['label' => 'Bujur', 'group' => null, 'subLabel' => null, 'field' => null, 'width' => 14],
        ['label' => 'No KK', 'group' => null, 'subLabel' => null, 'field' => 'no_kk', 'width' => 20],
        ['label' => 'Berat Badan', 'group' => null, 'subLabel' => null, 'field' => 'berat_badan_kg', 'width' => 13],
        ['label' => 'Tinggi Badan', 'group' => null, 'subLabel' => null, 'field' => 'tinggi_badan_cm', 'width' => 13],
        ['label' => 'Lingkar Kepala', 'group' => null, 'subLabel' => null, 'field' => 'lingkar_kepala_cm', 'width' => 15],
        ['label' => "Jml. Saudara\nKandung", 'group' => null, 'subLabel' => null, 'field' => 'jumlah_saudara_kandung', 'width' => 15],
        ['label' => "Jarak Rumah\nke Sekolah (KM)", 'group' => null, 'subLabel' => null, 'field' => 'jarak_ke_sekolah_km', 'width' => 18],
    ];

    /**
     * Ordered importable Student model columns: field key => human-readable header label.
     *
     * @var array<string, string>
     */
    public const COLUMNS = [
        'nama' => 'Nama',
        'nipd' => 'NIPD',
        'jenis_kelamin' => 'JK',
        'nisn' => 'NISN',
        'tempat_lahir' => 'Tempat Lahir',
        'tanggal_lahir' => 'Tanggal Lahir',
        'nik' => 'NIK',
        'no_kk' => 'No KK',
        'no_registrasi_akta_lahir' => 'No Registrasi Akta Lahir',
        'agama' => 'Agama',
        'alamat' => 'Alamat',
        'rt' => 'RT',
        'rw' => 'RW',
        'dusun' => 'Dusun',
        'kelurahan' => 'Kelurahan',
        'kecamatan' => 'Kecamatan',
        'kode_pos' => 'Kode Pos',
        'tinggal_dengan' => 'Jenis Tinggal',
        'alat_transportasi' => 'Alat Transportasi',
        'kelas' => 'Kelas',
        'no_telepon' => 'No Telepon / HP',
        'email' => 'E-Mail',
        'jarak_ke_sekolah_km' => 'Jarak ke Sekolah (km)',
        'nama_panggilan' => 'Nama Panggilan',
        'kewarganegaraan' => 'Kewarganegaraan',
        'anak_ke' => 'Anak Ke',
        'jumlah_saudara_kandung' => 'Jumlah Saudara Kandung',
        'jumlah_saudara_tiri' => 'Jumlah Saudara Tiri',
        'jumlah_saudara_angkat' => 'Jumlah Saudara Angkat',
        'status_anak' => 'Status Anak',
        'bahasa_sehari_hari' => 'Bahasa Sehari-hari',
        'golongan_darah' => 'Golongan Darah',
        'penyakit_pernah_diderita' => 'Penyakit Pernah Diderita',
        'kelainan_jasmani' => 'Kelainan Jasmani',
        'tinggi_badan_cm' => 'Tinggi Badan (cm)',
        'berat_badan_kg' => 'Berat Badan (kg)',
        'lingkar_kepala_cm' => 'Lingkar Kepala (cm)',
        'tamatan_sd_mi' => 'Tamatan SD/MI',
        'tanggal_lulus_sd' => 'Tanggal Lulus SD',
        'nomor_sttb' => 'Nomor STTB',
        'lama_belajar' => 'Lama Belajar',
        'pindahan_dari_sekolah' => 'Pindahan Dari Sekolah',
        'alasan_pindahan' => 'Alasan Pindahan',
        'tanggal_diterima' => 'Tanggal Diterima',
        'penerima_kip' => 'Penerima KIP',
        'nomor_kip' => 'Nomor KIP',
        'nama_di_kip' => 'Nama di KIP',
        'layak_pip' => 'Layak PIP (usulan dari sekolah)',
        'alasan_layak_pip' => 'Alasan Layak PIP',
        'bank' => 'Bank',
        'nomor_rekening_bank' => 'Nomor Rekening Bank',
        'rekening_atas_nama' => 'Rekening Atas Nama',
        'ayah_nama' => 'Nama Ayah',
        'ayah_nik' => 'NIK Ayah',
        'ayah_tempat_lahir' => 'Tempat Lahir Ayah',
        'ayah_tanggal_lahir' => 'Tanggal Lahir Ayah',
        'ayah_tahun_lahir' => 'Tahun Lahir Ayah',
        'ayah_agama' => 'Agama Ayah',
        'ayah_pendidikan' => 'Pendidikan Ayah',
        'ayah_pekerjaan' => 'Pekerjaan Ayah',
        'ayah_penghasilan_per_bulan' => 'Penghasilan Ayah',
        'ayah_alamat' => 'Alamat Ayah',
        'ayah_no_wa' => 'No WA Ayah',
        'ayah_status_hidup' => 'Status Ayah',
        'ayah_tahun_meninggal' => 'Tahun Meninggal Ayah',
        'ibu_nama' => 'Nama Ibu',
        'ibu_nik' => 'NIK Ibu',
        'ibu_tempat_lahir' => 'Tempat Lahir Ibu',
        'ibu_tanggal_lahir' => 'Tanggal Lahir Ibu',
        'ibu_tahun_lahir' => 'Tahun Lahir Ibu',
        'ibu_agama' => 'Agama Ibu',
        'ibu_pendidikan' => 'Pendidikan Ibu',
        'ibu_pekerjaan' => 'Pekerjaan Ibu',
        'ibu_penghasilan_per_bulan' => 'Penghasilan Ibu',
        'ibu_alamat' => 'Alamat Ibu',
        'ibu_no_wa' => 'No WA Ibu',
        'ibu_status_hidup' => 'Status Ibu',
        'ibu_tahun_meninggal' => 'Tahun Meninggal Ibu',
        'wali_nama' => 'Nama Wali',
        'wali_nik' => 'NIK Wali',
        'wali_tempat_lahir' => 'Tempat Lahir Wali',
        'wali_tanggal_lahir' => 'Tanggal Lahir Wali',
        'wali_tahun_lahir' => 'Tahun Lahir Wali',
        'wali_agama' => 'Agama Wali',
        'wali_kewarganegaraan' => 'Kewarganegaraan Wali',
        'wali_pendidikan' => 'Pendidikan Wali',
        'wali_pekerjaan' => 'Pekerjaan Wali',
        'wali_penghasilan_per_bulan' => 'Penghasilan Wali',
        'wali_alamat' => 'Alamat Wali',
        'wali_no_wa' => 'No WA Wali',
        'kegemaran_kesenian' => 'Kesenian',
        'kegemaran_olahraga' => 'Olah Raga',
        'prestasi_1' => 'Prestasi 1',
        'prestasi_2' => 'Prestasi 2',
        'prestasi_3' => 'Prestasi 3',
    ];

    /**
     * Build the 4 metadata preamble rows + 2-row table headers matching Daftar Peserta Didik format.
     *
     * @return list<list<string>>
     */
    private static function buildDocumentPreamble(?User $downloader = null): array
    {
        $schoolName = (string) config('school.name', 'SMPN 3 CIPATAT');
        $schoolAddress = (string) config('school.address', 'Jl. Raya Cipatat, Kec. Cipatat, Kab. Bandung Barat');
        $downloadedAt = now()->format('Y-m-d H:i:s');
        $downloaderText = $downloader
            ? $downloader->name.'('.$downloader->email.')'
            : 'Administrator(admin@tusmp.sch.id)';

        $mainHeaders = [];
        $subHeaders = [];
        foreach (self::TEMPLATE_LAYOUT as $col) {
            $mainHeaders[] = $col['label'];
            $subHeaders[] = $col['subLabel'] ?? '';
        }

        return [
            ['Daftar Peserta Didik'],
            [$schoolName],
            [$schoolAddress],
            ['Tanggal Unduh: '.$downloadedAt, '', 'Pengunduh: '.$downloaderText],
            $mainHeaders,
            $subHeaders,
        ];
    }

    /**
     * Convert a collection of Student models into exportable tabular rows with Daftar Peserta Didik header layout.
     *
     * @param  Collection<int, Student>  $students
     * @return list<list<string>>
     */
    public static function buildExportRows(Collection $students, ?User $downloader = null): array
    {
        $rows = self::buildDocumentPreamble($downloader);

        $no = 1;
        foreach ($students as $student) {
            $row = [];
            foreach (self::TEMPLATE_LAYOUT as $col) {
                $field = $col['field'];
                $row[] = match ($field) {
                    '_no' => (string) $no,
                    'email' => (string) ($student->email ?: ($student->user?->email ?? '')),
                    'ayah_tahun_lahir' => (string) ($student->ayah_tahun_lahir ?? $student->ayah_tanggal_lahir?->format('Y') ?? ''),
                    'ibu_tahun_lahir' => (string) ($student->ibu_tahun_lahir ?? $student->ibu_tanggal_lahir?->format('Y') ?? ''),
                    'wali_tahun_lahir' => (string) ($student->wali_tahun_lahir ?? $student->wali_tanggal_lahir?->format('Y') ?? ''),
                    'penerima_kip',
                    'layak_pip' => $student->{$field} ? 'Ya' : 'Tidak',
                    'kelas' => (string) ($student->kelas?->nama_kelas ?? ''),
                    'tanggal_lahir',
                    'tanggal_lulus_sd',
                    'tanggal_diterima',
                    'ayah_tanggal_lahir',
                    'ibu_tanggal_lahir',
                    'wali_tanggal_lahir' => $student->{$field}?->format('Y-m-d') ?? '',
                    null => '',
                    default => (string) ($student->{$field} ?? ''),
                };
            }
            $no++;
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Build sample template rows for import using the 66-column Daftar Peserta Didik layout.
     *
     * @return list<list<string>>
     */
    public static function buildTemplateRows(?User $downloader = null): array
    {
        $rows = self::buildDocumentPreamble($downloader);
        $sampleMap = [
            '_no' => '1',
            'nama' => 'Contoh Nama Siswa',
            'nipd' => '',
            'jenis_kelamin' => 'L',
            'nisn' => '0135482911',
            'tempat_lahir' => 'Bandung Barat',
            'tanggal_lahir' => '2013-05-14',
            'nik' => '3217011405130002',
            'agama' => 'Islam',
            'alamat' => 'Kp. Cipatat',
            'rt' => '001',
            'rw' => '002',
            'dusun' => 'Cipatat',
            'kelurahan' => 'Cipatat',
            'kecamatan' => 'Cipatat',
            'kode_pos' => '40554',
            'tinggal_dengan' => 'Orang Tua',
            'no_telepon' => '081234567890',
            'ayah_nama' => 'Nama Ayah',
            'ayah_pendidikan' => 'SMA / SMK / Sederajat',
            'ayah_pekerjaan' => 'Wiraswasta',
            'ayah_penghasilan_per_bulan' => '1 jt–2 jt',
            'ibu_nama' => 'Nama Ibu',
            'ibu_pendidikan' => 'SMA / SMK / Sederajat',
            'ibu_pekerjaan' => 'Ibu Rumah Tangga',
            'ibu_penghasilan_per_bulan' => '<500 rb',
            'kelas' => Kelas::query()->orderBy('nama_kelas')->value('nama_kelas') ?? 'VII A',
            'tamatan_sd_mi' => 'SDN 1 Cipatat',
            'anak_ke' => '1',
            'berat_badan_kg' => '45',
            'tinggi_badan_cm' => '152',
            'lingkar_kepala_cm' => '54',
            'jumlah_saudara_kandung' => '1',
            'jarak_ke_sekolah_km' => '1.5',
        ];

        $sampleRow = [];
        foreach (self::TEMPLATE_LAYOUT as $col) {
            $field = $col['field'];
            $sampleRow[] = $field !== null ? ($sampleMap[$field] ?? '') : '';
        }

        $rows[] = $sampleRow;

        return $rows;
    }

    /**
     * Generate a UTF-8 BOM CSV string from rows.
     *
     * @param  list<list<string>>  $rows
     */
    public static function toCsvString(array $rows): string
    {
        $handle = fopen('php://temp', 'w+b');
        if ($handle === false) {
            throw new RuntimeException('Gagal membuat stream CSV.');
        }

        fwrite($handle, "\xEF\xBB\xBF");
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv === false ? '' : $csv;
    }

    /**
     * Generate a valid native XLSX file binary at a temporary path and return the path.
     *
     * @param  list<list<string>>  $rows
     */
    public static function createXlsxFile(array $rows, int $headerRowIndex = 0): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'tusmp_xlsx_');
        if ($tempPath === false) {
            throw new RuntimeException('Gagal membuat file sementara XLSX.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tempPath, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            @unlink($tempPath);
            throw new RuntimeException('Gagal mengemas arsip XLSX.');
        }

        $zip->addFromString('[Content_Types].xml', self::contentTypesXml());
        $zip->addFromString('_rels/.rels', self::rootRelsXml());
        $zip->addFromString('xl/workbook.xml', self::workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRelsXml());
        $zip->addFromString('xl/styles.xml', self::stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', self::worksheetXml($rows, $headerRowIndex));
        $zip->close();

        return $tempPath;
    }

    /**
     * Stream rows lazily from an uploaded XLSX or CSV file without buffering the entire sheet in memory.
     *
     * @return Generator<int, list<string>>
     */
    public static function iterateRows(string $filePath, string $extension): Generator
    {
        $ext = strtolower($extension);

        return $ext === 'xlsx'
            ? self::iterateXlsxRows($filePath)
            : self::iterateCsvRows($filePath);
    }

    /**
     * Parse all rows from an uploaded XLSX or CSV file.
     *
     * @return list<list<string>>
     */
    public static function readRows(string $filePath, string $extension): array
    {
        return iterator_to_array(self::iterateRows($filePath, $extension), false);
    }

    /**
     * Map raw spreadsheet header names to canonical Student field keys (single-row or 2-row composite).
     *
     * @param  list<string>  $headerRow
     * @param  list<string>|null  $subHeaderRow
     * @return array<int, string>
     */
    public static function resolveHeaderMapping(array $headerRow, ?array $subHeaderRow = null): array
    {
        $lookup = [];
        foreach (self::COLUMNS as $key => $label) {
            $lookup[self::normalizeHeader($key)] = $key;
            $lookup[self::normalizeHeader($label)] = $key;
        }

        // Common human & Dapodik aliases
        $aliases = [
            'nisn' => 'nisn',
            'nomornisn' => 'nisn',
            'nik' => 'nik',
            'nomornik' => 'nik',
            'noktp' => 'nik',
            'nama' => 'nama',
            'namasiswa' => 'nama',
            'namapesertadidik' => 'nama',
            'namalengkap' => 'nama',
            'nipd' => 'nipd',
            'jk' => 'jenis_kelamin',
            'jeniskelamin' => 'jenis_kelamin',
            'jeniskelaminlp' => 'jenis_kelamin',
            'lp' => 'jenis_kelamin',
            'kelamin' => 'jenis_kelamin',
            'tempatlahir' => 'tempat_lahir',
            'tanggallahir' => 'tanggal_lahir',
            'tanggallahiryyyymmdd' => 'tanggal_lahir',
            'tgllahir' => 'tanggal_lahir',
            'agama' => 'agama',
            'alamat' => 'alamat',
            'rt' => 'rt',
            'rw' => 'rw',
            'dusun' => 'dusun',
            'namadusun' => 'dusun',
            'kelurahan' => 'kelurahan',
            'desa' => 'kelurahan',
            'desakelurahan' => 'kelurahan',
            'kecamatan' => 'kecamatan',
            'kodepos' => 'kode_pos',
            'jenistinggal' => 'tinggal_dengan',
            'tinggaldengan' => 'tinggal_dengan',
            'notelepon' => 'no_telepon',
            'noteleponhp' => 'no_telepon',
            'nomorteleponhp' => 'no_telepon',
            'nohp' => 'no_telepon',
            'hp' => 'no_telepon',
            'telepon' => '_telepon',
            'rombelsaatini' => 'kelas',
            'rombel' => 'kelas',
            'namakelas' => 'kelas',
            'kelas' => 'kelas',
            'noseriijazah' => 'nomor_sttb',
            'kebutuhankhusus' => 'kelainan_jasmani',
            'sekolahasal' => 'tamatan_sd_mi',
            'anakkeberapa' => 'anak_ke',
            'jmlsaudarakandung' => 'jumlah_saudara_kandung',
            'jarakrumahkesekolahkm' => 'jarak_ke_sekolah_km',
            'jarakkesekolah' => 'jarak_ke_sekolah_km',
            'tinggibadan' => 'tinggi_badan_cm',
            'beratbadan' => 'berat_badan_kg',
            'lingkarkepala' => 'lingkar_kepala_cm',
            'tanggallulussd' => 'tanggal_lulus_sd',
            'tanggallulussdyyyymmdd' => 'tanggal_lulus_sd',
            'tanggalditerima' => 'tanggal_diterima',
            'tanggalditerimayyyymmdd' => 'tanggal_diterima',
            'nomorkk' => 'no_kk',
            'aktalahir' => 'no_registrasi_akta_lahir',
            'layakpip' => 'layak_pip',
            'norek' => 'nomor_rekening_bank',
        ];

        $lookup = array_merge($aliases, $lookup);

        if ($subHeaderRow === null) {
            $mapping = [];
            foreach ($headerRow as $colIndex => $header) {
                $normalized = self::normalizeHeader($header);
                if ($normalized !== '' && isset($lookup[$normalized])) {
                    $mapping[$colIndex] = $lookup[$normalized];
                }
            }

            return $mapping;
        }

        $groupAliases = [
            'dataayah' => 'ayah',
            'ayah' => 'ayah',
            'dataibu' => 'ibu',
            'ibu' => 'ibu',
            'datawali' => 'wali',
            'wali' => 'wali',
        ];

        $subFieldMap = [
            'nama' => 'nama',
            'tahunlahir' => 'tahun_lahir',
            'nik' => 'nik',
            'jenjangpendidikan' => 'pendidikan',
            'pendidikan' => 'pendidikan',
            'pekerjaan' => 'pekerjaan',
            'penghasilan' => 'penghasilan_per_bulan',
            'penghasilanperbulan' => 'penghasilan_per_bulan',
            'nowa' => 'no_wa',
        ];

        $maxCols = max(count($headerRow), count($subHeaderRow));
        $mapping = [];
        $activeGroup = null;

        for ($colIndex = 0; $colIndex < $maxCols; $colIndex++) {
            $normMain = self::normalizeHeader((string) ($headerRow[$colIndex] ?? ''));
            $normSub = self::normalizeHeader((string) ($subHeaderRow[$colIndex] ?? ''));

            if (isset($groupAliases[$normMain])) {
                $activeGroup = $groupAliases[$normMain];
            } elseif ($normMain !== '') {
                $activeGroup = null;
            }

            if ($activeGroup !== null) {
                if ($normSub !== '' && isset($subFieldMap[$normSub])) {
                    $candidateKey = $activeGroup.'_'.$subFieldMap[$normSub];
                    if (array_key_exists($candidateKey, self::COLUMNS)) {
                        $mapping[$colIndex] = $candidateKey;
                    }
                }
                continue;
            }

            $targetNorm = $normMain !== '' ? $normMain : $normSub;
            if ($targetNorm !== '' && isset($lookup[$targetNorm])) {
                $mapping[$colIndex] = $lookup[$targetNorm];
            }
        }

        return $mapping;
    }

    /**
     * Determine whether the row immediately below the main header row is a 2-row sub-header row (Data Ayah/Ibu/Wali).
     *
     * @param  list<string>  $headerRow
     * @param  list<string>  $candidateRow
     */
    public static function isSubHeaderRow(array $headerRow, array $candidateRow): bool
    {
        $hasGroupHeader = false;
        foreach ($headerRow as $cell) {
            if (in_array(self::normalizeHeader((string) $cell), ['dataayah', 'dataibu', 'datawali'], true)) {
                $hasGroupHeader = true;
                break;
            }
        }

        if (! $hasGroupHeader) {
            return false;
        }

        $singleMapping = self::resolveHeaderMapping($headerRow);
        foreach (['nama', 'nisn', 'nik', 'tanggal_lahir'] as $requiredColKey) {
            $colIndex = array_search($requiredColKey, $singleMapping, true);
            if ($colIndex !== false && trim((string) ($candidateRow[$colIndex] ?? '')) !== '') {
                return false;
            }
        }

        $subKeywords = ['nama', 'tahunlahir', 'jenjangpendidikan', 'pekerjaan', 'penghasilan', 'nik'];
        $matches = 0;
        foreach ($candidateRow as $cell) {
            if (in_array(self::normalizeHeader((string) $cell), $subKeywords, true)) {
                $matches++;
            }
        }

        return $matches >= 2;
    }

    /**
     * Normalize a spreadsheet cell value into a Student attribute value.
     */
    public static function normalizeFieldValue(string $key, ?string $raw): mixed
    {
        $value = trim((string) $raw);
        if ($value === '') {
            return null;
        }

        return match ($key) {
            'jenis_kelamin' => match (strtoupper($value)) {
                'L', 'LAKI-LAKI', 'LAKI LAKI', 'PRIA' => 'L',
                'P', 'PEREMPUAN', 'WANITA' => 'P',
                default => null,
            },
            'tinggal_dengan' => match (strtolower($value)) {
                'bersama orang tua', 'orang tua', 'orangtua' => 'Orang Tua',
                'kost', 'di kost', 'kos' => 'Di Kost',
                'asrama', 'di asrama', 'pondok', 'panti asuhan' => 'Di Asrama',
                'wali', 'saudara', 'lainnya' => 'Saudara',
                default => $value,
            },
            'alat_transportasi' => self::normalizeTransportOption($value),
            'penerima_kip',
            'layak_pip' => match (strtolower($value)) {
                'ya', 'y', 'yes', '1', 'true', 'penerima', 'layak' => true,
                default => false,
            },
            'ayah_pendidikan',
            'ibu_pendidikan',
            'wali_pendidikan' => self::normalizeEducationOption($value),
            'ayah_penghasilan_per_bulan',
            'ibu_penghasilan_per_bulan',
            'wali_penghasilan_per_bulan' => self::normalizeIncomeOption($value),
            'tanggal_lahir',
            'tanggal_lulus_sd',
            'tanggal_diterima',
            'ayah_tanggal_lahir',
            'ibu_tanggal_lahir',
            'wali_tanggal_lahir' => self::parseDateValue($value),
            'anak_ke',
            'jumlah_saudara_kandung',
            'jumlah_saudara_tiri',
            'jumlah_saudara_angkat',
            'ayah_tahun_lahir',
            'ibu_tahun_lahir',
            'wali_tahun_lahir',
            'ayah_tahun_meninggal',
            'ibu_tahun_meninggal' => is_numeric($value) ? (int) $value : null,
            'jarak_ke_sekolah_km',
            'tinggi_badan_cm',
            'berat_badan_kg',
            'lingkar_kepala_cm' => is_numeric(str_replace(',', '.', $value))
                ? (float) str_replace(',', '.', $value)
                : null,
            'email' => filter_var(strtolower($value), FILTER_VALIDATE_EMAIL) ? strtolower($value) : null,
            default => $value,
        };
    }

    private static function normalizeTransportOption(string $value): string
    {
        $lower = strtolower(trim($value));

        return match (true) {
            str_contains($lower, 'jalan') => 'Jalan Kaki',
            str_contains($lower, 'sepeda motor') || str_contains($lower, 'motor') => 'Sepeda Motor',
            str_contains($lower, 'sepeda') => 'Sepeda',
            str_contains($lower, 'angkutan') || str_contains($lower, 'angkot') || str_contains($lower, 'pete') => 'Angkutan Umum',
            str_contains($lower, 'antar jemput') || str_contains($lower, 'jemputan') => 'Antar Jemput Sekolah',
            str_contains($lower, 'mobil') || str_contains($lower, 'pribadi') => 'Kendaraan Pribadi',
            str_contains($lower, 'ojek') => 'Ojek',
            in_array($value, Student::ALAT_TRANSPORTASI_OPTIONS, true) => $value,
            default => 'Lainnya',
        };
    }

    private static function normalizeEducationOption(string $value): string
    {
        $lower = strtolower(trim($value));

        return match (true) {
            str_contains($lower, 'tidak sekolah') => 'Tidak Sekolah',
            str_contains($lower, 'putus sd') || $lower === 'sd' || str_contains($lower, 'sd / sederajat') => 'SD / Sederajat',
            $lower === 'smp' || str_contains($lower, 'smp / sederajat') => 'SMP / Sederajat',
            in_array($lower, ['sma', 'smk'], true) || str_contains($lower, 'sma /') || str_contains($lower, 'sma/smk') => 'SMA / SMK / Sederajat',
            in_array($lower, ['d1', 'd2', 'd3', 'd1 / d2 / d3'], true) => 'D1 / D2 / D3',
            in_array($lower, ['d4', 's1', 'd4 / s1'], true) => 'D4 / S1',
            $lower === 's2' => 'S2',
            $lower === 's3' => 'S3',
            default => $value,
        };
    }

    private static function normalizeIncomeOption(string $value): string
    {
        $lower = strtolower(trim($value));

        return match (true) {
            in_array($lower, Student::PENGHASILAN_OPTIONS, true) => $value,
            str_contains($lower, 'tidak berpenghasilan') || str_contains($lower, 'kurang dari') => '<500 rb',
            str_contains($lower, '500') && str_contains($lower, '999') => '500 rb–1 jt',
            str_contains($lower, '1,000,000') || str_contains($lower, '1.000.000') => '1 jt–2 jt',
            str_contains($lower, '2,000,000') || str_contains($lower, '2.000.000') => '2 jt–3,5 jt',
            str_contains($lower, '5,000,000') || str_contains($lower, '5.000.000') || str_contains($lower, 'lebih dari') => '>3,5 jt',
            default => $value,
        };
    }

    private static function parseDateValue(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        // Excel serial date number (1900 epoch)
        if (is_numeric($value) && (float) $value > 1000 && (float) $value < 100000) {
            $unixTimestamp = (int) round(((float) $value - 25569) * 86400);

            return gmdate('Y-m-d', $unixTimestamp);
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'] as $format) {
            try {
                $parsed = Carbon::createFromFormat('!'.$format, $value);
                if ($parsed !== false && $parsed->format($format) === $value) {
                    return $parsed->format('Y-m-d');
                }
            } catch (\Throwable) {
                // Try next format.
            }
        }

        // Reject pure numbers or strictly numeric date-like strings that failed calendar validation (e.g. 2013-02-30).
        if (is_numeric($value) || preg_match('/^\d{1,4}[-\/]\d{1,2}[-\/]\d{1,4}$/', $value) === 1) {
            return null;
        }

        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private static function normalizeHeader(string $header): string
    {
        $clean = preg_replace('/[^a-z0-9]/i', '', strtolower(trim($header)));

        return $clean ?? '';
    }

    /**
     * @return Generator<int, list<string>>
     */
    private static function iterateCsvRows(string $filePath): Generator
    {
        $handle = @fopen($filePath, 'rb');
        if ($handle === false) {
            throw new RuntimeException('File CSV tidak dapat dibaca.');
        }

        try {
            $firstBytes = fread($handle, 3);
            if ($firstBytes !== "\xEF\xBB\xBF") {
                rewind($handle);
            }

            $firstLine = '';
            while (($line = fgets($handle)) !== false) {
                if (trim($line) !== '') {
                    $firstLine = $line;
                    break;
                }
            }

            if ($firstLine === '') {
                return;
            }

            $counts = [
                ',' => substr_count($firstLine, ','),
                ';' => substr_count($firstLine, ';'),
                "\t" => substr_count($firstLine, "\t"),
            ];
            arsort($counts);
            $topDelimiter = array_key_first($counts);
            $delimiter = ($topDelimiter !== null && $counts[$topDelimiter] > 0) ? $topDelimiter : ',';

            rewind($handle);
            $firstBytes = fread($handle, 3);
            if ($firstBytes !== "\xEF\xBB\xBF") {
                rewind($handle);
            }

            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                if ($row === [null] || count(array_filter($row, fn ($cell) => trim((string) $cell) !== '')) === 0) {
                    continue;
                }
                yield array_map(fn ($cell) => (string) ($cell ?? ''), $row);
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return Generator<int, list<string>>
     */
    private static function iterateXlsxRows(string $filePath): Generator
    {
        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('File Excel (.xlsx) tidak valid atau rusak.');
        }

        $tempSheetPath = null;

        try {
            $sharedStrings = self::readSharedStrings($zip);

            $sheetStream = $zip->getStream('xl/worksheets/sheet1.xml');
            if ($sheetStream === false) {
                throw new RuntimeException('Sheet utama tidak ditemukan pada file Excel.');
            }

            $tempSheetPath = tempnam(sys_get_temp_dir(), 'tusmp_sheet_');
            if ($tempSheetPath === false) {
                fclose($sheetStream);
                throw new RuntimeException('Gagal memproses sheet Excel.');
            }

            $outHandle = fopen($tempSheetPath, 'wb');
            if ($outHandle === false) {
                fclose($sheetStream);
                throw new RuntimeException('Gagal menyiapkan pembacaan sheet Excel.');
            }

            stream_copy_to_stream($sheetStream, $outHandle);
            fclose($sheetStream);
            fclose($outHandle);
            $zip->close();
            $zip = null;

            $reader = XMLReader::open($tempSheetPath, 'UTF-8', LIBXML_NONET | LIBXML_COMPACT);
            if (! $reader instanceof XMLReader) {
                throw new RuntimeException('Gagal membuka XML worksheet Excel.');
            }

            try {
                while ($reader->read()) {
                    if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'row') {
                        continue;
                    }

                    $rowXml = $reader->readOuterXml();
                    if ($rowXml === '') {
                        continue;
                    }

                    $rowNode = @simplexml_load_string($rowXml);
                    if (! $rowNode instanceof SimpleXMLElement) {
                        continue;
                    }

                    $rowValues = [];
                    $maxColIndex = -1;

                    foreach ($rowNode->c as $cell) {
                        $ref = (string) ($cell['r'] ?? '');
                        $colIndex = $ref !== '' ? self::columnIndexFromRef($ref) : ($maxColIndex + 1);
                        $maxColIndex = max($maxColIndex, $colIndex);

                        $type = (string) ($cell['t'] ?? '');
                        $value = match ($type) {
                            's' => $sharedStrings[(int) ($cell->v ?? 0)] ?? '',
                            'inlineStr' => self::extractInlineString($cell),
                            default => (string) ($cell->v ?? ''),
                        };

                        $rowValues[$colIndex] = $value;
                    }

                    if ($maxColIndex < 0) {
                        continue;
                    }

                    $denseRow = [];
                    for ($i = 0; $i <= $maxColIndex; $i++) {
                        $denseRow[] = (string) ($rowValues[$i] ?? '');
                    }

                    if (count(array_filter($denseRow, fn ($cell) => trim($cell) !== '')) === 0) {
                        continue;
                    }

                    yield $denseRow;
                }
            } finally {
                $reader->close();
            }
        } finally {
            if ($zip instanceof ZipArchive) {
                $zip->close();
            }
            if ($tempSheetPath && file_exists($tempSheetPath)) {
                @unlink($tempSheetPath);
            }
        }
    }

    /**
     * @return list<string>
     */
    private static function readSharedStrings(ZipArchive $zip): array
    {
        $stream = $zip->getStream('xl/sharedStrings.xml');
        if ($stream === false) {
            return [];
        }

        $tempSstPath = tempnam(sys_get_temp_dir(), 'tusmp_sst_');
        if ($tempSstPath === false) {
            fclose($stream);

            return [];
        }

        try {
            $outHandle = fopen($tempSstPath, 'wb');
            if ($outHandle === false) {
                fclose($stream);

                return [];
            }
            stream_copy_to_stream($stream, $outHandle);
            fclose($stream);
            fclose($outHandle);

            $reader = XMLReader::open($tempSstPath, 'UTF-8', LIBXML_NONET | LIBXML_COMPACT);
            if (! $reader instanceof XMLReader) {
                return [];
            }

            $sharedStrings = [];
            try {
                while ($reader->read()) {
                    if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'si') {
                        continue;
                    }
                    $siXml = $reader->readOuterXml();
                    $si = $siXml !== '' ? @simplexml_load_string($siXml) : false;
                    if (! $si instanceof SimpleXMLElement) {
                        $sharedStrings[] = '';
                        continue;
                    }
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) ($run->t ?? '');
                        }
                        $sharedStrings[] = $text;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            } finally {
                $reader->close();
            }

            return $sharedStrings;
        } finally {
            @unlink($tempSstPath);
        }
    }

    private static function extractInlineString(SimpleXMLElement $cell): string
    {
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

    private static function columnIndexFromRef(string $cellRef): int
    {
        if (! preg_match('/^([A-Z]+)/i', $cellRef, $matches)) {
            return 0;
        }

        $letters = strtoupper($matches[1]);
        $index = 0;
        $length = strlen($letters);
        for ($i = 0; $i < $length; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return $index - 1;
    }

    private static function columnRefFromIndex(int $index): string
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

    private static function xmlEscape(string $value): string
    {
        // Strip invalid XML 1.0 control characters while preserving tab/newline/CR.
        $cleaned = preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $value) ?? '';

        return htmlspecialchars($cleaned, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private static function worksheetXml(array $rows, int $headerRowIndex = 0): string
    {
        $isDapodikLayout = $headerRowIndex === self::EXPORT_HEADER_ROW_INDEX;
        $headerRowCount = $isDapodikLayout ? self::EXPORT_HEADER_ROW_COUNT : 1;
        $headerEndIndex = $headerRowIndex + $headerRowCount - 1;
        $headerRow = $rows[$headerRowIndex] ?? ($rows[0] ?? []);
        $colCount = $isDapodikLayout ? count(self::TEMPLATE_LAYOUT) : max(count($headerRow), 1);

        $colsXml = [];
        for ($c = 0; $c < $colCount; $c++) {
            if ($isDapodikLayout && isset(self::TEMPLATE_LAYOUT[$c])) {
                $width = self::TEMPLATE_LAYOUT[$c]['width'];
            } else {
                $headerLabel = (string) ($headerRow[$c] ?? '');
                $normalized = strtolower(trim($headerLabel));
                $width = match ($normalized) {
                    'no', 'baris', 'jk', 'rt', 'rw' => 8,
                    'kode pos', 'kelas' => 14,
                    'nama', 'nama lengkap', 'alamat' => 28,
                    'nik', 'nisn', 'nipd', 'tanggal lahir' => 18,
                    default => max(14, min(32, strlen($headerLabel) + 6)),
                };
            }
            $colNum = $c + 1;
            $colsXml[] = '<col min="'.$colNum.'" max="'.$colNum.'" width="'.$width.'" customWidth="1"/>';
        }

        $sheetRows = [];
        foreach ($rows as $rowIndex => $row) {
            $excelRow = $rowIndex + 1;
            $cells = [];
            $isHeaderRow = $rowIndex >= $headerRowIndex && $rowIndex <= $headerEndIndex;
            $rowAttrs = $isHeaderRow ? ' r="'.$excelRow.'" ht="24" customHeight="1"' : ' r="'.$excelRow.'"';

            for ($colIndex = 0; $colIndex < $colCount; $colIndex++) {
                $hasValue = array_key_exists($colIndex, $row);
                $cellValue = $hasValue ? (string) $row[$colIndex] : '';

                // Skip trailing empty cells on unbordered preamble rows so adjacent text overflows naturally.
                if ($rowIndex < $headerRowIndex && ! $hasValue) {
                    continue;
                }

                $cellRef = self::columnRefFromIndex($colIndex).$excelRow;
                $escaped = self::xmlEscape($cellValue);

                if ($rowIndex < $headerRowIndex) {
                    $styleIdx = match ($rowIndex) {
                        0 => '1',
                        1 => '2',
                        default => '0',
                    };
                } elseif ($isHeaderRow) {
                    $styleIdx = '3';
                } else {
                    $styleIdx = $colIndex === 0 ? '5' : '4';
                }

                $cells[] = '<c r="'.$cellRef.'" t="inlineStr" s="'.$styleIdx.'"><is><t xml:space="preserve">'.$escaped.'</t></is></c>';
            }

            $sheetRows[] = '<row'.$rowAttrs.'>'.implode('', $cells).'</row>';
        }

        $mergeXml = '';
        if ($isDapodikLayout) {
            $merges = [];
            $topRowNum = $headerRowIndex + 1;
            $subRowNum = $headerRowIndex + 2;
            $colIdx = 0;
            $layoutCount = count(self::TEMPLATE_LAYOUT);

            while ($colIdx < $layoutCount) {
                $group = self::TEMPLATE_LAYOUT[$colIdx]['group'];
                if ($group !== null) {
                    $endIdx = $colIdx;
                    while ($endIdx + 1 < $layoutCount && self::TEMPLATE_LAYOUT[$endIdx + 1]['group'] === $group) {
                        $endIdx++;
                    }
                    $merges[] = '<mergeCell ref="'.self::columnRefFromIndex($colIdx).$topRowNum.':'.self::columnRefFromIndex($endIdx).$topRowNum.'"/>';
                    $colIdx = $endIdx + 1;
                } else {
                    $colRef = self::columnRefFromIndex($colIdx);
                    $merges[] = '<mergeCell ref="'.$colRef.$topRowNum.':'.$colRef.$subRowNum.'"/>';
                    $colIdx++;
                }
            }

            $mergeXml = '<mergeCells count="'.count($merges).'">'.implode('', $merges).'</mergeCells>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<cols>'.implode('', $colsXml).'</cols>'
            .'<sheetData>'.implode('', $sheetRows).'</sheetData>'
            .$mergeXml
            .'</worksheet>';
    }

    private static function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private static function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private static function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Data Siswa" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private static function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private static function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="3">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="13"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border/>'
            .'<border><left style="thin"><color rgb="FF334155"/></left><right style="thin"><color rgb="FF334155"/></right><top style="thin"><color rgb="FF334155"/></top><bottom style="thin"><color rgb="FF334155"/></bottom></border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="6">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'</cellXfs>'
            .'</styleSheet>';
    }
}
