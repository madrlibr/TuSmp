<?php

namespace Tests\Feature\Admin;

use App\Models\KategoriSurvey;
use App\Models\PertanyaanSurvey;
use App\Models\Survey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SurveyManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_data_survey(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.survey.index'))
            ->assertOk()
            ->assertSee('Data Survey')
            ->assertSee('Manajemen Survey');

        $this->actingAs($admin)
            ->post(route('admin.survey.store'), [
                'judul' => 'Survey Kepuasan TU',
                'deskripsi' => 'Evaluasi layanan tata usaha',
                'status' => Survey::STATUS_AKTIF,
            ])
            ->assertRedirect(route('admin.survey.index'))
            ->assertSessionHas('toast_success');

        $survey = Survey::query()->firstOrFail();
        $this->assertDatabaseHas('surveys', [
            'id' => $survey->id,
            'judul' => 'Survey Kepuasan TU',
            'status' => Survey::STATUS_AKTIF,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.survey.update', $survey), [
                'judul' => 'Survey Kepuasan TU 2026',
                'deskripsi' => 'Updated',
                'status' => Survey::STATUS_NONAKTIF,
            ])
            ->assertRedirect(route('admin.survey.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('surveys', [
            'id' => $survey->id,
            'judul' => 'Survey Kepuasan TU 2026',
            'status' => Survey::STATUS_NONAKTIF,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.survey.destroy', $survey))
            ->assertRedirect(route('admin.survey.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseMissing('surveys', ['id' => $survey->id]);
    }

    public function test_admin_can_crud_kategori_survey_linked_to_data_survey(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $survey = Survey::create([
            'judul' => 'Survey Fasilitas Sekolah',
            'status' => Survey::STATUS_AKTIF,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.kategori-survey.create'))
            ->assertOk()
            ->assertSee('Survey Fasilitas Sekolah');

        $this->actingAs($admin)
            ->post(route('admin.kategori-survey.store'), [
                'survey_id' => $survey->id,
                'nama_kategori' => 'Kebersihan Kelas',
                'deskripsi' => 'Penilaian kebersihan ruang kelas',
            ])
            ->assertRedirect(route('admin.kategori-survey.index'))
            ->assertSessionHas('toast_success');

        $kategori = KategoriSurvey::query()->firstOrFail();
        $this->assertDatabaseHas('kategori_surveys', [
            'id' => $kategori->id,
            'survey_id' => $survey->id,
            'nama_kategori' => 'Kebersihan Kelas',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.kategori-survey.index'))
            ->assertOk()
            ->assertSee('Survey Fasilitas Sekolah')
            ->assertSee('Kebersihan Kelas');

        $this->actingAs($admin)
            ->put(route('admin.kategori-survey.update', $kategori), [
                'survey_id' => $survey->id,
                'nama_kategori' => 'Kenyamanan Kelas',
                'deskripsi' => 'Penilaian kenyamanan ruang kelas',
            ])
            ->assertRedirect(route('admin.kategori-survey.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('kategori_surveys', [
            'id' => $kategori->id,
            'nama_kategori' => 'Kenyamanan Kelas',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.kategori-survey.destroy', $kategori))
            ->assertRedirect(route('admin.kategori-survey.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseMissing('kategori_surveys', ['id' => $kategori->id]);
    }

    public function test_kategori_survey_rejects_duplicate_name_in_same_survey(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $survey = Survey::create(['judul' => 'Survey A', 'status' => Survey::STATUS_AKTIF]);

        KategoriSurvey::create([
            'survey_id' => $survey->id,
            'nama_kategori' => 'Pelayanan',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.kategori-survey.create'))
            ->post(route('admin.kategori-survey.store'), [
                'survey_id' => $survey->id,
                'nama_kategori' => 'Pelayanan',
            ])
            ->assertRedirect(route('admin.kategori-survey.create'))
            ->assertSessionHasErrors('nama_kategori');
    }

    public function test_kategori_survey_stores_and_displays_emoji_scale(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $survey = Survey::create(['judul' => 'Evaluasi Karakter Siswa Mingguan', 'status' => Survey::STATUS_AKTIF]);

        $this->actingAs($admin)
            ->post(route('admin.kategori-survey.store'), [
                'survey_id' => $survey->id,
                'nama_kategori' => 'Kedisiplinan & Kejujuran',
                'skala_emoji' => [
                    1 => ['emoji' => '😞', 'label' => 'Sangat Buruk'],
                    2 => ['emoji' => '😐', 'label' => 'Buruk'],
                    3 => ['emoji' => '😊', 'label' => 'Baik'],
                    4 => ['emoji' => '🌟', 'label' => 'Sangat Baik'],
                ],
            ])
            ->assertRedirect(route('admin.kategori-survey.index'))
            ->assertSessionHas('toast_success');

        $this->actingAs($admin)
            ->get(route('admin.kategori-survey.index'))
            ->assertOk()
            ->assertSee('Skala Emoji & Nilai (1 - 4)')
            ->assertSee('1: Sangat Buruk')
            ->assertSee('2: Buruk')
            ->assertSee('3: Baik')
            ->assertSee('4: Sangat Baik');
    }

    public function test_admin_can_crud_pertanyaan_survey(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $survey = Survey::create(['judul' => 'Evaluasi Karakter', 'status' => Survey::STATUS_AKTIF]);
        $kategori = KategoriSurvey::create([
            'survey_id' => $survey->id,
            'nama_kategori' => 'Kedisiplinan',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.pertanyaan-survey.create'))
            ->assertOk()
            ->assertSee('Kedisiplinan');

        $this->actingAs($admin)
            ->post(route('admin.pertanyaan-survey.store'), [
                'kategori_survey_id' => $kategori->id,
                'pertanyaan' => 'Siswa datang tepat waktu ke sekolah.',
                'urutan' => 1,
                'status' => PertanyaanSurvey::STATUS_AKTIF,
            ])
            ->assertRedirect(route('admin.pertanyaan-survey.index'))
            ->assertSessionHas('toast_success');

        $pertanyaan = PertanyaanSurvey::query()->firstOrFail();
        $this->assertDatabaseHas('pertanyaan_surveys', [
            'id' => $pertanyaan->id,
            'kategori_survey_id' => $kategori->id,
            'pertanyaan' => 'Siswa datang tepat waktu ke sekolah.',
            'urutan' => 1,
            'status' => PertanyaanSurvey::STATUS_AKTIF,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.pertanyaan-survey.index'))
            ->assertOk()
            ->assertSee('Pertanyaan Survey')
            ->assertSee('Siswa datang tepat waktu ke sekolah.');

        $this->actingAs($admin)
            ->put(route('admin.pertanyaan-survey.update', $pertanyaan), [
                'kategori_survey_id' => $kategori->id,
                'pertanyaan' => 'Siswa selalu hadir tepat waktu.',
                'urutan' => 2,
                'status' => PertanyaanSurvey::STATUS_NONAKTIF,
            ])
            ->assertRedirect(route('admin.pertanyaan-survey.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('pertanyaan_surveys', [
            'id' => $pertanyaan->id,
            'pertanyaan' => 'Siswa selalu hadir tepat waktu.',
            'urutan' => 2,
            'status' => PertanyaanSurvey::STATUS_NONAKTIF,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.pertanyaan-survey.destroy', $pertanyaan))
            ->assertRedirect(route('admin.pertanyaan-survey.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseMissing('pertanyaan_surveys', ['id' => $pertanyaan->id]);
    }

    public function test_admin_can_download_template_export_and_import_pertanyaan_survey(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $survey = Survey::create(['judul' => 'Evaluasi Karakter', 'status' => Survey::STATUS_AKTIF]);
        $kategori = KategoriSurvey::create([
            'survey_id' => $survey->id,
            'nama_kategori' => 'Kedisiplinan',
        ]);

        PertanyaanSurvey::create([
            'kategori_survey_id' => $kategori->id,
            'pertanyaan' => 'Siswa datang tepat waktu.',
            'urutan' => 1,
            'status' => PertanyaanSurvey::STATUS_AKTIF,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.pertanyaan-survey.import-template', ['format' => 'csv']))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $this->actingAs($admin)
            ->get(route('admin.pertanyaan-survey.export', ['format' => 'csv']))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertSee('Siswa datang tepat waktu.');

        $csvContent = "Survey,Kategori,Pertanyaan,Urutan,Status\n"
            ."Evaluasi Karakter,Kedisiplinan,\"Siswa memakai seragam rapi.\",2,aktif\n";
        $file = UploadedFile::fake()->createWithContent('pertanyaan.csv', $csvContent);

        $this->actingAs($admin)
            ->post(route('admin.pertanyaan-survey.import.store'), ['file' => $file])
            ->assertRedirect(route('admin.pertanyaan-survey.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('pertanyaan_surveys', [
            'kategori_survey_id' => $kategori->id,
            'pertanyaan' => 'Siswa memakai seragam rapi.',
            'urutan' => 2,
            'status' => PertanyaanSurvey::STATUS_AKTIF,
        ]);
    }

    public function test_non_admin_cannot_access_survey_modules(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)->get(route('admin.survey.index'))->assertForbidden();
        $this->actingAs($guru)->get(route('admin.kategori-survey.index'))->assertForbidden();
        $this->actingAs($guru)->get(route('admin.pertanyaan-survey.index'))->assertForbidden();
    }
}
