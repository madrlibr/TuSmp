<?php

namespace App\Services\Absensi;

use App\Exceptions\JadwalBentrokException;
use App\Models\KalenderLibur;
use App\Models\TahunAjaran;
use Carbon\Carbon;
use InvalidArgumentException;

final class JadwalResolver
{
    /** Paling spesifik didahulukan (R4). */
    private const CAKUPAN_URUTAN = ['kelas', 'tingkat', 'seluruh'];

    private const HARI = [
        'monday' => 'senin',
        'tuesday' => 'selasa',
        'wednesday' => 'rabu',
        'thursday' => 'kamis',
        'friday' => 'jumat',
        'saturday' => 'sabtu',
        'sunday' => 'minggu',
    ];

    public function resolve(
        Carbon $tanggal,
        ?int $kelasId = null,
        ?int $tingkatId = null,
        ?TahunAjaran $tahunAjaran = null,
    ): JadwalEfektif {
        $tahunAjaran ??= TahunAjaran::where('is_active', true)->first();

        if (! $tahunAjaran) {
            return new JadwalEfektif(true, 'tidak_ada_jadwal');
        }

        $tanggalString = $tanggal->toDateString();

        $entri = KalenderLibur::query()
            ->where(function ($query) use ($tahunAjaran): void {
                $query->whereNull('tahun_ajaran_id')
                    ->orWhere('tahun_ajaran_id', $tahunAjaran->id);
            })
            ->whereDate('tanggal_mulai', '<=', $tanggalString)
            ->whereDate('tanggal_selesai', '>=', $tanggalString)
            ->with('jadwalKhusus')
            ->get();

        $matching = $entri->filter(function (KalenderLibur $item) use ($kelasId, $tingkatId): bool {
            return match ($item->cakupan) {
                'seluruh' => true,
                'tingkat' => $tingkatId !== null && $item->target_tingkat_id === $tingkatId,
                'kelas' => $kelasId !== null && in_array($kelasId, $item->daftarKelasIds(), true),
                default => false,
            };
        });

        // Libur penuh selalu menang, termasuk atas jadwal khusus.
        $liburPenuh = $matching->firstWhere('tipe', 'libur_penuh');
        if ($liburPenuh) {
            return new JadwalEfektif(true, 'libur_penuh', kalender_libur: $liburPenuh);
        }

        $hari = self::HARI[strtolower($tanggal->format('l'))] ?? null;

        $harian = $hari
            ? $tahunAjaran->jadwalHarian()->where('hari', $hari)->first()
            : null;

        $override = null;
        foreach (self::CAKUPAN_URUTAN as $cakupan) {
            $denganOverride = $matching
                ->where('cakupan', $cakupan)
                ->filter(fn (KalenderLibur $item) => $item->jadwalKhusus !== null);

            if ($denganOverride->isEmpty()) {
                continue;
            }

            if ($denganOverride->count() > 1) {
                throw new JadwalBentrokException(
                    'Terdapat lebih dari satu jadwal khusus untuk cakupan '.$cakupan.' pada tanggal yang sama.'
                );
            }

            $override = $denganOverride->first()->jadwalKhusus;
            break;
        }

        if (! $harian && ! $override) {
            return new JadwalEfektif(true, 'tidak_ada_jadwal');
        }

        $nilai = [
            'jam_masuk' => $override?->jam_masuk ?? $harian?->jam_masuk,
            'toleransi_terlambat' => $override?->toleransi_terlambat ?? $harian?->toleransi_terlambat,
            'jam_auto_alpa' => $override?->jam_auto_alpa ?? $harian?->jam_auto_alpa,
            'jam_mulai_pulang' => $override?->jam_mulai_pulang ?? $harian?->jam_mulai_pulang,
            'durasi_pulang' => $override?->durasi_pulang ?? $harian?->durasi_pulang,
        ];

        if (in_array(null, $nilai, true)) {
            return new JadwalEfektif(true, 'tidak_lengkap', kalender_libur: $override?->kalenderLibur);
        }

        $isLibur = $override?->is_libur ?? $harian?->is_libur ?? true;

        if (! $isLibur) {
            $awal = Carbon::parse($nilai['jam_masuk']);
            $batas = $awal->copy()->addMinutes($nilai['toleransi_terlambat']);

            if (Carbon::parse($nilai['jam_auto_alpa'])->lessThan($batas)) {
                throw new InvalidArgumentException(
                    'jam_auto_alpa harus lebih besar atau sama dengan jam_masuk ditambah toleransi_terlambat.'
                );
            }
        }

        return new JadwalEfektif(
            is_libur: $isLibur,
            sumber: $override ? 'jadwal_khusus' : 'jadwal_harian',
            jam_masuk: $nilai['jam_masuk'],
            toleransi_terlambat: $nilai['toleransi_terlambat'],
            jam_auto_alpa: $nilai['jam_auto_alpa'],
            jam_mulai_pulang: $nilai['jam_mulai_pulang'],
            durasi_pulang: $nilai['durasi_pulang'],
            kalender_libur: $override?->kalenderLibur,
        );
    }
}
