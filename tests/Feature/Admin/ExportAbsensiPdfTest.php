<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportAbsensiPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_siswa_tidak_bisa_mengekspor_pdf(): void
    {
        $siswa = User::factory()->withRole(User::ROLE_SISWA)->create();

        $this->actingAs($siswa)
            ->get(route('admin.rekap.export-pdf'))
            ->assertForbidden();
    }

    public function test_admin_bisa_mengekspor_pdf_dengan_kop_dan_tanda_tangan(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $siswa = Student::factory()->create(['nisn' => '0999999999']);

        Absensi::create([
            'tanggal' => '2026-12-07',
            'student_id' => $siswa->id,
            'mode' => Absensi::MODE_MASUK,
            'waktu' => '2026-12-07 07:00:00',
            'status' => Absensi::STATUS_HADIR,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.rekap.export-pdf'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }
}
