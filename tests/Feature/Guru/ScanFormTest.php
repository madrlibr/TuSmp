<?php

namespace Tests\Feature\Guru;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ScanFormTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_form_scan_memakai_input_koordinat_bernama_sama_untuk_gps_dan_manual(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();
        $this->seed();

        $this->actingAs($guru)
            ->get(route('absensi.scan'))
            ->assertOk()
            ->assertSee('name="latitude"', false)
            ->assertSee('name="longitude"', false)
            ->assertSee('Gunakan GPS')
            ->assertSee('Input koordinat manual')
            ->assertSee('id="scan-latitude"', false)
            ->assertDontSee('type="hidden" name="latitude"', false);
    }

    public function test_halaman_scan_menampilkan_countdown_dan_popup_berhasil(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();
        $this->seed();

        $this->actingAs($guru)
            ->get(route('absensi.scan'))
            ->assertOk()
            ->assertSee('hitung-pulang', false)
            ->assertSee('hitung-toleransi', false)
            ->assertSee('hitung-durasi-pulang', false);

        Carbon::setTestNow(Carbon::parse('2026-12-14 07:05:00', 'Asia/Jakarta'));

        $this->actingAs($guru)
            ->post(route('absensi.scan.store'), [
                'jenis' => 'siswa',
                'kode_qr' => 'S:0135482910',
                'mode' => 'masuk',
                'latitude' => -6.8312345,
                'longitude' => 107.4212345,
            ])
            ->assertSessionHas('scan_berhasil');
    }

    public function test_form_scan_memakai_kartu_pilihan_bukan_dropdown(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();
        $this->seed();

        $response = $this->actingAs($guru)
            ->get(route('absensi.scan'))
            ->assertOk()
            ->assertSee('name="jenis"', false)
            ->assertSee('name="mode"', false)
            ->assertSee('Siswa')
            ->assertSee('Guru')
            ->assertSee('Masuk')
            ->assertSee('Pulang');

        $this->assertStringNotContainsString('id="scan-jenis"', $response->getContent());
        $this->assertStringNotContainsString('id="scan-mode"', $response->getContent());
    }
}
