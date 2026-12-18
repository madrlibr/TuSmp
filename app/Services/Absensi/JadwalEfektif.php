<?php

namespace App\Services\Absensi;

use App\Models\KalenderLibur;

/**
 * Hasil resolusi jadwal yang dipakai bersama oleh scan, manual, auto-alpa, dan rekap.
 */
final readonly class JadwalEfektif
{
    public function __construct(
        public bool $is_libur,
        public string $sumber,
        public ?string $jam_masuk = null,
        public ?int $toleransi_terlambat = null,
        public ?string $jam_auto_alpa = null,
        public ?string $jam_mulai_pulang = null,
        public ?int $durasi_pulang = null,
        public ?KalenderLibur $kalender_libur = null,
    ) {}
}
