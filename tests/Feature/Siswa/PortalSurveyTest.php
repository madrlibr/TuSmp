<?php

namespace Tests\Feature\Siswa;

use App\Models\KategoriSurvey;
use App\Models\Kelas;
use App\Models\PertanyaanSurvey;
use App\Models\Student;
use App\Models\Survey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalSurveyTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_start_submit_and_view_survey_history(): void
    {
        $kelas = Kelas::factory()->create(['nama_kelas' => 'VII A']);
        $siswaUser = User::factory()->withRole(User::ROLE_SISWA)->create(['name' => 'Siswa Test']);
        $student = Student::factory()->create([
            'user_id' => $siswaUser->id,
            'kelas_id' => $kelas->id,
        ]);

        $survey = Survey::create(['judul' => 'Evaluasi Karakter Harian', 'status' => Survey::STATUS_AKTIF]);
        $kategori = KategoriSurvey::create([
            'survey_id' => $survey->id,
            'nama_kategori' => 'Kedisiplinan',
        ]);
        $pertanyaan1 = PertanyaanSurvey::create([
            'kategori_survey_id' => $kategori->id,
            'pertanyaan' => 'Datang tepat waktu ke sekolah.',
            'urutan' => 1,
            'status' => PertanyaanSurvey::STATUS_AKTIF,
        ]);
        $pertanyaan2 = PertanyaanSurvey::create([
            'kategori_survey_id' => $kategori->id,
            'pertanyaan' => 'Mengumpulkan tugas sesuai jadwal.',
            'urutan' => 2,
            'status' => PertanyaanSurvey::STATUS_AKTIF,
        ]);

        $this->actingAs($siswaUser)
            ->get(route('siswa.survey.index'))
            ->assertOk()
            ->assertSee('Mulai Survey')
            ->assertSee('Riwayat Survey')
            ->assertSee('Evaluasi Karakter Harian');

        $this->actingAs($siswaUser)
            ->get(route('siswa.survey.start', $survey))
            ->assertOk()
            ->assertSee('Waktu Pengerjaan')
            ->assertSee('Datang tepat waktu ke sekolah.')
            ->assertSee('Mengumpulkan tugas sesuai jadwal.');

        $this->actingAs($siswaUser)
            ->post(route('siswa.survey.store', $survey), [
                'durasi_detik' => 75,
                'jawaban' => [
                    $pertanyaan1->id => 4,
                    $pertanyaan2->id => 3,
                ],
            ])
            ->assertRedirect(route('siswa.survey.riwayat'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('survey_responses', [
            'student_id' => $student->id,
            'survey_id' => $survey->id,
            'pertanyaan_survey_id' => $pertanyaan1->id,
            'nilai' => 4,
            'durasi_detik' => 75,
        ]);

        $this->actingAs($siswaUser)
            ->get(route('siswa.survey.riwayat'))
            ->assertOk()
            ->assertSee('Riwayat Survey Saya')
            ->assertSee('7 Poin')
            ->assertSee('01:15')
            ->assertSee('Datang tepat waktu ke sekolah.')
            ->assertSee('4: Sangat Baik')
            ->assertSee('3: Baik');
    }

    public function test_non_student_cannot_access_student_survey_pages(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)->get(route('siswa.survey.index'))->assertForbidden();
        $this->actingAs($guru)->get(route('siswa.survey.riwayat'))->assertForbidden();
    }
}
