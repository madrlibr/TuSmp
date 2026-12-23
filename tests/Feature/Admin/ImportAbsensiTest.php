<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\AbsensiImportLog;
use App\Models\Student;
use App\Models\User;
use App\Support\StudentSpreadsheetHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportAbsensiTest extends TestCase
{
    use RefreshDatabase;

    private function fileXlsx(array $baris): UploadedFile
    {
        $path = StudentSpreadsheetHelper::createXlsxFile($baris);

        return new UploadedFile(
            $path,
            'absensi.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_siswa_tidak_bisa_mengimpor_absensi(): void
    {
        $siswa = User::factory()->withRole(User::ROLE_SISWA)->create();

        $this->actingAs($siswa)->get(route('admin.absensi-import.index'))->assertForbidden();
        $this->actingAs($siswa)->post(route('admin.absensi-import.store'), [])->assertForbidden();
    }

    public function test_admin_bisa_mengimpor_absensi_guru(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $file = $this->fileXlsx([
            ['user_id', 'tanggal', 'mode', 'waktu', 'status', 'keterangan'],
            [(string) $guru->id, '2026-12-07', 'masuk', '07:00', 'hadir', 'Impor guru'],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.absensi-import.store'), ['jenis' => 'guru', 'file' => $file])
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('absensi', [
            'user_id' => $guru->id,
            'status' => Absensi::STATUS_HADIR,
            'sumber' => Absensi::SUMBER_IMPORT,
        ]);
    }

    public function test_admin_bisa_mengimpor_absensi_dan_log_hasil(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $siswa = Student::factory()->create(['nisn' => '1199999991']);

        $file = $this->fileXlsx([
            ['nisn', 'tanggal', 'mode', 'waktu', 'status', 'keterangan'],
            ['1199999991', '2026-12-07', 'masuk', '07:00', 'hadir', 'Impor'],
            ['1199999991', '2026-12-08', 'masuk', '07:20', 'terlambat', 'Impor'],
            ['0000000000', '2026-12-09', 'masuk', '07:00', 'hadir', 'NISN salah'],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.absensi-import.store'), ['file' => $file])
            ->assertSessionHas('toast_success');

        $this->assertSame(2, Absensi::count());
        $this->assertSame(2, Absensi::where('sumber', Absensi::SUMBER_IMPORT)->count());

        $log = AbsensiImportLog::firstOrFail();

        $this->assertSame('absensi.xlsx', $log->nama_file);
        $this->assertSame(2, $log->jumlah_berhasil);
        $this->assertSame(1, $log->jumlah_gagal);
        $this->assertSame($admin->id, $log->aktor_id);
    }

    public function test_file_harus_xlsx_atau_csv(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $file = UploadedFile::fake()->createWithContent('absensi.txt', 'nisn,tanggal');

        $this->actingAs($admin)
            ->post(route('admin.absensi-import.store'), ['file' => $file])
            ->assertSessionHasErrors(['file']);
    }

    public function test_template_impor_dapat_diunduh(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $response = $this->actingAs($admin)->get(route('admin.absensi-import.template'));

        $response->assertOk();
        $isi = file_get_contents($response->getFile()->getPathname());

        $this->assertStringStartsWith('PK', $isi);
    }
}
