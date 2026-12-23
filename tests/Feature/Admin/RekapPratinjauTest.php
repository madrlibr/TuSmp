<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Student;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapPratinjauTest extends TestCase
{
    use RefreshDatabase;

    private function siapkan(): array
    {
        $this->seed();

        $kelas = Kelas::where('nama_kelas', 'VII A')->firstOrFail();
        $siswa = Student::factory()->create(['nisn' => '0799999991', 'nama' => 'Siswa Uji', 'kelas_id' => $kelas->id]);

        Absensi::create([
            'tanggal' => '2026-12-07',
            'student_id' => $siswa->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-07 07:00:00',
            'status' => Absensi::STATUS_HADIR,
        ]);

        return [$kelas, $siswa];
    }

    public function test_halaman_pratinjau_memiliki_filter_dan_pilihan_cetak_unduh(): void
    {
        $this->siapkan();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.rekap.preview', ['periode' => 'bulan', 'bulan' => '2026-12']))
            ->assertOk()
            ->assertSee('Pratinjau Rekap Absensi')
            ->assertSee('name="periode"', false)
            ->assertSee('name="bulan"', false)
            ->assertSee('name="semester"', false)
            ->assertSee('name="tahun_ajaran_id"', false)
            ->assertSee('name="kelas_id"', false)
            ->assertSee('Cetak')
            ->assertSee('Download PDF')
            ->assertSee('Download Excel');
    }

    public function test_pratinjau_bulan_menampilkan_tabel_harian_per_rombel(): void
    {
        [$kelas] = $this->siapkan();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.rekap.preview', ['periode' => 'bulan', 'bulan' => '2026-12', 'kelas_id' => $kelas->id]))
            ->assertOk()
            ->assertSee('Desember 2026')
            ->assertSee('VII A')
            ->assertSee('0799999991')
            ->assertSee('Keterangan: H');
    }

    public function test_pratinjau_semester_menampilkan_ringkasan(): void
    {
        $this->siapkan();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahun = TahunAjaran::where('nama', '2026/2027 - Ganjil')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.rekap.preview', [
                'periode' => 'semester',
                'semester' => 'ganjil',
                'tahun_ajaran_id' => $tahun->id,
            ]))
            ->assertOk()
            ->assertSee('Rekapitulasi Absensi')
            ->assertSee('Semester: Ganjil')
            ->assertSee('% Hadir');
    }

    public function test_pratinjau_tahun_menampilkan_ringkasan_setahun(): void
    {
        $this->siapkan();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahun = TahunAjaran::where('nama', '2026/2027 - Ganjil')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.rekap.preview', ['periode' => 'tahun', 'tahun_ajaran_id' => $tahun->id]))
            ->assertOk()
            ->assertSee('Rekapitulasi Absensi')
            ->assertSee('2026/2027');
    }

    public function test_ekspor_pdf_dan_excel_mengikuti_periode_yang_pilih(): void
    {
        [$kelas] = $this->siapkan();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahun = TahunAjaran::where('nama', '2026/2027 - Ganjil')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.rekap.export-pdf', [
                'periode' => 'tahun',
                'tahun_ajaran_id' => $tahun->id,
            ]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($admin)
            ->get(route('admin.rekap.export-excel', [
                'periode' => 'semester',
                'semester' => 'ganjil',
                'tahun_ajaran_id' => $tahun->id,
                'kelas_id' => $kelas->id,
            ]))
            ->assertOk();
    }
}
