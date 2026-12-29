<?php

namespace Database\Seeders;

use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Tingkat;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data demo jam pelajaran, mata pelajaran, dan jadwal pelajaran.
 *
 * Jalankan setelah DatabaseSeeder:
 *   php artisan migrate:fresh --seed
 *   php artisan db:seed --class=JadwalDemoSeeder
 *
 * Tidak dimasukkan ke DatabaseSeeder agar test yang memanggil $this->seed()
 * tidak mendapat data jadwal tambahan.
 */
class JadwalDemoSeeder extends Seeder
{
    /**
     * Seed demo schedule data for all classes and school days.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->ensureClassesExist();

            $hariSekolah = ['senin', 'selasa', 'rabu', 'kamis', 'jumat'];

            $jamRows = [
                ['urutan' => 1, 'nama_kegiatan' => 'Jam Pelajaran 1', 'tipe' => JamPelajaran::TIPE_PELAJARAN, 'jam_mulai' => '07:00', 'jam_selesai' => '07:40'],
                ['urutan' => 2, 'nama_kegiatan' => 'Jam Pelajaran 2', 'tipe' => JamPelajaran::TIPE_PELAJARAN, 'jam_mulai' => '07:40', 'jam_selesai' => '08:20'],
                ['urutan' => 3, 'nama_kegiatan' => 'Jam Pelajaran 3', 'tipe' => JamPelajaran::TIPE_PELAJARAN, 'jam_mulai' => '08:20', 'jam_selesai' => '09:00'],
                ['urutan' => 4, 'nama_kegiatan' => 'Istirahat 1', 'tipe' => JamPelajaran::TIPE_ISTIRAHAT, 'jam_mulai' => '09:00', 'jam_selesai' => '09:15'],
                ['urutan' => 5, 'nama_kegiatan' => 'Jam Pelajaran 4', 'tipe' => JamPelajaran::TIPE_PELAJARAN, 'jam_mulai' => '09:15', 'jam_selesai' => '09:55'],
                ['urutan' => 6, 'nama_kegiatan' => 'Jam Pelajaran 5', 'tipe' => JamPelajaran::TIPE_PELAJARAN, 'jam_mulai' => '09:55', 'jam_selesai' => '10:35'],
                ['urutan' => 7, 'nama_kegiatan' => 'Istirahat 2', 'tipe' => JamPelajaran::TIPE_ISTIRAHAT, 'jam_mulai' => '10:35', 'jam_selesai' => '11:00'],
                ['urutan' => 8, 'nama_kegiatan' => 'Jam Pelajaran 6', 'tipe' => JamPelajaran::TIPE_PELAJARAN, 'jam_mulai' => '11:00', 'jam_selesai' => '11:40'],
                ['urutan' => 9, 'nama_kegiatan' => 'Jam Pelajaran 7', 'tipe' => JamPelajaran::TIPE_PELAJARAN, 'jam_mulai' => '11:40', 'jam_selesai' => '12:20'],
            ];

            $jams = [];

            foreach ($jamRows as $row) {
                $jams[] = JamPelajaran::updateOrCreate(
                    ['nama_kegiatan' => $row['nama_kegiatan']],
                    [
                        'urutan' => $row['urutan'],
                        'tipe' => $row['tipe'],
                        'jam_mulai' => $row['jam_mulai'],
                        'jam_selesai' => $row['jam_selesai'],
                        'kbm_menit' => JamPelajaran::hitungKbmMenit(
                            $row['tipe'],
                            $row['jam_mulai'],
                            $row['jam_selesai']
                        ),
                        'hari' => $hariSekolah,
                        'status' => JamPelajaran::STATUS_AKTIF,
                    ]
                );
            }

            $guruIds = Guru::query()
                ->orderBy('id')
                ->pluck('id')
                ->all();

            $mapelRows = [
                ['kode_pelajaran' => 'MTK', 'nama_mata_pelajaran' => 'Matematika'],
                ['kode_pelajaran' => 'BIND', 'nama_mata_pelajaran' => 'Bahasa Indonesia'],
                ['kode_pelajaran' => 'BING', 'nama_mata_pelajaran' => 'Bahasa Inggris'],
                ['kode_pelajaran' => 'IPA', 'nama_mata_pelajaran' => 'Ilmu Pengetahuan Alam'],
                ['kode_pelajaran' => 'IPS', 'nama_mata_pelajaran' => 'Ilmu Pengetahuan Sosial'],
                ['kode_pelajaran' => 'PAI', 'nama_mata_pelajaran' => 'Pendidikan Agama Islam'],
                ['kode_pelajaran' => 'PPKN', 'nama_mata_pelajaran' => 'Pendidikan Pancasila dan Kewarganegaraan'],
                ['kode_pelajaran' => 'PJOK', 'nama_mata_pelajaran' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan'],
                ['kode_pelajaran' => 'SENI', 'nama_mata_pelajaran' => 'Seni Budaya'],
                ['kode_pelajaran' => 'INF', 'nama_mata_pelajaran' => 'Informatika'],
            ];

            $mapels = [];

            foreach ($mapelRows as $index => $row) {
                $mapels[] = MataPelajaran::updateOrCreate(
                    ['kode_pelajaran' => $row['kode_pelajaran']],
                    [
                        'nama_mata_pelajaran' => $row['nama_mata_pelajaran'],
                        'guru_id' => $guruIds !== [] ? $guruIds[$index % count($guruIds)] : null,
                        'status' => MataPelajaran::STATUS_AKTIF,
                    ]
                );
            }

            $kelasList = Kelas::query()
                ->orderBy('nama_kelas')
                ->orderBy('id')
                ->get();

            $jamPelajaranList = collect($jams)
                ->filter(static fn (JamPelajaran $jam): bool => $jam->tipe === JamPelajaran::TIPE_PELAJARAN)
                ->sortBy([['urutan', 'asc'], ['jam_mulai', 'asc']])
                ->values();

            if ($kelasList->isEmpty() || $mapels === [] || $jamPelajaranList->isEmpty()) {
                return;
            }

            $mapelIds = array_map(static fn (MataPelajaran $mapel): int => (int) $mapel->id, $mapels);

            foreach ($kelasList as $kelasIndex => $kelas) {
                foreach ($hariSekolah as $dayIndex => $hari) {
                    foreach ($jamPelajaranList as $slotIndex => $jam) {
                        $mapelId = $mapelIds[($kelasIndex * 3 + $dayIndex * 2 + $slotIndex) % count($mapelIds)];

                        JadwalPelajaran::updateOrCreate(
                            [
                                'hari' => $hari,
                                'kelas_id' => $kelas->id,
                                'jam_pelajaran_id' => $jam->id,
                            ],
                            [
                                'mata_pelajaran_id' => $mapelId,
                            ]
                        );
                    }
                }
            }
        });
    }

    /**
     * Create basic tingkat and kelas data when they do not exist yet.
     */
    private function ensureClassesExist(): void
    {
        $tingkatRows = [
            ['kode_tingkat' => 'VII', 'nama_tingkat' => 'Kelas VII'],
            ['kode_tingkat' => 'VIII', 'nama_tingkat' => 'Kelas VIII'],
            ['kode_tingkat' => 'IX', 'nama_tingkat' => 'Kelas IX'],
        ];

        $tingkatMap = [];

        foreach ($tingkatRows as $row) {
            $tingkat = Tingkat::updateOrCreate(
                ['kode_tingkat' => $row['kode_tingkat']],
                ['nama_tingkat' => $row['nama_tingkat']]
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

        foreach ($kelasRows as $row) {
            $kelas = Kelas::query()->firstOrNew(['nama_kelas' => $row['nama_kelas']]);

            if (! $kelas->exists) {
                $kelas->fill([
                    'tingkat_id' => $tingkatMap[$row['kode_tingkat']],
                    'jumlah_siswa' => $row['jumlah_siswa'],
                ])->save();
            }
        }
    }
}
