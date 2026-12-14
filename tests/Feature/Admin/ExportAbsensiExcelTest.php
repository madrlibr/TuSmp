<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Student;
use App\Models\User;
use App\Support\StudentSpreadsheetHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportAbsensiExcelTest extends TestCase
{
    use RefreshDatabase;

    public function test_siswa_tidak_bisa_mengekspor_rekap(): void
    {
        $siswa = User::factory()->withRole(User::ROLE_SISWA)->create();

        $this->actingAs($siswa)
            ->get(route('admin.rekap.export-excel'))
            ->assertForbidden();
    }

    public function test_admin_bisa_mengekspor_rekap_xlsx(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $kelas = Kelas::where('nama_kelas', 'VII A')->firstOrFail();
        $siswa = Student::factory()->create(['nisn' => '0699999999', 'kelas_id' => $kelas->id]);

        Absensi::create([
            'tanggal' => '2026-12-07',
            'student_id' => $siswa->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-07 07:00:00',
            'status' => Absensi::STATUS_HADIR,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.rekap.export-excel'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $path = $response->getFile()->getPathname();
        $isi = file_get_contents($path);

        $this->assertStringStartsWith('PK', $isi);

        $baris = StudentSpreadsheetHelper::readRows($path, 'xlsx');
        $teks = json_encode($baris);

        $this->assertStringContainsString('0699999999', $teks);
        $this->assertStringContainsString('SMPN 3 CIPATAT', $teks);
        $this->assertStringContainsString('Mengetahui', $teks);
    }
}
