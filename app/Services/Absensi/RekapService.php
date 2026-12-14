<?php

namespace App\Services\Absensi;

use App\Models\Absensi;
use App\Models\TahunAjaran;
use Illuminate\Support\Collection;

final class RekapService
{
    /**
     * Build a school-wide and per-kelas attendance summary from filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function ringkasan(array $filters): array
    {
        $query = Absensi::query()->with('student.kelas.tingkat');

        if (! empty($filters['tahun_ajaran_id'])) {
            $tahun = TahunAjaran::find((int) $filters['tahun_ajaran_id']);

            if ($tahun) {
                $query->whereDate('tanggal', '>=', $tahun->tanggal_mulai)
                    ->whereDate('tanggal', '<=', $tahun->tanggal_selesai);
            }
        }

        if (($filters['semester'] ?? '') === 'ganjil') {
            $query->whereMonth('tanggal', '>=', 7)->whereMonth('tanggal', '<=', 12);
        } elseif (($filters['semester'] ?? '') === 'genap') {
            $query->whereMonth('tanggal', '>=', 1)->whereMonth('tanggal', '<=', 6);
        }

        if (! empty($filters['tingkat_id'])) {
            $query->whereHas('student.kelas', fn ($q) => $q->where('tingkat_id', (int) $filters['tingkat_id']));
        }

        if (! empty($filters['kelas_id'])) {
            $query->whereHas('student', fn ($q) => $q->where('kelas_id', (int) $filters['kelas_id']));
        }

        if (! empty($filters['tanggal_mulai'])) {
            $query->whereDate('tanggal', '>=', $filters['tanggal_mulai']);
        }

        if (! empty($filters['tanggal_selesai'])) {
            $query->whereDate('tanggal', '<=', $filters['tanggal_selesai']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $baris = $query->orderByDesc('tanggal')->orderByDesc('id')->get();

        $statuses = [
            Absensi::STATUS_HADIR,
            Absensi::STATUS_TERLAMBAT,
            Absensi::STATUS_SAKIT,
            Absensi::STATUS_IZIN,
            Absensi::STATUS_ALPA,
        ];

        return [
            'baris' => $baris,
            'sekolah' => $this->hitung($baris, $statuses),
            'perKelas' => $this->perKelas($baris, $statuses),
            'statuses' => $statuses,
        ];
    }

    /**
     * @param  Collection<int, Absensi>  $baris
     * @param  list<string>  $statuses
     * @return array<string, mixed>
     */
    private function hitung(Collection $baris, array $statuses): array
    {
        $counts = [];

        foreach ($statuses as $status) {
            $counts[$status] = $baris->where('status', $status)->count();
        }

        $total = $baris->count();
        $hadir = $counts[Absensi::STATUS_HADIR] + $counts[Absensi::STATUS_TERLAMBAT];

        return [
            'counts' => $counts,
            'total' => $total,
            'persentase' => $total > 0 ? round($hadir / $total * 100, 1) : 0,
        ];
    }

    /**
     * @param  Collection<int, Absensi>  $baris
     * @param  list<string>  $statuses
     * @return Collection<string, array<string, mixed>>
     */
    private function perKelas(Collection $baris, array $statuses): Collection
    {
        return $baris
            ->groupBy(fn (Absensi $item) => $item->student?->kelas?->nama_kelas ?? 'Tanpa kelas')
            ->map(function (Collection $items, string $nama) use ($statuses): array {
                return array_merge(
                    ['nama' => $nama],
                    $this->hitung($items, $statuses)
                );
            });
    }
}
