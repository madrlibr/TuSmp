<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\AbsensiImportLog;
use App\Models\AbsensiKoordinatManualLog;
use App\Models\AbsensiKoreksiLog;
use App\Models\JadwalKhusus;
use App\Models\KalenderLibur;
use App\Models\Kelas;
use App\Models\NotifikasiKehadiranLog;
use App\Models\Student;
use App\Models\User;
use App\Services\StudentDataService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Data absensi untuk keperluan pratinjau UI.
 *
 * Jalankan setelah DatabaseSeeder:
 *   php artisan migrate:fresh --seed
 *   php artisan db:seed --class=AbsensiDemoSeeder
 *
 * Tidak dimasukkan ke DatabaseSeeder agar test yang memanggil $this->seed()
 * tidak mendapat data absensi tambahan.
 */
class AbsensiDemoSeeder extends Seeder
{
    /**
     * Seed realistic attendance data for the last 10 weekdays.
     */
    public function run(): void
    {
        $admin = User::where('email', 'admin@tusmp.sch.id')->firstOrFail();
        $guru = User::where('email', 'guru@tusmp.sch.id')->firstOrFail();
        $siswaUser = User::where('email', 'siswa@tusmp.sch.id')->firstOrFail();

        $kelasVIIA = Kelas::where('nama_kelas', 'VII A')->firstOrFail();
        $kelasVIIB = Kelas::where('nama_kelas', 'VII B')->firstOrFail();
        $kelasVIIIA = Kelas::where('nama_kelas', 'VIII A')->firstOrFail();

        $dataSiswa = [
            ['nisn' => '0135482910', 'nama' => 'Ahmad Fauzi', 'kelas' => $kelasVIIA, 'email' => 'ortu.fauzi@example.test', 'user_id' => $siswaUser->id],
            ['nisn' => '0200000001', 'nama' => 'Nadia Putri', 'kelas' => $kelasVIIA, 'email' => 'ortu.nadia@example.test', 'user_id' => null],
            ['nisn' => '0200000002', 'nama' => 'Rizky Pratama', 'kelas' => $kelasVIIA, 'email' => 'ortu.rizky@example.test', 'user_id' => null],
            ['nisn' => '0200000003', 'nama' => 'Salsa Amelia', 'kelas' => $kelasVIIA, 'email' => null, 'user_id' => null],
            ['nisn' => '0200000004', 'nama' => 'Daffa Ramadhan', 'kelas' => $kelasVIIB, 'email' => 'ortu.daffa@example.test', 'user_id' => null],
            ['nisn' => '0200000005', 'nama' => 'Putri Maharani', 'kelas' => $kelasVIIB, 'email' => null, 'user_id' => null],
            ['nisn' => '0200000006', 'nama' => 'Bima Saputra', 'kelas' => $kelasVIIB, 'email' => 'ortu.bima@example.test', 'user_id' => null],
            ['nisn' => '0200000007', 'nama' => 'Intan Permata', 'kelas' => $kelasVIIIA, 'email' => 'ortu.intan@example.test', 'user_id' => null],
            ['nisn' => '0200000008', 'nama' => 'Fathan Hidayat', 'kelas' => $kelasVIIIA, 'email' => null, 'user_id' => null],
            ['nisn' => '0200000009', 'nama' => 'Alya Rahmawati', 'kelas' => $kelasVIIIA, 'email' => 'ortu.alya@example.test', 'user_id' => null],
        ];

        $siswas = [];

        foreach ($dataSiswa as $data) {
            // Nama siswa kini disimpan di users.name; buat akun siswa tertaut bila belum ada.
            $userId = $data['user_id'] ?? User::firstOrCreate(
                ['email' => StudentDataService::buildLoginEmail($data['nisn'])],
                [
                    'name' => $data['nama'],
                    'password' => 'password',
                    'role' => User::ROLE_SISWA,
                    'email_verified_at' => now(),
                ]
            )->id;

            $siswa = Student::firstOrCreate(
                ['nisn' => $data['nisn']],
                [
                    'user_id' => $userId,
                    'kelas_id' => $data['kelas']->id,
                    'jenis_kelamin' => 'L',
                    'tempat_lahir' => 'Bandung Barat',
                    'tanggal_lahir' => '2013-05-14',
                    'agama' => 'Islam',
                    'email' => $data['email'],
                ]
            );

            $siswas[] = $siswa;
        }

        $statusDaur = [
            Absensi::STATUS_HADIR,
            Absensi::STATUS_HADIR,
            Absensi::STATUS_HADIR,
            Absensi::STATUS_HADIR,
            Absensi::STATUS_HADIR,
            Absensi::STATUS_TERLAMBAT,
            Absensi::STATUS_TERLAMBAT,
            Absensi::STATUS_SAKIT,
            Absensi::STATUS_IZIN,
            Absensi::STATUS_ALPA,
        ];

        $hariIni = Carbon::today();
        $pertamaTerlambat = null;

        for ($mundur = 9; $mundur >= 0; $mundur--) {
            $tanggal = $hariIni->copy()->subDays($mundur);

            if ($tanggal->isWeekend()) {
                continue;
            }

            $tanggalString = $tanggal->toDateString();

            foreach ($siswas as $indeks => $siswa) {
                $status = $statusDaur[($mundur + $indeks) % count($statusDaur)];

                $masuk = $this->absensiBaru(
                    $tanggalString,
                    $siswa->id,
                    null,
                    Absensi::MODE_MASUK,
                    $status === Absensi::STATUS_HADIR ? '06:55' : '07:12',
                    $status,
                    $admin->id
                );

                if ($status === Absensi::STATUS_TERLAMBAT && ! $pertamaTerlambat) {
                    $pertamaTerlambat = $masuk;
                }

                if ($status !== Absensi::STATUS_ALPA) {
                    $this->absensiBaru(
                        $tanggalString,
                        $siswa->id,
                        null,
                        Absensi::MODE_PULANG,
                        '15:05',
                        Absensi::STATUS_HADIR,
                        $admin->id
                    );
                }
            }

            $this->absensiBaru(
                $tanggalString,
                null,
                $guru->id,
                Absensi::MODE_MASUK,
                '07:05',
                Absensi::STATUS_HADIR,
                $guru->id
            );
        }

        if ($pertamaTerlambat) {
            AbsensiKoreksiLog::firstOrCreate([
                'absensi_id' => $pertamaTerlambat->id,
                'field_diubah' => 'status',
            ], [
                'nilai_lama' => Absensi::STATUS_ALPA,
                'nilai_baru' => Absensi::STATUS_TERLAMBAT,
                'alasan' => 'Siswa lapor ke piket dan dikoreksi menjadi terlambat.',
                'aktor_id' => $admin->id,
            ]);
        }

        $alasanKoordinat = 'Demo: GPS perangkat piket tidak tersedia';

        if (! AbsensiKoordinatManualLog::where('alasan', $alasanKoordinat)->exists()) {
            AbsensiKoordinatManualLog::create([
                'user_id' => $admin->id,
                'absensi_id' => $pertamaTerlambat?->id,
                'latitude' => -6.8312345,
                'longitude' => 107.4212345,
                'alasan' => $alasanKoordinat,
                'hasil' => 'diterima',
            ]);
        }

        $tanggalAcara = $hariIni->copy()->subDays(4)->toDateString();

        $acara = KalenderLibur::query()
            ->whereDate('tanggal_mulai', $tanggalAcara)
            ->where('tipe', 'acara')
            ->first();

        if (! $acara) {
            $acara = KalenderLibur::create([
                'tanggal_mulai' => $tanggalAcara,
                'tanggal_selesai' => $tanggalAcara,
                'jenis' => 'satuan',
                'cakupan' => 'seluruh',
                'tipe' => 'acara',
                'keterangan' => 'Demo: upacara sekolah dengan jam pulang lebih awal',
                'created_by' => $admin->id,
            ]);
        }

        JadwalKhusus::firstOrCreate(
            ['kalender_libur_id' => $acara->id],
            [
                'jam_mulai_pulang' => '10:00',
                'durasi_pulang' => 15,
                'keterangan' => 'Demo: jadwal khusus upacara',
            ]
        );

        AbsensiImportLog::firstOrCreate([
            'nama_file' => 'contoh-impor-absensi.xlsx',
            'aktor_id' => $admin->id,
        ], [
            'jumlah_baris' => 20,
            'jumlah_berhasil' => 18,
            'jumlah_gagal' => 2,
        ]);

        $siswaEmail = collect($siswas)->first(fn (Student $siswa) => filled($siswa->email));

        if ($siswaEmail) {
            $sudahAda = NotifikasiKehadiranLog::query()
                ->where('student_id', $siswaEmail->id)
                ->whereDate('rentang_selesai', $hariIni->copy()->subDay()->toDateString())
                ->exists();

            if (! $sudahAda) {
                NotifikasiKehadiranLog::create([
                    'student_id' => $siswaEmail->id,
                    'email' => $siswaEmail->email,
                    'jumlah_alpa' => 2,
                    'jumlah_terlambat' => 1,
                    'rentang_mulai' => $hariIni->copy()->subDays(7)->toDateString(),
                    'rentang_selesai' => $hariIni->copy()->subDay()->toDateString(),
                ]);
            }
        }
    }

    private function absensiBaru(
        string $tanggal,
        ?int $studentId,
        ?int $userId,
        string $mode,
        string $jam,
        string $status,
        int $aktorId,
    ): Absensi {
        $ada = Absensi::entry($tanggal, $mode, $studentId, $userId)->first();

        if ($ada) {
            return $ada;
        }

        return Absensi::create([
            'tanggal' => $tanggal,
            'student_id' => $studentId,
            'user_id' => $userId,
            'mode' => $mode,
            'waktu' => $tanggal.' '.$jam.':00',
            'status' => $status,
            'sumber' => Absensi::SUMBER_SCAN,
            'created_by' => $aktorId,
        ]);
    }
}
