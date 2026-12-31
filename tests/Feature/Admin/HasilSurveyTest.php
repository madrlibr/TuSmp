<?php

namespace Tests\Feature\Admin;

use App\Models\KategoriSurvey;
use App\Models\Kelas;
use App\Models\PertanyaanSurvey;
use App\Models\Student;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HasilSurveyTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_hasil_survey_summary_and_class_detail(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $kelas = Kelas::factory()->create(['nama_kelas' => 'VII A']);

        $userSiswa1 = User::factory()->withRole(User::ROLE_SISWA)->create(['name' => 'Abdi Luhung Putra Sundana']);
        $student1 = Student::factory()->create([
            'user_id' => $userSiswa1->id,
            'kelas_id' => $kelas->id,
        ]);

        $userSiswa2 = User::factory()->withRole(User::ROLE_SISWA)->create(['name' => 'Budi Santoso']);
        Student::factory()->create([
            'user_id' => $userSiswa2->id,
            'kelas_id' => $kelas->id,
        ]);

        $survey = Survey::create(['judul' => 'Evaluasi Karakter', 'status' => Survey::STATUS_AKTIF]);
        $kategori = KategoriSurvey::create(['survey_id' => $survey->id, 'nama_kategori' => 'Kedisiplinan']);
        $pertanyaan = PertanyaanSurvey::create([
            'kategori_survey_id' => $kategori->id,
            'pertanyaan' => 'Datang tepat waktu',
            'urutan' => 1,
            'status' => PertanyaanSurvey::STATUS_AKTIF,
        ]);

        SurveyResponse::create([
            'survey_id' => $survey->id,
            'kategori_survey_id' => $kategori->id,
            'pertanyaan_survey_id' => $pertanyaan->id,
            'student_id' => $student1->id,
            'tanggal' => '2026-12-10',
            'nilai' => 4,
        ]);
        SurveyResponse::create([
            'survey_id' => $survey->id,
            'kategori_survey_id' => $kategori->id,
            'pertanyaan_survey_id' => $pertanyaan->id,
            'student_id' => $student1->id,
            'tanggal' => '2026-12-11',
            'nilai' => 2,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.hasil-survey.index', ['periode' => '2026-12']))
            ->assertOk()
            ->assertSee('Hasil Survey')
            ->assertSee('Periode : Desember 2026')
            ->assertSee('VII A')
            ->assertSee('50%')
            ->assertSee('75%')
            ->assertSee('Detail');

        $this->actingAs($admin)
            ->get(route('admin.hasil-survey.show', ['kelas' => $kelas, 'periode' => '2026-12']))
            ->assertOk()
            ->assertSee('Periode : Desember 2026')
            ->assertSee('Abdi Luhung Putra Sundana')
            ->assertSee('Sudah Mengerjakan')
            ->assertSee('2 Hari')
            ->assertSee('Budi Santoso')
            ->assertSee('Belum Mengerjakan')
            ->assertSee('0 Hari')
            ->assertSee('75%');
    }

    public function test_admin_can_export_pdf_for_kelas_summary_and_student_detail(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $kelas = Kelas::factory()->create(['nama_kelas' => 'VII A']);
        $userSiswa = User::factory()->withRole(User::ROLE_SISWA)->create(['name' => 'Abdi Luhung']);
        Student::factory()->create([
            'user_id' => $userSiswa->id,
            'kelas_id' => $kelas->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.hasil-survey.export-pdf', ['periode' => '2026-12']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($admin)
            ->get(route('admin.hasil-survey.show.export-pdf', ['kelas' => $kelas, 'periode' => '2026-12']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_admin_can_export_excel_for_kelas_summary_and_student_detail(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $kelas = Kelas::factory()->create(['nama_kelas' => 'VII A']);
        $userSiswa = User::factory()->withRole(User::ROLE_SISWA)->create(['name' => 'Abdi Luhung']);
        Student::factory()->create([
            'user_id' => $userSiswa->id,
            'kelas_id' => $kelas->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.hasil-survey.export-excel', ['periode' => '2026-12']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($admin)
            ->get(route('admin.hasil-survey.show.export-excel', ['kelas' => $kelas, 'periode' => '2026-12']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_non_admin_cannot_access_hasil_survey(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();
        $kelas = Kelas::factory()->create(['nama_kelas' => 'VII A']);

        $this->actingAs($guru)->get(route('admin.hasil-survey.index'))->assertForbidden();
        $this->actingAs($guru)->get(route('admin.hasil-survey.show', $kelas))->assertForbidden();
    }
}
