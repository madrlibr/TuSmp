<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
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

    public function test_logo_sekolah_tertanam_di_pratinjau_dan_pdf_rekap_siswa(): void
    {
        Storage::fake('public');
        $logo = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true);
        Storage::disk('public')->put('school/logo/logo.png', $logo);
        SchoolProfile::create(['logo' => 'school/logo/logo.png']);
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.rekap.preview'))
            ->assertOk()
            ->assertSee('data:image/png;base64,'.base64_encode($logo), false)
            ->assertDontSee('<div class="header-logo-placeholder">LOGO</div>', false);

        $response = $this->actingAs($admin)->get(route('admin.rekap.export-pdf'));
        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString('/Image', $response->getContent());
    }

    public function test_logo_sekolah_tertanam_di_pratinjau_dan_pdf_rekap_guru(): void
    {
        Storage::fake('public');
        $logo = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true);
        Storage::disk('public')->put('school/logo/logo.png', $logo);
        SchoolProfile::create(['logo' => 'school/logo/logo.png']);
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.rekap.guru.preview'))
            ->assertOk()
            ->assertSee('data:image/png;base64,'.base64_encode($logo), false)
            ->assertDontSee('<div class="header-logo-placeholder">LOGO</div>', false);

        $response = $this->actingAs($admin)->get(route('admin.rekap.guru.export-pdf'));
        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString('/Image', $response->getContent());
    }

    public function test_placeholder_logo_tampil_bila_logo_sekolah_belum_diunggah(): void
    {
        SchoolProfile::create(['logo' => null]);
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.rekap.preview'))
            ->assertOk()
            ->assertSee('header-logo-placeholder');

        $this->actingAs($admin)
            ->get(route('admin.rekap.guru.preview'))
            ->assertOk()
            ->assertSee('header-logo-placeholder');
    }
}
