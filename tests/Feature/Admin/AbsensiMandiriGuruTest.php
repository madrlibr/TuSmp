<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\AbsensiGuruSlot;
use App\Models\AbsensiKoreksiLog;
use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AbsensiMandiriGuruTest extends TestCase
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

        $guruUser = User::factory()->withRole(User::ROLE_GURU)->create();
        $guru = Guru::create(['user_id' => $guruUser->id, 'nama_lengkap' => 'Budi Santoso', 'status_aktif' => true]);
        $kelas = Kelas::where('nama_kelas', 'VII A')->firstOrFail();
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
        $mapel = MataPelajaran::create([
            'kode_pelajaran' => 'MTK', 'nama_mata_pelajaran' => 'Matematika',
            'guru_id' => $guru->id, 'status' => MataPelajaran::STATUS_AKTIF,
        ]);
        JadwalPelajaran::create([
            'hari' => 'senin', 'kelas_id' => $kelas->id,
            'jam_pelajaran_id' => $jam1->id, 'mata_pelajaran_id' => $mapel->id,
        ]);
        JadwalPelajaran::create([
            'hari' => 'senin', 'kelas_id' => $kelasB->id,
            'jam_pelajaran_id' => $jam2->id, 'mata_pelajaran_id' => $mapel->id,
        ]);

        return compact('guruUser', 'guru', 'kelas', 'jam1', 'jam2');
    }

    public function test_hanya_guru_yang_bisa_mengakses_portal_absen_mandiri(): void
    {
        $d = $this->buatData();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $siswa = User::factory()->withRole(User::ROLE_SISWA)->create();

        $this->actingAs($d['guruUser'])
            ->get(route('guru.absensi.index'))
            ->assertOk()
            ->assertSee('Absen Mandiri Guru')
            ->assertSee('Absen Mandiri');

        $this->actingAs($admin)->get(route('guru.absensi.index'))->assertForbidden();
        $this->actingAs($siswa)->get(route('guru.absensi.index'))->assertForbidden();
        $this->actingAs($admin)->post(route('guru.absensi.mandiri.store'), [])->assertForbidden();
    }

    public function test_sakit_sehari_penuh_mencatat_absensi_audit_dan_slot_terjadwal(): void
    {
        $d = $this->buatData();

        $this->actingAs($d['guruUser'])
            ->post(route('guru.absensi.mandiri.store'), [
                'cakupan' => 'harian',
                'status' => AbsensiGuruSlot::STATUS_SAKIT,
                'alasan' => 'Demam tinggi',
            ])
            ->assertRedirect()
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('absensi', [
            'user_id' => $d['guruUser']->id,
            'status' => Absensi::STATUS_SAKIT,
            'sumber' => Absensi::SUMBER_MANUAL,
            'keterangan' => 'Demam tinggi',
        ]);
        $this->assertDatabaseHas('absensi_koreksi_logs', [
            'field_diubah' => 'created',
            'nilai_baru' => Absensi::STATUS_SAKIT,
            'aktor_id' => $d['guruUser']->id,
        ]);
        $this->assertSame(1, AbsensiKoreksiLog::count());
        $this->assertSame(2, AbsensiGuruSlot::query()->where('user_id', $d['guruUser']->id)->count());
        $this->assertTrue(AbsensiGuruSlot::query()->where('user_id', $d['guruUser']->id)
            ->whereNotIn('status', [AbsensiGuruSlot::STATUS_SAKIT])->doesntExist());

        // Duplikasi ditolak.
        $this->actingAs($d['guruUser'])
            ->post(route('guru.absensi.mandiri.store'), [
                'cakupan' => 'harian',
                'status' => AbsensiGuruSlot::STATUS_IZIN,
                'alasan' => 'Urusan keluarga',
            ])
            ->assertSessionHas('toast_error');

        $this->assertSame(1, Absensi::where('user_id', $d['guruUser']->id)->count());
    }

    public function test_izin_per_slot_hanya_mencatat_satu_slot_tanpa_mengubah_absensi_harian(): void
    {
        $d = $this->buatData();

        $this->actingAs($d['guruUser'])
            ->post(route('guru.absensi.mandiri.store'), [
                'cakupan' => 'slot',
                'jam_pelajaran_id' => $d['jam2']->id,
                'status' => AbsensiGuruSlot::STATUS_IZIN,
                'alasan' => 'Menghadiri rapat di luar',
            ])
            ->assertRedirect()
            ->assertSessionHas('toast_success');

        $this->assertSame(0, Absensi::where('user_id', $d['guruUser']->id)->count());
        $slot = AbsensiGuruSlot::firstOrFail();
        $this->assertSame(AbsensiGuruSlot::STATUS_IZIN, $slot->status);
        $this->assertSame(AbsensiGuruSlot::SUMBER_MANDIRI, $slot->sumber);
        $this->assertSame($d['jam2']->id, $slot->jam_pelajaran_id);
        $this->assertSame('Menghadiri rapat di luar', $slot->alasan);

        $this->actingAs($d['guruUser'])
            ->post(route('guru.absensi.mandiri.store'), [
                'cakupan' => 'slot',
                'jam_pelajaran_id' => $d['jam2']->id,
                'status' => AbsensiGuruSlot::STATUS_SAKIT,
                'alasan' => 'Berubah sakit',
            ])
            ->assertSessionHas('toast_error');

        $this->assertSame(1, AbsensiGuruSlot::query()->count());
    }

    public function test_validasi_menolak_status_hadir_alpa_dan_alasan_kosong(): void
    {
        $d = $this->buatData();

        $this->actingAs($d['guruUser'])
            ->post(route('guru.absensi.mandiri.store'), [
                'cakupan' => 'harian', 'status' => Absensi::STATUS_HADIR, 'alasan' => 'Tes',
            ])->assertSessionHasErrors('status');

        $this->actingAs($d['guruUser'])
            ->post(route('guru.absensi.mandiri.store'), [
                'cakupan' => 'harian', 'status' => Absensi::STATUS_ALPA, 'alasan' => 'Tes',
            ])->assertSessionHasErrors('status');

        $this->actingAs($d['guruUser'])
            ->post(route('guru.absensi.mandiri.store'), [
                'cakupan' => 'slot', 'jam_pelajaran_id' => $d['jam1']->id,
                'status' => AbsensiGuruSlot::STATUS_IZIN,
            ])->assertSessionHasErrors('alasan');

        $this->actingAs($d['guruUser'])
            ->post(route('guru.absensi.mandiri.store'), [
                'cakupan' => 'slot', 'status' => AbsensiGuruSlot::STATUS_IZIN, 'alasan' => 'Tes',
            ])->assertSessionHasErrors('jam_pelajaran_id');

        $this->assertSame(0, Absensi::count());
        $this->assertSame(0, AbsensiGuruSlot::query()->count());
    }

    public function test_sakit_harian_ditolak_bila_sudah_ada_scan_kehadiran(): void
    {
        $d = $this->buatData();
        AbsensiGuruSlot::create([
            'tanggal' => '2026-12-28',
            'user_id' => $d['guruUser']->id,
            'kelas_id' => $d['kelas']->id,
            'jam_pelajaran_id' => $d['jam1']->id,
            'waktu_masuk' => '2026-12-28 08:10:00',
            'status' => AbsensiGuruSlot::STATUS_HADIR,
            'sumber' => AbsensiGuruSlot::SUMBER_SCAN,
        ]);

        $this->actingAs($d['guruUser'])
            ->post(route('guru.absensi.mandiri.store'), [
                'cakupan' => 'harian',
                'status' => AbsensiGuruSlot::STATUS_SAKIT,
                'alasan' => 'Sakit mendadak',
            ])
            ->assertSessionHas('toast_error', 'Anda sudah memiliki scan kehadiran hari ini. Hubungi TU untuk koreksi.');

        $this->assertSame(0, Absensi::where('user_id', $d['guruUser']->id)->count());
    }
}
