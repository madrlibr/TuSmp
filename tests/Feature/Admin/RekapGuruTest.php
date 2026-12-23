<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapGuruTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_rekap_guru_menampilkan_data_tanpa_cetak(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guru = User::factory()->withRole(User::ROLE_GURU)->create(['name' => 'Guru Tampil']);

        Absensi::create([
            'tanggal' => '2026-12-07',
            'user_id' => $guru->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-07 07:00:00',
            'status' => Absensi::STATUS_HADIR,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.rekap.guru.index'))
            ->assertOk()
            ->assertSee('Rekap Absensi Guru')
            ->assertSee('Guru Tampil')
            ->assertSee('Lihat Pratinjau Ekspor');
    }

    public function test_pratinjau_semester_guru_memakai_ringkasan_bukan_kolom_harian(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahun = TahunAjaran::where('nama', '2026/2027 - Ganjil')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.rekap.guru.preview', ['periode' => 'semester', 'semester' => 'ganjil', 'tahun_ajaran_id' => $tahun->id]))
            ->assertOk()
            ->assertSee('Rekapitulasi Absensi Guru')
            ->assertDontSee('data-harian', false)
            ->assertSee('<table class="summary">', false);
    }

    public function test_pratinjau_rekap_guru_memiliki_filter_dan_pilihan_ekspor(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.rekap.guru.preview', ['periode' => 'bulan', 'bulan' => '2026-12']))
            ->assertOk()
            ->assertSee('Pratinjau Rekap Absensi Guru')
            ->assertSee('name="periode"', false)
            ->assertSee('name="bulan"', false)
            ->assertSee('name="semester"', false)
            ->assertSee('name="tahun_ajaran_id"', false)
            ->assertSee('Cetak')
            ->assertSee('Download PDF')
            ->assertSee('Download Excel');
    }

    public function test_pratinjau_bulan_guru_menampilkan_data_guru(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guru = User::factory()->withRole(User::ROLE_GURU)->create(['name' => 'Guru Uji']);

        Absensi::create([
            'tanggal' => '2026-12-07',
            'user_id' => $guru->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-07 07:00:00',
            'status' => Absensi::STATUS_HADIR,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.rekap.guru.preview', ['periode' => 'bulan', 'bulan' => '2026-12']))
            ->assertOk()
            ->assertSee('Guru Uji')
            ->assertSee('Desember 2026');
    }

    public function test_ekspor_pdf_dan_excel_rekap_guru_tersedia(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahun = TahunAjaran::where('nama', '2026/2027 - Ganjil')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.rekap.guru.export-pdf', ['periode' => 'tahun', 'tahun_ajaran_id' => $tahun->id]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($admin)
            ->get(route('admin.rekap.guru.export-excel', ['periode' => 'bulan', 'bulan' => '2026-12']))
            ->assertOk();
    }
}
