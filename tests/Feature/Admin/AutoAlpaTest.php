<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AutoAlpaTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function waktu(string $waktu): void
    {
        Carbon::setTestNow(Carbon::parse($waktu, 'Asia/Jakarta'));
    }

    private function siswa(string $nisn): Student
    {
        $kelas = Kelas::where('nama_kelas', 'VII A')->firstOrFail();

        return Student::factory()->create([
            'nisn' => $nisn,
            'kelas_id' => $kelas->id,
        ]);
    }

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

    public function test_belum_mencapai_jam_auto_alpa_tidak_menandai_alpa(): void
    {
        $this->seed();
        $this->waktu('2026-12-14 07:44:00');
        $siswa = $this->siswa('0399999991');

        Artisan::call('absensi:auto-alpa');

        $this->assertSame(0, Absensi::where('student_id', $siswa->id)->count());
    }

    public function test_pas_batas_auto_alpa_menandai_yang_tanpa_keterangan(): void
    {
        $this->seed();
        $this->waktu('2026-12-14 07:45:00');

        $tanpaKeterangan = $this->siswa('0399999991');
        $hadir = $this->siswa('0399999992');
        $izin = $this->siswa('0399999993');
        $sakit = $this->siswa('0399999994');
        $terlambat = $this->siswa('0399999995');
        $sudahAlpa = $this->siswa('0399999996');

        $this->beriAbsensi($hadir, Absensi::STATUS_HADIR);
        $this->beriAbsensi($izin, Absensi::STATUS_IZIN);
        $this->beriAbsensi($sakit, Absensi::STATUS_SAKIT);
        $this->beriAbsensi($terlambat, Absensi::STATUS_TERLAMBAT);
        $this->beriAbsensi($sudahAlpa, Absensi::STATUS_ALPA);

        Artisan::call('absensi:auto-alpa');

        $alpa = Absensi::where('status', Absensi::STATUS_ALPA)->get();

        // Termasuk satu siswa contoh dari seeder yang juga belum punya absensi.
        $this->assertSame(3, $alpa->count());
        $this->assertTrue($alpa->contains('student_id', $tanpaKeterangan->id));
        $this->assertTrue($alpa->contains('student_id', $sudahAlpa->id));

        $baru = $alpa->firstWhere('student_id', $tanpaKeterangan->id);

        $this->assertSame(Absensi::SUMBER_SCHEDULER, $baru->sumber);

        Artisan::call('absensi:auto-alpa');

        $this->assertSame(7, Absensi::count());
    }

    public function test_hari_libur_tidak_menandai_alpa(): void
    {
        $this->seed();
        $this->waktu('2026-12-13 08:00:00');
        $siswa = $this->siswa('0399999997');

        Artisan::call('absensi:auto-alpa');

        $this->assertSame(0, Absensi::where('student_id', $siswa->id)->count());
    }

    public function test_command_terdaftar_di_schedule(): void
    {
        Artisan::call('schedule:list');

        $this->assertStringContainsString('absensi:auto-alpa', Artisan::output());
    }
}
