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
            ->assertSee('id="sidebar-absensi-section"', false)
            ->assertSee('data-menu="rekap-guru"', false)
            ->assertSee('data-menu="rekap-tendik"', false)
            ->assertSee('data-menu="pengaturan"', false)
            ->assertSee('Pengaturan Absensi &amp; Jadwal', false)
            ->assertSee('Koreksi Massal')
            ->assertSee('Rekap Tendik')
            ->assertSee('Impor Absensi')
            ->assertDontSee('data-menu="rekapitulasi"', false)
            ->assertDontSee('aria-controls="sidebar-absensi-menu"', false)
            ->assertDontSee('>Jadwal Harian</span>', false)
            ->assertDontSee('>Kalender Libur</span>', false)
            ->assertDontSee('>Pengaturan Lokasi</span>', false);
    }

    public function test_sidebar_admin_menampilkan_administrasi_tu_sebagai_seksi_statis_dan_data_siswa_di_akademik(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $konten = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('id="sidebar-administrasi-section"', $konten);
        $this->assertStringContainsString('Administrasi TU', $konten);
        $this->assertStringNotContainsString('aria-controls="sidebar-administrasi-dropdown"', $konten);

        $mulaiAdministrasi = strpos($konten, 'id="sidebar-administrasi-dropdown"');
        $akhirAdministrasi = strpos($konten, '</ul>', $mulaiAdministrasi);

        $this->assertNotFalse($mulaiAdministrasi);
        $this->assertNotFalse($akhirAdministrasi);

        $dropdownAdministrasi = substr($konten, $mulaiAdministrasi, $akhirAdministrasi - $mulaiAdministrasi);

        foreach (['Kelola User', 'Manajemen Password', 'Hak Akses'] as $label) {
            $this->assertStringContainsString($label, $dropdownAdministrasi);
        }
        $this->assertStringNotContainsString('Data Siswa', $dropdownAdministrasi);

        $mulaiAkademik = strpos($konten, 'id="sidebar-akademik-siswa-section"');
        $posDataSiswa = strpos($konten, '>Data Siswa</span>');

        $this->assertNotFalse($mulaiAkademik);
        $this->assertNotFalse($posDataSiswa);
        $this->assertGreaterThan($mulaiAkademik, $posDataSiswa);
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
