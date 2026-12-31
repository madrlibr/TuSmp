<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class KonfigurasiAbsensiTest extends TestCase
{
    use RefreshDatabase;

    public function test_timezone_dan_locale_untuk_absensi_sudah_benar(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('id', config('app.locale'));
        $this->assertSame('id', config('app.fallback_locale'));
        $this->assertSame('id_ID', config('app.faker_locale'));

        $this->assertSame(
            '13 Desember 2026',
            Carbon::create(2026, 12, 13)->translatedFormat('d F Y'),
        );
    }

    public function test_pola_qr_legacy_bisa_dikonfigurasi_dan_awalnya_kosong(): void
    {
        $this->assertIsArray(config('absensi.qr_legacy_patterns'));
        $this->assertSame([], config('absensi.qr_legacy_patterns'));
    }

    public function test_gate_absensi_terdaftar_dan_mengizinkan_role_yang_benar(): void
    {
        $this->assertTrue(Gate::has('absensi.koreksi'));
        $this->assertTrue(Gate::has('absensi.manual_koordinat'));

        foreach ([User::ROLE_ADMIN, User::ROLE_GURU] as $role) {
            $user = User::factory()->withRole($role)->create();

            $this->assertTrue($user->can('absensi.koreksi'));
            $this->assertTrue($user->can('absensi.manual_koordinat'));
        }

        $tendik = User::factory()->withRole(User::ROLE_TENDIK)->create();
        $this->assertFalse($tendik->can('absensi.koreksi'));
        $this->assertTrue($tendik->can('absensi.manual_koordinat'));

        $siswa = User::factory()->withRole(User::ROLE_SISWA)->create();
        $this->assertFalse($siswa->can('absensi.koreksi'));
        $this->assertFalse($siswa->can('absensi.manual_koordinat'));
    }
}
