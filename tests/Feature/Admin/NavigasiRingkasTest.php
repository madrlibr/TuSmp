<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigasiRingkasTest extends TestCase
{
    use RefreshDatabase;

    public function test_sidebar_admin_menggunakan_grup_menu_yang_ringkas(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-menu="absensi"', false)
            ->assertSee('data-menu="rekapitulasi"', false)
            ->assertSee('data-menu="pengaturan"', false)
            ->assertSee('Pengaturan Absensi &amp; Jadwal', false)
            ->assertSee('Koreksi Massal')
            ->assertSee('Impor Absensi')
            ->assertDontSee('>Jadwal Harian</span>', false)
            ->assertDontSee('>Kalender Libur</span>', false)
            ->assertDontSee('>Pengaturan Lokasi</span>', false);
    }

    public function test_sidebar_tidak_menampilkan_menu_ganda(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $responseAdmin = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $kontenAdmin = $responseAdmin->getContent();

        foreach (['Kelola User', 'Data Siswa', 'Document Siswa', 'Tahun Ajaran'] as $label) {
            $this->assertSame(1, substr_count($kontenAdmin, '>'.$label.'</span>'), "Menu {$label} tampil lebih dari sekali di sidebar admin.");
        }

        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $responseGuru = $this->actingAs($guru)->get(route('guru.dashboard'))->assertOk();
        $kontenGuru = $responseGuru->getContent();

        foreach (['Scan Absensi', 'Absensi Manual', 'Koreksi Absensi'] as $label) {
            $this->assertSame(1, substr_count($kontenGuru, '>'.$label.'</span>'), "Menu {$label} tampil lebih dari sekali di sidebar guru.");
        }
    }
}
