<?php

namespace Tests\Feature\Guru;

use App\Models\Guru;
use App\Models\KategoriSurvey;
use App\Models\Kelas;
use App\Models\PertanyaanSurvey;
use App\Models\Student;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Models\User;
use App\Models\WaliKelas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaliKelasSurveyTest extends TestCase
{
    use RefreshDatabase;

    public function test_wali_kelas_can_view_students_survey_status_and_points(): void
    {
        $guruUser = User::factory()->withRole(User::ROLE_GURU)->create();
        $guru = Guru::create([
            'user_id' => $guruUser->id,
            'nama_lengkap' => 'Rina Kartika',
            'status_aktif' => true,
        ]);

        $kelas = Kelas::factory()->create(['nama_kelas' => 'VII A']);
        WaliKelas::create([
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'status' => WaliKelas::STATUS_AKTIF,
        ]);

        $siswa1User = User::factory()->withRole(User::ROLE_SISWA)->create(['name' => 'Andi Wijaya']);
        $siswa1 = Student::factory()->create(['user_id' => $siswa1User->id, 'kelas_id' => $kelas->id]);

        $siswa2User = User::factory()->withRole(User::ROLE_SISWA)->create(['name' => 'Citra Dewi']);
        Student::factory()->create(['user_id' => $siswa2User->id, 'kelas_id' => $kelas->id]);

        $survey = Survey::create(['judul' => 'Evaluasi Karakter', 'status' => Survey::STATUS_AKTIF]);
        $kategori = KategoriSurvey::create(['survey_id' => $survey->id, 'nama_kategori' => 'Kedisiplinan']);
        $pertanyaan = PertanyaanSurvey::create([
            'kategori_survey_id' => $kategori->id,
            'pertanyaan' => 'Hadir tepat waktu',
            'urutan' => 1,
            'status' => PertanyaanSurvey::STATUS_AKTIF,
        ]);

        SurveyResponse::create([
            'survey_id' => $survey->id,
            'kategori_survey_id' => $kategori->id,
            'pertanyaan_survey_id' => $pertanyaan->id,
            'student_id' => $siswa1->id,
            'tanggal' => '2026-12-15',
            'nilai' => 4,
        ]);
        SurveyResponse::create([
            'survey_id' => $survey->id,
            'kategori_survey_id' => $kategori->id,
            'pertanyaan_survey_id' => $pertanyaan->id,
            'student_id' => $siswa1->id,
            'tanggal' => '2026-12-16',
            'nilai' => 3,
        ]);

        $this->actingAs($guruUser)
            ->get(route('guru.wali-kelas.survey', ['periode' => '2026-12']))
            ->assertOk()
            ->assertSee('sidebar-guru-wali-section', false)
            ->assertSee('Survey Siswa')
            ->assertSee('Kelas VII A')
            ->assertSee('Periode : Desember 2026')
            ->assertSee('Andi Wijaya')
            ->assertSee('Sudah Mengisi')
            ->assertSee('7 Poin')
            ->assertSee('2 Hari')
            ->assertSee('Citra Dewi')
            ->assertSee('Belum Mengisi')
            ->assertSee('0 Poin');

        $this->actingAs($guruUser)
            ->get(route('guru.wali-kelas.survey', ['periode' => '2026-12', 'status' => 'belum']))
            ->assertOk()
            ->assertSee('Citra Dewi')
            ->assertDontSee('Andi Wijaya');
    }

    public function test_non_wali_guru_sees_empty_state_message(): void
    {
        $guruUser = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guruUser)
            ->get(route('guru.wali-kelas.survey'))
            ->assertOk()
            ->assertSee('Belum Ditugaskan sebagai Wali Kelas');
    }

    public function test_non_guru_cannot_access_wali_kelas_survey_page(): void
    {
        $siswa = User::factory()->withRole(User::ROLE_SISWA)->create();

        $this->actingAs($siswa)
            ->get(route('guru.wali-kelas.survey'))
            ->assertForbidden();
    }
}
