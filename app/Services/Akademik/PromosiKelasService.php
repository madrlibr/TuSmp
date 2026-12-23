<?php

namespace App\Services\Akademik;

use App\Models\Alumni;
use App\Models\Kelas;
use App\Models\Student;
use App\Models\Tingkat;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PromosiKelasService
{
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
     * Build the promotion rows for every tingkat that can be promoted.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function tingkatRows(): Collection
    {
        $tingkatList = Tingkat::query()
            ->orderBy('id')
            ->get();

        $levels = $tingkatList->mapWithKeys(fn (Tingkat $tingkat) => [$tingkat->id => $this->levelOf($tingkat)]);

        $eligible = $tingkatList
            ->filter(fn (Tingkat $tingkat) => in_array($levels[$tingkat->id] ?? null, [7, 8, 9], true))
            ->sortBy(fn (Tingkat $tingkat) => $levels[$tingkat->id])
            ->values();

        $kelasByTingkat = Kelas::query()
            ->withCount('students')
            ->orderBy('nama_kelas')
            ->orderBy('id')
            ->get()
            ->groupBy('tingkat_id');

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
     * Roll every student of the selected tingkat randomly and evenly into the next tingkat.
     *
     * @param  array<int, int|string>  $tingkatIds
     * @return array{naik: int, alumni: int}
     */
    public function promoteByTingkat(array $tingkatIds, int $tahunLulus, ?string $tanggalLulus = null): array
    {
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
        $affectedKelasIds = [];

        // Proses dari tingkat tertinggi agar siswa yang baru naik tidak ikut diproses ulang.
        $urutanTingkat = $tingkatValid
            ->sortByDesc(fn (Tingkat $tingkat) => $this->levelOf($tingkat))
            ->values();

        DB::transaction(function () use ($urutanTingkat, $tahunLulus, $tanggalLulus, &$totalNaik, &$totalAlumni, &$affectedKelasIds): void {
            foreach ($urutanTingkat as $tingkat) {
                $level = $this->levelOf($tingkat);
                $kelasAsal = Kelas::query()
                    ->where('tingkat_id', $tingkat->id)
                    ->get()
                    ->keyBy('id');

                if ($kelasAsal->isEmpty()) {
                    continue;
                }

                $siswas = Student::query()
                    ->with(['user', 'kelas.tingkat'])
                    ->whereIn('kelas_id', $kelasAsal->keys())
                    ->get()
                    ->shuffle()
                    ->values();

                $affectedKelasIds = array_merge($affectedKelasIds, $kelasAsal->keys()->all());

                if ($level >= 9) {
                    foreach ($siswas as $siswa) {
                        $kelas = $siswa->kelas ?? $kelasAsal->get($siswa->kelas_id);
                        $this->arsipkanAlumni($siswa, $kelas, $tahunLulus, $tanggalLulus);
                        $siswa->delete();
                        $totalAlumni++;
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

                $affectedKelasIds = array_merge($affectedKelasIds, $targetKelasIds);

                // Isi awal tiap kelas tujuan (biasanya 0 bila tingkat tujuan juga ikut diproses).
                $kepemilikan = array_fill_keys($targetKelasIds, 0);
                $existingCounts = Student::query()
                    ->selectRaw('kelas_id, COUNT(*) as total')
                    ->whereIn('kelas_id', $targetKelasIds)
                    ->groupBy('kelas_id')
                    ->pluck('total', 'kelas_id');

                foreach ($targetKelasIds as $targetId) {
                    $kepemilikan[$targetId] = (int) ($existingCounts[$targetId] ?? 0);
                }

                $penempatan = [];

                foreach ($siswas as $siswa) {
                    $terkecil = min($kepemilikan);
                    $kandidat = array_keys(array_filter(
                        $kepemilikan,
                        fn (int $jumlah) => $jumlah === $terkecil
                    ));
                    $targetId = (int) $kandidat[array_rand($kandidat)];

                    $penempatan[$targetId][] = $siswa->id;
                    $kepemilikan[$targetId]++;
                }

                foreach ($penempatan as $targetId => $studentIds) {
                    Student::query()
                        ->whereIn('id', $studentIds)
                        ->update(['kelas_id' => $targetId]);
                }

                $totalNaik += $siswas->count();
            }

            $this->syncJumlahSiswa(array_values(array_unique($affectedKelasIds)));
        });

        return [
            'naik' => $totalNaik,
            'alumni' => $totalAlumni,
        ];
    }

    /**
     * Store a full snapshot of a graduating student in the alumni table.
     */
    private function arsipkanAlumni(Student $siswa, Kelas $kelas, int $tahunLulus, ?string $tanggalLulus): void
    {
        $data = array_merge($siswa->getAttributes(), [
            'nama' => $siswa->nama,
            'email_login' => $siswa->user?->email,
            'kelas_terakhir' => $kelas->nama_kelas,
            'tingkat_terakhir' => $kelas->tingkat?->kode_tingkat ?? $kelas->tingkat?->nama_tingkat,
            'tahun_lulus' => $tahunLulus,
            'tanggal_lulus' => $tanggalLulus,
        ]);

        Alumni::create([
            'student_id' => $siswa->id,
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
        ]);
    }

    /**
     * Recalculate the cached student count for the affected classes.
     *
     * @param  list<int>  $kelasIds
     */
    private function syncJumlahSiswa(array $kelasIds): void
    {
        foreach ($kelasIds as $kelasId) {
            Kelas::query()
                ->whereKey($kelasId)
                ->update(['jumlah_siswa' => Student::query()->where('kelas_id', $kelasId)->count()]);
        }
    }
}
