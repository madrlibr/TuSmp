<?php

namespace Tests\Feature\Admin;

use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use App\Services\Absensi\JadwalPelajaranSlotResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Tests\TestCase;

class JadwalPelajaranSlotResolverTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function buatData(): array
    {
        $guruUser = User::factory()->withRole(User::ROLE_GURU)->create();
        $guruLainUser = User::factory()->withRole(User::ROLE_GURU)->create();
        $guru = Guru::create(['user_id' => $guruUser->id, 'nama_lengkap' => 'Budi Santoso', 'status_aktif' => true]);
        $guruLain = Guru::create(['user_id' => $guruLainUser->id, 'nama_lengkap' => 'Siti Aminah', 'status_aktif' => true]);

        $kelasA = Kelas::factory()->create(['nama_kelas' => 'VII A']);
        $kelasB = Kelas::factory()->create(['nama_kelas' => 'VII B']);

        $jam1 = JamPelajaran::create([
            'urutan' => 1,
            'nama_kegiatan' => 'Jam 1',
            'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'kbm_menit' => 60,
            'hari' => ['senin'],
            'status' => JamPelajaran::STATUS_AKTIF,
        ]);
        $jam2 = JamPelajaran::create([
            'urutan' => 2,
            'nama_kegiatan' => 'Jam 2',
            'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
            'kbm_menit' => 60,
            'hari' => ['senin'],
            'status' => JamPelajaran::STATUS_AKTIF,
        ]);

        $mapel = MataPelajaran::create([
            'kode_pelajaran' => 'MTK',
            'nama_mata_pelajaran' => 'Matematika',
            'guru_id' => $guru->id,
            'status' => MataPelajaran::STATUS_AKTIF,
        ]);

        $slotA = JadwalPelajaran::create([
            'hari' => 'senin', 'kelas_id' => $kelasA->id,
            'jam_pelajaran_id' => $jam1->id, 'mata_pelajaran_id' => $mapel->id,
        ]);
        $slotB = JadwalPelajaran::create([
            'hari' => 'senin', 'kelas_id' => $kelasB->id,
            'jam_pelajaran_id' => $jam2->id, 'mata_pelajaran_id' => $mapel->id,
        ]);

        $kelasC = Kelas::factory()->create(['nama_kelas' => 'VII C']);

        return compact('guruUser', 'guruLainUser', 'guru', 'guruLain', 'kelasA', 'kelasB', 'kelasC', 'jam1', 'jam2', 'mapel', 'slotA', 'slotB');
    }

    public function test_resolver_memilih_slot_yang_cocok_walaupun_waktu_scan_di_luar_jam_pelajaran(): void
    {
        $d = $this->buatData();
        $resolver = app(JadwalPelajaranSlotResolver::class);

        $this->assertSame(
            $d['slotA']->id,
            $resolver->resolve($d['guruUser'], $d['kelasA'], Carbon::parse('2026-12-28 09:30:00'))->id
        );
        $this->assertSame(
            $d['slotA']->id,
            $resolver->resolve($d['guruUser'], $d['kelasA'], Carbon::parse('2026-12-28 08:10:00'))->id
        );
        $this->assertSame(
            $d['slotA']->id,
            $resolver->resolve(
                $d['guruUser'],
                $d['kelasA'],
                Carbon::parse('2026-12-28 10:30:00'),
                $d['slotA']->jam_pelajaran_id,
                $d['slotA']->kelas_id,
            )->id
        );
    }

    public function test_resolver_menolak_bila_akun_belum_terhubung_ke_data_guru(): void
    {
        $d = $this->buatData();
        $tanpaDataGuru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Akun Anda belum terhubung dengan data guru.');

        app(JadwalPelajaranSlotResolver::class)->resolve($tanpaDataGuru, $d['kelasA'], Carbon::parse('2026-12-28 09:30:00'));
    }

    public function test_resolver_menolak_salah_kelas(): void
    {
        $d = $this->buatData();

        try {
            app(JadwalPelajaranSlotResolver::class)->resolve($d['guruUser'], $d['kelasB'], Carbon::parse('2026-12-28 09:30:00'));
            $this->fail('Seharusnya menolak kelas yang salah.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('Scan ditolak. Jadwal Anda saat ini di kelas VII A.', $exception->getMessage());
        }
    }

    public function test_resolver_menolak_bila_jadwal_kelas_bukan_milik_guru_ini(): void
    {
        $d = $this->buatData();
        $mapelLain = MataPelajaran::create([
            'kode_pelajaran' => 'IPA',
            'nama_mata_pelajaran' => 'IPA',
            'guru_id' => $d['guruLain']->id,
            'status' => MataPelajaran::STATUS_AKTIF,
        ]);
        JadwalPelajaran::create([
            'hari' => 'senin', 'kelas_id' => $d['kelasB']->id,
            'jam_pelajaran_id' => $d['jam1']->id, 'mata_pelajaran_id' => $mapelLain->id,
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Scan ditolak. Jadwal di kelas ini bukan milik Anda.');

        app(JadwalPelajaranSlotResolver::class)->resolve($d['guruUser'], $d['kelasB'], Carbon::parse('2026-12-28 09:30:00'));
    }

    public function test_resolver_menolak_bila_tidak_ada_jadwal_mengajar(): void
    {
        $d = $this->buatData();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Scan ditolak. Tidak ada jadwal mengajar pada jam ini.');

        app(JadwalPelajaranSlotResolver::class)->resolve($d['guruLainUser'], $d['kelasC'], Carbon::parse('2026-12-28 09:30:00'));
    }

    public function test_resolver_menolak_bila_semua_slot_hari_ini_sudah_selesai(): void
    {
        $d = $this->buatData();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Jadwal mengajar hari ini sudah selesai.');

        app(JadwalPelajaranSlotResolver::class)->resolve(
            $d['guruUser'],
            $d['kelasA'],
            Carbon::parse('2026-12-28 09:30:00'),
            jamSelesaiIds: [$d['jam1']->id, $d['jam2']->id]
        );
    }

    public function test_resolver_menolak_bila_data_jadwal_guru_bentrok_pada_satu_jam(): void
    {
        $d = $this->buatData();
        JadwalPelajaran::create([
            'hari' => 'senin', 'kelas_id' => $d['kelasB']->id,
            'jam_pelajaran_id' => $d['jam1']->id, 'mata_pelajaran_id' => $d['mapel']->id,
        ]);

        try {
            app(JadwalPelajaranSlotResolver::class)->resolve($d['guruUser'], $d['kelasA'], Carbon::parse('2026-12-28 09:30:00'));
            $this->fail('Seharusnya menolak jadwal bentrok.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('Jadwal mengajar Anda bentrok pada jam ini. Hubungi TU.', $exception->getMessage());
        }
    }
}
