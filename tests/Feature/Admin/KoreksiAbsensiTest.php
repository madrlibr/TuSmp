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

class KoreksiAbsensiTest extends TestCase
{
    use RefreshDatabase;

    private function absensiSiswa(?Student $siswa = null): Absensi
    {
        $siswa ??= Student::factory()->create(['nisn' => '0299999999']);

        return Absensi::create([
            'tanggal' => '2026-12-14',
            'student_id' => $siswa->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-14 07:10:00',
            'status' => Absensi::STATUS_TERLAMBAT,
        ]);
    }

    public function test_siswa_tidak_bisa_mengakses_koreksi(): void
    {
        $siswa = User::factory()->withRole(User::ROLE_SISWA)->create();
        $absensi = $this->absensiSiswa();

        $this->actingAs($siswa)->get(route('absensi.koreksi.index'))->assertForbidden();
        $this->actingAs($siswa)->put(route('absensi.koreksi.update', $absensi), [])->assertForbidden();
    }

    public function test_admin_bisa_melihat_daftar_dan_filter(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $absensi = $this->absensiSiswa();

        $this->actingAs($admin)
            ->get(route('absensi.koreksi.index'))
            ->assertOk()
            ->assertSee('Koreksi Absensi')
            ->assertSee('name="tanggal"', false)
            ->assertSee('name="status"', false)
            ->assertSee('2026-12-14');

        $this->actingAs($admin)
            ->get(route('absensi.koreksi.index', ['status' => Absensi::STATUS_HADIR]))
            ->assertOk()
            ->assertDontSee('0299999999');
    }

    public function test_filter_tingkat_kelas_nama_dan_mode_diterapkan(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $tingkatA = Tingkat::factory()->create(['nama_tingkat' => 'VII']);
        $tingkatB = Tingkat::factory()->create(['nama_tingkat' => 'VIII']);
        $kelasA = Kelas::factory()->create(['tingkat_id' => $tingkatA->id, 'nama_kelas' => 'VII A']);
        $kelasB = Kelas::factory()->create(['tingkat_id' => $tingkatB->id, 'nama_kelas' => 'VIII A']);

        $siswaA = Student::factory()->create(['nisn' => '0111111111', 'nama' => 'Siswa Alfa', 'kelas_id' => $kelasA->id]);
        $siswaB = Student::factory()->create(['nisn' => '0222222222', 'nama' => 'Siswa Beta', 'kelas_id' => $kelasB->id]);

        $this->absensiSiswa($siswaA);
        $this->absensiSiswa($siswaB);

        $this->actingAs($admin)
            ->get(route('absensi.koreksi.index'))
            ->assertOk()
            ->assertSee('name="tingkat_id"', false)
            ->assertSee('name="kelas_id"', false)
            ->assertSee('name="q"', false)
            ->assertSee('name="mode"', false);

        $this->actingAs($admin)
            ->get(route('absensi.koreksi.index', ['kelas_id' => $kelasB->id]))
            ->assertOk()
            ->assertSee('0222222222')
            ->assertDontSee('0111111111');

        $this->actingAs($admin)
            ->get(route('absensi.koreksi.index', ['tingkat_id' => $tingkatA->id]))
            ->assertOk()
            ->assertSee('0111111111')
            ->assertDontSee('0222222222');

        $this->actingAs($admin)
            ->get(route('absensi.koreksi.index', ['q' => 'Beta']))
            ->assertOk()
            ->assertSee('0222222222')
            ->assertDontSee('0111111111');
    }

    public function test_admin_bisa_mengoreksi_status_dan_waktu_dengan_audit(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $absensi = $this->absensiSiswa();

        $this->actingAs($admin)
            ->put(route('absensi.koreksi.update', $absensi), [
                'status' => Absensi::STATUS_HADIR,
                'waktu' => '2026-12-14 06:55',
                'keterangan' => 'Scan ulang piket',
                'alasan' => 'Siswa menunjukkan bukti scan',
            ])
            ->assertSessionHas('toast_success');

        $absensi->refresh();

        $this->assertSame(Absensi::STATUS_HADIR, $absensi->status);
        $this->assertSame('06:55', $absensi->waktu->format('H:i'));
        $this->assertSame(Absensi::SUMBER_KOREKSI, $absensi->sumber);
        $this->assertSame($admin->id, $absensi->updated_by);

        $logStatus = AbsensiKoreksiLog::where('field_diubah', 'status')->firstOrFail();

        $this->assertSame(Absensi::STATUS_TERLAMBAT, $logStatus->nilai_lama);
        $this->assertSame(Absensi::STATUS_HADIR, $logStatus->nilai_baru);
        $this->assertSame('Siswa menunjukkan bukti scan', $logStatus->alasan);
        $this->assertSame($admin->id, $logStatus->aktor_id);

        $this->assertSame(1, AbsensiKoreksiLog::where('field_diubah', 'waktu')->count());
        $this->assertSame(1, AbsensiKoreksiLog::where('field_diubah', 'keterangan')->count());
    }

    public function test_guru_juga_bisa_mengoreksi(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();
        $absensi = $this->absensiSiswa();

        $this->actingAs($guru)
            ->put(route('absensi.koreksi.update', $absensi), [
                'status' => Absensi::STATUS_IZIN,
                'waktu' => '2026-12-14 07:10',
                'alasan' => 'Izin disetujui',
            ])
            ->assertSessionHas('toast_success');

        $this->assertSame(Absensi::STATUS_IZIN, $absensi->refresh()->status);
        $this->assertSame($guru->id, AbsensiKoreksiLog::firstOrFail()->aktor_id);
    }

    public function test_guru_tidak_boleh_dikoreksi_jadi_terlambat(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guruTarget = User::factory()->withRole(User::ROLE_GURU)->create();

        $absensi = Absensi::create([
            'tanggal' => '2026-12-14',
            'user_id' => $guruTarget->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-14 07:30:00',
            'status' => Absensi::STATUS_HADIR,
        ]);

        $this->actingAs($admin)
            ->put(route('absensi.koreksi.update', $absensi), [
                'status' => Absensi::STATUS_TERLAMBAT,
                'waktu' => '2026-12-14 07:30',
                'alasan' => 'Coba koreksi',
            ])
            ->assertSessionHasErrors(['status']);
    }

    public function test_tanpa_perubahan_tidak_menambah_log(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $absensi = $this->absensiSiswa();

        $this->actingAs($admin)
            ->put(route('absensi.koreksi.update', $absensi), [
                'status' => Absensi::STATUS_TERLAMBAT,
                'waktu' => '2026-12-14 07:10',
                'keterangan' => '',
                'alasan' => 'Tidak ada perubahan',
            ])
            ->assertSessionHas('toast_error');

        $this->assertSame(0, AbsensiKoreksiLog::count());
    }
}
