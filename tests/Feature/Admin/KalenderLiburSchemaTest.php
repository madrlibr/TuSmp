<?php

namespace Tests\Feature\Admin;

use App\Models\JadwalKhusus;
use App\Models\KalenderLibur;
use App\Models\Kelas;
use App\Models\Tingkat;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class KalenderLiburSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_kalender_libur_satuan_seluruh_sekolah_tersimpan(): void
    {
        $libur = KalenderLibur::create([
            'tahun_ajaran_id' => null,
            'jenis' => 'satuan',
            'cakupan' => 'seluruh',
            'tipe' => 'libur_penuh',
            'tanggal_mulai' => '2026-12-24',
            'tanggal_selesai' => '2026-12-24',
            'keterangan' => 'Libur Natal',
            'created_by' => null,
        ]);

        $this->assertSame('satuan', $libur->jenis);
        $this->assertSame('seluruh', $libur->cakupan);
        $this->assertSame('libur_penuh', $libur->tipe);
        $this->assertNull($libur->target_tingkat_id);
        $this->assertNull($libur->target_kelas_id);
    }

    public function test_cakupan_tingkat_wajib_memiliki_target_tingkat(): void
    {
        $tingkat = Tingkat::factory()->create();

        $libur = KalenderLibur::create([
            'jenis' => 'rentang',
            'cakupan' => 'tingkat',
            'tipe' => 'acara',
            'tanggal_mulai' => '2026-12-12',
            'tanggal_selesai' => '2026-12-14',
            'target_tingkat_id' => $tingkat->id,
            'keterangan' => 'Ujian tingkat VII',
        ]);

        $this->assertTrue($libur->targetTingkat->is($tingkat));

        $this->expectException(InvalidArgumentException::class);

        KalenderLibur::create([
            'jenis' => 'satuan',
            'cakupan' => 'tingkat',
            'tipe' => 'acara',
            'tanggal_mulai' => '2026-12-15',
            'tanggal_selesai' => '2026-12-15',
        ]);
    }

    public function test_cakupan_kelas_wajib_memiliki_target_kelas(): void
    {
        $kelas = Kelas::factory()->create();

        $libur = KalenderLibur::create([
            'jenis' => 'satuan',
            'cakupan' => 'kelas',
            'tipe' => 'acara',
            'tanggal_mulai' => '2026-12-16',
            'tanggal_selesai' => '2026-12-16',
            'target_kelas_id' => $kelas->id,
        ]);

        $this->assertTrue($libur->targetKelas->is($kelas));
    }

    public function test_jenis_satuan_wajib_memiliki_tanggal_sama(): void
    {
        $this->expectException(InvalidArgumentException::class);

        KalenderLibur::create([
            'jenis' => 'satuan',
            'cakupan' => 'seluruh',
            'tipe' => 'acara',
            'tanggal_mulai' => '2026-12-12',
            'tanggal_selesai' => '2026-12-14',
        ]);
    }

    public function test_jadwal_khusus_override_nullable_dan_unik_per_kalender(): void
    {
        $acara = KalenderLibur::create([
            'jenis' => 'rentang',
            'cakupan' => 'seluruh',
            'tipe' => 'acara',
            'tanggal_mulai' => '2026-12-12',
            'tanggal_selesai' => '2026-12-14',
        ]);

        $override = JadwalKhusus::create([
            'kalender_libur_id' => $acara->id,
            'jam_masuk' => null,
            'toleransi_terlambat' => null,
            'jam_auto_alpa' => null,
            'jam_mulai_pulang' => '10:00',
            'durasi_pulang' => 15,
            'is_libur' => null,
            'keterangan' => 'Ujian, pulang lebih awal',
        ]);

        $this->assertTrue($override->kalenderLibur->is($acara));
        $this->assertTrue($acara->jadwalKhusus->is($override));
        $this->assertNull($override->jam_masuk);
        $this->assertSame('10:00', $override->jam_mulai_pulang);
        $this->assertNull($override->is_libur);

        $this->expectException(QueryException::class);

        JadwalKhusus::create([
            'kalender_libur_id' => $acara->id,
            'jam_mulai_pulang' => '09:00',
        ]);
    }
}
