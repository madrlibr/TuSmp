<?php

namespace Tests\Feature\Guru;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScanKameraTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_scan_memiliki_kontrol_kamera_dan_input_manual(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->get(route('absensi.scan'))
            ->assertOk()
            ->assertSee('id="scan-video"', false)
            ->assertSee('id="scan-mirror"', false)
            ->assertSee('id="scan-ganti-kamera"', false)
            ->assertSee('id="scan-kamera-status"', false)
            ->assertSee('Ganti Kamera')
            ->assertSee('Mirror')
            ->assertSee('id="scan-kode"', false)
            ->assertSee('name="kode_qr"', false);
    }

    public function test_siswa_tidak_bisa_melihat_halaman_scan(): void
    {
        $siswa = User::factory()->withRole(User::ROLE_SISWA)->create();

        $this->actingAs($siswa)
            ->get(route('absensi.scan'))
            ->assertForbidden();
    }
}
