<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\AbsensiKoordinatManualLog;
use App\Models\AbsensiTendik;
use App\Models\KalenderLibur;
use App\Models\Ruangan;
use App\Models\Tendik;
use App\Models\User;
use Database\Seeders\RuanganDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ScanTendikTest extends TestCase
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

        $tendikUser = User::factory()->withRole(User::ROLE_TENDIK)->create(['name' => 'Siti Aminah']);
        Tendik::create(['user_id' => $tendikUser->id, 'nama_lengkap' => 'Siti Aminah', 'status_aktif' => true]);
        $ruangan = Ruangan::where('kode_ruangan', 'TU-01')->firstOrFail();

        return compact('tendikUser', 'ruangan');
    }

    private function payloadScan(Ruangan $ruangan, array $overrides = []): array
    {
        return array_merge([
            'jenis' => 'tendik',
            'kode_qr' => $ruangan->qrRuanganPayload(),
            'latitude' => -6.8312345,
            'longitude' => 107.4212345,
        ], $overrides);
    }

    public function test_tendik_scan_qr_ruangan_satu_kali_sehari_dan_tidak_terikat_waktu(): void
    {
        $d = $this->buatData();

        $this->actingAs($d['tendikUser'])
            ->get(route('absensi.scan'))
            ->assertOk()
            ->assertSee('Status Scan Tendik Hari Ini')
            ->assertSee('Ruang Tata Usaha')
            ->assertSee('Belum scan hari ini');

        $this->actingAs($d['tendikUser'])
            ->post(route('absensi.scan.store'), $this->payloadScan($d['ruangan']))
            ->assertRedirect()
            ->assertSessionHas('toast_success')
            ->assertSessionHas('scan_berhasil', function (array $hasil): bool {
                return $hasil['nama'] === 'Siti Aminah'
                    && str_contains((string) $hasil['sub'], 'Ruang Tata Usaha')
                    && $hasil['faseLabel'] === 'Scan Hadir';
            });

        $absensi = AbsensiTendik::firstOrFail();
        $this->assertSame(AbsensiTendik::STATUS_HADIR, $absensi->status);
        $this->assertSame(AbsensiTendik::SUMBER_SCAN, $absensi->sumber);
        $this->assertSame($d['ruangan']->id, $absensi->ruangan_id);
        $this->assertNotNull($absensi->waktu);
        $this->assertSame(1, $absensi->koreksiLogs()->count());
        $this->assertSame(0, Absensi::where('user_id', $d['tendikUser']->id)->count());

        // Scan kedua hari yang sama ditolak.
        $this->actingAs($d['tendikUser'])
            ->post(route('absensi.scan.store'), $this->payloadScan($d['ruangan']))
            ->assertSessionHas('toast_error', 'Absensi tendik hari ini sudah tercatat. Hubungi TU untuk koreksi.');

        $this->assertSame(1, AbsensiTendik::query()->count());
    }

    public function test_scan_ditolak_di_luar_radius_dan_audit_koordinat_manual_tercatat(): void
    {
        $d = $this->buatData();

        $this->actingAs($d['tendikUser'])
            ->post(route('absensi.scan.store'), $this->payloadScan($d['ruangan'], [
                'latitude' => -7.2,
                'longitude' => 107.9,
                'koordinat_manual' => '1',
                'alasan' => 'GPS gangguan',
            ]))
            ->assertSessionHas('toast_error', 'Scan ditolak. Lokasi Anda di luar radius sekolah.');

        $this->assertSame(0, AbsensiTendik::query()->count());
        $this->assertSame(1, AbsensiKoordinatManualLog::query()->count());
    }

    public function test_scan_ditolak_bila_qr_bukan_ruangan_atau_ruangan_nonaktif(): void
    {
        $d = $this->buatData();
        $nonaktif = Ruangan::where('kode_ruangan', 'UKS-01')->firstOrFail();
        $nonaktif->update(['status_aktif' => false]);

        $this->actingAs($d['tendikUser'])
            ->post(route('absensi.scan.store'), $this->payloadScan($d['ruangan'], ['kode_qr' => 'K:'.$d['ruangan']->qr_token]))
            ->assertSessionHas('toast_error', 'Format QR ruangan tidak dikenali. Lapor ke piket.');

        $this->actingAs($d['tendikUser'])
            ->post(route('absensi.scan.store'), $this->payloadScan($nonaktif))
            ->assertSessionHas('toast_error', 'Kode QR ruangan tidak ditemukan atau ruangan nonaktif. Lapor ke piket.');

        $this->assertSame(0, AbsensiTendik::query()->count());
    }

    public function test_scan_tendik_tetap_boleh_saat_hari_libur(): void
    {
        $d = $this->buatData();
        KalenderLibur::create([
            'jenis' => 'satuan',
            'cakupan' => 'seluruh',
            'tipe' => 'libur_penuh',
            'tanggal_mulai' => '2026-12-28',
            'tanggal_selesai' => '2026-12-28',
        ]);

        $this->actingAs($d['tendikUser'])
            ->post(route('absensi.scan.store'), $this->payloadScan($d['ruangan']))
            ->assertSessionHas('toast_success');

        $this->assertSame(1, AbsensiTendik::query()->count());
    }

    public function test_kamera_autosubmit_mengenali_qr_ruangan(): void
    {
        $this->assertStringContainsString("startsWith('R:')", file_get_contents(resource_path('js/scan-kamera.js')));
    }
}
