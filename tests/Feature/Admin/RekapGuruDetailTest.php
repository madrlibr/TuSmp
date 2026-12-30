<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\AbsensiGuruSlot;
use App\Models\Guru;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use App\Services\Absensi\RekapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapGuruDetailTest extends TestCase
{
    use RefreshDatabase;

    private function buatData(): array
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guruUser = User::factory()->withRole(User::ROLE_GURU)->create(['name' => 'Budi Santoso']);
        $guruLain = User::factory()->withRole(User::ROLE_GURU)->create(['name' => 'Siti Aminah']);
        $guru = Guru::create(['user_id' => $guruUser->id, 'nama_lengkap' => 'Budi Santoso', 'status_aktif' => true]);
        $kelas = Kelas::where('nama_kelas', 'VII A')->firstOrFail();
        $jam = JamPelajaran::create([
            'urutan' => 1, 'nama_kegiatan' => 'Jam 1', 'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '08:00', 'jam_selesai' => '09:00', 'kbm_menit' => 60,
            'hari' => ['senin', 'selasa'], 'status' => JamPelajaran::STATUS_AKTIF,
        ]);
        $mapel = MataPelajaran::create([
            'kode_pelajaran' => 'MTK', 'nama_mata_pelajaran' => 'Matematika',
            'guru_id' => $guru->id, 'status' => MataPelajaran::STATUS_AKTIF,
        ]);

        AbsensiGuruSlot::create([
            'tanggal' => '2026-12-28', 'user_id' => $guruUser->id,
            'kelas_id' => $kelas->id, 'mata_pelajaran_id' => $mapel->id, 'jam_pelajaran_id' => $jam->id,
            'jam_mulai' => '08:00', 'jam_selesai' => '09:00',
            'waktu_masuk' => '2026-12-28 08:01:00', 'waktu_selesai' => '2026-12-28 09:02:00',
            'status' => AbsensiGuruSlot::STATUS_HADIR, 'sumber' => AbsensiGuruSlot::SUMBER_SCAN,
        ]);
        AbsensiGuruSlot::create([
            'tanggal' => '2026-12-29', 'user_id' => $guruUser->id,
            'kelas_id' => $kelas->id, 'mata_pelajaran_id' => $mapel->id, 'jam_pelajaran_id' => $jam->id,
            'status' => AbsensiGuruSlot::STATUS_IZIN, 'sumber' => AbsensiGuruSlot::SUMBER_MANDIRI,
            'alasan' => 'Rapat sekolah',
        ]);
        Absensi::create([
            'tanggal' => '2026-12-07', 'user_id' => $guruUser->id, 'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-07 07:00:00', 'status' => Absensi::STATUS_SAKIT,
            'keterangan' => 'Demam',
        ]);
        AbsensiGuruSlot::create([
            'tanggal' => '2026-12-28', 'user_id' => $guruLain->id,
            'kelas_id' => $kelas->id, 'jam_pelajaran_id' => $jam->id,
            'waktu_masuk' => '2026-12-28 08:00:00', 'waktu_selesai' => '2026-12-28 09:00:00',
            'status' => AbsensiGuruSlot::STATUS_HADIR, 'sumber' => AbsensiGuruSlot::SUMBER_SCAN,
        ]);

        return compact('admin', 'guruUser', 'guruLain', 'kelas', 'jam');
    }

    public function test_rekap_guru_menampilkan_bar_persentase_kehadiran(): void
    {
        $d = $this->buatData();

        $this->actingAs($d['admin'])
            ->get(route('admin.rekap.guru.index', ['bulan' => '2026-12']))
            ->assertOk()
            ->assertSee('role="progressbar"', false)
            ->assertSee('aria-valuenow', false)
            ->assertSee('<th scope="col" class="px-4 py-3 text-right">% Hadir</th>', false)
            ->assertSee(route('admin.rekap.guru.detail', $d['guruUser']), false);
    }

    public function test_halaman_detail_menampilkan_data_tunggal_guru_saja(): void
    {
        $d = $this->buatData();

        $this->actingAs($d['admin'])
            ->get(route('admin.rekap.guru.detail', ['user' => $d['guruUser'], 'rentang' => 'total']))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Matematika')
            ->assertSee('Rapat sekolah')
            ->assertSee('Demam')
            ->assertDontSee('Siti Aminah');
    }

    public function test_filter_rentang_minggu_bulan_semester_tahun_dan_total(): void
    {
        $d = $this->buatData();

        foreach (['minggu', 'bulan', 'semester', 'tahun', 'total'] as $rentang) {
            $params = [
                'user' => $d['guruUser'],
                'rentang' => $rentang,
                'tanggal' => '2026-12-29',
                'bulan' => '2026-12',
            ];

            $this->actingAs($d['admin'])
                ->get(route('admin.rekap.guru.detail', $params))
                ->assertOk()
                ->assertSee('Budi Santoso');
        }

        // Minggu 28–29 Des 2026 hanya memuat 2 slot, tidak termasuk sakit 7 Des.
        $minggu = app(RekapService::class)
            ->detailGuru($d['guruUser'], ['rentang' => 'minggu', 'tanggal' => '2026-12-29']);
        $this->assertSame(2, count($minggu['entri']));

        $total = app(RekapService::class)
            ->detailGuru($d['guruUser'], ['rentang' => 'total']);
        $this->assertSame(3, count($total['entri']));
    }

    public function test_export_pdf_dan_excel_detail_guru(): void
    {
        $d = $this->buatData();

        $pdf = $this->actingAs($d['admin'])
            ->get(route('admin.rekap.guru.detail.export-pdf', ['user' => $d['guruUser'], 'rentang' => 'total']));
        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $excel = $this->actingAs($d['admin'])
            ->get(route('admin.rekap.guru.detail.export-excel', ['user' => $d['guruUser'], 'rentang' => 'total']));
        $excel->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $excel->headers->get('content-type'));
        $this->assertStringContainsString('detail-absensi-guru-budi-santoso', (string) $excel->headers->get('content-disposition'));
    }

    public function test_siswa_tidak_bisa_mengakses_detail_rekap_guru(): void
    {
        $d = $this->buatData();
        $siswa = User::factory()->withRole(User::ROLE_SISWA)->create();

        $this->actingAs($siswa)
            ->get(route('admin.rekap.guru.detail', ['user' => $d['guruUser']]))
            ->assertForbidden();
    }
}
