<?php

namespace Tests\Feature\Admin;

use App\Mail\NotifikasiKehadiranSiswa;
use App\Models\Absensi;
use App\Models\NotifikasiKehadiranLog;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotifikasiKehadiranTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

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

    public function test_notifikasi_terkirim_untuk_siswa_dengan_ketidakhadiran_berulang(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-14 16:00:00', 'Asia/Jakarta'));

        $siswa = Student::factory()->create([
            'nisn' => '1099999991',
            'nama' => 'Siswa Berulang',
            'email' => 'ortu@example.test',
        ]);

        $this->beriAbsensi($siswa, '2026-12-10', Absensi::STATUS_ALPA);
        $this->beriAbsensi($siswa, '2026-12-11', Absensi::STATUS_TERLAMBAT);
        $this->beriAbsensi($siswa, '2026-12-12', Absensi::STATUS_ALPA);

        Artisan::call('absensi:notifikasi-orang-tua');

        Mail::assertSent(NotifikasiKehadiranSiswa::class, function ($mail) {
            return $mail->hasTo('ortu@example.test');
        });

        $this->assertDatabaseHas('notifikasi_kehadiran_logs', [
            'student_id' => $siswa->id,
            'email' => 'ortu@example.test',
        ]);
    }

    public function test_tidak_terkirim_jika_belum_mencapai_ambang(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-14 16:00:00', 'Asia/Jakarta'));

        $siswa = Student::factory()->create([
            'nisn' => '1099999992',
            'email' => 'ortu2@example.test',
        ]);

        $this->beriAbsensi($siswa, '2026-12-11', Absensi::STATUS_ALPA);
        $this->beriAbsensi($siswa, '2026-12-12', Absensi::STATUS_TERLAMBAT);

        Artisan::call('absensi:notifikasi-orang-tua');

        Mail::assertNothingSent();
        $this->assertSame(0, NotifikasiKehadiranLog::count());
    }

    public function test_tidak_terkirim_jika_siswa_tanpa_email(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-14 16:00:00', 'Asia/Jakarta'));

        $siswa = Student::factory()->create(['nisn' => '1099999993', 'email' => null]);

        $this->beriAbsensi($siswa, '2026-12-10', Absensi::STATUS_ALPA);
        $this->beriAbsensi($siswa, '2026-12-11', Absensi::STATUS_ALPA);
        $this->beriAbsensi($siswa, '2026-12-12', Absensi::STATUS_ALPA);

        Artisan::call('absensi:notifikasi-orang-tua');

        Mail::assertNothingSent();
    }

    public function test_command_terdaftar_di_schedule(): void
    {
        Artisan::call('schedule:list');

        $this->assertStringContainsString('absensi:notifikasi-orang-tua', Artisan::output());
    }
}
