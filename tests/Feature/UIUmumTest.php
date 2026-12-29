<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UIUmumTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_palette_tersedia_dengan_shortcut_ctrl_k(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Cari menu...', false)
            ->assertSee('Ctrl K', false)
            ->assertSee('Cari menu, halaman, atau fitur...', false)
            ->assertSee('Ctrl K', false);
    }

    public function test_command_palette_menyediakan_akses_cepat_dan_pencarian_aman(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Akses Cepat')
            ->assertSee('Semua Menu')
            ->assertSee('Pencarian menu dan navigasi cepat')
            ->assertSee('backdrop-blur-xl', false)
            ->assertSee('items-center', false)
            ->assertSee('max-w-3xl', false)
            ->assertSee('role="combobox"', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee('maxlength="100"', false)
            ->assertSee('autocomplete="off"', false)
            ->assertSee('perbaruiHasil', false)
            ->assertSee('hrefAman', false)
            ->assertSee('tutupPalette', false)
            ->assertSee('#tu-sidebar a', false)
            ->assertDontSee('x-html', false)
            ->assertDontSee('menuTersaring', false);
    }

    public function test_command_palette_hanya_memuat_menu_sesuai_peran(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee(route('absensi.scan'), false)
            ->assertDontSee(route('admin.manajemen-password.index'), false)
            ->assertDontSee(route('admin.users.index'), false);

        $siswa = User::factory()->withRole(User::ROLE_SISWA)->create();

        $this->actingAs($siswa)
            ->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Akses Cepat')
            ->assertDontSee(route('absensi.scan'), false)
            ->assertDontSee(route('admin.rekap.index'), false)
            ->assertDontSee(route('admin.manajemen-password.index'), false);
    }

    public function test_overlay_modal_menutupi_sidebar(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('absensi.koreksi.index'))
            ->assertOk()
            ->assertSee('fixed inset-0 z-[100]', false);
    }

    public function test_halaman_404_kustom_tampil_untuk_alamat_tidak_ditemukan(): void
    {
        $this->get('/halaman-yang-tidak-ada-xyz')
            ->assertNotFound()
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('Kesalahan 404')
            ->assertSee('Kembali ke Beranda')
            ->assertSee('Hubungi Tata Usaha')
            ->assertSee('noindex, nofollow', false)
            ->assertSee('SMPN 3 Cipatat')
            ->assertDontSee('Whoops, looks like something went wrong.');
    }
}
