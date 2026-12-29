<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\AbsensiGuruSlot;
use App\Models\AbsensiGuruSlotLog;
use App\Models\Guru;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\User;
use App\Services\Absensi\RekapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapGuruSlotTest extends TestCase
{
    use RefreshDatabase;

    private function jamDanKelas(): array
    {
        $kelas = Kelas::factory()->create();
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

        return [$kelas->id, $jam1->id, $jam2->id];
    }

    public function test_rekap_guru_menghitung_slot_lengkap_sebagai_hadir_tanpa_baris_absensi(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guruUser = User::factory()->withRole(User::ROLE_GURU)->create();
        Guru::create(['user_id' => $guruUser->id, 'nama_lengkap' => 'Budi Santoso', 'status_aktif' => true]);
        [$kelasId, $jam1Id, $jam2Id] = $this->jamDanKelas();

        AbsensiGuruSlot::create([
            'tanggal' => '2026-12-28',
            'user_id' => $guruUser->id,
            'kelas_id' => $kelasId,
            'jam_pelajaran_id' => $jam1Id,
            'waktu_masuk' => '2026-12-28 08:00:00',
            'waktu_selesai' => '2026-12-28 09:00:00',
            'status' => AbsensiGuruSlot::STATUS_HADIR,
            'sumber' => AbsensiGuruSlot::SUMBER_SCAN,
        ]);
        AbsensiGuruSlot::create([
            'tanggal' => '2026-12-28',
            'user_id' => $guruUser->id,
            'kelas_id' => $kelasId,
            'jam_pelajaran_id' => $jam2Id,
            'status' => AbsensiGuruSlot::STATUS_IZIN,
            'sumber' => AbsensiGuruSlot::SUMBER_MANDIRI,
            'alasan' => 'Rapat',
        ]);

        $laporan = app(RekapService::class)->laporanGuru(['bulan' => '2026-12']);
        $baris = collect($laporan['reports'][0]['rows'])->firstWhere('kode', (string) $guruUser->id);

        $this->assertNotNull($baris);
        $this->assertSame('H', $baris['statuses']['2026-12-28']['code']);
        $this->assertSame(1, $baris['counts']['H']);
        $this->assertSame(0, $baris['counts']['A']);
        $this->assertSame(0, $baris['counts']['T']);
        $this->assertSame(1, $baris['slotCounts']['hadir']);
        $this->assertSame(1, $baris['slotCounts']['izin']);

        $this->actingAs($admin)
            ->get(route('admin.rekap.guru.index', ['bulan' => '2026-12']))
            ->assertOk()
            ->assertSee('Slot Hadir Lengkap');
    }

    public function test_status_sakit_harian_menang_atas_slot_dan_rekap_tetap_menampilkan_slot(): void
    {
        $this->seed();
        $guruUser = User::factory()->withRole(User::ROLE_GURU)->create();
        Guru::create(['user_id' => $guruUser->id, 'nama_lengkap' => 'Budi Santoso', 'status_aktif' => true]);
        [$kelasId, $jam1Id] = $this->jamDanKelas();

        Absensi::create([
            'tanggal' => '2026-12-28',
            'user_id' => $guruUser->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-28 07:00:00',
            'status' => Absensi::STATUS_SAKIT,
            'keterangan' => 'Demam',
        ]);
        AbsensiGuruSlot::create([
            'tanggal' => '2026-12-28',
            'user_id' => $guruUser->id,
            'kelas_id' => $kelasId,
            'jam_pelajaran_id' => $jam1Id,
            'status' => AbsensiGuruSlot::STATUS_SAKIT,
            'sumber' => AbsensiGuruSlot::SUMBER_MANDIRI,
        ]);

        $laporan = app(RekapService::class)->laporanGuru(['bulan' => '2026-12']);
        $baris = collect($laporan['reports'][0]['rows'])->firstWhere('kode', (string) $guruUser->id);

        $this->assertSame('S', $baris['statuses']['2026-12-28']['code']);
        $this->assertSame(1, $baris['slotCounts']['sakit']);
    }

    public function test_admin_bisa_menutup_slot_belum_selesai_dengan_audit_dan_guru_tidak_bisa(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guruUser = User::factory()->withRole(User::ROLE_GURU)->create();
        [$kelasId, $jam1Id] = $this->jamDanKelas();

        $slot = AbsensiGuruSlot::create([
            'tanggal' => '2026-12-28',
            'user_id' => $guruUser->id,
            'kelas_id' => $kelasId,
            'jam_pelajaran_id' => $jam1Id,
            'waktu_masuk' => '2026-12-28 08:00:00',
            'status' => AbsensiGuruSlot::STATUS_HADIR,
            'sumber' => AbsensiGuruSlot::SUMBER_SCAN,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.rekap.guru.index', ['bulan' => '2026-12']))
            ->assertOk()
            ->assertSee('Slot Guru Belum Selesai')
            ->assertSee('Tutup Slot');

        $this->actingAs($guruUser)
            ->post(route('admin.guru.slots.koreksi', $slot), [
                'waktu_selesai' => '2026-12-28 09:00:00',
                'alasan' => 'Tes',
            ])->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.guru.slots.koreksi', $slot), [
                'waktu_selesai' => '2026-12-28 09:00:00',
                'alasan' => 'Guru lupa scan selesai',
            ])
            ->assertRedirect()
            ->assertSessionHas('toast_success');

        $slot->refresh();
        $this->assertTrue($slot->isLengkap());
        $this->assertSame(AbsensiGuruSlot::SUMBER_KOREKSI, $slot->sumber);
        $this->assertSame(1, AbsensiGuruSlotLog::query()->count());
        $this->assertDatabaseHas('absensi_guru_slot_logs', [
            'slot_id' => $slot->id,
            'field_diubah' => 'waktu_selesai',
            'nilai_baru' => '09:00',
            'aktor_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.guru.slots.koreksi', $slot), [
                'waktu_selesai' => '2026-12-28 09:05:00',
                'alasan' => 'Ulang',
            ])->assertSessionHas('toast_error', 'Slot ini sudah ditutup.');

        $this->assertSame(1, AbsensiGuruSlotLog::query()->count());
    }
}
