<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\AbsensiGuruSlot;
use App\Models\AbsensiKoordinatManualLog;
use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ScanGuruQrKelasTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function buatData(): array
    {
        $this->seed();
        Carbon::setTestNow('2026-12-28 09:30:00'); // Senin

        $guruUser = User::factory()->withRole(User::ROLE_GURU)->create();
        $guru = Guru::create(['user_id' => $guruUser->id, 'nama_lengkap' => 'Budi Santoso', 'status_aktif' => true]);

        $kelasA = Kelas::where('nama_kelas', 'VII A')->firstOrFail();
        $kelasB = Kelas::where('nama_kelas', 'VII B')->firstOrFail();

        $jam1 = JamPelajaran::create([
            'urutan' => 1, 'nama_kegiatan' => 'Jam 1', 'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '09:00', 'jam_selesai' => '10:00', 'kbm_menit' => 60,
            'hari' => ['senin'], 'status' => JamPelajaran::STATUS_AKTIF,
        ]);
        $jam2 = JamPelajaran::create([
            'urutan' => 2, 'nama_kegiatan' => 'Jam 2', 'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '10:00', 'jam_selesai' => '11:00', 'kbm_menit' => 60,
            'hari' => ['senin'], 'status' => JamPelajaran::STATUS_AKTIF,
        ]);

        $mapel = MataPelajaran::create([
            'kode_pelajaran' => 'MTK', 'nama_mata_pelajaran' => 'Matematika',
            'guru_id' => $guru->id, 'status' => MataPelajaran::STATUS_AKTIF,
        ]);

        $slotA = JadwalPelajaran::create([
            'hari' => 'senin', 'kelas_id' => $kelasA->id,
            'jam_pelajaran_id' => $jam1->id, 'mata_pelajaran_id' => $mapel->id,
        ]);
        $slotB = JadwalPelajaran::create([
            'hari' => 'senin', 'kelas_id' => $kelasB->id,
            'jam_pelajaran_id' => $jam2->id, 'mata_pelajaran_id' => $mapel->id,
        ]);

        return compact('guruUser', 'guru', 'kelasA', 'kelasB', 'jam1', 'jam2', 'slotA', 'slotB');
    }

    private function payloadScan(Kelas $kelas, array $overrides = []): array
    {
        return array_merge([
            'jenis' => 'guru',
            'kode_qr' => $kelas->qrKelasPayload(),
            'latitude' => -6.8312345,
            'longitude' => 107.4212345,
        ], $overrides);
    }

    public function test_guru_scan_qr_kelas_dua_kali_per_slot_tanpa_menyentuh_tabel_absensi(): void
    {
        $d = $this->buatData();

        $this->actingAs($d['guruUser'])
            ->post(route('absensi.scan.store'), $this->payloadScan($d['kelasA']))
            ->assertRedirect()
            ->assertSessionHas('toast_success');

        $slot = AbsensiGuruSlot::query()->firstOrFail();
        $this->assertSame(AbsensiGuruSlot::STATUS_HADIR, $slot->status);
        $this->assertSame(AbsensiGuruSlot::SUMBER_SCAN, $slot->sumber);
        $this->assertSame($d['kelasA']->id, $slot->kelas_id);
        $this->assertSame($d['slotA']->jam_pelajaran_id, $slot->jam_pelajaran_id);
        $this->assertNotNull($slot->waktu_masuk);
        $this->assertNull($slot->waktu_selesai);
        $this->assertSame(0, Absensi::query()->where('user_id', $d['guruUser']->id)->count());

        Carbon::setTestNow('2026-12-28 10:05:00');
        $this->actingAs($d['guruUser'])
            ->post(route('absensi.scan.store'), $this->payloadScan($d['kelasA']))
            ->assertRedirect()
            ->assertSessionHas('toast_success');

        $slot->refresh();
        $this->assertTrue($slot->isLengkap());
        $this->assertNotNull($slot->waktu_selesai);

        // Selesaikan slot kedua, lalu scan tambahan ditolak karena semua slot selesai.
        $this->actingAs($d['guruUser'])
            ->post(route('absensi.scan.store'), $this->payloadScan($d['kelasB']))
            ->assertSessionHas('toast_success');
        Carbon::setTestNow('2026-12-28 11:05:00');
        $this->actingAs($d['guruUser'])
            ->post(route('absensi.scan.store'), $this->payloadScan($d['kelasB']))
            ->assertSessionHas('toast_success');

        $this->actingAs($d['guruUser'])
            ->post(route('absensi.scan.store'), $this->payloadScan($d['kelasA']))
            ->assertSessionHas('toast_error', 'Jadwal mengajar hari ini sudah selesai.');
    }

    public function test_siklus_dua_scan_diulang_untuk_slot_jadwal_berikutnya(): void
    {
        $d = $this->buatData();
        $this->actingAs($d['guruUser'])->post(route('absensi.scan.store'), $this->payloadScan($d['kelasA']));

        Carbon::setTestNow('2026-12-28 09:58:00');
        $this->actingAs($d['guruUser'])
            ->post(route('absensi.scan.store'), $this->payloadScan($d['kelasA']))
            ->assertSessionHas('toast_success');

        Carbon::setTestNow('2026-12-28 10:20:00');
        $this->actingAs($d['guruUser'])
            ->post(route('absensi.scan.store'), $this->payloadScan($d['kelasB']))
            ->assertSessionHas('toast_success');

        Carbon::setTestNow('2026-12-28 11:05:00');
        $this->actingAs($d['guruUser'])
            ->post(route('absensi.scan.store'), $this->payloadScan($d['kelasB']))
            ->assertSessionHas('toast_success');

        $slotA = AbsensiGuruSlot::query()->where('jam_pelajaran_id', $d['jam1']->id)->firstOrFail();
        $slotB = AbsensiGuruSlot::query()->where('jam_pelajaran_id', $d['jam2']->id)->firstOrFail();
        $this->assertTrue($slotA->isLengkap());
        $this->assertTrue($slotB->isLengkap());
        $this->assertSame($d['kelasB']->id, $slotB->kelas_id);
        $this->assertSame(2, AbsensiGuruSlot::query()->count());
    }

    public function test_scan_ditolak_bila_qr_bukan_kelas_atau_token_tidak_ditemukan(): void
    {
        $d = $this->buatData();

        $this->actingAs($d['guruUser'])
            ->post(route('absensi.scan.store'), $this->payloadScan($d['kelasA'], ['kode_qr' => 'G:'.$d['guruUser']->id]))
            ->assertSessionHas('toast_error', 'Format QR kelas tidak dikenali. Lapor ke piket.');

        $this->actingAs($d['guruUser'])
            ->post(route('absensi.scan.store'), $this->payloadScan($d['kelasA'], ['kode_qr' => 'K:AAAAAAAAAAAAAAAA']))
            ->assertSessionHas('toast_error', 'Kode QR kelas tidak ditemukan. Lapor ke piket.');

        $this->assertSame(0, AbsensiGuruSlot::query()->count());
    }

    public function test_scan_ditolak_bila_salah_kelas(): void
    {
        $d = $this->buatData();

        $this->actingAs($d['guruUser'])
            ->post(route('absensi.scan.store'), $this->payloadScan($d['kelasB']))
            ->assertSessionHas('toast_error', 'Scan ditolak. Jadwal Anda saat ini di kelas VII A.');

        $this->assertSame(0, AbsensiGuruSlot::query()->count());
    }

    public function test_scan_ditolak_di_luar_radius_dan_audit_koordinat_manual_tetap_tercatat(): void
    {
        $d = $this->buatData();

        $this->actingAs($d['guruUser'])
            ->post(route('absensi.scan.store'), $this->payloadScan($d['kelasA'], [
                'latitude' => -7.2,
                'longitude' => 107.9,
                'koordinat_manual' => '1',
                'alasan' => 'GPS gangguan',
            ]))
            ->assertSessionHas('toast_error', 'Scan ditolak. Lokasi Anda di luar radius sekolah.');

        $this->assertSame(0, AbsensiGuruSlot::query()->count());
        $this->assertDatabaseHas('absensi_koordinat_manual_logs', [
            'user_id' => $d['guruUser']->id,
            'hasil' => 'ditolak',
            'alasan' => 'GPS gangguan',
        ]);
        $this->assertSame(1, AbsensiKoordinatManualLog::query()->count());
    }

    public function test_scan_ditolak_pada_hari_libur(): void
    {
        $d = $this->buatData();
        Carbon::setTestNow('2026-12-27 09:30:00'); // Minggu

        $this->actingAs($d['guruUser'])
            ->post(route('absensi.scan.store'), $this->payloadScan($d['kelasA']))
            ->assertSessionHas('toast_error', 'Jadwal hari ini ditandai libur. Tidak ada absensi.');

        $this->assertSame(0, AbsensiGuruSlot::query()->count());
    }
}
