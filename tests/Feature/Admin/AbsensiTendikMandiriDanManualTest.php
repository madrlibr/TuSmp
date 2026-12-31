<?php

namespace Tests\Feature\Admin;

use App\Models\AbsensiTendik;
use App\Models\Ruangan;
use App\Models\Tendik;
use App\Models\User;
use Database\Seeders\RuanganDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AbsensiTendikMandiriDanManualTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function buatData(): array
    {
        $this->seed();
        $this->seed(RuanganDemoSeeder::class);
        Carbon::setTestNow('2026-12-28 08:30:00');

        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tendikUser = User::factory()->withRole(User::ROLE_TENDIK)->create(['name' => 'Siti Aminah']);
        Tendik::create(['user_id' => $tendikUser->id, 'nama_lengkap' => 'Siti Aminah', 'status_aktif' => true]);
        $ruangan = Ruangan::where('kode_ruangan', 'TU-01')->firstOrFail();

        return compact('admin', 'tendikUser', 'ruangan');
    }

    public function test_portal_mandiri_tendik_mencatat_sakit_izin_tanpa_scan_dan_beraudit(): void
    {
        $d = $this->buatData();

        $this->actingAs($d['tendikUser'])
            ->get(route('tendik.absensi.index'))
            ->assertOk()
            ->assertSee('Absen Mandiri Tendik')
            ->assertSee('Absen Mandiri');

        $this->actingAs($d['tendikUser'])
            ->post(route('tendik.absensi.mandiri.store'), [
                'status' => AbsensiTendik::STATUS_IZIN,
                'alasan' => 'Urusan keluarga',
            ])
            ->assertRedirect()
            ->assertSessionHas('toast_success');

        $absensi = AbsensiTendik::firstOrFail();
        $this->assertSame(AbsensiTendik::STATUS_IZIN, $absensi->status);
        $this->assertSame(AbsensiTendik::SUMBER_MANDIRI, $absensi->sumber);
        $this->assertNull($absensi->ruangan_id);
        $this->assertNull($absensi->waktu);
        $this->assertSame('Urusan keluarga', $absensi->alasan);
        $this->assertSame(1, $absensi->koreksiLogs()->count());

        $this->actingAs($d['tendikUser'])
            ->post(route('tendik.absensi.mandiri.store'), [
                'status' => AbsensiTendik::STATUS_SAKIT,
                'alasan' => 'Berubah sakit',
            ])
            ->assertSessionHas('toast_error');

        $this->assertSame(1, AbsensiTendik::query()->count());
    }

    public function test_portal_mandiri_menolak_status_hadir_alpa_dan_alasan_kosong(): void
    {
        $d = $this->buatData();

        foreach ([AbsensiTendik::STATUS_HADIR, 'alpa'] as $status) {
            $this->actingAs($d['tendikUser'])
                ->post(route('tendik.absensi.mandiri.store'), ['status' => $status, 'alasan' => 'Tes'])
                ->assertSessionHasErrors('status');
        }

        $this->actingAs($d['tendikUser'])
            ->post(route('tendik.absensi.mandiri.store'), ['status' => AbsensiTendik::STATUS_SAKIT])
            ->assertSessionHasErrors('alasan');

        $this->assertSame(0, AbsensiTendik::query()->count());
    }

    public function test_admin_bisa_input_manual_tendik_dengan_ruangan_dan_tanpa_duplikat(): void
    {
        $d = $this->buatData();

        $this->actingAs($d['admin'])
            ->get(route('absensi.manual'))
            ->assertOk()
            ->assertSee('manual-jenis-tendik', false)
            ->assertSee('manual-ruangan', false)
            ->assertSee('Siti Aminah');

        $payload = [
            'jenis' => 'tendik',
            'user_ids' => [$d['tendikUser']->id],
            'ruangan_id' => $d['ruangan']->id,
            'tanggal' => '2026-12-28',
            'waktu' => '2026-12-28 08:30',
            'status' => AbsensiTendik::STATUS_HADIR,
            'alasan' => 'Lupa scan QR',
        ];

        $this->actingAs($d['admin'])
            ->post(route('absensi.manual.store'), $payload)
            ->assertSessionHas('toast_success');

        $absensi = AbsensiTendik::firstOrFail();
        $this->assertSame(AbsensiTendik::STATUS_HADIR, $absensi->status);
        $this->assertSame(AbsensiTendik::SUMBER_MANUAL, $absensi->sumber);
        $this->assertSame($d['ruangan']->id, $absensi->ruangan_id);
        $this->assertSame('08:30', $absensi->waktu?->format('H:i'));
        $this->assertSame(1, $absensi->koreksiLogs()->count());

        $this->actingAs($d['admin'])
            ->post(route('absensi.manual.store'), $payload)
            ->assertSessionHas('toast_error');

        $this->assertSame(1, AbsensiTendik::query()->count());
    }

    public function test_admin_tidak_bisa_menolak_status_terlambat_atau_alpa_untuk_tendik(): void
    {
        $d = $this->buatData();

        foreach (['terlambat', 'alpa'] as $status) {
            $this->actingAs($d['admin'])
                ->post(route('absensi.manual.store'), [
                    'jenis' => 'tendik',
                    'user_ids' => [$d['tendikUser']->id],
                    'tanggal' => '2026-12-28',
                    'waktu' => '2026-12-28 08:30',
                    'status' => $status,
                    'alasan' => 'Tes',
                ])
                ->assertSessionHasErrors('status');
        }

        $this->assertSame(0, AbsensiTendik::query()->count());
    }
}
