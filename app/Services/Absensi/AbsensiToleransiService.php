<?php

namespace App\Services\Absensi;

use Carbon\Carbon;

final class AbsensiToleransiService
{
    public const STATUS_HADIR = 'hadir';

    public const STATUS_TERLAMBAT = 'terlambat';

    public const STATUS_DITOLAK = 'ditolak';

    private const PESAN_DITOLAK = 'Waktu toleransi habis. Siswa wajib lapor ke piket.';

    /**
     * Evaluate a scan time against the daily entry rules.
     *
     * Comparison uses seconds since midnight so a scan on any date is judged
     * only by its clock time. Both jam_masuk and the tolerance boundary are
     * inclusive.
     */
    public function evaluasi(string $jamMasuk, int $toleransi, Carbon $waktu): string
    {
        $mulai = $this->detikDalamHari(Carbon::parse($jamMasuk));
        $batas = $mulai + ($toleransi * 60);
        $scan = $this->detikDalamHari($waktu);

        return match (true) {
            $scan <= $mulai => self::STATUS_HADIR,
            $scan <= $batas => self::STATUS_TERLAMBAT,
            default => self::STATUS_DITOLAK,
        };
    }

    /**
     * Get the inclusive late boundary for display purposes.
     */
    public function batasTerlambat(string $jamMasuk, int $toleransi): Carbon
    {
        return Carbon::parse($jamMasuk)->addMinutes($toleransi);
    }

    /**
     * Get the exact rejection message required by the attendance rules.
     */
    public function pesanDitolak(): string
    {
        return self::PESAN_DITOLAK;
    }

    private function detikDalamHari(Carbon $waktu): int
    {
        return $waktu->hour * 3600 + $waktu->minute * 60 + $waktu->second;
    }
}
