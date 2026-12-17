<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarDropdownTest extends TestCase
{
    use RefreshDatabase;

    public function test_sidebar_admin_memakai_dropdown_bukan_link_hash(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('sidebar-administrasi-dropdown', false)
            ->assertSee('sidebar-arsip-dropdown', false)
            ->assertSee('sidebar-jadwal-dropdown', false)
            ->assertDontSee('href="#administrasi"', false)
            ->assertDontSee('href="#arsip-surat"', false)
            ->assertDontSee('href="#jadwal-akademik"', false);
    }

    public function test_sidebar_guru_hanya_menampilkan_dropdown_jadwal(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee('sidebar-jadwal-dropdown', false)
            ->assertDontSee('sidebar-administrasi-dropdown', false)
            ->assertDontSee('href="#jadwal-akademik"', false);
    }

    public function test_sidebar_siswa_menampilkan_dropdown_sesuai_role(): void
    {
        $siswa = User::factory()->withRole(User::ROLE_SISWA)->create();

        $this->actingAs($siswa)
            ->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('sidebar-administrasi-dropdown', false)
            ->assertSee('sidebar-jadwal-dropdown', false)
            ->assertDontSee('href="#administrasi"', false);
    }
}
