<?php

namespace App\Services\Absensi;

use App\Models\Absensi;
use App\Models\AbsensiGuruSlot;
use App\Models\AbsensiTendik;
use App\Models\Kelas;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Support\StudentNameQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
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

    /**
     * Paginated per-student recap with one count column per status.
     *
     * @param  array<string, mixed>  $filters
     */
    public function perSiswa(array $filters, int $perHalaman = 15): LengthAwarePaginator
    {
        $query = Student::query()->with(['user:id,name', 'kelas.tingkat']);

        if (! empty($filters['tingkat_id'])) {
            $query->whereHas('kelas', fn ($q) => $q->where('tingkat_id', (int) $filters['tingkat_id']));
        }

        if (! empty($filters['kelas_id'])) {
            $query->where('kelas_id', (int) $filters['kelas_id']);
        }

        if (! empty($filters['status'])) {
            $query->whereHas('absensi', function ($q) use ($filters): void {
                $this->terapkanRentang($q, $filters);
                $q->where('status', $filters['status']);
            });
        }

        $statuses = [
            Absensi::STATUS_HADIR,
            Absensi::STATUS_TERLAMBAT,
            Absensi::STATUS_SAKIT,
            Absensi::STATUS_IZIN,
            Absensi::STATUS_ALPA,
        ];

        foreach ($statuses as $status) {
            $query->withCount(["absensi as {$status}" => function ($q) use ($filters, $status): void {
                $this->terapkanRentang($q, $filters);
                $q->where('status', $status);
            }]);
        }

        $query->withCount(['absensi as total' => function ($q) use ($filters): void {
            $this->terapkanRentang($q, $filters);
        }]);

        return StudentNameQuery::orderByNama($query)->paginate($perHalaman, ['*'], 'siswa_page')->withQueryString();
    }

    /**
     * Build a formal monthly report grouped by class for the PDF template.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function laporanBulanan(array $filters): array
    {
        $bulan = preg_match('/^\d{4}-\d{2}$/', (string) ($filters['bulan'] ?? ''))
            ? (string) $filters['bulan']
            : Carbon::now('Asia/Jakarta')->format('Y-m');

        [$tahun, $bulanAngka] = explode('-', $bulan);
        $mulai = Carbon::create((int) $tahun, (int) $bulanAngka, 1);
        $akhir = $mulai->copy()->endOfMonth();
        $daysInMonth = $mulai->daysInMonth;

        $dayColumns = [];

        for ($hari = 1; $hari <= $daysInMonth; $hari++) {
            $dayColumns[] = ['day' => $hari];
        }

        $kelasQuery = Kelas::query()->with('tingkat')->orderBy('nama_kelas');

        if (! empty($filters['kelas_id'])) {
            $kelasQuery->where('id', (int) $filters['kelas_id']);
        } elseif (! empty($filters['tingkat_id'])) {
            $kelasQuery->where('tingkat_id', (int) $filters['tingkat_id']);
        }

        $kelases = $kelasQuery->get();

        $absensis = Absensi::query()
            ->select(['id', 'tanggal', 'student_id', 'status', 'mode'])
            ->whereNotNull('student_id')
            ->whereDate('tanggal', '>=', $mulai->toDateString())
            ->whereDate('tanggal', '<=', $akhir->toDateString())
            ->get();

        $kode = [
            Absensi::STATUS_HADIR => 'H',
            Absensi::STATUS_TERLAMBAT => 'T',
            Absensi::STATUS_SAKIT => 'S',
            Absensi::STATUS_IZIN => 'I',
            Absensi::STATUS_ALPA => 'A',
        ];

        $indexAbsensi = [];

        foreach ($absensis as $absensi) {
            $indexAbsensi[$absensi->student_id][(int) $absensi->tanggal->format('d')] = $kode[$absensi->status] ?? '';
        }

        $reports = [];

        foreach ($kelases as $kelas) {
            $siswas = StudentNameQuery::orderByNama(
                Student::query()
                    ->select(['id', 'user_id', 'nisn', 'nipd', 'jenis_kelamin', 'kelas_id'])
                    ->with('user:id,name')
                    ->where('kelas_id', $kelas->id)
            )->get();

            $rows = [];
            $ringkasan = ['H' => 0, 'T' => 0, 'S' => 0, 'I' => 0, 'A' => 0];

            foreach ($siswas as $index => $siswa) {
                $statuses = [];
                $counts = ['H' => 0, 'T' => 0, 'S' => 0, 'I' => 0, 'A' => 0];

                foreach ($dayColumns as $kolom) {
                    $kodeStatus = $indexAbsensi[$siswa->id][$kolom['day']] ?? '';
                    $statuses[$kolom['day']] = ['code' => $kodeStatus];

                    if (isset($counts[$kodeStatus])) {
                        $counts[$kodeStatus]++;
                        $ringkasan[$kodeStatus]++;
                    }
                }

                $total = array_sum($counts);
                $hadir = $counts['H'] + $counts['T'];
                $rows[] = [
                    'no' => $index + 1,
                    'kode' => $siswa->nisn ?? '-',
                    'kode2' => $siswa->nipd ?? '-',
                    'nama' => $siswa->nama,
                    'jk' => $siswa->jenis_kelamin,
                    'statuses' => $statuses,
                    'counts' => $counts,
                    'total' => $total,
                    'persen' => $total > 0 ? round($hadir / $total * 100, 1) : 0,
                ];
            }

            $reports[] = [
                'kelas' => $kelas,
                'bulanLabel' => $mulai->translatedFormat('F Y'),
                'daysInMonth' => $daysInMonth,
                'dayColumns' => $dayColumns,
                'rows' => $rows,
                'semester' => $this->semesterLabel($filters),
                'summary' => array_merge($ringkasan, [
                    'total_siswa' => $siswas->count(),
                    'total_l' => $siswas->where('jenis_kelamin', 'L')->count(),
                    'total_p' => $siswas->where('jenis_kelamin', 'P')->count(),
                ]),
                'waliKelas' => null,
            ];
        }

        $tahunAjaran = null;

        if (! empty($filters['tahun_ajaran_id'])) {
            $tahunAjaran = TahunAjaran::find((int) $filters['tahun_ajaran_id']);
        } else {
            $tahunAjaran = TahunAjaran::where('is_active', true)->first() ?? TahunAjaran::orderByDesc('tanggal_mulai')->first();
        }

        $profil = SchoolProfile::current();

        return [
            'reports' => $reports,
            'profil' => $profil,
            'tahunAjaran' => $tahunAjaran,
            'periodeLabel' => $mulai->translatedFormat('F Y'),
            'semesterLabel' => $this->semesterLabel($filters),
            'isSiswa' => true,
        ];
    }

    /**
     * Build either a monthly or a period summary report from the given filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function laporan(array $filters): array
    {
        return ($filters['periode'] ?? 'bulan') === 'bulan'
            ? $this->laporanBulanan($filters)
            : $this->laporanPeriode($filters);
    }

    /**
     * Build a summary report for one semester or one academic year.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function laporanPeriode(array $filters): array
    {
        $periode = ($filters['periode'] ?? 'semester') === 'tahun' ? 'tahun' : 'semester';

        $tahunAjaran = ! empty($filters['tahun_ajaran_id'])
            ? TahunAjaran::find((int) $filters['tahun_ajaran_id'])
            : (TahunAjaran::where('is_active', true)->first() ?? TahunAjaran::orderByDesc('tanggal_mulai')->first());

        if ($tahunAjaran) {
            $mulai = Carbon::parse($tahunAjaran->tanggal_mulai);
            $akhir = Carbon::parse($tahunAjaran->tanggal_selesai);

            if ($periode === 'semester') {
                $ganjil = strtolower((string) ($filters['semester'] ?? 'ganjil')) === 'ganjil';
                $mulai = $ganjil ? Carbon::create((int) $mulai->format('Y'), 7, 1) : Carbon::create((int) $mulai->format('Y'), 1, 1);
                $akhir = $ganjil ? Carbon::create((int) $mulai->format('Y'), 12, 31) : Carbon::create((int) $mulai->format('Y'), 6, 30);
            }
        } else {
            $mulai = Carbon::now('Asia/Jakarta')->startOfYear();
            $akhir = Carbon::now('Asia/Jakarta')->endOfYear();
        }

        $kelasQuery = Kelas::query()->with('tingkat')->orderBy('nama_kelas');

        if (! empty($filters['kelas_id'])) {
            $kelasQuery->where('id', (int) $filters['kelas_id']);
        } elseif (! empty($filters['tingkat_id'])) {
            $kelasQuery->where('tingkat_id', (int) $filters['tingkat_id']);
        }

        $kelases = $kelasQuery->get();

        $absensis = Absensi::query()
            ->select(['id', 'student_id', 'status'])
            ->whereNotNull('student_id')
            ->whereDate('tanggal', '>=', $mulai->toDateString())
            ->whereDate('tanggal', '<=', $akhir->toDateString())
            ->get();

        $kodeStatus = [
            Absensi::STATUS_HADIR => 'H',
            Absensi::STATUS_TERLAMBAT => 'T',
            Absensi::STATUS_SAKIT => 'S',
            Absensi::STATUS_IZIN => 'I',
            Absensi::STATUS_ALPA => 'A',
        ];

        $index = [];

        foreach ($absensis as $absensi) {
            $kode = $kodeStatus[$absensi->status] ?? null;

            if ($kode !== null) {
                $index[$absensi->student_id][$kode] = ($index[$absensi->student_id][$kode] ?? 0) + 1;
            }
        }

        $summaryGroups = [];

        foreach ($kelases as $kelas) {
            $siswas = StudentNameQuery::orderByNama(
                Student::query()
                    ->select(['id', 'user_id', 'nisn', 'nipd', 'jenis_kelamin'])
                    ->with('user:id,name')
                    ->where('kelas_id', $kelas->id)
            )->get();

            $rows = [];
            $rekapitulasi = ['H' => 0, 'T' => 0, 'S' => 0, 'I' => 0, 'A' => 0];

            foreach ($siswas as $i => $siswa) {
                $counts = array_merge(['H' => 0, 'T' => 0, 'S' => 0, 'I' => 0, 'A' => 0], $index[$siswa->id] ?? []);
                $total = array_sum($counts);
                $hadir = $counts['H'] + $counts['T'];

                foreach ($rekapitulasi as $kode => $nilai) {
                    $rekapitulasi[$kode] += $counts[$kode];
                }

                $rows[] = [
                    'no' => $i + 1,
                    'kode' => $siswa->nisn ?? '-',
                    'kode2' => $siswa->nipd ?? '-',
                    'nama' => $siswa->nama,
                    'jk' => $siswa->jenis_kelamin,
                    'counts' => $counts,
                    'total' => $total,
                    'persen' => $total > 0 ? round($hadir / $total * 100, 1) : 0,
                ];
            }

            $summaryGroups[] = [
                'kelas' => $kelas,
                'rows' => $rows,
                'profil' => SchoolProfile::current(),
                'tahunAjaran' => $tahunAjaran,
                'semester' => $periode === 'semester' ? ucfirst((string) ($filters['semester'] ?? 'ganjil')) : '-',
                'rekapitulasi' => $rekapitulasi,
            ];
        }

        $namaTahun = $tahunAjaran?->tahun_ajaran ?? $tahunAjaran?->nama ?? '-';
        $labelSemester = $periode === 'semester'
            ? 'Semester '.ucfirst((string) ($filters['semester'] ?? 'ganjil'))
            : 'Tahun Ajaran';

        return [
            'summaryGroups' => $summaryGroups,
            'reports' => [],
            'profil' => SchoolProfile::current(),
            'tahunAjaran' => $tahunAjaran,
            'periodeLabel' => $periode === 'tahun' ? $namaTahun : $labelSemester.' '.$namaTahun,
            'semesterLabel' => $labelSemester,
            'isSiswa' => true,
            'jenisLaporan' => $periode,
        ];
    }

    /**
     * Attendance rows for teachers, filtered like the student reports.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Absensi>
     */
    public function barisGuru(array $filters): Collection
    {
        $query = Absensi::query()->with('guru')->whereNotNull('user_id');

        $this->terapkanRentang($query, $filters);

        return $query->orderBy('tanggal')->orderBy('id')->get();
    }

    /**
     * Build the teacher report for the chosen period.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function laporanGuru(array $filters): array
    {
        $bulan = preg_match('/^\d{4}-\d{2}$/', (string) ($filters['bulan'] ?? ''))
            ? (string) $filters['bulan']
            : Carbon::now('Asia/Jakarta')->format('Y-m');

        $mulai = ! empty($filters['tanggal_mulai']) ? Carbon::parse($filters['tanggal_mulai']) : Carbon::parse($bulan.'-01');
        $akhir = ! empty($filters['tanggal_selesai']) ? Carbon::parse($filters['tanggal_selesai']) : $mulai->copy()->endOfMonth();

        if (($filters['periode'] ?? 'bulan') === 'bulan') {
            $mulai = Carbon::parse($bulan.'-01');
            $akhir = $mulai->copy()->endOfMonth();
        }

        $bulanan = ($filters['periode'] ?? 'bulan') === 'bulan';
        $hari = [];

        if ($bulanan) {
            for ($tanggal = $mulai->copy(); $tanggal->lessThanOrEqualTo($akhir); $tanggal->addDay()) {
                $hari[] = $tanggal->copy();
            }
        }

        $gurus = User::query()
            ->select(['id', 'name'])
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_GURU])
            ->orderBy('name')
            ->get();

        $kode = [
            Absensi::STATUS_HADIR => 'H',
            Absensi::STATUS_TERLAMBAT => 'T',
            Absensi::STATUS_SAKIT => 'S',
            Absensi::STATUS_IZIN => 'I',
            Absensi::STATUS_ALPA => 'A',
        ];

        $indexHari = [];
        $indexStatus = [];

        foreach ($this->barisGuru($filters) as $absensi) {
            $indexHari[$absensi->user_id][$absensi->tanggal->toDateString()] = $absensi->status;
            $kodeStatus = $kode[$absensi->status] ?? null;

            if ($kodeStatus !== null) {
                $indexStatus[$absensi->user_id][$kodeStatus] = ($indexStatus[$absensi->user_id][$kodeStatus] ?? 0) + 1;
            }
        }

        // Slot QR guru (2 scan/jam pelajaran) melengkapi status harian bila
        // tidak ada catatan sakit/izin eksplisit di tabel absensi.
        $slotCounts = [];
        $slotQuery = AbsensiGuruSlot::query()
            ->select(['user_id', 'tanggal', 'status', 'waktu_masuk', 'waktu_selesai'])
            ->whereBetween('tanggal', [$mulai->toDateString(), $akhir->toDateString()]);

        foreach ($slotQuery->get() as $slot) {
            $userId = (int) $slot->user_id;
            $tanggalStr = $slot->tanggal->toDateString();
            $slotCounts[$userId] ??= ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'belum_lengkap' => 0];

            if ($slot->isLengkap()) {
                $slotCounts[$userId]['hadir']++;

                if (! isset($indexHari[$userId][$tanggalStr])) {
                    $indexHari[$userId][$tanggalStr] = Absensi::STATUS_HADIR;
                }
            } elseif (in_array($slot->status, [AbsensiGuruSlot::STATUS_SAKIT, AbsensiGuruSlot::STATUS_IZIN], true)) {
                $slotCounts[$userId][$slot->status]++;
            } else {
                $slotCounts[$userId]['belum_lengkap']++;
            }
        }

        // Hitung ulang indeks status agar mengikuti gabungan absensi + slot.
        $indexStatus = [];
        foreach ($indexHari as $userId => $perTanggal) {
            foreach ($perTanggal as $status) {
                $kodeStatus = $kode[$status] ?? null;

                if ($kodeStatus !== null) {
                    $indexStatus[$userId][$kodeStatus] = ($indexStatus[$userId][$kodeStatus] ?? 0) + 1;
                }
            }
        }

        $rows = [];
        $rekapitulasi = ['H' => 0, 'T' => 0, 'S' => 0, 'I' => 0, 'A' => 0];

        foreach ($gurus as $i => $guru) {
            $statuses = [];
            $counts = ['H' => 0, 'T' => 0, 'S' => 0, 'I' => 0, 'A' => 0];

            if ($bulanan) {
                foreach ($hari as $tanggal) {
                    $kodeStatus = $kode[$indexHari[$guru->id][$tanggal->toDateString()] ?? ''] ?? '';
                    $statuses[$tanggal->toDateString()] = ['code' => $kodeStatus, 'label' => $tanggal->format('d')];

                    if (isset($counts[$kodeStatus])) {
                        $counts[$kodeStatus]++;
                    }
                }
            } else {
                $counts = array_merge($counts, $indexStatus[$guru->id] ?? []);
            }

            foreach ($counts as $kodeStatus => $nilai) {
                $rekapitulasi[$kodeStatus] += $nilai;
            }

            $total = array_sum($counts);

            $rows[] = [
                'no' => $i + 1,
                'kode' => (string) $guru->id,
                'nama' => $guru->name,
                'statuses' => $statuses,
                'counts' => $counts,
                'total' => $total,
                'persen' => $total > 0 ? round(($counts['H'] + $counts['T']) / $total * 100, 1) : 0,
                'slotCounts' => $slotCounts[$guru->id] ?? ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'belum_lengkap' => 0],
            ];
        }

        $profil = SchoolProfile::current();
        $tahunAjaran = ! empty($filters['tahun_ajaran_id'])
            ? TahunAjaran::find((int) $filters['tahun_ajaran_id'])
            : (TahunAjaran::where('is_active', true)->first() ?? TahunAjaran::orderByDesc('tanggal_mulai')->first());

        $periodeLabel = $mulai->translatedFormat('F Y');

        if (($filters['periode'] ?? 'bulan') !== 'bulan') {
            $periodeLabel = ($filters['periode'] === 'tahun')
                ? ($tahunAjaran?->nama ?? $tahunAjaran?->tahun_ajaran ?? $periodeLabel)
                : (ucfirst((string) ($filters['semester'] ?? 'ganjil')).' '.($tahunAjaran?->nama ?? ''));
        }

        return [
            'reports' => [['rows' => $rows, 'hari' => $hari, 'bulanLabel' => $mulai->translatedFormat('F Y')]],
            'summaryGroups' => [['rows' => $rows, 'rekapitulasi' => $rekapitulasi]],
            'profil' => $profil,
            'tahunAjaran' => $tahunAjaran,
            'periodeLabel' => $periodeLabel,
            'semesterLabel' => ucfirst((string) ($filters['semester'] ?? 'ganjil')),
            'jenisLaporan' => $filters['periode'] ?? 'bulan',
            'isSiswa' => false,
        ];
    }

    /**
     * Build a single teacher's attendance detail for the chosen range.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function detailGuru(User $guru, array $filters): array
    {
        $rentang = strtolower((string) ($filters['rentang'] ?? 'bulan'));

        if (! in_array($rentang, ['minggu', 'bulan', 'semester', 'tahun', 'total'], true)) {
            $rentang = 'bulan';
        }

        $tahunAjaran = ! empty($filters['tahun_ajaran_id'])
            ? TahunAjaran::find((int) $filters['tahun_ajaran_id'])
            : (TahunAjaran::where('is_active', true)->first() ?? TahunAjaran::orderByDesc('tanggal_mulai')->first());

        [$mulai, $akhir, $periodeLabel] = $this->rentangDetailGuru($rentang, $filters, $tahunAjaran);

        $queryAbsensi = Absensi::query()->where('user_id', $guru->id)->whereNotNull('user_id');
        $querySlot = AbsensiGuruSlot::query()->where('user_id', $guru->id);

        if ($mulai !== null) {
            $queryAbsensi->whereDate('tanggal', '>=', $mulai->toDateString());
            $querySlot->whereDate('tanggal', '>=', $mulai->toDateString());
        }

        if ($akhir !== null) {
            $queryAbsensi->whereDate('tanggal', '<=', $akhir->toDateString());
            $querySlot->whereDate('tanggal', '<=', $akhir->toDateString());
        }

        $absensis = $queryAbsensi->orderBy('tanggal')->orderBy('id')->get();
        $slots = $querySlot
            ->with(['kelas:id,nama_kelas', 'mataPelajaran:id,kode_pelajaran,nama_mata_pelajaran', 'jamPelajaran:id,urutan'])
            ->orderBy('tanggal')->orderBy('id')->get();

        $entri = [];
        $statusHarian = [];
        $slotHadirPerTanggal = [];
        $slotCounts = ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'belum_lengkap' => 0];

        foreach ($absensis as $absensi) {
            $tanggal = $absensi->tanggal->toDateString();
            $statusHarian[$tanggal] = $absensi->status;
            $entri[] = [
                'tanggal' => $tanggal,
                'urutan' => 0,
                'jenis' => 'Absensi Harian',
                'keterangan' => $absensi->keterangan ?: '-',
                'masuk' => $absensi->status === Absensi::STATUS_HADIR ? $absensi->waktu?->format('H:i') : null,
                'selesai' => null,
                'status' => $absensi->status,
                'statusLabel' => ucfirst($absensi->status),
                'sumber' => $absensi->sumber,
            ];
        }

        foreach ($slots as $slot) {
            $tanggal = $slot->tanggal->toDateString();
            $labelSlot = 'Jam '.($slot->jamPelajaran?->urutan ?? '-').' · '
                .($slot->kelas?->nama_kelas ?? '-').' · '
                .($slot->mataPelajaran?->nama_mata_pelajaran ?? '-');
            $lengkap = $slot->isLengkap();
            $status = $lengkap ? Absensi::STATUS_HADIR : $slot->status;

            if ($lengkap) {
                $slotHadirPerTanggal[$tanggal] = true;
                $slotCounts['hadir']++;
            } elseif (in_array($slot->status, [AbsensiGuruSlot::STATUS_SAKIT, AbsensiGuruSlot::STATUS_IZIN], true)) {
                $slotCounts[$slot->status]++;
            } else {
                $slotCounts['belum_lengkap']++;
            }

            $entri[] = [
                'tanggal' => $tanggal,
                'urutan' => (int) ($slot->jamPelajaran?->urutan ?? 0),
                'jenis' => 'Slot Mengajar',
                'keterangan' => $slot->alasan ? $labelSlot.' · '.$slot->alasan : $labelSlot,
                'masuk' => $slot->waktu_masuk?->format('H:i'),
                'selesai' => $slot->waktu_selesai?->format('H:i'),
                'status' => $status,
                'statusLabel' => $lengkap ? 'Hadir' : ucfirst($slot->status),
                'sumber' => $slot->sumber,
            ];
        }

        $statusHarianGabungan = $statusHarian;
        foreach (array_keys($slotHadirPerTanggal) as $tanggal) {
            if (! isset($statusHarianGabungan[$tanggal])) {
                $statusHarianGabungan[$tanggal] = Absensi::STATUS_HADIR;
            }
        }
        ksort($statusHarianGabungan);

        $counts = ['H' => 0, 'S' => 0, 'I' => 0];
        foreach ($statusHarianGabungan as $status) {
            $kode = strtoupper(substr($status, 0, 1));

            if (isset($counts[$kode])) {
                $counts[$kode]++;
            }
        }

        $total = array_sum($counts);
        usort($entri, fn (array $a, array $b): int => [$b['tanggal'], $a['urutan']] <=> [$a['tanggal'], $b['urutan']]);

        return [
            'guru' => $guru,
            'rentang' => $rentang,
            'periodeLabel' => $periodeLabel,
            'mulai' => $mulai,
            'akhir' => $akhir,
            'entri' => $entri,
            'counts' => $counts,
            'total' => $total,
            'persen' => $total > 0 ? round($counts['H'] / $total * 100, 1) : 0,
            'slotCounts' => $slotCounts,
            'profil' => SchoolProfile::current(),
        ];
    }

    /**
     * Build the tendik attendance recap with last scan room, time, and percentage.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function laporanTendik(array $filters): array
    {
        $tahunAjaran = ! empty($filters['tahun_ajaran_id'])
            ? TahunAjaran::find((int) $filters['tahun_ajaran_id'])
            : (TahunAjaran::where('is_active', true)->first() ?? TahunAjaran::orderByDesc('tanggal_mulai')->first());

        $periode = strtolower((string) ($filters['periode'] ?? 'bulan'));
        $rentang = in_array($periode, ['semester', 'tahun'], true) ? $periode : 'bulan';
        [$mulai, $akhir, $periodeLabel] = $this->rentangDetailGuru($rentang, array_merge($filters, [
            'bulan' => preg_match('/^\d{4}-\d{2}$/', (string) ($filters['bulan'] ?? ''))
                ? (string) $filters['bulan']
                : Carbon::now('Asia/Jakarta')->format('Y-m'),
            'semester' => $filters['semester'] ?? 'ganjil',
        ]), $tahunAjaran);

        $tendiks = User::query()
            ->select(['id', 'name'])
            ->where('role', User::ROLE_TENDIK)
            ->orderBy('name')
            ->get();

        $entri = AbsensiTendik::query()
            ->with('ruangan:id,kode_ruangan,nama_ruangan')
            ->whereIn('user_id', $tendiks->pluck('id')->all() ?: [0])
            ->when($mulai !== null, fn ($query) => $query->whereDate('tanggal', '>=', $mulai->toDateString()))
            ->when($akhir !== null, fn ($query) => $query->whereDate('tanggal', '<=', $akhir->toDateString()))
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $perTendik = [];

        foreach ($entri as $item) {
            $userId = (int) $item->user_id;
            $perTendik[$userId] ??= ['counts' => ['H' => 0, 'S' => 0, 'I' => 0], 'scanTerakhir' => null];

            $kode = strtoupper(substr($item->status, 0, 1));

            if (isset($perTendik[$userId]['counts'][$kode])) {
                $perTendik[$userId]['counts'][$kode]++;
            }

            if ($item->status === AbsensiTendik::STATUS_HADIR
                && $item->ruangan_id !== null
                && ($perTendik[$userId]['scanTerakhir'] === null
                    || $item->tanggal->toDateString() >= $perTendik[$userId]['scanTerakhir']['tanggal'])) {
                $perTendik[$userId]['scanTerakhir'] = [
                    'tanggal' => $item->tanggal->toDateString(),
                    'ruangan' => $item->ruangan?->nama_ruangan ?? '-',
                    'kode_ruangan' => $item->ruangan?->kode_ruangan ?? '-',
                    'waktu' => $item->waktu?->format('H:i') ?? '-',
                ];
            }
        }

        $rows = [];
        $rekapitulasi = ['H' => 0, 'S' => 0, 'I' => 0];

        foreach ($tendiks as $index => $tendik) {
            $counts = $perTendik[$tendik->id]['counts'] ?? ['H' => 0, 'S' => 0, 'I' => 0];
            $scan = $perTendik[$tendik->id]['scanTerakhir'] ?? null;
            $total = array_sum($counts);

            foreach ($counts as $kode => $nilai) {
                $rekapitulasi[$kode] += $nilai;
            }

            $rows[] = [
                'no' => $index + 1,
                'kode' => (string) $tendik->id,
                'nama' => $tendik->name,
                'counts' => $counts,
                'total' => $total,
                'persen' => $total > 0 ? round($counts['H'] / $total * 100, 1) : 0,
                'ruangan_terakhir' => $scan['ruangan'] ?? '-',
                'kode_ruangan_terakhir' => $scan['kode_ruangan'] ?? '-',
                'waktu_scan_terakhir' => $scan['waktu'] ?? '-',
                'tanggal_scan_terakhir' => $scan['tanggal'] ?? '-',
            ];
        }

        return [
            'reports' => [['rows' => $rows]],
            'summaryGroups' => [['rows' => $rows, 'rekapitulasi' => $rekapitulasi]],
            'profil' => SchoolProfile::current(),
            'tahunAjaran' => $tahunAjaran,
            'periodeLabel' => $periodeLabel,
            'jenisLaporan' => $rentang,
        ];
    }

    /**
     * Build one tendik's detailed attendance for the chosen range.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function detailTendik(User $tendik, array $filters): array
    {
        $rentang = strtolower((string) ($filters['rentang'] ?? 'bulan'));

        if (! in_array($rentang, ['minggu', 'bulan', 'semester', 'tahun', 'total'], true)) {
            $rentang = 'bulan';
        }

        $tahunAjaran = ! empty($filters['tahun_ajaran_id'])
            ? TahunAjaran::find((int) $filters['tahun_ajaran_id'])
            : (TahunAjaran::where('is_active', true)->first() ?? TahunAjaran::orderByDesc('tanggal_mulai')->first());

        [$mulai, $akhir, $periodeLabel] = $this->rentangDetailGuru($rentang, $filters, $tahunAjaran);

        $query = AbsensiTendik::query()
            ->with('ruangan:id,kode_ruangan,nama_ruangan')
            ->where('user_id', $tendik->id);

        if ($mulai !== null) {
            $query->whereDate('tanggal', '>=', $mulai->toDateString());
        }

        if ($akhir !== null) {
            $query->whereDate('tanggal', '<=', $akhir->toDateString());
        }

        $entri = [];
        $counts = ['H' => 0, 'S' => 0, 'I' => 0];

        foreach ($query->orderByDesc('tanggal')->orderByDesc('id')->get() as $item) {
            $kode = strtoupper(substr($item->status, 0, 1));

            if (isset($counts[$kode])) {
                $counts[$kode]++;
            }

            $entri[] = [
                'tanggal' => $item->tanggal->toDateString(),
                'ruangan' => $item->ruangan
                    ? $item->ruangan->nama_ruangan.' ('.$item->ruangan->kode_ruangan.')'
                    : '-',
                'waktu' => $item->waktu?->format('H:i') ?? '-',
                'status' => $item->status,
                'statusLabel' => ucfirst($item->status),
                'sumber' => $item->sumber,
                'alasan' => $item->alasan,
            ];
        }

        $total = array_sum($counts);

        return [
            'tendik' => $tendik,
            'rentang' => $rentang,
            'periodeLabel' => $periodeLabel,
            'mulai' => $mulai,
            'akhir' => $akhir,
            'entri' => $entri,
            'counts' => $counts,
            'total' => $total,
            'persen' => $total > 0 ? round($counts['H'] / $total * 100, 1) : 0,
            'profil' => SchoolProfile::current(),
        ];
    }

    /**
     * Resolve the date boundaries and label for the teacher detail range.
     *
     * @param  array<string, mixed>  $filters
     * @return array{0: ?Carbon, 1: ?Carbon, 2: string}
     */
    private function rentangDetailGuru(string $rentang, array $filters, ?TahunAjaran $tahunAjaran): array
    {
        $sekarang = Carbon::now('Asia/Jakarta');

        return match ($rentang) {
            'minggu' => (function () use ($filters, $sekarang): array {
                $tanggal = ! empty($filters['tanggal']) ? Carbon::parse($filters['tanggal']) : $sekarang;
                $mulai = $tanggal->copy()->startOfWeek(Carbon::MONDAY);
                $akhir = $tanggal->copy()->endOfWeek(Carbon::SUNDAY);

                return [$mulai, $akhir, $mulai->translatedFormat('d F Y').' – '.$akhir->translatedFormat('d F Y')];
            })(),
            'semester' => (function () use ($filters, $tahunAjaran, $sekarang): array {
                $ganjil = strtolower((string) ($filters['semester'] ?? 'ganjil')) !== 'genap';
                $tahun = (int) ($tahunAjaran?->tanggal_mulai
                    ? Carbon::parse($tahunAjaran->tanggal_mulai)->format('Y')
                    : $sekarang->format('Y'));
                $mulai = $ganjil ? Carbon::create($tahun, 7, 1) : Carbon::create($tahun, 1, 1);
                $akhir = $ganjil ? Carbon::create($tahun, 12, 31) : Carbon::create($tahun, 6, 30);

                return [$mulai, $akhir, ($ganjil ? 'Ganjil' : 'Genap').' '.($tahunAjaran?->nama ?? $tahun)];
            })(),
            'tahun' => $tahunAjaran
                ? [Carbon::parse($tahunAjaran->tanggal_mulai), Carbon::parse($tahunAjaran->tanggal_selesai), (string) $tahunAjaran->nama]
                : [$sekarang->copy()->startOfYear(), $sekarang->copy()->endOfYear(), (string) $sekarang->year],
            'total' => [null, null, 'Seluruh Data'],
            default => (function () use ($filters, $sekarang): array {
                $bulan = preg_match('/^\d{4}-\d{2}$/', (string) ($filters['bulan'] ?? ''))
                    ? (string) $filters['bulan']
                    : $sekarang->format('Y-m');
                $mulai = Carbon::parse($bulan.'-01');

                return [$mulai, $mulai->copy()->endOfMonth(), $mulai->translatedFormat('F Y')];
            })(),
        };
    }

    /**
     * @param  Builder  $query
     * @param  array<string, mixed>  $filters
     */
    private function terapkanRentang($query, array $filters): void
    {
        if (! empty($filters['tanggal_mulai'])) {
            $query->whereDate('tanggal', '>=', $filters['tanggal_mulai']);
        }

        if (! empty($filters['tanggal_selesai'])) {
            $query->whereDate('tanggal', '<=', $filters['tanggal_selesai']);
        }

        if (! empty($filters['bulan']) && preg_match('/^\d{4}-\d{2}$/', (string) $filters['bulan'])) {
            $awal = Carbon::parse($filters['bulan'].'-01');
            $query->whereDate('tanggal', '>=', $awal->toDateString())
                ->whereDate('tanggal', '<=', $awal->copy()->endOfMonth()->toDateString());
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function semesterLabel(array $filters): string
    {
        $semester = strtolower((string) ($filters['semester'] ?? ''));

        if (in_array($semester, ['ganjil', 'genap'], true)) {
            return ucfirst($semester);
        }

        $bulan = (int) (explode('-', (string) ($filters['bulan'] ?? Carbon::now('Asia/Jakarta')->format('Y-m')))[1] ?? 0);

        return $bulan >= 7 ? 'Ganjil' : 'Genap';
    }
}
