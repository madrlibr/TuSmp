<?php

namespace App\Services\Akademik;

use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class JadwalPelajaranService
{
    /**
     * Resolve a valid day key, defaulting to today's day when none is given.
     */
    public function resolveHari(?string $hari): string
    {
        $normalized = strtolower(trim((string) $hari));

        if (in_array($normalized, JamPelajaran::HARI_ORDER, true)) {
            return $normalized;
        }

        return $this->todayHari();
    }

    /**
     * Resolve the day to show on the timetable index. An explicit valid day wins;
     * otherwise today is preferred when it has slots, falling back to the first
     * day that has active slots.
     */
    public function resolveIndexHari(?string $hari): string
    {
        $normalized = strtolower(trim((string) $hari));

        if (in_array($normalized, JamPelajaran::HARI_ORDER, true)) {
            return $normalized;
        }

        $today = $this->todayHari();

        if ($this->hasActiveJamForHari($today)) {
            return $today;
        }

        foreach (JamPelajaran::HARI_ORDER as $day) {
            if ($this->hasActiveJamForHari($day)) {
                return $day;
            }
        }

        return $today;
    }

    /**
     * Check whether at least one active time slot applies to the given day.
     */
    private function hasActiveJamForHari(string $hari): bool
    {
        return JamPelajaran::query()
            ->where('status', JamPelajaran::STATUS_AKTIF)
            ->whereJsonContains('hari', $hari)
            ->exists();
    }

    /**
     * Map the current weekday to the Indonesian day key.
     */
    public function todayHari(): string
    {
        $map = [
            1 => 'senin',
            2 => 'selasa',
            3 => 'rabu',
            4 => 'kamis',
            5 => 'jumat',
            6 => 'sabtu',
            7 => 'minggu',
        ];

        $dayOfWeek = Carbon::now()->dayOfWeekIso;

        return $map[$dayOfWeek] ?? 'senin';
    }

    /**
     * Get classes used as timetable columns, optionally filtered by tingkat.
     *
     * @param  string|int|null  $tingkatId
     * @return Collection<int, Kelas>
     */
    public function kelasList($tingkatId = null): Collection
    {
        $tingkatFilter = trim((string) ($tingkatId ?? ''));

        return Kelas::query()
            ->with(['tingkat:id,kode_tingkat,nama_tingkat'])
            ->select(['id', 'tingkat_id', 'nama_kelas'])
            ->when($tingkatFilter !== '' && ctype_digit($tingkatFilter), function ($query) use ($tingkatFilter): void {
                $query->where('tingkat_id', (int) $tingkatFilter);
            })
            ->orderBy('nama_kelas')
            ->orderBy('id')
            ->get();
    }

    /**
     * Get active time slots that apply to the given day, ordered by urutan.
     *
     * @return Collection<int, JamPelajaran>
     */
    public function jamListForHari(string $hari): Collection
    {
        return JamPelajaran::query()
            ->select([
                'id',
                'urutan',
                'nama_kegiatan',
                'tipe',
                'jam_mulai',
                'jam_selesai',
                'kbm_menit',
                'hari',
                'status',
            ])
            ->where('status', JamPelajaran::STATUS_AKTIF)
            ->whereJsonContains('hari', $hari)
            ->orderBy('urutan')
            ->orderBy('jam_mulai')
            ->get();
    }

    /**
     * Build a lookup map of timetable cells keyed by "jam_id-kelas_id".
     *
     * @param  Collection<int, Kelas>  $kelasList
     * @param  Collection<int, JamPelajaran>|null  $jamList
     * @return array<string, MataPelajaran>
     */
    public function scheduleMap(string $hari, Collection $kelasList, ?Collection $jamList = null): array
    {
        $kelasIds = $kelasList->pluck('id')->map(static fn ($id): int => (int) $id)->all();

        if ($kelasIds === []) {
            return [];
        }

        $query = JadwalPelajaran::query()
            ->with(['mataPelajaran.guru:id,nama_lengkap,gelar,nuptk,nip'])
            ->where('hari', $hari)
            ->whereIn('kelas_id', $kelasIds);

        if ($jamList !== null) {
            $jamIds = $jamList->pluck('id')->map(static fn ($id): int => (int) $id)->all();

            if ($jamIds === []) {
                return [];
            }

            $query->whereIn('jam_pelajaran_id', $jamIds);
        }

        $map = [];

        foreach ($query->get() as $jadwal) {
            if ($jadwal->mataPelajaran) {
                $map[$jadwal->jam_pelajaran_id.'-'.$jadwal->kelas_id] = $jadwal->mataPelajaran;
            }
        }

        return $map;
    }

    /**
     * Build export-ready day sections, omitting empty rows and empty days.
     *
     * @param  list<string>  $hariList
     * @param  Collection<int, Kelas>  $kelasList
     * @return list<array{hari: string, label: string, rows: list<array{type: string, jam: JamPelajaran, cells: array<int, MataPelajaran|null>}>}>
     */
    public function buildExportDays(array $hariList, Collection $kelasList): array
    {
        $days = [];

        foreach (array_values(array_unique($hariList)) as $hari) {
            if (! array_key_exists($hari, JamPelajaran::HARI_OPTIONS)) {
                continue;
            }

            $jamList = $this->jamListForHari($hari);
            $scheduleMap = $this->scheduleMap($hari, $kelasList, $jamList);
            $rows = [];
            $hasContent = false;

            foreach ($jamList as $jam) {
                if ($jam->tipe === JamPelajaran::TIPE_ISTIRAHAT) {
                    $rows[] = [
                        'type' => 'istirahat',
                        'jam' => $jam,
                        'cells' => [],
                    ];

                    continue;
                }

                $cells = [];
                $rowHasContent = false;

                foreach ($kelasList as $kelas) {
                    $mapel = $scheduleMap[$jam->id.'-'.$kelas->id] ?? null;
                    $cells[(int) $kelas->id] = $mapel;

                    if ($mapel !== null) {
                        $rowHasContent = true;
                    }
                }

                if (! $rowHasContent) {
                    continue;
                }

                $hasContent = true;
                $rows[] = [
                    'type' => 'pelajaran',
                    'jam' => $jam,
                    'cells' => $cells,
                ];
            }

            if (! $hasContent) {
                continue;
            }

            $days[] = [
                'hari' => $hari,
                'label' => JamPelajaran::HARI_OPTIONS[$hari] ?? ucfirst($hari),
                'rows' => $rows,
            ];
        }

        return $days;
    }

    /**
     * Convert export-ready day sections into a flat spreadsheet row matrix.
     *
     * @param  list<array{hari: string, label: string, rows: array<int, array<string, mixed>>}>  $days
     * @param  Collection<int, Kelas>  $kelasList
     * @return list<list<string>>
     */
    public function buildExcelRows(array $days, Collection $kelasList): array
    {
        $rows = [];
        $classNames = $kelasList->pluck('nama_kelas')->map(static fn ($name): string => (string) $name)->all();

        foreach ($days as $dayIndex => $day) {
            if ($dayIndex > 0) {
                $rows[] = [''];
            }

            $rows[] = array_pad([strtoupper('JADWAL PELAJARAN - '.$day['label'])], 2 + count($classNames), '');
            $rows[] = array_merge(['Jam', 'Waktu'], $classNames);

            foreach ($day['rows'] as $row) {
                /** @var JamPelajaran $jam */
                $jam = $row['jam'];
                $waktu = $jam->jam_mulai.' - '.$jam->jam_selesai;

                if ($row['type'] === 'istirahat') {
                    $cells = ['-', $waktu, strtoupper($jam->nama_kegiatan)];
                    $cells = array_pad($cells, 2 + count($classNames), '');
                    $rows[] = array_slice($cells, 0, 2 + count($classNames));

                    continue;
                }

                $cells = ['Jam '.$jam->urutan, $waktu];

                foreach ($kelasList as $kelas) {
                    /** @var MataPelajaran|null $mapel */
                    $mapel = $row['cells'][(int) $kelas->id] ?? null;
                    $cells[] = $mapel?->labelJadwal() ?? '';
                }

                $rows[] = $cells;
            }
        }

        if ($rows === []) {
            $rows[] = array_merge(['Jam', 'Waktu'], $classNames);
        }

        return $rows;
    }
}
