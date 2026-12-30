<?php

namespace Database\Seeders;

use App\Models\Guru;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Data demo 7 guru pengajar yang terhubung ke akun login, mata pelajaran,
 * dan (melalui mata pelajaran) ke jadwal jam pelajaran.
 *
 * Jalankan setelah DatabaseSeeder / JadwalDemoSeeder:
 *   php artisan db:seed --class=GuruDemoSeeder
 *
 * Tidak dimasukkan ke DatabaseSeeder agar test yang memanggil $this->seed()
 * tidak mendapat data guru tambahan.
 */
class GuruDemoSeeder extends Seeder
{
    /**
     * Seed exactly seven teachers and link them to the ten demo subjects.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $dataGuru = [
                [
                    'nama_lengkap' => 'Budi Santoso',
                    'gelar' => 'S.Pd.',
                    'jenis_kelamin' => 'L',
                    'nuptk' => '198505152010011001',
                    'jabatan' => 'Guru Pengajar',
                    'mapel' => ['MTK', 'INF'],
                ],
                [
                    'nama_lengkap' => 'Siti Aminah',
                    'gelar' => 'S.Pd.',
                    'jenis_kelamin' => 'P',
                    'nuptk' => '199008152014022002',
                    'jabatan' => 'Guru Pengajar',
                    'mapel' => ['BIND', 'SENI'],
                ],
                [
                    'nama_lengkap' => 'Ahmad Fauzi',
                    'gelar' => 'S.Pd.',
                    'jenis_kelamin' => 'L',
                    'nuptk' => '198604102011013003',
                    'jabatan' => 'Guru Pengajar',
                    'mapel' => ['BING', 'PJOK'],
                ],
                [
                    'nama_lengkap' => 'Dewi Lestari',
                    'gelar' => 'S.Pd.',
                    'jenis_kelamin' => 'P',
                    'nuptk' => '199205202015024004',
                    'jabatan' => 'Guru Pengajar',
                    'mapel' => ['IPA'],
                ],
                [
                    'nama_lengkap' => 'Rudi Hartono',
                    'gelar' => 'S.Pd.',
                    'jenis_kelamin' => 'L',
                    'nuptk' => '198711302012035005',
                    'jabatan' => 'Guru Pengajar',
                    'mapel' => ['IPS'],
                ],
                [
                    'nama_lengkap' => 'Nurlaila',
                    'gelar' => 'S.Ag.',
                    'jenis_kelamin' => 'P',
                    'nuptk' => '198302142009016006',
                    'jabatan' => 'Guru Pengajar',
                    'mapel' => ['PAI'],
                ],
                [
                    'nama_lengkap' => 'Hendra Gunawan',
                    'gelar' => 'S.Pd.',
                    'jenis_kelamin' => 'L',
                    'nuptk' => '199001052014027007',
                    'jabatan' => 'Guru Pengajar',
                    'mapel' => ['PPKN'],
                ],
            ];

            $namaMapel = [
                'MTK' => 'Matematika',
                'BIND' => 'Bahasa Indonesia',
                'BING' => 'Bahasa Inggris',
                'IPA' => 'Ilmu Pengetahuan Alam',
                'IPS' => 'Ilmu Pengetahuan Sosial',
                'PAI' => 'Pendidikan Agama Islam',
                'PPKN' => 'Pendidikan Pancasila dan Kewarganegaraan',
                'PJOK' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan',
                'SENI' => 'Seni Budaya',
                'INF' => 'Informatika',
            ];

            $petaMapelKeGuru = [];

            foreach ($dataGuru as $index => $item) {
                $email = 'guru'.($index + 1).'@tusmp.sch.id';

                $user = User::updateOrCreate(
                    ['email' => $email],
                    [
                        'name' => trim($item['nama_lengkap'].' '.$item['gelar']),
                        'password' => Hash::make('password'),
                        'role' => User::ROLE_GURU,
                        'email_verified_at' => now(),
                    ]
                );

                $guru = Guru::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'nama_lengkap' => $item['nama_lengkap'],
                        'gelar' => $item['gelar'],
                        'jenis_kelamin' => $item['jenis_kelamin'],
                        'nuptk' => $item['nuptk'],
                        'email' => $email,
                        'status_kepegawaian' => 'Tetap Yayasan',
                        'jabatan' => $item['jabatan'],
                        'status_aktif' => true,
                    ]
                );

                foreach ($item['mapel'] as $kodeMapel) {
                    $petaMapelKeGuru[$kodeMapel] = $guru->id;
                }
            }

            foreach ($petaMapelKeGuru as $kodeMapel => $guruId) {
                MataPelajaran::updateOrCreate(
                    ['kode_pelajaran' => $kodeMapel],
                    [
                        'nama_mata_pelajaran' => $namaMapel[$kodeMapel],
                        'guru_id' => $guruId,
                        'status' => MataPelajaran::STATUS_AKTIF,
                    ]
                );
            }
        });
    }
}
