<?php

namespace Tests\Unit\Absensi;

use App\Services\Absensi\AbsensiToleransiService;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AbsensiToleransiTest extends TestCase
{
    private AbsensiToleransiService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(AbsensiToleransiService::class);
    }

    public function test_scan_pas_jam_masuk_dinyatakan_hadir(): void
    {
        $this->assertSame(
            'hadir',
            $this->service->evaluasi('07:00', 15, Carbon::parse('2026-12-14 07:00:00'))
        );
    }

    public function test_scan_sebelum_jam_masuk_dinyatakan_hadir(): void
    {
        $this->assertSame(
            'hadir',
            $this->service->evaluasi('07:00', 15, Carbon::parse('2026-12-14 06:59:59'))
        );
    }

    public function test_scan_di_dalam_toleransi_dinyatakan_terlambat(): void
    {
        $this->assertSame(
            'terlambat',
            $this->service->evaluasi('07:00', 15, Carbon::parse('2026-12-14 07:10:00'))
        );
    }

    public function test_scan_di_batas_toleransi_masih_terlambat(): void
    {
        $this->assertSame(
            'terlambat',
            $this->service->evaluasi('07:00', 15, Carbon::parse('2026-12-14 07:15:00'))
        );
    }

    public function test_scan_satu_detik_setelah_batas_ditolak(): void
    {
        $this->assertSame(
            'ditolak',
            $this->service->evaluasi('07:00', 15, Carbon::parse('2026-12-14 07:15:01'))
        );
    }

    public function test_scan_jauh_setelah_batas_ditolak(): void
    {
        $this->assertSame(
            'ditolak',
            $this->service->evaluasi('07:00', 15, Carbon::parse('2026-12-14 08:30:00'))
        );
    }

    public function test_evaluasi_tidak_terpengaruh_tanggal_waktu(): void
    {
        $waktu = Carbon::parse('2026-12-14 07:10:00', 'Asia/Jakarta');

        $this->assertSame(
            'terlambat',
            $this->service->evaluasi('07:00', 15, $waktu)
        );
    }

    public function test_batas_terlambat_mengikuti_toleransi(): void
    {
        $this->assertSame('07:15', $this->service->batasTerlambat('07:00', 15)->format('H:i'));
        $this->assertSame('08:00', $this->service->batasTerlambat('07:30', 30)->format('H:i'));
    }

    public function test_pesan_penolakan_sesuai_aturan(): void
    {
        $this->assertSame(
            'Waktu toleransi habis. Siswa wajib lapor ke piket.',
            $this->service->pesanDitolak()
        );
    }
}
