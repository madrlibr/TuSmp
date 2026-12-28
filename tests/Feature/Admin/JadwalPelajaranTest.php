<?php

namespace Tests\Feature\Admin;

use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Tingkat;
use App\Models\User;
use App\Services\Akademik\JadwalPelajaranService;
use App\Support\StudentSpreadsheetHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class JadwalPelajaranTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_non_admin_cannot_access_jadwal_pelajaran(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->get(route('admin.jadwal-pelajaran.index'))
            ->assertForbidden();
    }

    public function test_index_defaults_to_today_and_shows_grid_with_break_rows(): void
    {
        Carbon::setTestNow('2026-12-28 08:00:00'); // Senin
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $tingkat = Tingkat::factory()->create(['kode_tingkat' => 'VII', 'nama_tingkat' => 'Kelas VII']);
        $kelas = Kelas::factory()->create([
            'tingkat_id' => $tingkat->id,
            'nama_kelas' => 'VII A',
        ]);

        $jamPertama = JamPelajaran::create([
            'urutan' => 1,
            'nama_kegiatan' => 'Matematika',
            'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '07:00',
            'jam_selesai' => '08:30',
            'kbm_menit' => 90,
            'hari' => ['senin'],
            'status' => JamPelajaran::STATUS_AKTIF,
        ]);
        $jamIstirahat = JamPelajaran::create([
            'urutan' => 2,
            'nama_kegiatan' => 'Istirahat',
            'tipe' => JamPelajaran::TIPE_ISTIRAHAT,
            'jam_mulai' => '08:30',
            'jam_selesai' => '09:00',
            'kbm_menit' => 0,
            'hari' => ['senin'],
            'status' => JamPelajaran::STATUS_AKTIF,
        ]);
        JamPelajaran::create([
            'urutan' => 3,
            'nama_kegiatan' => 'Hanya Selasa',
            'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'kbm_menit' => 45,
            'hari' => ['selasa'],
            'status' => JamPelajaran::STATUS_AKTIF,
        ]);

        $mapel = MataPelajaran::create([
            'kode_pelajaran' => 'MTK',
            'nama_mata_pelajaran' => 'Matematika',
            'status' => MataPelajaran::STATUS_AKTIF,
        ]);

        JadwalPelajaran::create([
            'hari' => 'senin',
            'kelas_id' => $kelas->id,
            'jam_pelajaran_id' => $jamPertama->id,
            'mata_pelajaran_id' => $mapel->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.jadwal-pelajaran.index'))
            ->assertOk()
            ->assertSee('Jadwal Pelajaran')
            ->assertSee('Hari aktif:')
            ->assertSee('Senin')
            ->assertSee('VII A')
            ->assertSee('Jam 1')
            ->assertSee('07:00 - 08:30')
            ->assertSee('MTK')
            ->assertSee('Istirahat')
            ->assertDontSee('Hanya Selasa');

        $this->actingAs($admin)
            ->get(route('admin.jadwal-pelajaran.index', ['hari' => 'selasa']))
            ->assertOk()
            ->assertSee('09:00 - 10:00')
            ->assertSee('KBM 45 Menit')
            ->assertDontSee('07:00 - 08:30')
            ->assertDontSee('>MTK<', false);
    }

    public function test_admin_can_assign_clear_single_cell_and_clear_row(): void
    {
        Carbon::setTestNow('2026-12-28 08:00:00');
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $kedua = Kelas::factory()->count(2)->create();
        $jam = JamPelajaran::create([
            'urutan' => 1,
            'nama_kegiatan' => 'Pelajaran',
            'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '07:00',
            'jam_selesai' => '08:00',
            'kbm_menit' => 60,
            'hari' => ['senin'],
            'status' => JamPelajaran::STATUS_AKTIF,
        ]);
        $mapel = MataPelajaran::create([
            'kode_pelajaran' => 'IPA',
            'nama_mata_pelajaran' => 'IPA',
            'status' => MataPelajaran::STATUS_AKTIF,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.jadwal-pelajaran.edit', [
                'hari' => 'senin',
                'kelas_id' => $kedua[0]->id,
                'jam_pelajaran_id' => $jam->id,
            ]))
            ->assertOk()
            ->assertSee('Isi Jadwal Pelajaran')
            ->assertSee('IPA');

        $this->actingAs($admin)
            ->put(route('admin.jadwal-pelajaran.cell.update'), [
                'hari' => 'senin',
                'kelas_id' => $kedua[0]->id,
                'jam_pelajaran_id' => $jam->id,
                'mata_pelajaran_id' => $mapel->id,
            ])
            ->assertRedirect(route('admin.jadwal-pelajaran.index', ['hari' => 'senin']))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('jadwal_pelajaran', [
            'hari' => 'senin',
            'kelas_id' => $kedua[0]->id,
            'jam_pelajaran_id' => $jam->id,
            'mata_pelajaran_id' => $mapel->id,
        ]);

        JadwalPelajaran::create([
            'hari' => 'senin',
            'kelas_id' => $kedua[1]->id,
            'jam_pelajaran_id' => $jam->id,
            'mata_pelajaran_id' => $mapel->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.jadwal-pelajaran.row.clear'), [
                'hari' => 'senin',
                'jam_pelajaran_id' => $jam->id,
            ])
            ->assertRedirect(route('admin.jadwal-pelajaran.index', ['hari' => 'senin']))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseCount('jadwal_pelajaran', 0);
    }

    public function test_exports_skip_empty_rows_and_support_single_day_and_all_days(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $kelas = Kelas::factory()->create(['nama_kelas' => 'VII A']);

        $jamTerisi = JamPelajaran::create([
            'urutan' => 1,
            'nama_kegiatan' => 'Pelajaran Terisi',
            'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '07:00',
            'jam_selesai' => '08:00',
            'kbm_menit' => 60,
            'hari' => ['senin', 'selasa'],
            'status' => JamPelajaran::STATUS_AKTIF,
        ]);
        $jamKosong = JamPelajaran::create([
            'urutan' => 2,
            'nama_kegiatan' => 'Pelajaran Kosong',
            'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:00',
            'kbm_menit' => 60,
            'hari' => ['senin', 'selasa'],
            'status' => JamPelajaran::STATUS_AKTIF,
        ]);
        $jamIstirahat = JamPelajaran::create([
            'urutan' => 3,
            'nama_kegiatan' => 'Istirahat',
            'tipe' => JamPelajaran::TIPE_ISTIRAHAT,
            'jam_mulai' => '09:00',
            'jam_selesai' => '09:30',
            'kbm_menit' => 0,
            'hari' => ['senin'],
            'status' => JamPelajaran::STATUS_AKTIF,
        ]);

        $mapel = MataPelajaran::create([
            'kode_pelajaran' => 'MTK',
            'nama_mata_pelajaran' => 'Matematika',
            'status' => MataPelajaran::STATUS_AKTIF,
        ]);

        JadwalPelajaran::create([
            'hari' => 'senin',
            'kelas_id' => $kelas->id,
            'jam_pelajaran_id' => $jamTerisi->id,
            'mata_pelajaran_id' => $mapel->id,
        ]);

        // Service-level: empty lesson row omitted, break row retained, empty day omitted.
        $service = app(JadwalPelajaranService::class);
        $days = $service->buildExportDays(['senin', 'selasa'], collect([$kelas]));

        $this->assertCount(1, $days);
        $this->assertSame('senin', $days[0]['hari']);
        $this->assertSame(
            ['pelajaran', 'istirahat'],
            array_map(static fn (array $row): string => $row['type'], $days[0]['rows'])
        );
        $this->assertSame($jamTerisi->id, $days[0]['rows'][0]['jam']->id);
        $this->assertSame($jamIstirahat->id, $days[0]['rows'][1]['jam']->id);

        $excelRows = $service->buildExcelRows($days, collect([$kelas]));
        $excelText = json_encode($excelRows);
        $this->assertStringContainsString('Matematika', $excelText);
        $this->assertStringContainsString('ISTIRAHAT', $excelText);
        $this->assertStringNotContainsString('Pelajaran Kosong', $excelText);
        $this->assertStringNotContainsString('Selasa', $excelText);

        // Export page is a separate page.
        $this->actingAs($admin)
            ->get(route('admin.jadwal-pelajaran.export', ['hari' => 'senin']))
            ->assertOk()
            ->assertSee('Download &amp; Export Jadwal Pelajaran', false)
            ->assertSee('Download PDF')
            ->assertSee('Export Excel')
            ->assertSee('Download PDF Semua Hari')
            ->assertSee('Export Excel Semua Hari');

        // PDF downloads.
        $pdfResponse = $this->actingAs($admin)
            ->get(route('admin.jadwal-pelajaran.export.pdf', ['hari' => 'senin']));
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdfResponse->getContent());

        $pdfAllResponse = $this->actingAs($admin)
            ->get(route('admin.jadwal-pelajaran.export.pdf', ['semua' => 1]));
        $pdfAllResponse->assertOk();
        $pdfAllResponse->assertHeader('content-type', 'application/pdf');

        // Excel download: filename and content verify.
        $excelResponse = $this->actingAs($admin)
            ->get(route('admin.jadwal-pelajaran.export.excel', ['hari' => 'senin']));
        $excelResponse->assertOk();
        $excelResponse->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $path = $excelResponse->getFile()->getPathname();
        $this->assertStringStartsWith('PK', file_get_contents($path));

        $parsedRows = StudentSpreadsheetHelper::readRows($path, 'xlsx');
        $parsedText = json_encode($parsedRows);
        $this->assertStringContainsString('VII A', $parsedText);
        $this->assertStringContainsString('MTK - Matematika', $parsedText);
        $this->assertStringNotContainsString('Pelajaran Kosong', $parsedText);
    }
}
