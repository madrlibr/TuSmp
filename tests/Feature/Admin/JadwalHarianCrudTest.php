<?php

namespace Tests\Feature\Admin;

use App\Models\JadwalHarian;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JadwalHarianCrudTest extends TestCase
{
    use RefreshDatabase;

    private function tahunTanpaJadwal(): TahunAjaran
    {
        return TahunAjaran::create([
            'nama' => '2027/2028 - Ganjil',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2027-07-12',
            'tanggal_selesai' => '2027-12-18',
            'is_active' => false,
        ]);
    }

    public function test_guru_tidak_bisa_mengakses_halaman_jadwal_harian(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->get(route('admin.jadwal-harian.index'))
            ->assertForbidden();
    }

    public function test_admin_bisa_melihat_jadwal_tujuh_hari_dan_field_sesuai_kamus(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $this->seed();

        $this->actingAs($admin)
            ->get(route('admin.jadwal-harian.index'))
            ->assertOk()
            ->assertSee('Kelola Jadwal Harian')
            ->assertSee('Senin')
            ->assertSee('Minggu')
            ->assertSee('name="tahun_ajaran_id"', false)
            ->assertSee('name="hari"', false)
            ->assertSee('name="jam_masuk"', false)
            ->assertSee('name="toleransi_terlambat"', false)
            ->assertSee('name="jam_auto_alpa"', false)
            ->assertSee('name="jam_mulai_pulang"', false)
            ->assertSee('name="durasi_pulang"', false)
            ->assertSee('name="is_libur"', false);
    }

    public function test_admin_bisa_menambah_jadwal_harian(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahun = $this->tahunTanpaJadwal();

        $this->actingAs($admin)
            ->post(route('admin.jadwal-harian.store'), [
                'tahun_ajaran_id' => $tahun->id,
                'hari' => 'senin',
                'jam_masuk' => '07:00',
                'toleransi_terlambat' => 15,
                'jam_auto_alpa' => '07:45',
                'jam_mulai_pulang' => '15:00',
                'durasi_pulang' => 30,
                'is_libur' => 0,
            ])
            ->assertRedirect(route('admin.jadwal-harian.index', ['tahun_ajaran_id' => $tahun->id]))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('jadwal_harian', [
            'tahun_ajaran_id' => $tahun->id,
            'hari' => 'senin',
            'jam_masuk' => '07:00',
            'toleransi_terlambat' => 15,
            'jam_auto_alpa' => '07:45',
        ]);
    }

    public function test_validasi_menolak_jam_auto_alpa_sebelum_batas_toleransi(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahun = $this->tahunTanpaJadwal();

        $this->actingAs($admin)
            ->post(route('admin.jadwal-harian.store'), [
                'tahun_ajaran_id' => $tahun->id,
                'hari' => 'selasa',
                'jam_masuk' => '07:00',
                'toleransi_terlambat' => 30,
                'jam_auto_alpa' => '07:20',
                'jam_mulai_pulang' => '15:00',
                'durasi_pulang' => 30,
            ])
            ->assertSessionHasErrors(['jam_auto_alpa']);
    }

    public function test_validasi_menolak_hari_duplikat_dalam_tahun_ajaran_sama(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahun = $this->tahunTanpaJadwal();

        JadwalHarian::create([
            'tahun_ajaran_id' => $tahun->id,
            'hari' => 'rabu',
            'jam_masuk' => '07:00',
            'toleransi_terlambat' => 15,
            'jam_auto_alpa' => '07:45',
            'jam_mulai_pulang' => '15:00',
            'durasi_pulang' => 30,
            'is_libur' => false,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.jadwal-harian.store'), [
                'tahun_ajaran_id' => $tahun->id,
                'hari' => 'rabu',
                'jam_masuk' => '08:00',
                'toleransi_terlambat' => 10,
                'jam_auto_alpa' => '08:30',
                'jam_mulai_pulang' => '15:00',
                'durasi_pulang' => 30,
            ])
            ->assertSessionHasErrors(['hari']);
    }

    public function test_admin_bisa_mengubah_jadwal_harian(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahun = $this->tahunTanpaJadwal();
        $jadwal = JadwalHarian::create([
            'tahun_ajaran_id' => $tahun->id,
            'hari' => 'kamis',
            'jam_masuk' => '07:00',
            'toleransi_terlambat' => 15,
            'jam_auto_alpa' => '07:45',
            'jam_mulai_pulang' => '15:00',
            'durasi_pulang' => 30,
            'is_libur' => false,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.jadwal-harian.update', $jadwal), [
                'tahun_ajaran_id' => $tahun->id,
                'hari' => 'kamis',
                'jam_masuk' => '06:30',
                'toleransi_terlambat' => 15,
                'jam_auto_alpa' => '07:15',
                'jam_mulai_pulang' => '10:00',
                'durasi_pulang' => 15,
                'is_libur' => 0,
            ])
            ->assertRedirect(route('admin.jadwal-harian.index', ['tahun_ajaran_id' => $tahun->id]))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('jadwal_harian', [
            'id' => $jadwal->id,
            'jam_masuk' => '06:30',
            'jam_mulai_pulang' => '10:00',
            'durasi_pulang' => 15,
        ]);
    }

    public function test_admin_bisa_menghapus_jadwal_harian(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahun = $this->tahunTanpaJadwal();
        $jadwal = JadwalHarian::create([
            'tahun_ajaran_id' => $tahun->id,
            'hari' => 'jumat',
            'jam_masuk' => '07:00',
            'toleransi_terlambat' => 15,
            'jam_auto_alpa' => '07:45',
            'jam_mulai_pulang' => '15:00',
            'durasi_pulang' => 30,
            'is_libur' => false,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.jadwal-harian.destroy', $jadwal))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseMissing('jadwal_harian', ['id' => $jadwal->id]);
    }
}
