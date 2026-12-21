<?php

namespace Tests\Feature\Siswa;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalSiswaUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_sidebar_siswa_memakai_profil_dan_menu_tanpa_duplikat(): void
    {
        $user = User::factory()->withRole(User::ROLE_SISWA)->create(['name' => 'Siswa Portal']);
        Student::factory()->create([
            'user_id' => $user->id,
            'nisn' => '1599999991',
            'nama' => 'Siswa Portal',
        ]);

        $response = $this->actingAs($user)
            ->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Siswa Portal')
            ->assertSee('1599999991')
            ->assertSee('Portal Siswa')
            ->assertSee('Riwayat Absensi')
            ->assertSee('Memuat halaman')
            ->assertSee('sidebar-siswa', false)
            ->assertSee('bg-blue-800 px-4 pt-5 pb-7', false)
            ->assertDontSee('bg-gradient-to-b from-violet-700', false);

        $this->assertSame(1, substr_count($response->getContent(), '>Berkas Siswa</span>'));
        $this->assertSame(1, substr_count($response->getContent(), '>Data Siswa</span>'));
    }

    public function test_topbar_siswa_sticky_dan_memiliki_tombol_dashboard_profil(): void
    {
        $user = User::factory()->withRole(User::ROLE_SISWA)->create();

        $this->actingAs($user)
            ->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('sticky top-0', false)
            ->assertSee('Buka dashboard', false)
            ->assertSee('Buka profil siswa', false)
            ->assertSee('backdrop-blur-md', false);
    }
}
