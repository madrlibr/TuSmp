<?php

namespace Tests\Feature\Admin;

use App\Models\AbsensiTendik;
use App\Models\Ruangan;
use App\Models\Tendik;
use App\Models\User;
use App\Services\Absensi\RekapService;
use Database\Seeders\RuanganDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapTendikTest extends TestCase
{
    use RefreshDatabase;

    private function buatData(): array
    {
        $this->seed();
        $this->seed(RuanganDemoSeeder::class);
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tendikUser = User::factory()->withRole(User::ROLE_TENDIK)->create(['name' => 'Siti Aminah']);
        Tendik::create(['user_id' => $tendikUser->id, 'nama_lengkap' => 'Siti Aminah', 'status_aktif' => true]);
        $ruangan = Ruangan::where('kode_ruangan', 'TU-01')->firstOrFail();

        AbsensiTendik::create([
            'tanggal' => '2026-12-07', 'user_id' => $tendikUser->id, 'ruangan_id' => $ruangan->id,
            'waktu' => '2026-12-07 07:35:00', 'status' => AbsensiTendik::STATUS_HADIR,
            'sumber' => AbsensiTendik::SUMBER_SCAN,
        ]);
        AbsensiTendik::create([
            'tanggal' => '2026-12-28', 'user_id' => $tendikUser->id, 'ruangan_id' => $ruangan->id,
            'waktu' => '2026-12-28 08:12:00', 'status' => AbsensiTendik::STATUS_HADIR,
            'sumber' => AbsensiTendik::SUMBER_SCAN,
        ]);
        AbsensiTendik::create([
            'tanggal' => '2026-12-29', 'user_id' => $tendikUser->id,
            'status' => AbsensiTendik::STATUS_IZIN, 'sumber' => AbsensiTendik::SUMBER_MANDIRI,
            'alasan' => 'Urusan keluarga',
        ]);

        return compact('admin', 'tendikUser', 'ruangan');
    }

    public function test_rekap_tendik_menampilkan_tempat_scan_jam_scan_dan_bar_persentase(): void
    {
        $d = $this->buatData();

        $this->actingAs($d['admin'])
            ->get(route('admin.rekap.tendik.index', ['bulan' => '2026-12']))
            ->assertOk()
            ->assertSee('Rekap Absensi Tendik')
            ->assertSee('Siti Aminah')
            ->assertSee('Ruang Tata Usaha')
            ->assertSee('08:12')
            ->assertSee('role="progressbar"', false)
            ->assertSee(route('admin.rekap.tendik.detail', $d['tendikUser']), false);
    }

    public function test_detail_tendik_filter_lima_rentang_dan_ekspor(): void
    {
        $d = $this->buatData();

        foreach (['minggu', 'bulan', 'semester', 'tahun', 'total'] as $rentang) {
            $params = [
                'user' => $d['tendikUser'],
                'rentang' => $rentang,
                'tanggal' => '2026-12-28',
                'bulan' => '2026-12',
            ];

            $this->actingAs($d['admin'])
                ->get(route('admin.rekap.tendik.detail', $params))
                ->assertOk()
                ->assertSee('Siti Aminah');
        }

        $detail = app(RekapService::class)
            ->detailTendik($d['tendikUser'], ['rentang' => 'total']);
        $this->assertCount(3, $detail['entri']);
        $this->assertSame(2, $detail['counts']['H']);
        $this->assertSame(1, $detail['counts']['I']);
        $this->assertSame(66.7, $detail['persen']);
        $scan = collect($detail['entri'])->firstWhere('status', 'hadir');
        $this->assertSame('Ruang Tata Usaha (TU-01)', $scan['ruangan']);
        $this->assertSame('08:12', $scan['waktu']);

        $pdf = $this->actingAs($d['admin'])
            ->get(route('admin.rekap.tendik.detail.export-pdf', ['user' => $d['tendikUser'], 'rentang' => 'total']));
        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $excel = $this->actingAs($d['admin'])
            ->get(route('admin.rekap.tendik.detail.export-excel', ['user' => $d['tendikUser'], 'rentang' => 'total']));
        $excel->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $excel->headers->get('content-type'));
    }

    public function test_siswa_tidak_bisa_mengakses_rekap_tendik(): void
    {
        $d = $this->buatData();
        $siswa = User::factory()->withRole(User::ROLE_SISWA)->create();

        $this->actingAs($siswa)->get(route('admin.rekap.tendik.index'))->assertForbidden();
    }
}
