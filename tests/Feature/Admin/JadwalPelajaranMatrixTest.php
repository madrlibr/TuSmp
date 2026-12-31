<?php

namespace Tests\Feature\Admin;

use App\Models\Guru;
use App\Models\GuruPengajar;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Tingkat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JadwalPelajaranMatrixTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_renders_dynamic_columns_teacher_legend_without_jam_and_highlights_conflicts(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $tingkat7 = Tingkat::factory()->create(['kode_tingkat' => 'VII', 'nama_tingkat' => 'Kelas VII']);
        $kelas7a = Kelas::factory()->create(['tingkat_id' => $tingkat7->id, 'nama_kelas' => 'VII A']);
        $kelas7b = Kelas::factory()->create(['tingkat_id' => $tingkat7->id, 'nama_kelas' => 'VII B']);

        $jam1 = JamPelajaran::create([
            'urutan' => 1,
            'nama_kegiatan' => 'Pelajaran 1',
            'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '07:40',
            'jam_selesai' => '08:20',
            'kbm_menit' => 40,
            'hari' => ['senin'],
            'status' => JamPelajaran::STATUS_AKTIF,
        ]);

        $guru = Guru::create([
            'nama_lengkap' => 'Ati Rosmiati',
            'gelar' => 'S.Pd.',
            'jenis_kelamin' => 'P',
            'status_kepegawaian' => 'PNS',
            'jabatan' => 'Guru Pengajar',
            'pendidikan_terakhir' => 'S1',
            'status_aktif' => true,
        ]);

        $mapel = MataPelajaran::create([
            'kode_pelajaran' => 'MTK',
            'nama_mata_pelajaran' => 'Matematika',
            'status' => MataPelajaran::STATUS_AKTIF,
        ]);

        $gp = GuruPengajar::create([
            'kode_guru' => '1',
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
        ]);

        // Schedule same teacher at same day + jam in both 7A and 7B -> conflict!
        JadwalPelajaran::create([
            'hari' => 'senin',
            'kelas_id' => $kelas7a->id,
            'jam_pelajaran_id' => $jam1->id,
            'mata_pelajaran_id' => $mapel->id,
            'guru_pengajar_id' => $gp->id,
        ]);
        JadwalPelajaran::create([
            'hari' => 'senin',
            'kelas_id' => $kelas7b->id,
            'jam_pelajaran_id' => $jam1->id,
            'mata_pelajaran_id' => $mapel->id,
            'guru_pengajar_id' => $gp->id,
        ]);

        $res = $this->actingAs($admin)->get(route('admin.jadwal-pelajaran.index'));

        $res->assertOk()
            ->assertSee('Cetak PDF')
            ->assertSee('Ati Rosmiati, S.Pd.')
            ->assertSee('colspan="2"', false)
            ->assertSee('2 sel bentrok')
            ->assertSee('bg-red-600 text-white', false)
            ->assertSee('SENIN');

        // Confirm left legend table has only Kode and Nama Guru (no Jam header inside legend aside)
        $html = $res->getContent();
        $this->assertMatchesRegularExpression('/<aside[^>]*class="[^"]*xl:sticky[^"]*"[^>]*>(.*?)<\/aside>/s', $html);
        preg_match('/<aside[^>]*class="[^"]*xl:sticky[^"]*"[^>]*>(.*?)<\/aside>/s', $html, $matches);
        $legendHtml = $matches[1] ?? '';
        $this->assertStringContainsString('Kode', $legendHtml);
        $this->assertStringContainsString('Nama Guru', $legendHtml);
        $this->assertDoesNotMatchRegularExpression('/<th[^>]*>\s*Jam\s*<\/th>/i', $legendHtml);
    }

    public function test_cell_update_accepts_guru_pengajar_and_pdf_streams(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tingkat7 = Tingkat::factory()->create(['kode_tingkat' => 'VII', 'nama_tingkat' => 'Kelas VII']);
        $kelas7a = Kelas::factory()->create(['tingkat_id' => $tingkat7->id, 'nama_kelas' => 'VII A']);

        $jam1 = JamPelajaran::create([
            'urutan' => 1,
            'nama_kegiatan' => 'Pelajaran 1',
            'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '07:40',
            'jam_selesai' => '08:20',
            'kbm_menit' => 40,
            'hari' => ['senin'],
            'status' => JamPelajaran::STATUS_AKTIF,
        ]);

        $guru = Guru::create([
            'nama_lengkap' => 'Dewi Turyanti',
            'gelar' => 'S.Pd.',
            'jenis_kelamin' => 'P',
            'status_kepegawaian' => 'PNS',
            'jabatan' => 'Guru Pengajar',
            'pendidikan_terakhir' => 'S1',
            'status_aktif' => true,
        ]);

        $mapel = MataPelajaran::create([
            'kode_pelajaran' => 'BIND',
            'nama_mata_pelajaran' => 'Bahasa Indonesia',
            'status' => MataPelajaran::STATUS_AKTIF,
        ]);

        $gp = GuruPengajar::create([
            'kode_guru' => '10',
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
        ]);

        $this->actingAs($admin)
            ->putJson(route('admin.jadwal-pelajaran.cell.update'), [
                'hari' => 'senin',
                'kelas_id' => $kelas7a->id,
                'jam_pelajaran_id' => $jam1->id,
                'guru_pengajar_id' => $gp->id,
                'mata_pelajaran_id' => $mapel->id,
            ])
            ->assertOk()
            ->assertJsonPath('cell.display_code', '10')
            ->assertJsonPath('cell.guru_pengajar_id', $gp->id)
            ->assertJsonPath('cell.teacher_key', 'g-'.$guru->id);

        $this->assertDatabaseHas('jadwal_pelajaran', [
            'hari' => 'senin',
            'kelas_id' => $kelas7a->id,
            'jam_pelajaran_id' => $jam1->id,
            'guru_pengajar_id' => $gp->id,
            'mata_pelajaran_id' => $mapel->id,
        ]);

        $pdfRes = $this->actingAs($admin)
            ->get(route('admin.jadwal-pelajaran.export.pdf', ['semua' => 1]));

        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
    }
}
