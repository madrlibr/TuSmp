<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\JamPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ManualAbsensiGuruUiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function buatJamHariIni(): JamPelajaran
    {
        Carbon::setTestNow('2026-12-28 08:30:00'); // Senin

        return JamPelajaran::create([
            'urutan' => 1, 'nama_kegiatan' => 'Jam 1', 'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '08:00', 'jam_selesai' => '09:00', 'kbm_menit' => 60,
            'hari' => ['senin'], 'status' => JamPelajaran::STATUS_AKTIF,
        ]);
    }

    public function test_form_manual_menampilkan_cakupan_slot_dan_pilihan_jam_pelajaran(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $jam = $this->buatJamHariIni();

        $this->actingAs($admin)
            ->get(route('absensi.manual'))
            ->assertOk()
            ->assertSee('manual-cakupan', false)
            ->assertSee('jam_pelajaran_ids[]', false)
            ->assertSee('08:00–09:00')
            ->assertSee('status-alpa', false)
            ->assertSee('alpa.disabled', false)
            ->assertSee('modeField.hidden', false)
            ->assertSee('Jam ke-1', false);
    }

    public function test_validasi_menolak_cakupan_slot_tanpa_jam_dan_menolak_field_slot_untuk_siswa(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();
        $jam = $this->buatJamHariIni();

        $payload = [
            'jenis' => 'guru',
            'cakupan' => 'slot',
            'user_id' => $guru->id,
            'tanggal' => '2026-12-28',
            'waktu' => '2026-12-28 08:30',
            'status' => Absensi::STATUS_HADIR,
            'alasan' => 'Lupa scan',
        ];

        $this->actingAs($admin)
            ->post(route('absensi.manual.store'), $payload)
            ->assertSessionHasErrors('jam_pelajaran_ids');

        $this->actingAs($admin)
            ->post(route('absensi.manual.store'), $payload + ['jam_pelajaran_ids' => [$jam->id]])
            ->assertSessionDoesntHaveErrors();

        $this->actingAs($admin)
            ->post(route('absensi.manual.store'), [
                'jenis' => 'siswa',
                'student_id' => 1,
                'mode' => Absensi::MODE_MASUK,
                'tanggal' => '2026-12-28',
                'waktu' => '2026-12-28 08:30',
                'status' => Absensi::STATUS_HADIR,
                'alasan' => 'Tes',
                'cakupan' => 'slot',
                'jam_pelajaran_ids' => [$jam->id],
            ])
            ->assertSessionHasErrors(['cakupan', 'jam_pelajaran_ids']);
    }

    public function test_mode_tidak_wajib_untuk_guru_dan_cakupan_harian_tetap_diterima(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();
        $this->buatJamHariIni();

        $this->actingAs($admin)
            ->post(route('absensi.manual.store'), [
                'jenis' => 'guru',
                'cakupan' => 'harian',
                'user_id' => $guru->id,
                'tanggal' => '2026-12-28',
                'waktu' => '2026-12-28 08:30',
                'status' => Absensi::STATUS_IZIN,
                'alasan' => 'Rapat dadakan',
            ])
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('absensi', [
            'user_id' => $guru->id,
            'status' => Absensi::STATUS_IZIN,
        ]);
    }
}
