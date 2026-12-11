<?php

namespace Tests\Feature\Siswa;

use App\Models\Kelas;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\StudentDocumentSubmission;
use App\Models\Tingkat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_siswa_can_manage_all_biodata_pages_and_upload_preview_berkas(): void
    {
        Storage::fake('local');

        $siswaUser = User::factory()->withRole(User::ROLE_SISWA)->create([
            'name' => 'Ahmad Fauzi',
        ]);
        $otherSiswaUser = User::factory()->withRole(User::ROLE_SISWA)->create();

        $tingkat = Tingkat::factory()->create(['kode_tingkat' => 'VII', 'nama_tingkat' => 'Kelas VII']);
        $kelas = Kelas::factory()->create(['tingkat_id' => $tingkat->id, 'nama_kelas' => 'VII A']);

        $docKk = StudentDocument::factory()->create([
            'name' => 'Kartu Keluarga (KK)',
            'max_size_mb' => 2,
            'is_required' => true,
        ]);

        // Visit Data Siswa page (auto-creates linked Student profile)
        $this->actingAs($siswaUser)
            ->get(route('siswa.data.edit'))
            ->assertOk()
            ->assertSee('Data Siswa')
            ->assertSee('Orang Tua &amp; Wali', false)
            ->assertSee('Riwayat Pendidikan')
            ->assertSee('Kegemaran &amp; Prestasi', false)
            ->assertSee('Berkas Siswa');

        $this->actingAs($siswaUser)
            ->put(route('siswa.data.update'), [
                'nama' => 'Ahmad Fauzi',
                'nama_panggilan' => 'Fauzi',
                'jenis_kelamin' => 'L',
                'jarak_ke_sekolah_km' => 1.2,
                'tinggi_badan_cm' => 150,
                'berat_badan_kg' => 42,
                'lingkar_kepala_cm' => 53,
            ])
            ->assertRedirect(route('siswa.data.edit'))
            ->assertSessionHas('toast_success');

        $this->actingAs($siswaUser)
            ->put(route('siswa.data.parents.update'), [
                'ayah_nama' => 'Bapak Ahmad',
                'ibu_nama' => 'Ibu Ahmad',
                'ayah_status_hidup' => 'Masih Hidup',
                'ibu_status_hidup' => 'Masih Hidup',
            ])
            ->assertRedirect(route('siswa.data.parents'))
            ->assertSessionHas('toast_success');

        $this->actingAs($siswaUser)
            ->put(route('siswa.data.education.update'), [
                'tamatan_sd_mi' => 'SDN Cipatat',
                'kelas_id' => $kelas->id,
            ])
            ->assertRedirect(route('siswa.data.education'))
            ->assertSessionHas('toast_success');

        $this->actingAs($siswaUser)
            ->put(route('siswa.data.hobbies.update'), [
                'kegemaran_kesenian' => 'Kaligrafi',
                'kegemaran_olahraga' => 'Futsal',
                'prestasi_1' => 'Juara 1 Futsal',
            ])
            ->assertRedirect(route('siswa.data.hobbies'))
            ->assertSessionHas('toast_success');

        // Visit Berkas page & upload KK
        $this->actingAs($siswaUser)
            ->get(route('siswa.berkas.index'))
            ->assertOk()
            ->assertSee('Upload Berkas Siswa')
            ->assertSee('Preview Berkas')
            ->assertSee('Kartu Keluarga (KK)');

        $file = UploadedFile::fake()->create('kk-ahmad.pdf', 300, 'application/pdf');
        $this->actingAs($siswaUser)
            ->post(route('siswa.berkas.store'), [
                'student_document_id' => $docKk->id,
                'file' => $file,
            ])
            ->assertRedirect(route('siswa.berkas.index'))
            ->assertSessionHas('toast_success');

        $student = Student::where('user_id', $siswaUser->id)->firstOrFail();
        $submission = StudentDocumentSubmission::where('student_id', $student->id)
            ->where('student_document_id', $docKk->id)
            ->firstOrFail();

        $this->assertSame($siswaUser->id, $submission->user_id);
        Storage::disk('local')->assertExists($submission->file_path);

        // Own file preview is allowed
        $this->actingAs($siswaUser)
            ->get(route('siswa.berkas.file', $submission))
            ->assertOk();

        // Another siswa cannot view or delete this submission
        $this->actingAs($otherSiswaUser)
            ->get(route('siswa.berkas.file', $submission))
            ->assertForbidden();

        $this->actingAs($otherSiswaUser)
            ->delete(route('siswa.berkas.destroy', $submission))
            ->assertForbidden();

        // Owner can delete submission
        $storedPath = $submission->file_path;
        $this->actingAs($siswaUser)
            ->delete(route('siswa.berkas.destroy', $submission))
            ->assertRedirect(route('siswa.berkas.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseMissing('student_document_submissions', ['id' => $submission->id]);
        Storage::disk('local')->assertMissing($storedPath);
    }
}
