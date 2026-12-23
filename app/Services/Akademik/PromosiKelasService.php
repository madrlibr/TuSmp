<?php

namespace App\Services\Akademik;

use App\Models\Alumni;
use App\Models\Kelas;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\TahunAjaran;
use App\Models\Tingkat;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PromosiKelasService
{
    public function __construct(private readonly AcademicYearService $academicYear) {}

    /**
     * Resolve the numeric level (7, 8, 9) of a tingkat from its code or name.
     */
    public function levelOf(?Tingkat $tingkat): ?int
    {
        if (! $tingkat) {
            return null;
        }

        $raw = strtoupper(trim((string) ($tingkat->kode_tingkat ?: $tingkat->nama_tingkat)));

        if ($raw === '') {
            return null;
        }

        if (preg_match('/\b(IX|VIII|VII)\b/', $raw, $matches) === 1) {
            return ['VII' => 7, 'VIII' => 8, 'IX' => 9][$matches[1]];
        }

        if (preg_match('/(\d{1,2})/', $raw, $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }

    /**
     * Build the promotion rows for every tingkat using active-year enrollments.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function tingkatRows(?TahunAjaran $activeYear = null): Collection
    {
        $activeYear ??= $this->academicYear->active();

        $tingkatList = Tingkat::query()
            ->orderBy('id')
            ->get();

        $levels = $tingkatList->mapWithKeys(fn (Tingkat $tingkat) => [$tingkat->id => $this->levelOf($tingkat)]);

        $eligible = $tingkatList
            ->filter(fn (Tingkat $tingkat) => in_array($levels[$tingkat->id] ?? null, [7, 8, 9], true))
            ->sortBy(fn (Tingkat $tingkat) => $levels[$tingkat->id])
            ->values();

        $kelasByTingkat = Kelas::query()
            ->orderBy('nama_kelas')
            ->orderBy('id')
            ->get()
            ->groupBy('tingkat_id');

        $classCounts = $activeYear
            ? StudentEnrollment::query()
                ->where('tahun_ajaran_id', $activeYear->id)
                ->where('status', StudentEnrollment::STATUS_AKTIF)
                ->whereNotNull('kelas_id')
                ->selectRaw('kelas_id, COUNT(*) as total')
                ->groupBy('kelas_id')
                ->pluck('total', 'kelas_id')
            : Student::query()
                ->whereNotNull('kelas_id')
                ->selectRaw('kelas_id, COUNT(*) as total')
                ->groupBy('kelas_id')
                ->pluck('total', 'kelas_id');

        foreach ($kelasByTingkat as $kelasCollection) {
            foreach ($kelasCollection as $kelas) {
                $kelas->setAttribute('students_count', (int) ($classCounts[$kelas->id] ?? 0));
            }
        }

        return $eligible->map(function (Tingkat $tingkat) use ($levels, $eligible, $kelasByTingkat): array {
            $level = $levels[$tingkat->id];
            $isAlumni = $level >= 9;

            $kelas = $kelasByTingkat->get($tingkat->id, collect())->values();

            $tujuanTingkat = $isAlumni
                ? null
                : $eligible->first(fn (Tingkat $kandidat) => $levels[$kandidat->id] === $level + 1);

            $tujuanKelas = $tujuanTingkat
                ? $kelasByTingkat->get($tujuanTingkat->id, collect())->values()
                : collect();

            return [
                'tingkat' => $tingkat,
                'level' => $level,
                'is_alumni' => $isAlumni,
                'kelas' => $kelas,
                'jumlah' => (int) $kelas->sum('students_count'),
                'tujuan_tingkat' => $tujuanTingkat,
                'tujuan_kelas' => $tujuanKelas,
                'bisa_diproses' => $isAlumni || $tujuanKelas->isNotEmpty(),
            ];
        });
    }

    /**
     * Roll every active student of the selected tingkat randomly and evenly into
     * the next academic year, then activate that next academic year.
     *
     * @param  array<int, int|string>  $tingkatIds
     * @return array{naik: int, alumni: int, tahun_ajaran: string}
     */
    public function promoteByTingkat(array $tingkatIds, int $tahunLulus, ?string $tanggalLulus = null): array
    {
        $activeYear = $this->academicYear->active();

        if (! $activeYear) {
            throw ValidationException::withMessages([
                'tahun_ajaran' => 'Tahun ajaran aktif belum ditentukan. Aktifkan tahun ajaran terlebih dahulu sebelum memproses naik kelas.',
            ]);
        }

        $tingkatIds = array_values(array_unique(array_map('intval', $tingkatIds)));

        $tingkatValid = Tingkat::query()
            ->whereIn('id', $tingkatIds)
            ->get()
            ->keyBy('id');

        $errors = [];

        foreach ($tingkatIds as $tingkatId) {
            $tingkat = $tingkatValid->get($tingkatId);

            if (! $tingkat) {
                $errors['tingkat_ids'] = 'Tingkat yang dipilih tidak ditemukan.';

                continue;
            }

            $level = $this->levelOf($tingkat);

            if ($level === null || $level < 7 || $level > 9) {
                $errors['tingkat_ids'] = 'Tingkat '.$tingkat->nama_tingkat.' tidak dikenali untuk proses naik kelas.';

                continue;
            }

            if ($level < 9) {
                $targetTingkat = Tingkat::query()
                    ->get()
                    ->first(fn (Tingkat $kandidat) => $this->levelOf($kandidat) === $level + 1);

                if (! $targetTingkat || ! Kelas::query()->where('tingkat_id', $targetTingkat->id)->exists()) {
                    $errors['tingkat_ids'] = 'Belum ada kelas pada tingkat '.($level + 1).' untuk menampung siswa tingkat '.$tingkat->nama_tingkat.'.';
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $totalNaik = 0;
        $totalAlumni = 0;

        // Proses dari tingkat tertinggi agar siswa yang baru naik tidak ikut diproses ulang.
        $urutanTingkat = $tingkatValid
            ->sortByDesc(fn (Tingkat $tingkat) => $this->levelOf($tingkat))
            ->values();

        DB::transaction(function () use ($activeYear, $urutanTingkat, $tahunLulus, $tanggalLulus, &$totalNaik, &$totalAlumni): void {
            $nextYear = $this->academicYear->resolveNextYear($activeYear);

            foreach ($urutanTingkat as $tingkat) {
                $level = $this->levelOf($tingkat);
                $kelasAsal = Kelas::query()
                    ->where('tingkat_id', $tingkat->id)
                    ->get()
                    ->keyBy('id');

                if ($kelasAsal->isEmpty()) {
                    continue;
                }

                $sourceEnrollments = StudentEnrollment::query()
                    ->with('student')
                    ->where('tahun_ajaran_id', $activeYear->id)
                    ->where('status', StudentEnrollment::STATUS_AKTIF)
                    ->whereIn('kelas_id', $kelasAsal->keys())
                    ->get()
                    ->shuffle()
                    ->values();

                if ($sourceEnrollments->isEmpty()) {
                    continue;
                }

                if ($level >= 9) {
                    $now = now();
                    $enrollmentRows = [];

                    foreach ($sourceEnrollments as $enrollment) {
                        $siswa = $enrollment->student;
                        $kelas = $kelasAsal->get($enrollment->kelas_id);

                        if (! $siswa || ! $kelas) {
                            continue;
                        }

                        $enrollmentRows[] = [
                            'student_id' => $siswa->id,
                            'tahun_ajaran_id' => $nextYear->id,
                            'kelas_id' => $kelas->id,
                            'status' => StudentEnrollment::STATUS_ALUMNI,
                            'tahun_lulus' => $tahunLulus,
                            'tanggal_lulus' => $tanggalLulus,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];

                        $this->arsipkanAlumni($siswa, $kelas, $nextYear, $tahunLulus, $tanggalLulus);
                        $totalAlumni++;
                    }

                    if ($enrollmentRows !== []) {
                        StudentEnrollment::query()->upsert(
                            $enrollmentRows,
                            ['student_id', 'tahun_ajaran_id'],
                            ['kelas_id', 'status', 'tahun_lulus', 'tanggal_lulus', 'updated_at']
                        );
                    }

                    continue;
                }

                $targetTingkat = Tingkat::query()
                    ->get()
                    ->first(fn (Tingkat $kandidat) => $this->levelOf($kandidat) === $level + 1);

                $targetKelasIds = Kelas::query()
                    ->where('tingkat_id', $targetTingkat->id)
                    ->orderBy('nama_kelas')
                    ->orderBy('id')
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->values()
                    ->all();

                if ($targetKelasIds === []) {
                    continue;
                }

                $validStudents = $sourceEnrollments
                    ->map(fn (StudentEnrollment $enrollment) => $enrollment->student)
                    ->filter()
                    ->values();

                if ($validStudents->isEmpty()) {
                    continue;
                }

                $selectedStudentIds = $validStudents->pluck('id')->map(fn ($id) => (int) $id)->all();

                // Isi awal tiap kelas tujuan dari enrollment tahun tujuan, kecuali
                // siswa yang sedang diproses ulang agar distribusi tetap seimbang.
                $kepemilikan = array_fill_keys($targetKelasIds, 0);
                $existingCounts = StudentEnrollment::query()
                    ->where('tahun_ajaran_id', $nextYear->id)
                    ->where('status', StudentEnrollment::STATUS_AKTIF)
                    ->whereIn('kelas_id', $targetKelasIds)
                    ->whereNotIn('student_id', $selectedStudentIds)
                    ->selectRaw('kelas_id, COUNT(*) as total')
                    ->groupBy('kelas_id')
                    ->pluck('total', 'kelas_id');

                foreach ($targetKelasIds as $targetId) {
                    $kepemilikan[$targetId] = (int) ($existingCounts[$targetId] ?? 0);
                }

                $penempatan = [];

                foreach ($validStudents as $siswa) {
                    $terkecil = min($kepemilikan);
                    $kandidat = array_keys(array_filter(
                        $kepemilikan,
                        fn (int $jumlah) => $jumlah === $terkecil
                    ));
                    $targetId = (int) $kandidat[array_rand($kandidat)];

                    $penempatan[$targetId][] = $siswa->id;
                    $kepemilikan[$targetId]++;
                }

                $now = now();
                $enrollmentRows = [];

                foreach ($penempatan as $targetId => $studentIds) {
                    foreach ($studentIds as $studentId) {
                        $enrollmentRows[] = [
                            'student_id' => $studentId,
                            'tahun_ajaran_id' => $nextYear->id,
                            'kelas_id' => (int) $targetId,
                            'status' => StudentEnrollment::STATUS_AKTIF,
                            'tahun_lulus' => null,
                            'tanggal_lulus' => null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                if ($enrollmentRows !== []) {
                    StudentEnrollment::query()->upsert(
                        $enrollmentRows,
                        ['student_id', 'tahun_ajaran_id'],
                        ['kelas_id', 'status', 'tahun_lulus', 'tanggal_lulus', 'updated_at']
                    );
                }

                $totalNaik += count($validStudents);
            }

            $this->academicYear->activate($nextYear);
        });

        return [
            'naik' => $totalNaik,
            'alumni' => $totalAlumni,
            'tahun_ajaran' => $this->academicYear->active()?->nama ?? '',
        ];
    }

    /**
     * Store a full snapshot of a graduating student in the alumni table.
     */
    private function arsipkanAlumni(
        Student $siswa,
        Kelas $kelas,
        TahunAjaran $nextYear,
        int $tahunLulus,
        ?string $tanggalLulus,
    ): void {
        $data = array_merge($siswa->getAttributes(), [
            'nama' => $siswa->nama,
            'email_login' => $siswa->user?->email,
            'kelas_terakhir' => $kelas->nama_kelas,
            'tingkat_terakhir' => $kelas->tingkat?->kode_tingkat ?? $kelas->tingkat?->nama_tingkat,
            'tahun_lulus' => $tahunLulus,
            'tanggal_lulus' => $tanggalLulus,
            'tahun_ajaran_id' => $nextYear->id,
        ]);

        Alumni::query()->updateOrCreate(
            [
                'student_id' => $siswa->id,
                'tahun_ajaran_id' => $nextYear->id,
            ],
            [
                'user_id' => $siswa->user_id,
                'nama' => $siswa->nama,
                'nisn' => $siswa->nisn,
                'nik' => $siswa->nik,
                'nipd' => $siswa->nipd,
                'jenis_kelamin' => $siswa->jenis_kelamin,
                'tempat_lahir' => $siswa->tempat_lahir,
                'tanggal_lahir' => $siswa->tanggal_lahir?->toDateString(),
                'no_telepon' => $siswa->no_telepon,
                'email' => $siswa->email ?: $siswa->user?->email,
                'kelas_terakhir' => $kelas->nama_kelas,
                'tingkat_terakhir' => $kelas->tingkat?->kode_tingkat ?? $kelas->tingkat?->nama_tingkat,
                'tahun_lulus' => $tahunLulus,
                'tanggal_lulus' => $tanggalLulus,
                'data' => $data,
            ]
        );
    }
}
