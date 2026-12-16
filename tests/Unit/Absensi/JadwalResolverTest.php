<?php

namespace Tests\Unit\Absensi;

use App\Exceptions\JadwalBentrokException;
use App\Models\JadwalHarian;
use App\Models\JadwalKhusus;
use App\Models\KalenderLibur;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Services\Absensi\JadwalResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Tests\TestCase;

class JadwalResolverTest extends TestCase
{
    use RefreshDatabase;

    private function tahunDenganJadwalSenin(): TahunAjaran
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

        return $tahun;
    }

    public function test_memakai_jadwal_harian_bila_tidak_ada_entri_kalender(): void
    {
        $this->tahunDenganJadwalSenin();

        $jadwal = app(JadwalResolver::class)->resolve(Carbon::parse('2026-12-14'));

        $this->assertSame('07:00', $jadwal->jam_masuk);
        $this->assertSame(15, $jadwal->toleransi_terlambat);
        $this->assertSame('jadwal_harian', $jadwal->sumber);
        $this->assertFalse($jadwal->is_libur);
    }

    public function test_tanpa_tahun_ajaran_aktif_dinyatakan_tidak_ada_jadwal(): void
    {
        $jadwal = app(JadwalResolver::class)->resolve(Carbon::parse('2026-12-14'));

        $this->assertTrue($jadwal->is_libur);
        $this->assertSame('tidak_ada_jadwal', $jadwal->sumber);
    }

    public function test_libur_penuh_mengalahkan_jadwal_khusus(): void
    {
        $tahun = $this->tahunDenganJadwalSenin();

        $acara = KalenderLibur::create([
            'tahun_ajaran_id' => $tahun->id,
            'jenis' => 'satuan',
            'cakupan' => 'seluruh',
            'tipe' => 'acara',
            'tanggal_mulai' => '2026-12-14',
            'tanggal_selesai' => '2026-12-14',
        ]);
        JadwalKhusus::create([
            'kalender_libur_id' => $acara->id,
            'jam_mulai_pulang' => '10:00',
        ]);

        KalenderLibur::create([
            'tahun_ajaran_id' => $tahun->id,
            'jenis' => 'satuan',
            'cakupan' => 'seluruh',
            'tipe' => 'libur_penuh',
            'tanggal_mulai' => '2026-12-14',
            'tanggal_selesai' => '2026-12-14',
        ]);

        $jadwal = app(JadwalResolver::class)->resolve(Carbon::parse('2026-12-14'));

        $this->assertTrue($jadwal->is_libur);
        $this->assertSame('libur_penuh', $jadwal->sumber);
    }

    public function test_jadwal_khusus_menimpa_field_yang_diisi_saja(): void
    {
        $tahun = $this->tahunDenganJadwalSenin();

        $acara = KalenderLibur::create([
            'tahun_ajaran_id' => $tahun->id,
            'jenis' => 'rentang',
            'cakupan' => 'seluruh',
            'tipe' => 'acara',
            'tanggal_mulai' => '2026-12-14',
            'tanggal_selesai' => '2026-12-16',
        ]);
        JadwalKhusus::create([
            'kalender_libur_id' => $acara->id,
            'jam_mulai_pulang' => '10:00',
            'durasi_pulang' => 15,
            'keterangan' => 'Ujian tengah semester',
        ]);

        $jadwal = app(JadwalResolver::class)->resolve(Carbon::parse('2026-12-14'));

        $this->assertSame('07:00', $jadwal->jam_masuk);
        $this->assertSame(15, $jadwal->toleransi_terlambat);
        $this->assertSame('10:00', $jadwal->jam_mulai_pulang);
        $this->assertSame(15, $jadwal->durasi_pulang);
        $this->assertSame('jadwal_khusus', $jadwal->sumber);
        $this->assertFalse($jadwal->is_libur);
    }

    public function test_jadwal_khusus_kelas_hanya_berlaku_untuk_kelas_tersebut(): void
    {
        $tahun = $this->tahunDenganJadwalSenin();
        $kelasA = Kelas::factory()->create(['nama_kelas' => 'VII A']);
        $kelasB = Kelas::factory()->create(['nama_kelas' => 'VII B']);

        $acara = KalenderLibur::create([
            'tahun_ajaran_id' => $tahun->id,
            'jenis' => 'satuan',
            'cakupan' => 'kelas',
            'tipe' => 'acara',
            'tanggal_mulai' => '2026-12-14',
            'tanggal_selesai' => '2026-12-14',
            'target_kelas_id' => $kelasA->id,
        ]);
        JadwalKhusus::create([
            'kalender_libur_id' => $acara->id,
            'jam_mulai_pulang' => '10:00',
        ]);

        $resolver = app(JadwalResolver::class);

        $terkena = $resolver->resolve(Carbon::parse('2026-12-14'), $kelasA->id);
        $tidakTerkena = $resolver->resolve(Carbon::parse('2026-12-14'), $kelasB->id);

        $this->assertSame('10:00', $terkena->jam_mulai_pulang);
        $this->assertSame('jadwal_khusus', $terkena->sumber);
        $this->assertSame('15:00', $tidakTerkena->jam_mulai_pulang);
        $this->assertSame('jadwal_harian', $tidakTerkena->sumber);
    }

    public function test_konflik_dua_jadwal_khusus_setingkat_ditolak(): void
    {
        $tahun = $this->tahunDenganJadwalSenin();

        foreach (['09:00', '10:00'] as $jam) {
            $acara = KalenderLibur::create([
                'tahun_ajaran_id' => $tahun->id,
                'jenis' => 'satuan',
                'cakupan' => 'seluruh',
                'tipe' => 'acara',
                'tanggal_mulai' => '2026-12-14',
                'tanggal_selesai' => '2026-12-14',
                'keterangan' => 'Acara '.$jam,
            ]);
            JadwalKhusus::create([
                'kalender_libur_id' => $acara->id,
                'jam_mulai_pulang' => $jam,
            ]);
        }

        $this->expectException(JadwalBentrokException::class);

        app(JadwalResolver::class)->resolve(Carbon::parse('2026-12-14'));
    }

    public function test_override_paling_spesifik_menang_dan_tidak_dianggap_konflik(): void
    {
        $tahun = $this->tahunDenganJadwalSenin();
        $kelas = Kelas::factory()->create(['nama_kelas' => 'VII A']);

        foreach ([['seluruh', '09:00', null], ['kelas', '10:00', $kelas->id]] as [$cakupan, $jam, $target]) {
            $acara = KalenderLibur::create([
                'tahun_ajaran_id' => $tahun->id,
                'jenis' => 'satuan',
                'cakupan' => $cakupan,
                'tipe' => 'acara',
                'tanggal_mulai' => '2026-12-14',
                'tanggal_selesai' => '2026-12-14',
                'target_kelas_id' => $target,
            ]);
            JadwalKhusus::create([
                'kalender_libur_id' => $acara->id,
                'jam_mulai_pulang' => $jam,
            ]);
        }

        $jadwal = app(JadwalResolver::class)->resolve(Carbon::parse('2026-12-14'), $kelas->id);

        $this->assertSame('10:00', $jadwal->jam_mulai_pulang);
    }

    public function test_acara_tanpa_jadwal_khusus_memakai_jadwal_harian(): void
    {
        $tahun = $this->tahunDenganJadwalSenin();

        KalenderLibur::create([
            'tahun_ajaran_id' => $tahun->id,
            'jenis' => 'satuan',
            'cakupan' => 'seluruh',
            'tipe' => 'acara',
            'tanggal_mulai' => '2026-12-14',
            'tanggal_selesai' => '2026-12-14',
            'keterangan' => 'Upacara',
        ]);

        $jadwal = app(JadwalResolver::class)->resolve(Carbon::parse('2026-12-14'));

        $this->assertSame('07:00', $jadwal->jam_masuk);
        $this->assertSame('jadwal_harian', $jadwal->sumber);
    }

    public function test_hasil_resolusi_divalidasi_ulang_untuk_jam_auto_alpa(): void
    {
        $tahun = $this->tahunDenganJadwalSenin();

        $acara = KalenderLibur::create([
            'tahun_ajaran_id' => $tahun->id,
            'jenis' => 'satuan',
            'cakupan' => 'seluruh',
            'tipe' => 'acara',
            'tanggal_mulai' => '2026-12-14',
            'tanggal_selesai' => '2026-12-14',
        ]);
        JadwalKhusus::create([
            'kalender_libur_id' => $acara->id,
            'jam_masuk' => '07:30',
            'toleransi_terlambat' => 30,
            'jam_auto_alpa' => '07:45',
        ]);

        $this->expectException(InvalidArgumentException::class);

        app(JadwalResolver::class)->resolve(Carbon::parse('2026-12-14'));
    }
}
