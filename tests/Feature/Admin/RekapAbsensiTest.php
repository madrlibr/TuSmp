<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Student;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapAbsensiTest extends TestCase
{
    use RefreshDatabase;

    private function beriAbsensi(Student $siswa, string $tanggal, string $status): void
    {
        Absensi::create([
            'tanggal' => $tanggal,
            'student_id' => $siswa->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => $tanggal.' 07:00:00',
            'status' => $status,
        ]);
    }

    public function test_siswa_tidak_bisa_melihat_rekap(): void
    {
        $siswa = User::factory()->withRole(User::ROLE_SISWA)->create();

        $this->actingAs($siswa)->get(route('admin.rekap.index'))->assertForbidden();
    }

    public function test_rekap_menampilkan_ringkasan_sekolah_dan_per_kelas(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $kelasA = Kelas::where('nama_kelas', 'VII A')->firstOrFail();
        $kelasB = Kelas::where('nama_kelas', 'VIII A')->firstOrFail();

        $siswaA1 = Student::factory()->create(['nisn' => '0599999991', 'kelas_id' => $kelasA->id]);
        $siswaA2 = Student::factory()->create(['nisn' => '0599999992', 'kelas_id' => $kelasA->id]);
        $siswaB1 = Student::factory()->create(['nisn' => '0599999993', 'kelas_id' => $kelasB->id]);

        $this->beriAbsensi($siswaA1, '2026-12-07', Absensi::STATUS_HADIR);
        $this->beriAbsensi($siswaA1, '2026-12-08', Absensi::STATUS_TERLAMBAT);
        $this->beriAbsensi($siswaA2, '2026-12-07', Absensi::STATUS_ALPA);
        $this->beriAbsensi($siswaB1, '2026-12-07', Absensi::STATUS_IZIN);

        $this->actingAs($admin)
            ->get(route('admin.rekap.index'))
            ->assertOk()
            ->assertSee('Rekap Absensi')
            ->assertSee('VII A')
            ->assertSee('VIII A')
            ->assertSee('Ringkasan Sekolah');
    }

    public function test_rekap_per_siswa_tersedia_dengan_paginasi(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $kelasA = Kelas::where('nama_kelas', 'VII A')->firstOrFail();

        $siswa1 = Student::factory()->create(['nisn' => '0599999996', 'nama' => 'Siswa Pertama', 'kelas_id' => $kelasA->id]);
        $siswa2 = Student::factory()->create(['nisn' => '0599999997', 'nama' => 'Siswa Kedua', 'kelas_id' => $kelasA->id]);

        $this->beriAbsensi($siswa1, '2026-12-07', Absensi::STATUS_HADIR);
        $this->beriAbsensi($siswa2, '2026-12-07', Absensi::STATUS_ALPA);

        $this->actingAs($admin)
            ->get(route('admin.rekap.index', ['kelas_id' => $kelasA->id]))
            ->assertOk()
            ->assertSee('Rekap per Siswa')
            ->assertSee('0599999996')
            ->assertSee('0599999997');
    }

    public function test_rekap_memiliki_pagination_terpisah_dan_tanpa_detail_absensi(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.rekap.index'))
            ->assertOk()
            ->assertSee('data-pagination="kelas"', false)
            ->assertSee('data-pagination="siswa"', false)
            ->assertDontSee('Detail Absensi')
            ->assertSee('Lihat Pratinjau Ekspor')
            ->assertSee('Statistik Kehadiran');
    }

    public function test_ekspor_pdf_dan_excel_per_bulan_tersedia(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $kelasA = Kelas::where('nama_kelas', 'VII A')->firstOrFail();
        $siswa = Student::factory()->create(['nisn' => '0599999998', 'kelas_id' => $kelasA->id]);

        $this->beriAbsensi($siswa, '2026-12-07', Absensi::STATUS_HADIR);

        $this->actingAs($admin)
            ->get(route('admin.rekap.export-pdf', ['bulan' => '2026-12', 'kelas_id' => $kelasA->id]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($admin)
            ->get(route('admin.rekap.export-excel', ['bulan' => '2026-12', 'kelas_id' => $kelasA->id]))
            ->assertOk();
    }

    public function test_filter_status_dan_kelas_diterapkan(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $kelasA = Kelas::where('nama_kelas', 'VII A')->firstOrFail();
        $kelasB = Kelas::where('nama_kelas', 'VIII A')->firstOrFail();

        $siswaA = Student::factory()->create(['nisn' => '0599999994', 'kelas_id' => $kelasA->id]);
        $siswaB = Student::factory()->create(['nisn' => '0599999995', 'kelas_id' => $kelasB->id]);

        $this->beriAbsensi($siswaA, '2026-12-07', Absensi::STATUS_HADIR);
        $this->beriAbsensi($siswaB, '2026-12-07', Absensi::STATUS_ALPA);

        $this->actingAs($admin)
            ->get(route('admin.rekap.index', ['status' => Absensi::STATUS_ALPA]))
            ->assertOk()
            ->assertSee('0599999995')
            ->assertDontSee('0599999994');

        $this->actingAs($admin)
            ->get(route('admin.rekap.index', ['kelas_id' => $kelasA->id]))
            ->assertOk()
            ->assertSee('0599999994')
            ->assertDontSee('0599999995');
    }

    public function test_filter_tahun_ajaran_dan_semester_diterapkan(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahun = TahunAjaran::where('nama', '2026/2027 - Ganjil')->firstOrFail();
        $siswa = Student::factory()->create(['nisn' => '0599999997']);

        $this->beriAbsensi($siswa, '2026-12-07', Absensi::STATUS_HADIR);
        $this->beriAbsensi($siswa, '2027-01-07', Absensi::STATUS_ALPA);

        $this->actingAs($admin)
            ->get(route('admin.rekap.index', ['tahun_ajaran_id' => $tahun->id]))
            ->assertOk()
            ->assertSee('07 Desember 2026')
            ->assertDontSee('07 Januari 2027');

        $this->actingAs($admin)
            ->get(route('admin.rekap.index', ['semester' => 'genap']))
            ->assertOk()
            ->assertSee('07 Januari 2027')
            ->assertDontSee('07 Desember 2026');
    }

    public function test_rekap_menampilkan_statistik_grafik_per_rombel(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $siswa = Student::factory()->create(['nisn' => '0599999998']);

        $this->beriAbsensi($siswa, '2026-12-07', Absensi::STATUS_HADIR);
        $this->beriAbsensi($siswa, '2026-12-08', Absensi::STATUS_ALPA);

        $this->actingAs($admin)
            ->get(route('admin.rekap.index'))
            ->assertOk()
            ->assertSee('Statistik per Rombel')
            ->assertSee('Persentase kehadiran', false);
    }
}
