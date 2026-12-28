<?php

namespace Tests\Feature\Guru;

use App\Models\Absensi;
use App\Models\AbsensiGuruSlot;
use App\Models\AbsensiKoreksiLog;
use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\KalenderLibur;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Student;
use App\Models\Tingkat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ScanAbsensiTest extends TestCase
{
    use RefreshDatabase;

    private const LAT = -6.8312345;

    private const LON = 107.4212345;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function scan(array $data = [], ?User $actor = null)
    {
        $guru = $actor ?? User::factory()->withRole(User::ROLE_GURU)->create();

        return $this->actingAs($guru)->post(route('absensi.scan.store'), array_merge([
            'jenis' => 'siswa',
            'kode_qr' => 'S:0135482910',
            'mode' => Absensi::MODE_MASUK,
            'latitude' => self::LAT + 0.0001,
            'longitude' => self::LON,
        ], $data));
    }

    private function waktu(string $jam): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 '.$jam, 'Asia/Jakarta'));
    }

    public function test_siswa_tidak_bisa_mengakses_halaman_scan(): void
    {
        $siswa = User::factory()->withRole(User::ROLE_SISWA)->create();

        $this->actingAs($siswa)->get(route('absensi.scan'))->assertForbidden();
        $this->actingAs($siswa)->post(route('absensi.scan.store'), [])->assertForbidden();
    }

    public function test_scan_siswa_pukul_tujuh_tepat_dinyatakan_hadir(): void
    {
        $this->seed();
        $this->waktu('07:00:00');

        $this->scan()->assertSessionHas('toast_success');

        $this->assertDatabaseHas('absensi', [
            'student_id' => Student::where('nisn', '0135482910')->firstOrFail()->id,
            'mode' => Absensi::MODE_MASUK,
            'status' => Absensi::STATUS_HADIR,
            'sumber' => Absensi::SUMBER_SCAN,
        ]);
    }

    public function test_scan_siswa_di_dalam_toleransi_dinyatakan_terlambat(): void
    {
        $this->seed();
        $this->waktu('07:10:00');

        $this->scan()->assertSessionHas('toast_success');

        $this->assertDatabaseHas('absensi', [
            'student_id' => Student::where('nisn', '0135482910')->firstOrFail()->id,
            'status' => Absensi::STATUS_TERLAMBAT,
        ]);
    }

    public function test_scan_setelah_batas_ditolak_dengan_pesan_persis(): void
    {
        $this->seed();
        $this->waktu('07:16:00');

        $this->scan()->assertSessionHas('toast_error', 'Waktu toleransi habis. Siswa wajib lapor ke piket.');

        $this->assertSame(0, Absensi::count());
    }

    public function test_override_admin_setelah_batas_mencatat_terlambat_dan_audit(): void
    {
        $this->seed();
        $this->waktu('07:16:00');
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->scan(['piket_override' => 1], $admin)->assertSessionHas('toast_success');

        $absensi = Absensi::firstOrFail();
        $this->assertSame(Absensi::STATUS_TERLAMBAT, $absensi->status);
        $this->assertTrue($absensi->piket_override);
        $this->assertSame(Absensi::SUMBER_KOREKSI, $absensi->sumber);
        $this->assertSame(1, AbsensiKoreksiLog::count());
    }

    public function test_guru_tidak_bisa_memakai_override(): void
    {
        $this->seed();
        $this->waktu('07:16:00');

        $this->scan(['piket_override' => 1])->assertSessionHas('toast_error', 'Waktu toleransi habis. Siswa wajib lapor ke piket.');

        $this->assertSame(0, Absensi::count());
    }

    public function test_scan_pulang_ditolak_bila_belum_absen_masuk(): void
    {
        $this->seed();

        $this->waktu('15:10:00');
        $this->scan(['mode' => Absensi::MODE_PULANG])
            ->assertSessionHas('toast_error', 'Absensi pulang ditolak. Siswa belum melakukan absen masuk hari ini.');

        $this->assertSame(0, Absensi::count());
    }

    public function test_jendela_pulang_diterapkan(): void
    {
        $this->seed();

        $this->waktu('07:05:00');
        $this->scan()->assertSessionHas('toast_success');

        $this->waktu('15:10:00');
        $this->scan(['mode' => Absensi::MODE_PULANG])->assertSessionHas('toast_success');

        $this->waktu('14:59:00');
        $this->scan([
            'mode' => Absensi::MODE_PULANG,
        ])->assertSessionHas('toast_error');

        $this->assertSame(1, Absensi::where('mode', Absensi::MODE_PULANG)->count());
    }

    public function test_scan_ditolak_saat_libur_penuh(): void
    {
        $this->seed();
        $this->waktu('07:05:00');

        KalenderLibur::create([
            'jenis' => 'satuan',
            'cakupan' => 'seluruh',
            'tipe' => 'libur_penuh',
            'tanggal_mulai' => '2026-12-14',
            'tanggal_selesai' => '2026-12-14',
        ]);

        $this->scan()->assertSessionHas('toast_error');

        $this->assertSame(0, Absensi::count());
    }

    public function test_libur_parsial_tingkat_hanya_menolak_tingkat_tersebut(): void
    {
        $this->seed();
        $this->waktu('07:05:00');
        $tingkatVii = Tingkat::where('kode_tingkat', 'VII')->firstOrFail();

        KalenderLibur::create([
            'jenis' => 'satuan',
            'cakupan' => 'tingkat',
            'tipe' => 'libur_penuh',
            'tanggal_mulai' => '2026-12-14',
            'tanggal_selesai' => '2026-12-14',
            'target_tingkat_id' => $tingkatVii->id,
        ]);

        $this->scan()->assertSessionHas('toast_error');

        $kelasViii = Kelas::where('nama_kelas', 'VIII A')->firstOrFail();
        $siswaViii = Student::factory()->create([
            'nisn' => '0135482911',
            'kelas_id' => $kelasViii->id,
        ]);

        $this->scan(['kode_qr' => 'S:'.$siswaViii->nisn])->assertSessionHas('toast_success');
    }

    public function test_scan_ditolak_di_luar_radius_sekolah(): void
    {
        $this->seed();
        $this->waktu('07:05:00');

        $this->scan([
            'latitude' => self::LAT + 0.01,
        ])->assertSessionHas('toast_error', 'Scan ditolak. Lokasi Anda di luar radius sekolah.');

        $this->assertSame(0, Absensi::count());
    }

    public function test_qr_tidak_dikenali_ditolak(): void
    {
        $this->seed();
        $this->waktu('07:05:00');

        $this->scan(['kode_qr' => 'CARD-123'])->assertSessionHas('toast_error', 'Format QR tidak dikenali. Lapor ke piket.');
    }

    public function test_guru_scan_qr_kelas_dua_kali_dinyatakan_hadir_tanpa_toleransi(): void
    {
        $this->seed();
        $this->waktu('08:30:00'); // Senin
        $guruUser = User::factory()->withRole(User::ROLE_GURU)->create();
        $guru = Guru::create(['user_id' => $guruUser->id, 'nama_lengkap' => 'Budi Santoso', 'status_aktif' => true]);
        $kelas = Kelas::where('nama_kelas', 'VII A')->firstOrFail();
        $jam = JamPelajaran::create([
            'urutan' => 1, 'nama_kegiatan' => 'Jam 1', 'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '08:00', 'jam_selesai' => '09:00', 'kbm_menit' => 60,
            'hari' => ['senin'], 'status' => JamPelajaran::STATUS_AKTIF,
        ]);
        $mapel = MataPelajaran::create([
            'kode_pelajaran' => 'MTK', 'nama_mata_pelajaran' => 'Matematika',
            'guru_id' => $guru->id, 'status' => MataPelajaran::STATUS_AKTIF,
        ]);
        JadwalPelajaran::create([
            'hari' => 'senin', 'kelas_id' => $kelas->id,
            'jam_pelajaran_id' => $jam->id, 'mata_pelajaran_id' => $mapel->id,
        ]);

        $payload = ['jenis' => 'guru', 'kode_qr' => $kelas->qrKelasPayload()];

        $this->scan($payload, $guruUser)->assertSessionHas('toast_success');
        $this->waktu('08:55:00');
        $this->scan($payload, $guruUser)->assertSessionHas('toast_success');

        $slot = AbsensiGuruSlot::firstOrFail();
        $this->assertTrue($slot->isLengkap());
        $this->assertSame(AbsensiGuruSlot::STATUS_HADIR, $slot->status);
        $this->assertSame(0, Absensi::where('user_id', $guruUser->id)->count());
    }

    public function test_qr_kelas_tidak_ditemukan_ditolak(): void
    {
        $this->seed();
        $this->waktu('08:30:00');

        $this->scan([
            'jenis' => 'guru',
            'kode_qr' => 'K:AAAAAAAAAAAAAAAA',
        ])->assertSessionHas('toast_error', 'Kode QR kelas tidak ditemukan. Lapor ke piket.');

        $this->assertSame(0, Absensi::count());
        $this->assertSame(0, AbsensiGuruSlot::count());
    }

    public function test_scan_guru_tidak_boleh_memakai_qr_siswa(): void
    {
        $this->seed();
        $this->waktu('08:30:00');

        $this->scan([
            'jenis' => 'guru',
            'kode_qr' => 'S:0135482910',
        ])->assertSessionHas('toast_error', 'Format QR kelas tidak dikenali. Lapor ke piket.');
    }
}
