<?php

namespace App\Services\Absensi;

use App\Models\Absensi;
use App\Models\AbsensiImportLog;
use App\Models\Student;
use App\Models\User;
use App\Support\StudentSpreadsheetHelper;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;

final class AbsensiImportService
{
    /**
     * Import attendance rows from XLSX/CSV and write an aggregate audit log.
     *
     * Expected columns: nisn, tanggal, mode, waktu, status, keterangan.
     *
     * @return array<string, int>
     */
    public function impor(UploadedFile $file, ?int $tahunAjaranId, int $aktorId, string $jenis = 'siswa'): array
    {
        $untukGuru = $jenis === 'guru';

        $path = $file->getRealPath();
        $ekstensi = strtolower($file->getClientOriginalExtension() ?: 'xlsx');

        $baris = StudentSpreadsheetHelper::readRows($path, $ekstensi);
        $header = array_shift($baris) ?? [];

        if (! $this->headerValid($header, $untukGuru)) {
            $baris = array_values(array_filter(
                $baris,
                fn (array $row) => $this->headerValid($row, $untukGuru)
            ));
        }

        $berhasil = 0;
        $gagal = 0;

        foreach ($baris as $row) {
            if ($this->simpanBaris($row, $aktorId, $untukGuru)) {
                $berhasil++;
            } else {
                $gagal++;
            }
        }

        AbsensiImportLog::create([
            'tahun_ajaran_id' => $tahunAjaranId,
            'nama_file' => $file->getClientOriginalName(),
            'jumlah_baris' => count($baris),
            'jumlah_berhasil' => $berhasil,
            'jumlah_gagal' => $gagal,
            'aktor_id' => $aktorId,
        ]);

        return [
            'jumlah_baris' => count($baris),
            'jumlah_berhasil' => $berhasil,
            'jumlah_gagal' => $gagal,
        ];
    }

    /**
     * @param  list<string>  $header
     */
    private function headerValid(array $header, bool $untukGuru = false): bool
    {
        return strtolower(trim((string) ($header[0] ?? ''))) === ($untukGuru ? 'user_id' : 'nisn');
    }

    /**
     * @param  list<string>  $row
     */
    private function simpanBaris(array $row, int $aktorId, bool $untukGuru = false): bool
    {
        $kode = trim((string) ($row[0] ?? ''));
        $tanggal = trim((string) ($row[1] ?? ''));
        $mode = strtolower(trim((string) ($row[2] ?? '')));
        $waktu = trim((string) ($row[3] ?? ''));
        $status = strtolower(trim((string) ($row[4] ?? '')));
        $keterangan = trim((string) ($row[5] ?? ''));

        $guru = null;
        $siswa = null;

        if ($untukGuru) {
            $guru = User::query()->where('id', (int) $kode)->first();

            if (! $guru || ! $guru->hasRole([User::ROLE_ADMIN, User::ROLE_GURU])) {
                return false;
            }
        } else {
            $siswa = Student::query()->where('nisn', $kode)->first();
        }

        if (! $guru && ! $siswa
            || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)
            || ! Carbon::createFromFormat('Y-m-d', $tanggal)
            || ! in_array($mode, [Absensi::MODE_MASUK, Absensi::MODE_PULANG], true)
            || ! in_array($status, [
                Absensi::STATUS_HADIR,
                Absensi::STATUS_TERLAMBAT,
                Absensi::STATUS_SAKIT,
                Absensi::STATUS_IZIN,
                Absensi::STATUS_ALPA,
            ], true)
            || ! preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $waktu)
            || ($untukGuru && ! in_array($status, Absensi::STATUS_GURU, true))) {
            return false;
        }

        if (Absensi::entry($tanggal, $mode, $siswa?->id, $guru?->id)->exists()) {
            return false;
        }

        Absensi::create([
            'tanggal' => $tanggal,
            'student_id' => $siswa?->id,
            'user_id' => $guru?->id,
            'mode' => $mode,
            'waktu' => $tanggal.' '.$waktu,
            'status' => $status,
            'sumber' => Absensi::SUMBER_IMPORT,
            'keterangan' => $keterangan !== '' ? $keterangan : null,
            'created_by' => $aktorId,
        ]);

        return true;
    }
}
