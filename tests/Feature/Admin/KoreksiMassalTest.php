<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\AbsensiKoreksiLog;
use App\Models\Kelas;
use App\Models\Student;
use App\Models\Tingkat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KoreksiMassalTest extends TestCase
{
    use RefreshDatabase;

    private function beriAbsensi(Student $siswa, string $status): void
    {
        Absensi::create([
            'tanggal' => '2026-12-14',
            'student_id' => $siswa->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-14 07:00:00',
            'status' => $status,
        ]);
    }

    public function test_siswa_tidak_bisa_mengakses_koreksi_massal(): void
    {
        $siswa = User::factory()->withRole(User::ROLE_SISWA)->create();

        $this->actingAs($siswa)->get(route('admin.koreksi-massal.index'))->assertForbidden();
        $this->actingAs($siswa)->post(route('admin.koreksi-massal.preview'), [])->assertForbidden();
        $this->actingAs($siswa)->post(route('admin.koreksi-massal.apply'), [])->assertForbidden();
    }

    public function test_pratinjau_menghitung_baris_yang_filter(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $kelasA = Kelas::where('nama_kelas', 'VII A')->firstOrFail();
        $kelasB = Kelas::where('nama_kelas', 'VIII A')->firstOrFail();

        $this->beriAbsensi(Student::factory()->create(['nisn' => '0899999991', 'kelas_id' => $kelasA->id]), Absensi::STATUS_ALPA);
        $this->beriAbsensi(Student::factory()->create(['nisn' => '0899999992', 'kelas_id' => $kelasA->id]), Absensi::STATUS_ALPA);
        $this->beriAbsensi(Student::factory()->create(['nisn' => '0899999993', 'kelas_id' => $kelasB->id]), Absensi::STATUS_ALPA);

        $this->actingAs($admin)
            ->postJson(route('admin.koreksi-massal.preview'), [
                'kelas_id' => $kelasA->id,
                'status' => Absensi::STATUS_ALPA,
                'status_baru' => Absensi::STATUS_HADIR,
            ])
            ->assertOk()
            ->assertJson(['jumlah' => 2]);
    }

    public function test_filter_waktu_cepat_hari_ini_dan_tujuh_hari_tersedia(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.koreksi-massal.index'))
            ->assertOk()
            ->assertSee('Filter cepat')
            ->assertSee('Hari ini')
            ->assertSee('7 hari terakhir')
            ->assertSee('id="km-cepat-hari-ini"', false)
            ->assertSee('id="km-cepat-7-hari"', false)
            ->assertSee('id="km-cari-baris"', false);
    }

    public function test_filter_mode_membatasi_koreksi_masuk_atau_pulang(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $kelasA = Kelas::where('nama_kelas', 'VII A')->firstOrFail();
        $siswa = Student::factory()->create(['nisn' => '0899999990', 'kelas_id' => $kelasA->id]);

        $this->beriAbsensi($siswa, Absensi::STATUS_ALPA);
        Absensi::create([
            'tanggal' => '2026-12-14',
            'student_id' => $siswa->id,
            'mode' => Absensi::MODE_PULANG,
            'waktu' => '2026-12-14 15:10:00',
            'status' => Absensi::STATUS_ALPA,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.koreksi-massal.index'))
            ->assertOk()
            ->assertSee('name="mode"', false);

        $this->actingAs($admin)
            ->post(route('admin.koreksi-massal.preview'), [
                'kelas_id' => $kelasA->id,
                'mode' => Absensi::MODE_PULANG,
                'status' => Absensi::STATUS_ALPA,
                'status_baru' => Absensi::STATUS_HADIR,
            ])
            ->assertOk()
            ->assertJsonPath('jumlah', 1);
    }

    public function test_pratinjau_menampilkan_data_absensi_yang_akan_dikoreksi(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $kelasA = Kelas::where('nama_kelas', 'VII A')->firstOrFail();

        $siswa = Student::factory()->create(['nisn' => '0899999997', 'kelas_id' => $kelasA->id]);
        $this->beriAbsensi($siswa, Absensi::STATUS_ALPA);

        $this->actingAs($admin)
            ->postJson(route('admin.koreksi-massal.preview'), [
                'kelas_id' => $kelasA->id,
                'status' => Absensi::STATUS_ALPA,
                'status_baru' => Absensi::STATUS_HADIR,
            ])
            ->assertOk()
            ->assertJsonPath('jumlah', 1)
            ->assertJsonPath('baris.0.nisn', '0899999997')
            ->assertJsonPath('baris.0.status', Absensi::STATUS_ALPA);
    }

    public function test_apply_dengan_ids_hanya_mengubah_baris_terpilih(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $kelasA = Kelas::where('nama_kelas', 'VII A')->firstOrFail();

        $siswa1 = Student::factory()->create(['nisn' => '0899999998', 'kelas_id' => $kelasA->id]);
        $siswa2 = Student::factory()->create(['nisn' => '0899999999', 'kelas_id' => $kelasA->id]);
        $this->beriAbsensi($siswa1, Absensi::STATUS_ALPA);
        $this->beriAbsensi($siswa2, Absensi::STATUS_ALPA);

        $terpilih = Absensi::where('student_id', $siswa1->id)->value('id');

        $this->actingAs($admin)
            ->post(route('admin.koreksi-massal.apply'), [
                'ids' => [$terpilih],
                'status_baru' => Absensi::STATUS_HADIR,
                'alasan' => 'Koreksi baris terpilih',
            ])
            ->assertSessionHas('toast_success');

        $this->assertSame(1, Absensi::where('status', Absensi::STATUS_HADIR)->count());
        $this->assertSame(1, Absensi::where('status', Absensi::STATUS_ALPA)->count());
        $this->assertSame(1, AbsensiKoreksiLog::count());
    }

    public function test_apply_mengubah_status_dan_menulis_audit_per_baris(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tingkat = Tingkat::where('kode_tingkat', 'VII')->firstOrFail();

        $siswa1 = Student::factory()->create(['nisn' => '0899999994', 'kelas_id' => Kelas::where('nama_kelas', 'VII A')->firstOrFail()->id]);
        $siswa2 = Student::factory()->create(['nisn' => '0899999995', 'kelas_id' => Kelas::where('nama_kelas', 'VII B')->firstOrFail()->id]);
        $siswaLain = Student::factory()->create(['nisn' => '0899999996', 'kelas_id' => Kelas::where('nama_kelas', 'VIII A')->firstOrFail()->id]);

        $this->beriAbsensi($siswa1, Absensi::STATUS_ALPA);
        $this->beriAbsensi($siswa2, Absensi::STATUS_ALPA);
        $this->beriAbsensi($siswaLain, Absensi::STATUS_ALPA);

        $this->actingAs($admin)
            ->post(route('admin.koreksi-massal.apply'), [
                'tingkat_id' => $tingkat->id,
                'status' => Absensi::STATUS_ALPA,
                'status_baru' => Absensi::STATUS_IZIN,
                'alasan' => 'Koreksi massal tingkat VII',
            ])
            ->assertSessionHas('toast_success');

        $this->assertSame(2, Absensi::where('status', Absensi::STATUS_IZIN)->count());
        $this->assertSame(1, Absensi::where('status', Absensi::STATUS_ALPA)->count());
        $this->assertSame(2, AbsensiKoreksiLog::count());
        $this->assertDatabaseHas('absensi_koreksi_logs', [
            'nilai_lama' => 'alpa',
            'nilai_baru' => 'izin',
            'alasan' => 'Koreksi massal tingkat VII',
            'aktor_id' => $admin->id,
        ]);
    }

    public function test_apply_tidak_mengubah_guru(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        Absensi::create([
            'tanggal' => '2026-12-14',
            'user_id' => $guru->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-14 07:00:00',
            'status' => Absensi::STATUS_IZIN,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.koreksi-massal.apply'), [
                'tanggal_mulai' => '2026-12-14',
                'tanggal_selesai' => '2026-12-14',
                'status' => Absensi::STATUS_IZIN,
                'status_baru' => Absensi::STATUS_HADIR,
                'alasan' => 'Koreksi semua',
            ])
            ->assertSessionHas('toast_success');

        $this->assertSame(1, Absensi::where('status', Absensi::STATUS_IZIN)->count());
        $this->assertSame(0, AbsensiKoreksiLog::count());
    }

    public function test_filter_wajib_diisi_dan_alasan_wajib(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->post(route('admin.koreksi-massal.apply'), [
                'status_baru' => Absensi::STATUS_HADIR,
                'alasan' => 'Tanpa filter',
            ])
            ->assertSessionHasErrors(['kelas_id']);

        $this->actingAs($admin)
            ->post(route('admin.koreksi-massal.apply'), [
                'tanggal_mulai' => '2026-12-14',
                'status' => Absensi::STATUS_ALPA,
                'status_baru' => Absensi::STATUS_HADIR,
                'alasan' => '',
            ])
            ->assertSessionHasErrors(['alasan']);
    }
}
