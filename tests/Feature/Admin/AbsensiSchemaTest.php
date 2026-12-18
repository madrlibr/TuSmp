<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Tests\TestCase;

class AbsensiSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_absensi_siswa_tersimpan_dengan_field_dan_cast_sesuai_kamus(): void
    {
        $siswa = Student::factory()->create();

        $absensi = Absensi::create([
            'tanggal' => '2026-12-14',
            'student_id' => $siswa->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-14 07:10:00',
            'status' => Absensi::STATUS_TERLAMBAT,
            'sumber' => Absensi::SUMBER_SCAN,
            'piket_override' => false,
            'latitude' => -6.8312345,
            'longitude' => 107.4212345,
            'koordinat_manual' => false,
            'keterangan' => 'Scan gerbang',
        ]);

        $this->assertSame('2026-12-14', $absensi->tanggal->toDateString());
        $this->assertInstanceOf(Carbon::class, $absensi->waktu);
        $this->assertSame('07:10', $absensi->waktu->format('H:i'));
        $this->assertSame(Absensi::STATUS_TERLAMBAT, $absensi->status);
        $this->assertFalse($absensi->piket_override);
        $this->assertIsFloat($absensi->latitude);
        $this->assertTrue($absensi->student->is($siswa));
    }

    public function test_absensi_guru_harus_target_user_dan_status_bukan_terlambat(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $absensi = Absensi::create([
            'tanggal' => '2026-12-14',
            'user_id' => $guru->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-14 07:30:00',
            'status' => Absensi::STATUS_HADIR,
        ]);

        $this->assertTrue($absensi->guru->is($guru));

        $this->expectException(InvalidArgumentException::class);

        Absensi::create([
            'tanggal' => '2026-12-15',
            'user_id' => $guru->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-15 07:30:00',
            'status' => Absensi::STATUS_TERLAMBAT,
        ]);
    }

    public function test_absensi_wajib_memiliki_satu_target(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Absensi::create([
            'tanggal' => '2026-12-14',
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-14 07:00:00',
            'status' => Absensi::STATUS_HADIR,
        ]);
    }

    public function test_unique_per_tanggal_target_dan_mode(): void
    {
        $siswa = Student::factory()->create();
        $data = [
            'tanggal' => '2026-12-14',
            'student_id' => $siswa->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-14 07:00:00',
            'status' => Absensi::STATUS_HADIR,
        ];

        Absensi::create($data);

        $this->expectException(QueryException::class);

        Absensi::create($data);
    }

    public function test_log_koreksi_tersimpan_dan_terhubung_ke_absensi(): void
    {
        $siswa = Student::factory()->create();
        $aktor = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $absensi = Absensi::create([
            'tanggal' => '2026-12-14',
            'student_id' => $siswa->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-14 07:10:00',
            'status' => Absensi::STATUS_TERLAMBAT,
        ]);

        $log = $absensi->koreksiLogs()->create([
            'field_diubah' => 'created',
            'nilai_lama' => null,
            'nilai_baru' => 'terlambat',
            'alasan' => 'Scan manual oleh piket',
            'aktor_id' => $aktor->id,
        ]);

        $this->assertTrue($log->absensi->is($absensi));
        $this->assertSame('created', $log->field_diubah);
        $this->assertNotNull($log->created_at);
        $this->assertSame(1, $absensi->koreksiLogs()->count());
    }
}
