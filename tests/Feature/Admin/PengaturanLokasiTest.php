<?php

namespace Tests\Feature\Admin;

use App\Models\PengaturanAbsensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PengaturanLokasiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_guru_tidak_bisa_mengakses_pengaturan_lokasi(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->get(route('admin.pengaturan-lokasi.index'))
            ->assertForbidden();
    }

    public function test_admin_bisa_melihat_halaman_pengaturan_lokasi_dengan_peta(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $this->seed();

        $this->actingAs($admin)
            ->get(route('admin.pengaturan-lokasi.index'))
            ->assertOk()
            ->assertSee('Pengaturan Lokasi Sekolah')
            ->assertSee('sekolah_latitude', false)
            ->assertSee('sekolah_longitude', false)
            ->assertSee('radius_izin_scan', false)
            ->assertSee('Leaflet', false)
            ->assertSee('Gunakan lokasi saya')
            ->assertSee('-6.8312345');
    }

    public function test_admin_bisa_menyimpan_koordinat_dan_radius_baru(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $this->seed();

        $this->actingAs($admin)
            ->put(route('admin.pengaturan-lokasi.update'), [
                'sekolah_latitude' => -7.25,
                'sekolah_longitude' => 112.75,
                'radius_izin_scan' => 250,
            ])
            ->assertRedirect(route('admin.pengaturan-lokasi.index'))
            ->assertSessionHas('toast_success');

        $pengaturan = PengaturanAbsensi::current();

        $this->assertSame(-7.25, $pengaturan->sekolah_latitude);
        $this->assertSame(112.75, $pengaturan->sekolah_longitude);
        $this->assertSame(250, $pengaturan->radius_izin_scan);
        $this->assertSame($admin->id, $pengaturan->updated_by);
    }

    public function test_validasi_menolak_koordinat_dan_radius_tidak_valid(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->put(route('admin.pengaturan-lokasi.update'), [
                'sekolah_latitude' => -91,
                'sekolah_longitude' => 181,
                'radius_izin_scan' => 0,
            ])
            ->assertSessionHasErrors(['sekolah_latitude', 'sekolah_longitude', 'radius_izin_scan']);
    }

    public function test_ketiga_halaman_pengaturan_memakai_navigasi_tab_yang_sama(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $this->seed();

        foreach ([
            'admin.pengaturan-lokasi.index',
            'admin.jadwal-harian.index',
            'admin.kalender-libur.index',
        ] as $rute) {
            $this->actingAs($admin)
                ->get(route($rute))
                ->assertOk()
                ->assertSee('Pengaturan Lokasi')
                ->assertSee('Jadwal Harian')
                ->assertSee('Kalender Libur')
                ->assertSee('aria-label="Pengaturan absensi"', false);
        }
    }

    public function test_koordinat_sekolah_yang_diubah_dipakai_saat_scan(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $this->seed();
        Carbon::setTestNow(Carbon::parse('2026-12-14 07:05:00', 'Asia/Jakarta'));

        $this->actingAs($admin)
            ->put(route('admin.pengaturan-lokasi.update'), [
                'sekolah_latitude' => -7.25,
                'sekolah_longitude' => 112.75,
                'radius_izin_scan' => 150,
            ])
            ->assertSessionHas('toast_success');

        $this->actingAs($admin)
            ->post(route('absensi.scan.store'), [
                'jenis' => 'siswa',
                'kode_qr' => 'S:0135482910',
                'mode' => 'masuk',
                'latitude' => -7.25001,
                'longitude' => 112.75001,
                'koordinat_manual' => 1,
                'alasan' => 'Koordinat disesuaikan dengan lokasi sekolah',
            ])
            ->assertSessionHas('toast_success');

        $this->assertDatabaseCount('absensi', 1);
    }
}
