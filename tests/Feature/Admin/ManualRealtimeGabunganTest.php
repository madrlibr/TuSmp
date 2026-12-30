<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\AbsensiGuruSlot;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManualRealtimeGabunganTest extends TestCase
{
    use RefreshDatabase;

    public function test_statistik_dan_tabel_realtime_menggabungkan_absensi_dan_slot_guru(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guru = User::factory()->withRole(User::ROLE_GURU)->create(['name' => 'Budi Santoso']);
        $kelas = Kelas::where('nama_kelas', 'VII A')->firstOrFail();
        $siswa = Student::factory()->create(['nisn' => '1399999999', 'kelas_id' => $kelas->id]);
        $jam = JamPelajaran::create([
            'urutan' => 1, 'nama_kegiatan' => 'Jam 1', 'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '08:00', 'jam_selesai' => '09:00', 'kbm_menit' => 60,
            'hari' => ['senin'], 'status' => JamPelajaran::STATUS_AKTIF,
        ]);
        $jam2 = JamPelajaran::create([
            'urutan' => 2, 'nama_kegiatan' => 'Jam 2', 'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '09:00', 'jam_selesai' => '10:00', 'kbm_menit' => 60,
            'hari' => ['senin'], 'status' => JamPelajaran::STATUS_AKTIF,
        ]);
        $tanggal = now('Asia/Jakarta')->toDateString();

        Absensi::create([
            'tanggal' => $tanggal, 'student_id' => $siswa->id,
            'mode' => Absensi::MODE_MASUK, 'waktu' => $tanggal.' 07:00:00',
            'status' => Absensi::STATUS_HADIR, 'sumber' => Absensi::SUMBER_SCAN,
        ]);
        AbsensiGuruSlot::create([
            'tanggal' => $tanggal, 'user_id' => $guru->id, 'kelas_id' => $kelas->id,
            'jam_pelajaran_id' => $jam->id, 'jam_mulai' => '08:00', 'jam_selesai' => '09:00',
            'waktu_masuk' => $tanggal.' 08:01:00', 'waktu_selesai' => $tanggal.' 09:00:00',
            'status' => AbsensiGuruSlot::STATUS_HADIR, 'sumber' => AbsensiGuruSlot::SUMBER_SCAN,
        ]);
        AbsensiGuruSlot::create([
            'tanggal' => $tanggal, 'user_id' => $guru->id, 'kelas_id' => $kelas->id,
            'jam_pelajaran_id' => $jam2->id, 'waktu_masuk' => $tanggal.' 09:01:00',
            'status' => AbsensiGuruSlot::STATUS_HADIR, 'sumber' => AbsensiGuruSlot::SUMBER_SCAN,
        ]);

        $this->actingAs($admin)
            ->get(route('absensi.manual'))
            ->assertOk()
            ->assertSee('Jenis', false)
            ->assertSee('Mode / Jam', false)
            ->assertSee('Budi Santoso')
            ->assertSee('Jam ke-1');

        $respons = $this->actingAs($admin)
            ->get(route('absensi.manual.data', ['tanggal' => $tanggal]))
            ->assertOk();

        $baris = $respons->json();
        $this->assertCount(3, $baris);
        $this->assertContains('Harian', collect($baris)->pluck('jenis')->all());
        $this->assertContains('Slot', collect($baris)->pluck('jenis')->all());
        $this->assertEqualsCanonicalizing(
            ['Hadir', 'Hadir', 'Belum selesai'],
            collect($baris)->pluck('status_label')->all()
        );
        $slotLengkap = collect($baris)->first(fn ($item) => ($item['jenis'] ?? '') === 'Slot' && str_contains((string) ($item['waktu'] ?? ''), '–'));
        $this->assertNotNull($slotLengkap);
        $this->assertSame('08:01–09:00', $slotLengkap['waktu']);
        $this->assertSame('Jam ke-1', $slotLengkap['mode']);
    }
}
