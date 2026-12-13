<?php

namespace Tests\Feature\Admin;

use App\Models\JadwalHarian;
use App\Models\TahunAjaran;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MasterJadwalTest extends TestCase
{
    use RefreshDatabase;

    public function test_tahun_ajaran_tersimpan_dengan_field_sesuai_kamus_field(): void
    {
        $tahun = TahunAjaran::create([
            'nama' => '2026/2027 - Ganjil',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-19',
            'is_active' => true,
        ]);

        $this->assertSame('2026/2027 - Ganjil', $tahun->nama);
        $this->assertSame('ganjil', $tahun->semester);
        $this->assertInstanceOf(Carbon::class, $tahun->tanggal_mulai);
        $this->assertSame('13 Juli 2026', $tahun->tanggal_mulai->translatedFormat('d F Y'));
        $this->assertTrue($tahun->is_active);
    }

    public function test_nama_tahun_ajaran_tidak_boleh_duplikat(): void
    {
        TahunAjaran::create([
            'nama' => '2026/2027 - Ganjil',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-19',
            'is_active' => true,
        ]);

        $this->expectException(QueryException::class);

        TahunAjaran::create([
            'nama' => '2026/2027 - Ganjil',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-19',
            'is_active' => false,
        ]);
    }

    public function test_jadwal_harian_tersimpan_dengan_cast_dan_relasi_yang_benar(): void
    {
        $tahun = TahunAjaran::create([
            'nama' => '2026/2027 - Ganjil',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-19',
            'is_active' => true,
        ]);

        $jadwal = JadwalHarian::create([
            'tahun_ajaran_id' => $tahun->id,
            'hari' => 'senin',
            'jam_masuk' => '07:00',
            'toleransi_terlambat' => 15,
            'jam_auto_alpa' => '07:45',
            'jam_mulai_pulang' => '15:00',
            'durasi_pulang' => 30,
            'is_libur' => false,
        ]);

        $this->assertSame('07:00', $jadwal->jam_masuk);
        $this->assertSame(15, $jadwal->toleransi_terlambat);
        $this->assertSame(30, $jadwal->durasi_pulang);
        $this->assertFalse($jadwal->is_libur);
        $this->assertTrue($jadwal->tahunAjaran->is($tahun));
        $this->assertTrue($tahun->jadwalHarian->contains($jadwal));
    }

    public function test_jadwal_harian_unik_per_hari_per_tahun_ajaran(): void
    {
        $tahun = TahunAjaran::create([
            'nama' => '2026/2027 - Ganjil',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-19',
            'is_active' => true,
        ]);

        JadwalHarian::create([
            'tahun_ajaran_id' => $tahun->id,
            'hari' => 'senin',
            'jam_masuk' => '07:00',
            'toleransi_terlambat' => 15,
            'jam_auto_alpa' => '07:45',
            'jam_mulai_pulang' => '15:00',
            'durasi_pulang' => 30,
            'is_libur' => false,
        ]);

        $this->expectException(QueryException::class);

        JadwalHarian::create([
            'tahun_ajaran_id' => $tahun->id,
            'hari' => 'senin',
            'jam_masuk' => '08:00',
            'toleransi_terlambat' => 10,
            'jam_auto_alpa' => '08:30',
            'jam_mulai_pulang' => '15:00',
            'durasi_pulang' => 30,
            'is_libur' => true,
        ]);
    }
}
