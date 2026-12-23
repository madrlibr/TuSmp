<?php

namespace Tests\Feature\Admin;

use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TahunAjaranCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_guru_tidak_bisa_mengakses_halaman_tahun_ajaran(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->get(route('admin.tahun-ajaran.index'))
            ->assertForbidden();
    }

    public function test_admin_bisa_melihat_daftar_dan_mencari_tahun_ajaran(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        TahunAjaran::create([
            'nama' => '2026/2027 - Ganjil',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-19',
            'is_active' => true,
        ]);
        TahunAjaran::create([
            'nama' => '2026/2027 - Genap',
            'semester' => 'genap',
            'tanggal_mulai' => '2027-01-05',
            'tanggal_selesai' => '2027-06-12',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.tahun-ajaran.index'))
            ->assertOk()
            ->assertSee('Kelola Tahun Ajaran')
            ->assertSee('2026/2027 - Ganjil')
            ->assertSee('2026/2027 - Genap')
            ->assertSee('Total:', false)
            ->assertSee(route('admin.tahun-ajaran.create'), false)
            ->assertDontSee('name="tanggal_mulai"', false);

        $this->actingAs($admin)
            ->get(route('admin.tahun-ajaran.create'))
            ->assertOk()
            ->assertSee('Tambah Tahun Ajaran')
            ->assertSee('name="nama"', false)
            ->assertSee('name="semester"', false)
            ->assertSee('name="tanggal_mulai"', false)
            ->assertSee('name="tanggal_selesai"', false)
            ->assertSee('name="is_active"', false);

        $this->actingAs($admin)
            ->get(route('admin.tahun-ajaran.index', ['search' => 'Genap']))
            ->assertOk()
            ->assertSee('2026/2027 - Genap')
            ->assertDontSee('2026/2027 - Ganjil');
    }

    public function test_admin_bisa_menambah_data_dan_hanya_satu_tahun_ajaran_aktif(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        TahunAjaran::create([
            'nama' => '2025/2026 - Genap',
            'semester' => 'genap',
            'tanggal_mulai' => '2026-01-05',
            'tanggal_selesai' => '2026-06-12',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tahun-ajaran.store'), [
                'nama' => '2026/2027 - Ganjil',
                'semester' => 'ganjil',
                'tanggal_mulai' => '2026-07-13',
                'tanggal_selesai' => '2026-12-19',
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.tahun-ajaran.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('tahun_ajaran', [
            'nama' => '2026/2027 - Ganjil',
            'semester' => 'ganjil',
            'is_active' => 1,
        ]);
        $this->assertDatabaseHas('tahun_ajaran', [
            'nama' => '2025/2026 - Genap',
            'is_active' => 0,
        ]);
    }

    public function test_admin_bisa_mengubah_data_tahun_ajaran(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahun = TahunAjaran::create([
            'nama' => '2026/2027 - Ganjil',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-19',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.tahun-ajaran.edit', $tahun))
            ->assertOk()
            ->assertSee('Ubah Tahun Ajaran')
            ->assertSee('2026/2027 - Ganjil')
            ->assertSee('2026-07-13', false);

        $this->actingAs($admin)
            ->put(route('admin.tahun-ajaran.update', $tahun), [
                'nama' => '2026/2027 - Ganjil Revisi',
                'semester' => 'ganjil',
                'tanggal_mulai' => '2026-07-20',
                'tanggal_selesai' => '2026-12-19',
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.tahun-ajaran.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('tahun_ajaran', [
            'id' => $tahun->id,
            'nama' => '2026/2027 - Ganjil Revisi',
        ]);
        $this->assertSame('2026-07-20', $tahun->refresh()->tanggal_mulai->toDateString());
    }

    public function test_validasi_menolak_nama_duplikat_dan_tanggal_terbalik(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        TahunAjaran::create([
            'nama' => '2026/2027 - Ganjil',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-19',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tahun-ajaran.store'), [
                'nama' => '2026/2027 - Ganjil',
                'semester' => 'ganjil',
                'tanggal_mulai' => '2026-12-19',
                'tanggal_selesai' => '2026-07-13',
            ])
            ->assertSessionHasErrors(['nama', 'tanggal_selesai']);
    }

    public function test_tahun_ajaran_berguna_tidak_bisa_dihapus(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahun = TahunAjaran::create([
            'nama' => '2026/2027 - Ganjil',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-19',
            'is_active' => true,
        ]);
        $tahun->jadwalHarian()->create([
            'hari' => 'senin',
            'jam_masuk' => '07:00',
            'toleransi_terlambat' => 15,
            'jam_auto_alpa' => '07:45',
            'jam_mulai_pulang' => '15:00',
            'durasi_pulang' => 30,
            'is_libur' => false,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.tahun-ajaran.destroy', $tahun))
            ->assertSessionHas('toast_error');

        $this->assertDatabaseHas('tahun_ajaran', ['id' => $tahun->id]);
    }

    public function test_tahun_ajaran_kosong_bisa_dihapus(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahun = TahunAjaran::create([
            'nama' => '2026/2027 - Genap',
            'semester' => 'genap',
            'tanggal_mulai' => '2027-01-05',
            'tanggal_selesai' => '2027-06-12',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.tahun-ajaran.destroy', $tahun))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseMissing('tahun_ajaran', ['id' => $tahun->id]);
    }
}
