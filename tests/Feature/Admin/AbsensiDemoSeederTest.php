<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\AbsensiImportLog;
use App\Models\AbsensiKoordinatManualLog;
use App\Models\AbsensiKoreksiLog;
use App\Models\JadwalKhusus;
use App\Models\NotifikasiKehadiranLog;
use Database\Seeders\AbsensiDemoSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AbsensiDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_demo_mengisi_data_lengkap_dan_idempoten(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(AbsensiDemoSeeder::class);

        $jumlah = Absensi::count();

        $this->assertGreaterThan(20, $jumlah);
        $this->assertTrue(Absensi::where('status', Absensi::STATUS_HADIR)->exists());
        $this->assertTrue(Absensi::where('status', Absensi::STATUS_TERLAMBAT)->exists());
        $this->assertTrue(Absensi::where('status', Absensi::STATUS_SAKIT)->exists());
        $this->assertTrue(Absensi::where('status', Absensi::STATUS_IZIN)->exists());
        $this->assertTrue(Absensi::where('status', Absensi::STATUS_ALPA)->exists());

        $this->assertTrue(AbsensiKoreksiLog::exists());
        $this->assertTrue(AbsensiKoordinatManualLog::exists());
        $this->assertTrue(JadwalKhusus::exists());
        $this->assertTrue(AbsensiImportLog::exists());
        $this->assertTrue(NotifikasiKehadiranLog::exists());

        $this->seed(AbsensiDemoSeeder::class);

        $this->assertSame($jumlah, Absensi::count());
        $this->assertSame(1, AbsensiKoreksiLog::count());
        $this->assertSame(1, JadwalKhusus::count());
    }
}
