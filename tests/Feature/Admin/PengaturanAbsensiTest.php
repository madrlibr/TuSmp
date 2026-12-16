<?php

namespace Tests\Feature\Admin;

use App\Models\JadwalHarian;
use App\Models\PengaturanAbsensi;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengaturanAbsensiTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_mengisi_master_absensi_secara_idempoten(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(1, TahunAjaran::count());
        $this->assertSame(7, JadwalHarian::count());
        $this->assertSame(1, PengaturanAbsensi::count());

        $tahun = TahunAjaran::where('nama', '2026/2027 - Ganjil')->firstOrFail();

        $this->assertTrue($tahun->is_active);
        $this->assertSame('ganjil', $tahun->semester);
    }

    public function test_jadwal_harian_hasil_seeder_sesuai_aturan_sekolah(): void
    {
        $this->seed();

        $tahun = TahunAjaran::firstOrFail();
        $senin = $tahun->jadwalHarian()->where('hari', 'senin')->firstOrFail();
        $sabtu = $tahun->jadwalHarian()->where('hari', 'sabtu')->firstOrFail();
        $minggu = $tahun->jadwalHarian()->where('hari', 'minggu')->firstOrFail();

        $this->assertSame('07:00', $senin->jam_masuk);
        $this->assertSame(15, $senin->toleransi_terlambat);
        $this->assertSame('07:45', $senin->jam_auto_alpa);
        $this->assertSame('15:00', $senin->jam_mulai_pulang);
        $this->assertSame(30, $senin->durasi_pulang);
        $this->assertFalse($senin->is_libur);
        $this->assertTrue($sabtu->is_libur);
        $this->assertTrue($minggu->is_libur);
    }

    public function test_current_mengembalikan_pengaturan_lokasi_dan_radius(): void
    {
        $this->seed();

        $pengaturan = PengaturanAbsensi::current();

        $this->assertNotNull($pengaturan);
        $this->assertIsFloat($pengaturan->sekolah_latitude);
        $this->assertIsFloat($pengaturan->sekolah_longitude);
        $this->assertSame(150, $pengaturan->radius_izin_scan);
    }
}
