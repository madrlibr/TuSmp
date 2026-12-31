<?php

namespace Database\Seeders;

use App\Models\JamPelajaran;
use Illuminate\Database\Seeder;

class JamPelajaranSeeder extends Seeder
{
    /**
     * Seed 8 jam pelajaran (Senin–Jumat) beserta waktu istirahat.
     */
    public function run(): void
    {
        $hariEfektif = ['senin', 'selasa', 'rabu', 'kamis', 'jumat'];

        $slots = [
            [
                'urutan' => 1,
                'nama_kegiatan' => 'Jam ke-1',
                'tipe' => JamPelajaran::TIPE_PELAJARAN,
                'jam_mulai' => '07:00',
                'jam_selesai' => '07:40',
                'kbm_menit' => 40,
            ],
            [
                'urutan' => 2,
                'nama_kegiatan' => 'Jam ke-2',
                'tipe' => JamPelajaran::TIPE_PELAJARAN,
                'jam_mulai' => '07:40',
                'jam_selesai' => '08:20',
                'kbm_menit' => 40,
            ],
            [
                'urutan' => 3,
                'nama_kegiatan' => 'Jam ke-3',
                'tipe' => JamPelajaran::TIPE_PELAJARAN,
                'jam_mulai' => '08:20',
                'jam_selesai' => '09:00',
                'kbm_menit' => 40,
            ],
            [
                'urutan' => 4,
                'nama_kegiatan' => 'Jam ke-4',
                'tipe' => JamPelajaran::TIPE_PELAJARAN,
                'jam_mulai' => '09:00',
                'jam_selesai' => '09:40',
                'kbm_menit' => 40,
            ],
            [
                'urutan' => 5,
                'nama_kegiatan' => 'Istirahat 1',
                'tipe' => JamPelajaran::TIPE_ISTIRAHAT,
                'jam_mulai' => '09:40',
                'jam_selesai' => '10:00',
                'kbm_menit' => 0,
            ],
            [
                'urutan' => 6,
                'nama_kegiatan' => 'Jam ke-5',
                'tipe' => JamPelajaran::TIPE_PELAJARAN,
                'jam_mulai' => '10:00',
                'jam_selesai' => '10:40',
                'kbm_menit' => 40,
            ],
            [
                'urutan' => 7,
                'nama_kegiatan' => 'Jam ke-6',
                'tipe' => JamPelajaran::TIPE_PELAJARAN,
                'jam_mulai' => '10:40',
                'jam_selesai' => '11:20',
                'kbm_menit' => 40,
            ],
            [
                'urutan' => 8,
                'nama_kegiatan' => 'Jam ke-7',
                'tipe' => JamPelajaran::TIPE_PELAJARAN,
                'jam_mulai' => '11:20',
                'jam_selesai' => '12:00',
                'kbm_menit' => 40,
            ],
            [
                'urutan' => 9,
                'nama_kegiatan' => 'Istirahat 2 / Ishoma',
                'tipe' => JamPelajaran::TIPE_ISTIRAHAT,
                'jam_mulai' => '12:00',
                'jam_selesai' => '12:30',
                'kbm_menit' => 0,
            ],
            [
                'urutan' => 10,
                'nama_kegiatan' => 'Jam ke-8',
                'tipe' => JamPelajaran::TIPE_PELAJARAN,
                'jam_mulai' => '12:30',
                'jam_selesai' => '13:10',
                'kbm_menit' => 40,
            ],
        ];

        foreach ($slots as $slot) {
            JamPelajaran::updateOrCreate(
                [
                    'urutan' => $slot['urutan'],
                    'nama_kegiatan' => $slot['nama_kegiatan'],
                ],
                [
                    'tipe' => $slot['tipe'],
                    'jam_mulai' => $slot['jam_mulai'],
                    'jam_selesai' => $slot['jam_selesai'],
                    'kbm_menit' => $slot['kbm_menit'],
                    'hari' => $hariEfektif,
                    'status' => JamPelajaran::STATUS_AKTIF,
                ]
            );
        }
    }
}
