<?php

namespace Database\Seeders;

use App\Models\JadwalHarian;
use App\Models\Kelas;
use App\Models\PengaturanAbsensi;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\StudentDocumentSubmission;
use App\Models\Tingkat;
use App\Models\TahunAjaran;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'Administrator',
                'email' => 'admin@tusmp.sch.id',
                'password' => 'password',
                'role' => User::ROLE_ADMIN,
            ],
            [
                'name' => 'Administrator2',
                'email' => 'admin2@tusmp.sch.id',
                'password' => 'password',
                'role' => User::ROLE_ADMIN,
            ],
            [
                'name' => 'Budi Santoso, S.Pd.',
                'email' => 'guru@tusmp.sch.id',
                'password' => 'password',
                'role' => User::ROLE_GURU,
            ],
            [
                'name' => 'Siti Aminah',
                'email' => 'tendik@tusmp.sch.id',
                'password' => 'password',
                'role' => User::ROLE_TENDIK,
            ],
            [
                'name' => 'Ahmad Fauzi',
                'email' => 'siswa@tusmp.sch.id',
                'password' => 'password',
                'role' => User::ROLE_SISWA,
            ],
        ];

        foreach ($users as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => $data['password'],
                    'role' => $data['role'],
                    'email_verified_at' => now(),
                ]
            );
        }

        $tingkatRows = [
            ['nama_tingkat' => 'Kelas VII', 'kode_tingkat' => 'VII'],
            ['nama_tingkat' => 'Kelas VIII', 'kode_tingkat' => 'VIII'],
            ['nama_tingkat' => 'Kelas IX', 'kode_tingkat' => 'IX'],
        ];

        $tingkatMap = [];
        foreach ($tingkatRows as $tingkatData) {
            $tingkat = Tingkat::updateOrCreate(
                ['kode_tingkat' => $tingkatData['kode_tingkat']],
                ['nama_tingkat' => $tingkatData['nama_tingkat']]
            );
            $tingkatMap[$tingkat->kode_tingkat] = $tingkat->id;
        }

        $kelasRows = [
            ['nama_kelas' => 'VII A', 'kode_tingkat' => 'VII', 'jumlah_siswa' => 32],
            ['nama_kelas' => 'VII B', 'kode_tingkat' => 'VII', 'jumlah_siswa' => 31],
            ['nama_kelas' => 'VIII A', 'kode_tingkat' => 'VIII', 'jumlah_siswa' => 30],
            ['nama_kelas' => 'VIII B', 'kode_tingkat' => 'VIII', 'jumlah_siswa' => 32],
            ['nama_kelas' => 'IX A', 'kode_tingkat' => 'IX', 'jumlah_siswa' => 29],
            ['nama_kelas' => 'IX B', 'kode_tingkat' => 'IX', 'jumlah_siswa' => 30],
        ];

        foreach ($kelasRows as $kelasData) {
            Kelas::updateOrCreate(
                ['nama_kelas' => $kelasData['nama_kelas']],
                [
                    'tingkat_id' => $tingkatMap[$kelasData['kode_tingkat']],
                    'jumlah_siswa' => $kelasData['jumlah_siswa'],
                ]
            );
        }

        $documentRows = [
            [
                'name' => 'Kartu Keluarga (KK)',
                'description' => 'Scan atau foto jelas Kartu Keluarga terbaru yang masih berlaku.',
                'max_size_mb' => 2,
                'is_required' => true,
            ],
            [
                'name' => 'KTP Orang Tua / Wali',
                'description' => 'Scan atau foto KTP ayah, ibu, atau wali siswa.',
                'max_size_mb' => 2,
                'is_required' => true,
            ],
            [
                'name' => 'Pas Foto 3x4',
                'description' => 'Pas foto formal latar belakang merah atau biru.',
                'max_size_mb' => 1,
                'is_required' => true,
            ],
            [
                'name' => 'Akta Kelahiran',
                'description' => 'Scan akta kelahiran asli siswa.',
                'max_size_mb' => 2,
                'is_required' => true,
            ],
            [
                'name' => 'Kartu Indonesia Pintar (KIP)',
                'description' => 'Opsional bagi siswa penerima program bantuan KIP/PIP.',
                'max_size_mb' => 2,
                'is_required' => false,
            ],
        ];

        foreach ($documentRows as $docData) {
            StudentDocument::updateOrCreate(
                ['name' => $docData['name']],
                [
                    'description' => $docData['description'],
                    'max_size_mb' => $docData['max_size_mb'],
                    'is_required' => $docData['is_required'],
                ]
            );
        }

        $sampleStudent = User::where('email', 'siswa@tusmp.sch.id')->first();
        $sampleKelas = Kelas::where('nama_kelas', 'VII A')->first();
        $kkDoc = StudentDocument::where('name', 'Kartu Keluarga (KK)')->first();

        if ($sampleStudent) {
            $studentProfile = Student::updateOrCreate(
                ['user_id' => $sampleStudent->id],
                [
                    'kelas_id' => $sampleKelas?->id,
                    'nisn' => '0135482910',
                    'nik' => '3217011405130001',
                    'no_kk' => '3217011001100001',
                    'email' => 'siswa@tusmp.sch.id',
                    'alat_transportasi' => 'Jalan Kaki',
                    'penerima_kip' => false,
                    'layak_pip' => false,
                    'nama' => $sampleStudent->name,
                    'nama_panggilan' => 'Fauzi',
                    'jenis_kelamin' => 'L',
                    'tempat_lahir' => 'Bandung Barat',
                    'tanggal_lahir' => '2013-05-14',
                    'agama' => 'Islam',
                    'kewarganegaraan' => 'Indonesia',
                    'anak_ke' => 1,
                    'jumlah_saudara_kandung' => 1,
                    'jumlah_saudara_tiri' => 0,
                    'jumlah_saudara_angkat' => 0,
                    'status_anak' => 'Anak Kandung',
                    'bahasa_sehari_hari' => 'Indonesia / Sunda',
                    'alamat' => 'Kp. Cipatat RT 02 RW 04, Kec. Cipatat, Kab. Bandung Barat',
                    'no_telepon' => '081234567890',
                    'tinggal_dengan' => 'Orang Tua',
                    'jarak_ke_sekolah_km' => 1.5,
                    'golongan_darah' => 'O',
                    'tinggi_badan_cm' => 152,
                    'berat_badan_kg' => 44,
                    'lingkar_kepala_cm' => 54,
                    'tamatan_sd_mi' => 'SDN 1 Cipatat',
                    'tanggal_lulus_sd' => '2026-06-15',
                    'lama_belajar' => '6 Tahun',
                    'tanggal_diterima' => '2026-07-13',
                    'ayah_nama' => 'Hendra Wijaya',
                    'ayah_agama' => 'Islam',
                    'ayah_pekerjaan' => 'Wiraswasta',
                    'ayah_status_hidup' => 'Masih Hidup',
                    'ibu_nama' => 'Siti Nurhaliza',
                    'ibu_agama' => 'Islam',
                    'ibu_pekerjaan' => 'Ibu Rumah Tangga',
                    'ibu_status_hidup' => 'Masih Hidup',
                ]
            );

            if ($kkDoc) {
                StudentDocumentSubmission::updateOrCreate(
                    [
                        'student_document_id' => $kkDoc->id,
                        'user_id' => $sampleStudent->id,
                    ],
                    [
                        'student_id' => $studentProfile->id,
                        'file_path' => null,
                        'file_size_kb' => 420,
                        'submitted_at' => now(),
                    ]
                );
            }
        }

        $tahunAjaran = TahunAjaran::updateOrCreate(
            ['nama' => '2026/2027 - Ganjil'],
            [
                'semester' => 'ganjil',
                'tanggal_mulai' => '2026-07-13',
                'tanggal_selesai' => '2026-12-19',
                'is_active' => true,
            ]
        );

        $hariSekolah = [
            'jam_masuk' => '07:00',
            'toleransi_terlambat' => 15,
            'jam_auto_alpa' => '07:45',
            'jam_mulai_pulang' => '15:00',
            'durasi_pulang' => 30,
        ];

        foreach (['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'] as $hari) {
            JadwalHarian::updateOrCreate(
                ['tahun_ajaran_id' => $tahunAjaran->id, 'hari' => $hari],
                [
                    'jam_masuk' => $hariSekolah['jam_masuk'],
                    'toleransi_terlambat' => $hariSekolah['toleransi_terlambat'],
                    'jam_auto_alpa' => $hariSekolah['jam_auto_alpa'],
                    'jam_mulai_pulang' => $hariSekolah['jam_mulai_pulang'],
                    'durasi_pulang' => $hariSekolah['durasi_pulang'],
                    'is_libur' => in_array($hari, ['sabtu', 'minggu'], true),
                ]
            );
        }

        $pengaturanAbsensi = PengaturanAbsensi::first() ?? new PengaturanAbsensi();
        $pengaturanAbsensi->fill([
            'sekolah_latitude' => -6.8312345,
            'sekolah_longitude' => 107.4212345,
            'radius_izin_scan' => 150,
        ])->save();
    }
}
