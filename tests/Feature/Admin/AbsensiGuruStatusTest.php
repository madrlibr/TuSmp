<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Tests\TestCase;

class AbsensiGuruStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_model_menolak_status_terlambat_dan_alpa_untuk_guru(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        foreach ([Absensi::STATUS_TERLAMBAT, Absensi::STATUS_ALPA] as $status) {
            try {
                Absensi::create([
                    'tanggal' => '2026-12-28',
                    'user_id' => $guru->id,
                    'mode' => Absensi::MODE_MASUK,
                    'waktu' => '2026-12-28 07:00:00',
                    'status' => $status,
                ]);
                $this->fail('Seharusnya menolak status '.$status.' untuk guru.');
            } catch (InvalidArgumentException $exception) {
                $this->assertSame('Status guru hanya boleh hadir, sakit, atau izin.', $exception->getMessage());
            }
        }

        $this->assertSame(0, Absensi::count());
    }

    public function test_model_mengizinkan_hadir_sakit_dan_izin_untuk_guru(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        foreach (Absensi::STATUS_GURU as $index => $status) {
            $tanggal = '2026-12-'.str_pad((string) (28 + $index), 2, '0', STR_PAD_LEFT);

            Absensi::create([
                'tanggal' => $tanggal,
                'user_id' => $guru->id,
                'mode' => Absensi::MODE_MASUK,
                'waktu' => $tanggal.' 07:00:00',
                'status' => $status,
            ]);
        }

        $this->assertSame(3, Absensi::where('user_id', $guru->id)->count());
    }

    public function test_absensi_manual_menolak_alpa_untuk_guru(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($admin)
            ->post(route('absensi.manual.store'), [
                'jenis' => 'guru',
                'user_id' => $guru->id,
                'mode' => Absensi::MODE_MASUK,
                'tanggal' => '2026-12-28',
                'waktu' => '2026-12-28 07:00:00',
                'status' => Absensi::STATUS_ALPA,
                'alasan' => 'Tidak masuk tanpa keterangan',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(0, Absensi::where('user_id', $guru->id)->count());
    }

    public function test_koreksi_menolak_alpa_untuk_guru(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();
        $absensi = Absensi::create([
            'tanggal' => '2026-12-28',
            'user_id' => $guru->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-28 07:00:00',
            'status' => Absensi::STATUS_HADIR,
        ]);

        $this->actingAs($admin)
            ->put(route('absensi.koreksi.update', $absensi), [
                'status' => Absensi::STATUS_ALPA,
                'waktu' => '2026-12-28 07:00:00',
                'alasan' => 'Koreksi salah',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(Absensi::STATUS_HADIR, $absensi->fresh()->status);
    }

    public function test_impor_melewati_baris_guru_berstatus_alpa(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();
        $file = UploadedFile::fake()->createWithContent('guru.csv',
            "user_id,tanggal,mode,waktu,status,keterangan\n"
            .$guru->id.",2026-12-28,masuk,07:00,alpa,Test\n"
            .$guru->id.",2026-12-28,masuk,07:00,izin,Test izin\n");

        $this->actingAs($admin)
            ->post(route('admin.absensi-import.store'), ['jenis' => 'guru', 'file' => $file])
            ->assertSessionHas('toast_success');

        $this->assertSame(1, Absensi::where('user_id', $guru->id)->count());
        $this->assertDatabaseHas('absensi', [
            'user_id' => $guru->id,
            'status' => Absensi::STATUS_IZIN,
        ]);
    }
}
