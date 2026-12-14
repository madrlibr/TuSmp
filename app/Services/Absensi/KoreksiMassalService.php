<?php

namespace App\Services\Absensi;

use App\Models\Absensi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class KoreksiMassalService
{
    /**
     * Build the filtered query. Teacher rows are never included.
     *
     * @param  array<string, mixed>  $filters
     */
    private function query(array $filters): Builder
    {
        $query = Absensi::query()->whereNotNull('student_id');

        if (! empty($filters['kelas_id'])) {
            $query->whereHas('student', fn ($q) => $q->where('kelas_id', (int) $filters['kelas_id']));
        }

        if (! empty($filters['tingkat_id'])) {
            $query->whereHas('student.kelas', fn ($q) => $q->where('tingkat_id', (int) $filters['tingkat_id']));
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

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function pratinjau(array $filters): int
    {
        return $this->query($filters)->count();
    }

    /**
     * Apply the status change and write one audit row per changed record.
     *
     * @param  array<string, mixed>  $filters
     * @return int number of changed records
     */
    public function terapkan(array $filters, string $statusBaru, string $alasan, int $aktorId): int
    {
        return DB::transaction(function () use ($filters, $statusBaru, $alasan, $aktorId): int {
            $baris = $this->query($filters)
                ->where('status', '!=', $statusBaru)
                ->get(['id', 'status', 'student_id', 'user_id']);

            foreach ($baris as $item) {
                $lama = $item->status;

                $item->update([
                    'status' => $statusBaru,
                    'sumber' => Absensi::SUMBER_KOREKSI,
                    'updated_by' => $aktorId,
                ]);

                $item->koreksiLogs()->create([
                    'field_diubah' => 'status',
                    'nilai_lama' => $lama,
                    'nilai_baru' => $statusBaru,
                    'alasan' => $alasan,
                    'aktor_id' => $aktorId,
                ]);
            }

            return $baris->count();
        });
    }
}
