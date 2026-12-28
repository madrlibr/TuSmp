<?php

namespace Tests\Feature\Admin;

use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\JadwalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JadwalDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_jadwal_demo_mengisi_data_dan_idempoten(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(JadwalDemoSeeder::class);

        $this->assertSame(9, JamPelajaran::count());
        $this->assertTrue(JamPelajaran::where('tipe', JamPelajaran::TIPE_ISTIRAHAT)->exists());
        $this->assertSame(0, JamPelajaran::where('tipe', JamPelajaran::TIPE_ISTIRAHAT)->where('kbm_menit', '>', 0)->count());
        $this->assertSame(40, JamPelajaran::where('nama_kegiatan', 'Jam Pelajaran 1')->value('kbm_menit'));

        $this->assertSame(10, MataPelajaran::count());
        $this->assertTrue(MataPelajaran::where('kode_pelajaran', 'MTK')->where('status', MataPelajaran::STATUS_AKTIF)->exists());
        $this->assertSame(6 * 5 * 7, JadwalPelajaran::count());
        $this->assertTrue(JadwalPelajaran::where('hari', 'senin')->exists());
        $this->assertTrue(JadwalPelajaran::where('hari', 'jumat')->exists());

        $this->seed(JadwalDemoSeeder::class);

        $this->assertSame(9, JamPelajaran::count());
        $this->assertSame(10, MataPelajaran::count());
        $this->assertSame(6 * 5 * 7, JadwalPelajaran::count());
    }

    public function test_seeder_jadwal_demo_dapat_dijalankan_tanpa_database_seeder(): void
    {
        $this->seed(JadwalDemoSeeder::class);

        $this->assertSame(6, Kelas::count());
        $this->assertSame(9, JamPelajaran::count());
        $this->assertSame(6 * 5 * 7, JadwalPelajaran::count());
    }
}
