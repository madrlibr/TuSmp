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
     * Build the promotion mapping rows for every kelas that can be promoted.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function mappingRows(): Collection
    {
        $kelasList = Kelas::query()
            ->with(['tingkat:id,nama_tingkat,kode_tingkat'])
            ->withCount('students')
            ->orderBy('nama_kelas')
            ->orderBy('id')
            ->get();

        $levels = $kelasList->mapWithKeys(fn (Kelas $kelas) => [$kelas->id => $this->levelOf($kelas->tingkat)]);

        return $kelasList
            ->filter(function (Kelas $kelas) use ($levels): bool {
                $level = $levels[$kelas->id];

                return in_array($level, [7, 8, 9], true);
            })
            ->sortBy(fn (Kelas $kelas) => sprintf('%d-%s', $levels[$kelas->id], $kelas->nama_kelas))
            ->values()
            ->map(function (Kelas $kelas) use ($kelasList, $levels): array {
                $level = $levels[$kelas->id];
                $isAlumni = $level >= 9;

                $opsi = $isAlumni
                    ? collect()
                    : $kelasList
                        ->filter(fn (Kelas $kandidat) => $levels[$kandidat->id] === $level + 1)
                        ->sortBy('nama_kelas')
                        ->values();

                return [
                    'kelas' => $kelas,
                    'level' => $level,
                    'jumlah' => $kelas->students_count ?? $kelas->students()->count(),
                    'is_alumni' => $isAlumni,
                    'opsi' => $opsi,
                    'tujuan_default' => $isAlumni ? 'alumni' : $this->guessDefaultTarget($kelas, $opsi),
                ];
            });
    }

    /**
     * Guess the matching next-level class by comparing the class name suffix.
     */
    private function guessDefaultTarget(Kelas $kelas, Collection $opsi): string
    {
        if ($opsi->isEmpty()) {
            return '';
        }

        $namaAsal = trim((string) $kelas->nama_kelas);
        $kodeAsal = trim((string) ($kelas->tingkat?->kode_tingkat ?? ''));

        $suffix = $kodeAsal !== '' && str_starts_with(strtoupper($namaAsal), strtoupper($kodeAsal))
            ? trim(substr($namaAsal, strlen($kodeAsal)))
            : trim((string) collect(explode(' ', $namaAsal))->last());

        $cocok = $opsi->first(function (Kelas $kandidat) use ($suffix, $kodeAsal): bool {
            if ($suffix === '') {
                return false;
            }

            $namaKandidat = strtoupper(trim((string) $kandidat->nama_kelas));
            $kodeKandidat = strtoupper(trim((string) ($kandidat->tingkat?->kode_tingkat ?? '')));
            $suffixUpper = strtoupper($suffix);

            if ($kodeKandidat !== '' && str_starts_with($namaKandidat, $kodeKandidat)) {
                return trim(substr($namaKandidat, strlen($kodeKandidat))) === $suffixUpper;
            }

            return str_ends_with($namaKandidat, ' '.$suffixUpper);
        });

        return (string) ($cocok ?? $opsi->first())->id;
    }

    /**
     * Promote students according to the submitted class mapping.
     *
     * @param  array<int|string, string>  $tujuan
     * @return array{naik: int, alumni: int}
     */
    public function promote(array $tujuan, int $tahunLulus, ?string $tanggalLulus = null): array
    {
        $kelasValid = Kelas::query()
            ->with(['tingkat:id,nama_tingkat,kode_tingkat'])
            ->whereIn('id', array_map('intval', array_keys($tujuan)))
            ->get()
            ->keyBy('id');

        $errors = [];

        foreach ($tujuan as $kelasId => $destination) {
            $kelasId = (int) $kelasId;
            $kelas = $kelasValid->get($kelasId);

            if (! $kelas) {
                $errors['tujuan.'.$kelasId] = 'Kelas asal tidak ditemukan.';

                continue;
            }

            $level = $this->levelOf($kelas->tingkat);

            if ($level === null || $level < 7 || $level > 9) {
                $errors['tujuan.'.$kelasId] = 'Tingkat kelas '.$kelas->nama_kelas.' tidak dikenali untuk proses naik kelas.';

                continue;
            }

            if ($level === 9) {
                if ((string) $destination !== 'alumni') {
                    $errors['tujuan.'.$kelasId] = 'Siswa kelas 9 (IX) hanya dapat dipindahkan ke alumni.';
                }

                continue;
            }

            if ($destination === 'alumni') {
                $errors['tujuan.'.$kelasId] = 'Siswa '.$kelas->nama_kelas.' belum bisa dijadikan alumni.';

                continue;
            }

            $kelasTujuan = $kelasValid->get((int) $destination)
                ?? Kelas::query()->with(['tingkat:id,nama_tingkat,kode_tingkat'])->find((int) $destination);

            if (! $kelasTujuan) {
                $errors['tujuan.'.$kelasId] = 'Kelas tujuan untuk '.$kelas->nama_kelas.' tidak ditemukan.';

                continue;
            }

            $levelTujuan = $this->levelOf($kelasTujuan->tingkat);

            if ($levelTujuan !== $level + 1) {
                $errors['tujuan.'.$kelasId] = 'Kelas tujuan '.$kelas->nama_kelas.' harus berada satu tingkat di atasnya.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $totalNaik = 0;
        $totalAlumni = 0;
        $affectedKelasIds = [];

        // Proses dari tingkat tertinggi agar siswa yang baru naik tidak ikut diproses ulang.
        $urutanTujuan = collect(array_keys($tujuan))
            ->sortByDesc(fn ($kelasId) => $this->levelOf($kelasValid->get((int) $kelasId)?->tingkat))
            ->values()
            ->all();

        DB::transaction(function () use ($urutanTujuan, $tujuan, $tahunLulus, $tanggalLulus, &$totalNaik, &$totalAlumni, &$affectedKelasIds): void {
            foreach ($urutanTujuan as $kelasId) {
                $kelasId = (int) $kelasId;
                $destination = $tujuan[$kelasId] ?? $tujuan[(string) $kelasId];
                $kelas = Kelas::query()->with(['tingkat:id,nama_tingkat,kode_tingkat'])->findOrFail($kelasId);
                $siswas = Student::query()
                    ->with(['user', 'kelas.tingkat'])
                    ->where('kelas_id', $kelasId)
                    ->get();

                $affectedKelasIds[] = $kelasId;

                if ((string) $destination === 'alumni') {
                    foreach ($siswas as $siswa) {
                        $this->arsipkanAlumni($siswa, $kelas, $tahunLulus, $tanggalLulus);
                        $siswa->delete();
                        $totalAlumni++;
                    }

                    continue;
                }

                $tujuanId = (int) $destination;
                $affectedKelasIds[] = $tujuanId;

                if ($siswas->isNotEmpty()) {
                    Student::query()->whereIn('id', $siswas->pluck('id'))->update(['kelas_id' => $tujuanId]);
                    $totalNaik += $siswas->count();
                }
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
