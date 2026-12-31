<?php

namespace Tests\Feature\Admin;

use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ScanGuruPanelTest extends TestCase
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
        Carbon::setTestNow('2026-12-28 08:30:00'); // Senin

        $guruUser = User::factory()->withRole(User::ROLE_GURU)->create(['name' => 'Budi Santoso']);
        $guru = Guru::create(['user_id' => $guruUser->id, 'nama_lengkap' => 'Budi Santoso', 'status_aktif' => true]);
        $kelas = Kelas::where('nama_kelas', 'VII A')->firstOrFail();
        $jam = JamPelajaran::create([
            'urutan' => 1, 'nama_kegiatan' => 'Jam 1', 'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '08:00', 'jam_selesai' => '09:00', 'kbm_menit' => 60,
            'hari' => ['senin'], 'status' => JamPelajaran::STATUS_AKTIF,
        ]);
        $mapel = MataPelajaran::create([
            'kode_pelajaran' => 'MTK', 'nama_mata_pelajaran' => 'Matematika',
            'guru_id' => $guru->id, 'status' => MataPelajaran::STATUS_AKTIF,
        ]);
        JadwalPelajaran::create([
            'hari' => 'senin', 'kelas_id' => $kelas->id,
            'jam_pelajaran_id' => $jam->id, 'mata_pelajaran_id' => $mapel->id,
        ]);

        return compact('guruUser', 'kelas', 'jam', 'mapel');
    }

    public function test_panel_scan_guru_menampilkan_jadwal_status_slot_dan_menyembunyikan_countdown_siswa(): void
    {
        $d = $this->buatData();

        $this->actingAs($d['guruUser'])
            ->get(route('absensi.scan'))
            ->assertOk()
            ->assertSee('Jadwal &amp; Status Slot Hari Ini', false)
            ->assertSee('Sedang berlangsung')
            ->assertSee('Jam ke-1')
            ->assertSee('VII A')
            ->assertSee('Matematika')
            ->assertSee('Belum scan')
            ->assertSee('x-show="jenis === \'siswa\'"', false)
            ->assertSee('Slot Guru Terakhir Hari Ini');
    }

    public function test_popup_scan_guru_menampilkan_detail_kelas_mapel_dan_fase(): void
    {
        $d = $this->buatData();

        $this->actingAs($d['guruUser'])
            ->post(route('absensi.scan.store'), [
                'jenis' => 'guru',
                'kode_qr' => $d['kelas']->qrKelasPayload(),
                'latitude' => -6.8312345,
                'longitude' => 107.4212345,
            ])
            ->assertSessionHas('scan_berhasil', function (array $hasil): bool {
                return $hasil['nama'] === 'Budi Santoso'
                    && str_contains((string) $hasil['sub'], 'VII A')
                    && str_contains((string) $hasil['sub'], 'Matematika')
                    && $hasil['faseLabel'] === 'Scan Masuk';
            });

        $this->actingAs($d['guruUser'])
            ->get(route('absensi.scan'))
            ->assertOk()
            ->assertSee('Menunggu scan selesai');
    }

    public function test_kamera_autosubmit_mengenali_qr_kelas(): void
    {
        $kode = file_get_contents(resource_path('js/scan-kamera.js'));

        $this->assertStringContainsString("startsWith('K:')", $kode);
        $this->assertStringContainsString("startsWith('S:')", $kode);
    }
}
