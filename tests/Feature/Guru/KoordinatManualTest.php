<?php

namespace Tests\Feature\Guru;

use App\Models\Absensi;
use App\Models\AbsensiKoordinatManualLog;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class KoordinatManualTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function dataManual(array $tambahan = []): array
    {
        return array_merge([
            'jenis' => 'siswa',
            'kode_qr' => 'S:0135482910',
            'mode' => 'masuk',
            'latitude' => -6.8312345,
            'longitude' => 107.4212345,
            'koordinat_manual' => 1,
            'alasan' => 'Perangkat GPS rusak',
        ], $tambahan);
    }

    public function test_admin_dengan_permission_bisa_input_koordinat_manual_dan_audit(): void
    {
        $this->seed();
        Carbon::setTestNow(Carbon::parse('2026-12-14 07:05:00', 'Asia/Jakarta'));
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->post(route('absensi.scan.store'), $this->dataManual())
            ->assertSessionHas('toast_success');

        $siswa = Student::where('nisn', '0135482910')->firstOrFail();

        $this->assertDatabaseHas('absensi', [
            'student_id' => $siswa->id,
            'koordinat_manual' => 1,
        ]);

        $log = AbsensiKoordinatManualLog::firstOrFail();

        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('diterima', $log->hasil);
        $this->assertSame('Perangkat GPS rusak', $log->alasan);
        $this->assertNotNull($log->absensi_id);
    }

    public function test_tanpa_permission_koordinat_manual_ditolak_tetap_tercatat(): void
    {
        $this->seed();
        Carbon::setTestNow(Carbon::parse('2026-12-14 07:05:00', 'Asia/Jakarta'));
        Gate::define('absensi.manual_koordinat', fn () => false);

        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->post(route('absensi.scan.store'), $this->dataManual())
            ->assertForbidden();

        $log = AbsensiKoordinatManualLog::firstOrFail();

        $this->assertSame('ditolak', $log->hasil);
        $this->assertNotNull($log->alasan_penolakan);
        $this->assertSame(0, Absensi::count());
    }

    public function test_koordinat_manual_di_luar_radius_ditolak_tetap_tercatat(): void
    {
        $this->seed();
        Carbon::setTestNow(Carbon::parse('2026-12-14 07:05:00', 'Asia/Jakarta'));

        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->post(route('absensi.scan.store'), $this->dataManual([
                'latitude' => -6.8212345,
            ]))
            ->assertSessionHas('toast_error', 'Scan ditolak. Lokasi Anda di luar radius sekolah.');

        $log = AbsensiKoordinatManualLog::firstOrFail();

        $this->assertSame('ditolak', $log->hasil);
        $this->assertStringContainsString('di luar radius', $log->alasan_penolakan);
        $this->assertSame(0, Absensi::count());
    }

    public function test_koordinat_manual_dengan_qr_invalid_tetap_tercatat(): void
    {
        $this->seed();
        Carbon::setTestNow(Carbon::parse('2026-12-14 07:05:00', 'Asia/Jakarta'));

        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->post(route('absensi.scan.store'), $this->dataManual([
                'kode_qr' => 'CARD-INVALID',
            ]))
            ->assertSessionHas('toast_error', 'Format QR tidak dikenali. Lapor ke piket.');

        $this->assertSame(1, AbsensiKoordinatManualLog::count());
        $this->assertSame('ditolak', AbsensiKoordinatManualLog::firstOrFail()->hasil);
    }

    public function test_koordinat_manual_wajib_memiliki_alasan(): void
    {
        $this->seed();
        Carbon::setTestNow(Carbon::parse('2026-12-14 07:05:00', 'Asia/Jakarta'));

        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->post(route('absensi.scan.store'), $this->dataManual(['alasan' => '']))
            ->assertSessionHasErrors(['alasan']);
    }
}
