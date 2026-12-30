<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\AbsensiGuruSlot;
use App\Models\AbsensiGuruSlotLog;
use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ManualAbsensiGuruSlotTest extends TestCase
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
        Carbon::setTestNow('2026-12-28 08:30:00'); // Senin

        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guruUser = User::factory()->withRole(User::ROLE_GURU)->create(['name' => 'Budi Santoso']);
        $guruLainUser = User::factory()->withRole(User::ROLE_GURU)->create(['name' => 'Siti Aminah']);
        $guru = Guru::create(['user_id' => $guruUser->id, 'nama_lengkap' => 'Budi Santoso', 'status_aktif' => true]);
        $guruLain = Guru::create(['user_id' => $guruLainUser->id, 'nama_lengkap' => 'Siti Aminah', 'status_aktif' => true]);

        $kelasA = Kelas::where('nama_kelas', 'VII A')->firstOrFail();
        $kelasB = Kelas::where('nama_kelas', 'VII B')->firstOrFail();

        $jam1 = JamPelajaran::create([
            'urutan' => 1, 'nama_kegiatan' => 'Jam 1', 'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '08:00', 'jam_selesai' => '09:00', 'kbm_menit' => 60,
            'hari' => ['senin'], 'status' => JamPelajaran::STATUS_AKTIF,
        ]);
        $jam2 = JamPelajaran::create([
            'urutan' => 2, 'nama_kegiatan' => 'Jam 2', 'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '09:00', 'jam_selesai' => '10:00', 'kbm_menit' => 60,
            'hari' => ['senin'], 'status' => JamPelajaran::STATUS_AKTIF,
        ]);
        $jam3 = JamPelajaran::create([
            'urutan' => 3, 'nama_kegiatan' => 'Jam 3', 'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '10:00', 'jam_selesai' => '11:00', 'kbm_menit' => 60,
            'hari' => ['senin'], 'status' => JamPelajaran::STATUS_AKTIF,
        ]);

        $mapel = MataPelajaran::create([
            'kode_pelajaran' => 'MTK', 'nama_mata_pelajaran' => 'Matematika',
            'guru_id' => $guru->id, 'status' => MataPelajaran::STATUS_AKTIF,
        ]);
        $mapelLain = MataPelajaran::create([
            'kode_pelajaran' => 'IPA', 'nama_mata_pelajaran' => 'IPA',
            'guru_id' => $guruLain->id, 'status' => MataPelajaran::STATUS_AKTIF,
        ]);

        JadwalPelajaran::create([
            'hari' => 'senin', 'kelas_id' => $kelasA->id,
            'jam_pelajaran_id' => $jam1->id, 'mata_pelajaran_id' => $mapel->id,
        ]);
        JadwalPelajaran::create([
            'hari' => 'senin', 'kelas_id' => $kelasB->id,
            'jam_pelajaran_id' => $jam2->id, 'mata_pelajaran_id' => $mapel->id,
        ]);
        JadwalPelajaran::create([
            'hari' => 'senin', 'kelas_id' => $kelasB->id,
            'jam_pelajaran_id' => $jam1->id, 'mata_pelajaran_id' => $mapelLain->id,
        ]);

        return compact('admin', 'guruUser', 'guruLainUser', 'kelasA', 'kelasB', 'jam1', 'jam2', 'jam3', 'mapel');
    }

    public function test_manual_guru_per_slot_hadir_langsung_lengkap_dan_beraudit(): void
    {
        $d = $this->buatData();

        $this->actingAs($d['admin'])
            ->post(route('absensi.manual.store'), [
                'jenis' => 'guru',
                'cakupan' => 'slot',
                'user_ids' => [$d['guruUser']->id],
                'jam_pelajaran_ids' => [$d['jam1']->id],
                'tanggal' => '2026-12-28',
                'waktu' => '2026-12-28 08:30',
                'status' => AbsensiGuruSlot::STATUS_HADIR,
                'alasan' => 'QR kelas rusak',
            ])
            ->assertRedirect()
            ->assertSessionHas('toast_success');

        $slot = AbsensiGuruSlot::firstOrFail();
        $this->assertTrue($slot->isLengkap());
        $this->assertSame('08:00:00', $slot->waktu_masuk?->format('H:i:s'));
        $this->assertSame('09:00:00', $slot->waktu_selesai?->format('H:i:s'));
        $this->assertSame(AbsensiGuruSlot::SUMBER_MANUAL, $slot->sumber);
        $this->assertSame($d['kelasA']->id, $slot->kelas_id);
        $this->assertSame($d['mapel']->id, $slot->mata_pelajaran_id);
        $this->assertSame('QR kelas rusak', $slot->alasan);
        $this->assertSame(0, Absensi::where('user_id', $d['guruUser']->id)->count());
        $this->assertDatabaseHas('absensi_guru_slot_logs', [
            'slot_id' => $slot->id,
            'field_diubah' => 'created',
            'nilai_baru' => AbsensiGuruSlot::STATUS_HADIR,
            'aktor_id' => $d['admin']->id,
        ]);
    }

    public function test_manual_guru_multi_guru_dan_multi_slot_sesuai_jadwal_masing_masing(): void
    {
        $d = $this->buatData();
        $payload = [
            'jenis' => 'guru',
            'cakupan' => 'slot',
            'tanggal' => '2026-12-28',
            'waktu' => '2026-12-28 08:30',
            'status' => AbsensiGuruSlot::STATUS_IZIN,
            'alasan' => 'Kegiatan sekolah',
        ];

        $this->actingAs($d['admin'])
            ->post(route('absensi.manual.store'), $payload + [
                'user_ids' => [$d['guruUser']->id, $d['guruLainUser']->id],
                'jam_pelajaran_ids' => [$d['jam1']->id],
            ])
            ->assertSessionHas('toast_success');

        $this->actingAs($d['admin'])
            ->post(route('absensi.manual.store'), $payload + [
                'user_ids' => [$d['guruUser']->id],
                'jam_pelajaran_ids' => [$d['jam2']->id],
            ])
            ->assertSessionHas('toast_success');

        $this->assertSame(3, AbsensiGuruSlot::query()->count());
        $this->assertSame(3, AbsensiGuruSlotLog::query()->count());
        $this->assertDatabaseHas('absensi_guru_slots', [
            'user_id' => $d['guruUser']->id,
            'jam_pelajaran_id' => $d['jam1']->id,
            'status' => AbsensiGuruSlot::STATUS_IZIN,
        ]);
        $this->assertDatabaseHas('absensi_guru_slots', [
            'user_id' => $d['guruLainUser']->id,
            'jam_pelajaran_id' => $d['jam1']->id,
            'kelas_id' => $d['kelasB']->id,
        ]);
        $this->assertDatabaseHas('absensi_guru_slots', [
            'user_id' => $d['guruUser']->id,
            'jam_pelajaran_id' => $d['jam2']->id,
            'kelas_id' => $d['kelasB']->id,
        ]);
    }

    public function test_slot_yang_sudah_tercatat_dilewati_tanpa_audit_ganda(): void
    {
        $d = $this->buatData();
        AbsensiGuruSlot::create([
            'tanggal' => '2026-12-28', 'user_id' => $d['guruUser']->id,
            'kelas_id' => $d['kelasA']->id, 'jam_pelajaran_id' => $d['jam1']->id,
            'waktu_masuk' => '2026-12-28 08:01:00', 'waktu_selesai' => '2026-12-28 09:01:00',
            'status' => AbsensiGuruSlot::STATUS_HADIR, 'sumber' => AbsensiGuruSlot::SUMBER_SCAN,
        ]);

        $this->actingAs($d['admin'])
            ->post(route('absensi.manual.store'), [
                'jenis' => 'guru', 'cakupan' => 'slot',
                'user_ids' => [$d['guruUser']->id],
                'jam_pelajaran_ids' => [$d['jam1']->id],
                'tanggal' => '2026-12-28', 'waktu' => '2026-12-28 08:30',
                'status' => AbsensiGuruSlot::STATUS_HADIR, 'alasan' => 'Tes duplikat',
            ])
            ->assertSessionHas('toast_error');

        $this->assertSame(1, AbsensiGuruSlot::query()->count());
        $this->assertSame(0, AbsensiGuruSlotLog::query()->count());
    }

    public function test_manual_slot_ditolak_bila_guru_tidak_punya_jadwal_pada_jam_terpilih(): void
    {
        $d = $this->buatData();

        $this->actingAs($d['admin'])
            ->post(route('absensi.manual.store'), [
                'jenis' => 'guru', 'cakupan' => 'slot',
                'user_ids' => [$d['guruUser']->id],
                'jam_pelajaran_ids' => [$d['jam3']->id],
                'tanggal' => '2026-12-28', 'waktu' => '2026-12-28 10:30',
                'status' => AbsensiGuruSlot::STATUS_HADIR, 'alasan' => 'Tes',
            ])
            ->assertSessionHas('toast_error');

        $this->assertSame(0, AbsensiGuruSlot::query()->count());
        $this->assertSame(0, AbsensiGuruSlotLog::query()->count());
    }

    public function test_fallback_harian_tetap_menulis_absensi_dan_audit_lama(): void
    {
        $d = $this->buatData();

        $this->actingAs($d['admin'])
            ->post(route('absensi.manual.store'), [
                'jenis' => 'guru', 'cakupan' => 'harian',
                'user_ids' => [$d['guruUser']->id],
                'tanggal' => '2026-12-28', 'waktu' => '2026-12-28 08:30',
                'status' => AbsensiGuruSlot::STATUS_SAKIT, 'alasan' => 'Rapat dadakan',
            ])
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('absensi', [
            'user_id' => $d['guruUser']->id,
            'status' => Absensi::STATUS_SAKIT,
            'sumber' => Absensi::SUMBER_MANUAL,
        ]);
        $this->assertSame(0, AbsensiGuruSlot::query()->count());
    }
}
