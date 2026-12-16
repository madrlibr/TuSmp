<?php

namespace App\Services\Absensi;

use App\Models\Absensi;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Collection;

final class AutoAlpaService
{
    public function __construct(
        private readonly JadwalResolver $jadwalResolver,
    ) {}

    /**
     * Mark students with no attendance record as alpa after the daily deadline.
     *
     * Students are grouped by kelas/tingkat so the schedule is resolved once
     * per group instead of once per student. Running twice creates no duplicates.
     */
    public function jalankan(Carbon $saat): int
    {
        $tanggal = $saat->toDateString();
        $dibuat = 0;

        $grup = Student::query()
            ->select(['id', 'kelas_id'])
            ->with('kelas:id,tingkat_id')
            ->get()
            ->groupBy(function (Student $siswa): string {
                return ($siswa->kelas_id ?? 0).'|'.($siswa->kelas?->tingkat_id ?? 0);
            });

        foreach ($grup as $kunci => $siswas) {
            [$kelasId, $tingkatId] = array_map('intval', explode('|', (string) $kunci));

            $jadwal = $this->jadwalResolver->resolve(
                $saat,
                $kelasId ?: null,
                $tingkatId ?: null
            );

            if ($jadwal->is_libur) {
                continue;
            }

            if ($saat->lessThan(Carbon::parse($jadwal->jam_auto_alpa))) {
                continue;
            }

            $ids = $siswas->pluck('id');
            $tercatat = $this->studentIdsDenganStatus($tanggal, $ids, [
                Absensi::STATUS_HADIR,
                Absensi::STATUS_TERLAMBAT,
                Absensi::STATUS_SAKIT,
                Absensi::STATUS_IZIN,
            ]);

            $sudahAlpa = $this->studentIdsDenganStatus($tanggal, $ids, [Absensi::STATUS_ALPA]);

            foreach ($ids as $id) {
                if (in_array($id, $tercatat, true) || in_array($id, $sudahAlpa, true)) {
                    continue;
                }

                Absensi::create([
                    'tanggal' => $tanggal,
                    'student_id' => $id,
                    'mode' => Absensi::MODE_MASUK,
                    'waktu' => $saat,
                    'status' => Absensi::STATUS_ALPA,
                    'sumber' => Absensi::SUMBER_SCHEDULER,
                    'keterangan' => 'Auto alpa oleh scheduler pukul '.$saat->format('H:i'),
                ]);

                $dibuat++;
            }
        }

        return $dibuat;
    }

    /**
     * @param  Collection<int, int>  $ids
     * @param  list<string>  $status
     * @return list<int>
     */
    private function studentIdsDenganStatus(string $tanggal, Collection $ids, array $status): array
    {
        if ($ids->isEmpty()) {
            return [];
        }

        return Absensi::query()
            ->whereDate('tanggal', $tanggal)
            ->whereIn('student_id', $ids)
            ->whereIn('status', $status)
            ->distinct()
            ->pluck('student_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
