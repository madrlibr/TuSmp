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

    /**
     * Group classes by tingkat with dynamic column counts and soft color themes.
     *
     * @param  Collection<int, Kelas>  $kelasList
     * @return list<array{
     *     key: string,
     *     label: string,
     *     classes: list<array{id: int, nama_kelas: string, short_label: string}>,
     *     theme: array{header_bg: string, header_text: string, cell_bg: string, pdf_header_bg: string, pdf_cell_bg: string}
     * }>
     */
    public function groupedKelasByTingkat(Collection $kelasList): array
    {
        $themes = [
            [
                'header_bg' => 'bg-slate-600',
                'header_text' => 'text-white',
                'cell_bg' => 'bg-slate-100',
                'pdf_header_bg' => '#475569',
                'pdf_header_text' => '#ffffff',
                'pdf_cell_bg' => '#f1f5f9',
            ],
            [
                'header_bg' => 'bg-amber-500',
                'header_text' => 'text-slate-900',
                'cell_bg' => 'bg-amber-100',
                'pdf_header_bg' => '#f59e0b',
                'pdf_header_text' => '#0f172a',
                'pdf_cell_bg' => '#fef3c7',
            ],
            [
                'header_bg' => 'bg-sky-600',
                'header_text' => 'text-white',
                'cell_bg' => 'bg-sky-100',
                'pdf_header_bg' => '#0284c7',
                'pdf_header_text' => '#ffffff',
                'pdf_cell_bg' => '#e0f2fe',
            ],
            [
                'header_bg' => 'bg-emerald-600',
                'header_text' => 'text-white',
                'cell_bg' => 'bg-emerald-100',
                'pdf_header_bg' => '#059669',
                'pdf_header_text' => '#ffffff',
                'pdf_cell_bg' => '#d1fae5',
            ],
            [
                'header_bg' => 'bg-violet-600',
                'header_text' => 'text-white',
                'cell_bg' => 'bg-violet-100',
                'pdf_header_bg' => '#7c3aed',
                'pdf_header_text' => '#ffffff',
                'pdf_cell_bg' => '#ede9fe',
            ],
            [
                'header_bg' => 'bg-rose-600',
                'header_text' => 'text-white',
                'cell_bg' => 'bg-rose-100',
                'pdf_header_bg' => '#e11d48',
                'pdf_header_text' => '#ffffff',
                'pdf_cell_bg' => '#ffe4e6',
            ],
        ];

        $gradeOrder = static function (string $label): int {
            $upper = strtoupper(trim($label));
            $map = [
                'I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5, 'VI' => 6,
                'VII' => 7, 'VIII' => 8, 'IX' => 9, 'X' => 10, 'XI' => 11, 'XII' => 12,
                '1' => 1, '2' => 2, '3' => 3, '4' => 4, '5' => 5, '6' => 6,
                '7' => 7, '8' => 8, '9' => 9, '10' => 10, '11' => 11, '12' => 12,
            ];

            return $map[$upper] ?? 99;
        };

        $groups = [];
        foreach ($kelasList as $kelas) {
            $kodeTingkat = trim((string) ($kelas->tingkat?->kode_tingkat ?? ''));
            $namaTingkat = trim((string) ($kelas->tingkat?->nama_tingkat ?? ''));
            $label = $kodeTingkat !== '' ? $kodeTingkat : ($namaTingkat !== '' ? $namaTingkat : 'KELAS');
            $key = $kelas->tingkat_id ? 't-'.$kelas->tingkat_id : 'k-'.strtolower($label);

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'key' => $key,
                    'label' => $label,
                    'order' => $gradeOrder($label),
                    'classes' => [],
                    'theme' => $themes[0],
                ];
            }

            $groups[$key]['classes'][] = [
                'id' => (int) $kelas->id,
                'nama_kelas' => (string) $kelas->nama_kelas,
                'short_label' => $this->shortKelasLabel($kelas),
            ];
        }

        usort($groups, static fn (array $a, array $b): int => ($a['order'] <=> $b['order']) ?: strcasecmp($a['label'], $b['label']));

        foreach ($groups as $idx => &$group) {
            $group['theme'] = $themes[$idx % count($themes)];
            unset($group['order']);
        }
        unset($group);

        return array_values($groups);
    }

    /**
     * Extract short sub-column label from a class name (e.g., "VII A" or "7A" -> "A").
     */
    public function shortKelasLabel(Kelas $kelas): string
    {
        $nama = trim((string) $kelas->nama_kelas);
        $kodeTingkat = trim((string) ($kelas->tingkat?->kode_tingkat ?? ''));

        if ($kodeTingkat !== '') {
            $stripped = trim((string) preg_replace('/^'.preg_quote($kodeTingkat, '/').'[\s\-]*/i', '', $nama));
            if ($stripped !== '') {
                return strtoupper($stripped);
            }
        }

        if (preg_match('/^(?:KELAS\s+)?(?:VII|VIII|IX|X|XI|XII|[1-9]|1[0-2])[\s\-]*([A-Za-z0-9]+)$/i', $nama, $matches)) {
            return strtoupper($matches[1]);
        }

        return $nama;
    }

    /**
     * Build full interactive multi-day schedule matrix with live teacher conflict detection.
     *
     * @param  list<string>  $hariList
     * @param  Collection<int, Kelas>  $kelasList
     * @return array{
     *     days: list<array{hari: string, label: string, rows: list<array<string, mixed>>}>,
     *     conflict_keys: array<string, bool>,
     *     conflict_count: int
     * }
     */
    public function buildMatrixData(array $hariList, Collection $kelasList): array
    {
        $kelasIds = $kelasList->pluck('id')->map(static fn ($id): int => (int) $id)->all();

        $allEntries = $kelasIds === []
            ? collect()
            : JadwalPelajaran::query()
                ->with([
                    'mataPelajaran.guru:id,nama_lengkap,gelar',
                    'guruPengajar.guru:id,nama_lengkap,gelar',
                    'guruPengajar.mataPelajaran:id,kode_pelajaran,nama_mata_pelajaran',
                ])
                ->whereIn('hari', $hariList)
                ->whereIn('kelas_id', $kelasIds)
                ->get();

        $cellMap = [];
        foreach ($allEntries as $entry) {
            $key = $entry->hari.'|'.$entry->jam_pelajaran_id.'|'.$entry->kelas_id;
            $gp = $entry->guruPengajar;
            $mapel = $gp?->mataPelajaran ?? $entry->mataPelajaran;
            $guru = $gp?->guru ?? $entry->mataPelajaran?->guru;

            $teacherKey = '';
            if ($gp && $gp->guru_id) {
                $teacherKey = 'g-'.$gp->guru_id;
            } elseif ($entry->mataPelajaran && $entry->mataPelajaran->guru_id) {
                $teacherKey = 'g-'.$entry->mataPelajaran->guru_id;
            } elseif ($gp) {
                $teacherKey = 'gp-'.$gp->id;
            }

            $displayCode = $gp?->kode_guru ?: ($mapel?->kode_pelajaran ?? '?');

            $cellMap[$key] = [
                'id' => (int) $entry->id,
                'hari' => (string) $entry->hari,
                'jam_pelajaran_id' => (int) $entry->jam_pelajaran_id,
                'kelas_id' => (int) $entry->kelas_id,
                'guru_pengajar_id' => $gp?->id ? (int) $gp->id : null,
                'mata_pelajaran_id' => $mapel?->id ? (int) $mapel->id : null,
                'kode_guru' => (string) ($gp?->kode_guru ?? ''),
                'kode_mapel' => (string) ($mapel?->kode_pelajaran ?? ''),
                'nama_mapel' => (string) ($mapel?->nama_mata_pelajaran ?? ''),
                'nama_guru' => (string) ($guru?->nama_gelar ?? ''),
                'display_code' => (string) $displayCode,
                'teacher_key' => $teacherKey,
            ];
        }

        // Detect conflicts: same teacher_key appearing in >1 class at the same hari + jam_pelajaran_id
        $slotTeacherCounts = [];
        foreach ($cellMap as $cell) {
            if ($cell['teacher_key'] === '') {
                continue;
            }
            $slotKey = $cell['hari'].'|'.$cell['jam_pelajaran_id'].'|'.$cell['teacher_key'];
            $slotTeacherCounts[$slotKey] = ($slotTeacherCounts[$slotKey] ?? 0) + 1;
        }

        $conflictKeys = [];
        $conflictCount = 0;
        foreach ($cellMap as $cellKey => $cell) {
            if ($cell['teacher_key'] === '') {
                continue;
            }
            $slotKey = $cell['hari'].'|'.$cell['jam_pelajaran_id'].'|'.$cell['teacher_key'];
            if (($slotTeacherCounts[$slotKey] ?? 0) > 1) {
                $conflictKeys[$cellKey] = true;
                $conflictCount++;
            }
        }

        $days = [];
        foreach ($hariList as $hari) {
            $jamList = $this->jamListForHari($hari);
            if ($jamList->isEmpty()) {
                continue;
            }

            $rows = [];
            foreach ($jamList as $jam) {
                $cells = [];
                if ($jam->tipe !== JamPelajaran::TIPE_ISTIRAHAT) {
                    foreach ($kelasList as $kelas) {
                        $cellKey = $hari.'|'.$jam->id.'|'.$kelas->id;
                        $cells[(int) $kelas->id] = $cellMap[$cellKey] ?? null;
                    }
                }

                $rows[] = [
                    'type' => $jam->tipe === JamPelajaran::TIPE_ISTIRAHAT ? 'istirahat' : 'pelajaran',
                    'jam' => $jam,
                    'cells' => $cells,
                ];
            }

            $days[] = [
                'hari' => $hari,
                'label' => strtoupper(JamPelajaran::HARI_OPTIONS[$hari] ?? $hari),
                'rows' => $rows,
            ];
        }

        return [
            'days' => $days,
            'conflict_keys' => $conflictKeys,
            'conflict_count' => $conflictCount,
        ];
    }
}
