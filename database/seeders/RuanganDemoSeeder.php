<?php

namespace Database\Seeders;

use App\Models\Ruangan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data demo ruangan beserta QR untuk scan absensi tendik.
 *
 * Jalankan:
 *   php artisan db:seed --class=RuanganDemoSeeder
 *
 * Tidak dimasukkan ke DatabaseSeeder agar test yang memanggil $this->seed()
 * tidak mendapat data ruangan tambahan.
 */
class RuanganDemoSeeder extends Seeder
{
    public function run(): void
    {
        $ruangans = [
            ['kode_ruangan' => 'TU-01', 'nama_ruangan' => 'Ruang Tata Usaha', 'keterangan' => 'Lantai 1, sayap utama'],
            ['kode_ruangan' => 'ADM-01', 'nama_ruangan' => 'Ruang Administrasi', 'keterangan' => 'Lantai 1, sebelah TU'],
            ['kode_ruangan' => 'GURU-01', 'nama_ruangan' => 'Ruang Guru', 'keterangan' => 'Lantai 2'],
            ['kode_ruangan' => 'PERP-01', 'nama_ruangan' => 'Perpustakaan', 'keterangan' => 'Lantai 1'],
            ['kode_ruangan' => 'LAB-01', 'nama_ruangan' => 'Laboratorium Komputer', 'keterangan' => 'Lantai 2'],
            ['kode_ruangan' => 'UKS-01', 'nama_ruangan' => 'Ruang UKS', 'keterangan' => 'Lantai 1'],
        ];

        DB::transaction(function () use ($ruangans): void {
            foreach ($ruangans as $row) {
                Ruangan::updateOrCreate(
                    ['kode_ruangan' => $row['kode_ruangan']],
                    [
                        'nama_ruangan' => $row['nama_ruangan'],
                        'keterangan' => $row['keterangan'],
                        'status_aktif' => true,
                    ]
                );
            }
        });
    }
}
