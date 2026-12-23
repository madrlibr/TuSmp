<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\AbsensiKoreksiLog;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AbsensiManualTest extends TestCase
{
    use RefreshDatabase;

    private function dataSiswa(?Student $siswa = null): array
    {
        $siswa ??= Student::factory()->create(['nisn' => '0199999999']);

        return [
            'jenis' => 'siswa',
            'student_id' => $siswa->id,
            'mode' => Absensi::MODE_MASUK,
            'tanggal' => '2026-12-14',
            'waktu' => '2026-12-14 07:10',
            'status' => Absensi::STATUS_TERLAMBAT,
            'alasan' => 'Lupa scan, lapor ke piket',
        ];
    }

    public function test_admin_bisa_input_manual_siswa_dengan_audit(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->post(route('absensi.manual.store'), $this->dataSiswa())
            ->assertSessionHas('toast_success');

        $absensi = Absensi::firstOrFail();

        $this->assertSame(Absensi::SUMBER_MANUAL, $absensi->sumber);
        $this->assertSame(Absensi::STATUS_TERLAMBAT, $absensi->status);
        $this->assertSame('07:10', $absensi->waktu->format('H:i'));

        $log = AbsensiKoreksiLog::firstOrFail();

        $this->assertSame($absensi->id, $log->absensi_id);
        $this->assertSame('created', $log->field_diubah);
        $this->assertNull($log->nilai_lama);
        $this->assertSame('Lupa scan, lapor ke piket', $log->alasan);
        $this->assertSame($admin->id, $log->aktor_id);
    }

    public function test_admin_bisa_input_manual_guru(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($admin)
            ->post(route('absensi.manual.store'), [
                'jenis' => 'guru',
                'user_id' => $guru->id,
                'mode' => Absensi::MODE_MASUK,
                'tanggal' => '2026-12-14',
                'waktu' => '2026-12-14 07:30',
                'status' => Absensi::STATUS_HADIR,
                'alasan' => 'Scan gagal',
            ])
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('absensi', [
            'user_id' => $guru->id,
            'status' => Absensi::STATUS_HADIR,
            'sumber' => Absensi::SUMBER_MANUAL,
        ]);
    }

    public function test_guru_tidak_boleh_diatur_terlambat(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->post(route('absensi.manual.store'), [
                'jenis' => 'guru',
                'user_id' => $guru->id,
                'mode' => Absensi::MODE_MASUK,
                'tanggal' => '2026-12-14',
                'waktu' => '2026-12-14 08:00',
                'status' => Absensi::STATUS_TERLAMBAT,
                'alasan' => 'Terlambat',
            ])
            ->assertSessionHasErrors(['status']);
    }

    public function test_alasan_wajib_diisi(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $data = $this->dataSiswa();
        $data['alasan'] = '';

        $this->actingAs($admin)
            ->post(route('absensi.manual.store'), $data)
            ->assertSessionHasErrors(['alasan']);
    }

    public function test_siswa_tidak_bisa_mengakses_absensi_manual(): void
    {
        $siswa = User::factory()->withRole(User::ROLE_SISWA)->create();

        $this->actingAs($siswa)->get(route('absensi.manual'))->assertForbidden();
        $this->actingAs($siswa)->post(route('absensi.manual.store'), [])->assertForbidden();
    }

    public function test_data_sudah_ada_dialihkan_ke_koreksi_tanpa_duplikat(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $siswa = Student::factory()->create(['nisn' => '0199999998']);

        Absensi::create([
            'tanggal' => '2026-12-14',
            'student_id' => $siswa->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-14 07:00:00',
            'status' => Absensi::STATUS_HADIR,
        ]);

        $data = $this->dataSiswa($siswa);

        $this->actingAs($admin)
            ->post(route('absensi.manual.store'), $data)
            ->assertSessionHas('toast_error');

        $this->assertSame(1, Absensi::count());
        $this->assertSame(0, AbsensiKoreksiLog::count());
    }

    public function test_manual_setelah_batas_waktu_tetap_diperbolehkan(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $data = $this->dataSiswa();
        $data['waktu'] = '2026-12-14 10:30';
        $data['status'] = Absensi::STATUS_IZIN;

        $this->actingAs($admin)
            ->post(route('absensi.manual.store'), $data)
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('absensi', [
            'status' => Absensi::STATUS_IZIN,
            'sumber' => Absensi::SUMBER_MANUAL,
        ]);
    }

    public function test_halaman_manual_memiliki_statistik_filter_dan_tabel_real_time(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        Student::factory()->create(['nisn' => '0299999990']);

        $this->actingAs($admin)
            ->get(route('absensi.manual'))
            ->assertOk()
            ->assertSee('Statistik Hari Ini')
            ->assertSee('name="tingkat_id"', false)
            ->assertSee('name="kelas_id"', false)
            ->assertSee('name="student_ids[]"', false)
            ->assertSee('name="user_ids[]"', false)
            ->assertSee('id="manual-daftar-guru"', false)
            ->assertSee('Tabel Absensi Real-time')
            ->assertSee('manual/data', false);
    }

    public function test_store_multi_select_siswa_mencatat_setiap_siswa(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $siswa1 = Student::factory()->create(['nisn' => '0299999991']);
        $siswa2 = Student::factory()->create(['nisn' => '0299999992']);

        $data = $this->dataSiswa();
        unset($data['student_id']);
        $data['student_ids'] = [$siswa1->id, $siswa2->id];

        $this->actingAs($admin)
            ->post(route('absensi.manual.store'), $data)
            ->assertSessionHas('toast_success');

        $this->assertSame(2, Absensi::count());
        $this->assertSame(2, AbsensiKoreksiLog::count());
        $this->assertDatabaseHas('absensi', ['student_id' => $siswa1->id]);
        $this->assertDatabaseHas('absensi', ['student_id' => $siswa2->id]);
    }

    public function test_endpoint_data_mengembalikan_absensi_sesuai_tanggal(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $siswa = Student::factory()->create(['nisn' => '0299999993']);
        $this->actingAs($admin)->post(route('absensi.manual.store'), $this->dataSiswa($siswa));

        $this->actingAs($admin)
            ->getJson(route('absensi.manual.data', ['tanggal' => '2026-12-14']))
            ->assertOk()
            ->assertJsonPath('0.nisn', '0299999993');

        $this->actingAs($admin)
            ->getJson(route('absensi.manual.data', ['tanggal' => '2026-12-15']))
            ->assertOk()
            ->assertJsonCount(0);
    }
}
