<?php

namespace Tests\Feature\Siswa;

use App\Models\Absensi;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PortalAbsensiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_siswa_melihat_status_dan_jadwal_hari_ini(): void
    {
        $this->seed();
        Carbon::setTestNow(Carbon::parse('2026-12-14 07:10:00', 'Asia/Jakarta'));
        $user = User::where('email', 'siswa@tusmp.sch.id')->firstOrFail();
        $siswa = Student::where('user_id', $user->id)->firstOrFail();

        Absensi::create([
            'tanggal' => '2026-12-14',
            'student_id' => $siswa->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-14 07:05:00',
            'status' => Absensi::STATUS_TERLAMBAT,
        ]);

        $this->actingAs($user)
            ->get(route('siswa.absensi'))
            ->assertOk()
            ->assertSee('Absensi Saya')
            ->assertSee('Terlambat')
            ->assertSee('07:00');
    }

    public function test_siswa_tidak_melihat_data_siswa_lain(): void
    {
        $this->seed();
        Carbon::setTestNow(Carbon::parse('2026-12-14 07:10:00', 'Asia/Jakarta'));
        $user = User::where('email', 'siswa@tusmp.sch.id')->firstOrFail();
        $siswa = Student::where('user_id', $user->id)->firstOrFail();
        $lain = Student::factory()->withNama('Siswa Lain')->create(['nisn' => '0499999999']);

        Absensi::create([
            'tanggal' => '2026-12-10',
            'student_id' => $lain->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-10 07:00:00',
            'status' => Absensi::STATUS_ALPA,
        ]);

        $this->actingAs($user)
            ->get(route('siswa.absensi'))
            ->assertOk()
            ->assertDontSee('Siswa Lain')
            ->assertDontSee('0499999999');
    }

    public function test_riwayat_koreksi_hanya_milik_siswa_sendiri(): void
    {
        $this->seed();
        Carbon::setTestNow(Carbon::parse('2026-12-14 07:10:00', 'Asia/Jakarta'));
        $user = User::where('email', 'siswa@tusmp.sch.id')->firstOrFail();
        $siswa = Student::where('user_id', $user->id)->firstOrFail();
        $lain = Student::factory()->create(['nisn' => '0499999998']);

        $milikSendiri = Absensi::create([
            'tanggal' => '2026-12-13',
            'student_id' => $siswa->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-13 07:00:00',
            'status' => Absensi::STATUS_HADIR,
        ]);
        $milikLain = Absensi::create([
            'tanggal' => '2026-12-13',
            'student_id' => $lain->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-13 07:00:00',
            'status' => Absensi::STATUS_HADIR,
        ]);

        $milikSendiri->koreksiLogs()->create([
            'field_diubah' => 'status',
            'nilai_lama' => 'alpa',
            'nilai_baru' => 'hadir',
            'alasan' => 'Alasan milik sendiri',
            'aktor_id' => $user->id,
        ]);
        $milikLain->koreksiLogs()->create([
            'field_diubah' => 'status',
            'nilai_lama' => 'alpa',
            'nilai_baru' => 'hadir',
            'alasan' => 'Alasan orang lain',
            'aktor_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('siswa.absensi.riwayat'))
            ->assertOk()
            ->assertSee('Alasan milik sendiri')
            ->assertDontSee('Alasan orang lain');
    }

    public function test_portal_tidak_memiliki_form_input_absensi(): void
    {
        $this->seed();
        Carbon::setTestNow(Carbon::parse('2026-12-14 07:10:00', 'Asia/Jakarta'));
        $user = User::where('email', 'siswa@tusmp.sch.id')->firstOrFail();

        $this->actingAs($user)
            ->get(route('siswa.absensi'))
            ->assertOk()
            ->assertDontSee('name="kode_qr"', false)
            ->assertDontSee('Simpan Absensi');
    }
}
