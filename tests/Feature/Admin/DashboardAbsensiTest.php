<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardAbsensiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_dashboard_admin_menampilkan_jumlah_pengguna_dan_absensi_nyata(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        Carbon::setTestNow(Carbon::parse('2026-12-14 07:30:00', 'Asia/Jakarta'));

        $siswa = Student::factory()->create(['nisn' => '0799999999']);

        Absensi::create([
            'tanggal' => '2026-12-14',
            'student_id' => $siswa->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-14 07:00:00',
            'status' => Absensi::STATUS_HADIR,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Admin')
            ->assertSee('Absensi Hari Ini')
            ->assertSee((string) User::count())
            ->assertSee('1', false);
    }

    public function test_dashboard_guru_tidak_memakai_angka_hardcode(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();
        Carbon::setTestNow(Carbon::parse('2026-12-14 07:30:00', 'Asia/Jakarta'));

        $siswa = Student::factory()->create(['nisn' => '0799999998']);

        Absensi::create([
            'tanggal' => '2026-12-14',
            'student_id' => $siswa->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-14 07:00:00',
            'status' => Absensi::STATUS_TERLAMBAT,
        ]);

        $this->actingAs($guru)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Guru')
            ->assertSee('Terlambat Hari Ini')
            ->assertDontSee('98%');
    }

    public function test_dashboard_siswa_memakai_rekap_kehadiran_sendiri(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 07:30:00', 'Asia/Jakarta'));
        $user = User::factory()->withRole(User::ROLE_SISWA)->create(['name' => 'Siswa Uji']);
        $siswa = Student::factory()->create(['user_id' => $user->id, 'nisn' => '0799999997']);

        Absensi::create([
            'tanggal' => '2026-12-14',
            'student_id' => $siswa->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-14 07:00:00',
            'status' => Absensi::STATUS_HADIR,
        ]);

        $this->actingAs($user)
            ->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Siswa')
            ->assertSee('Kehadiran')
            ->assertDontSee('96%');
    }
}
