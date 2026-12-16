<?php

namespace Tests\Feature\Admin;

use App\Models\Kelas;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\StudentDocumentSubmission;
use App\Models\Tingkat;
use App\Models\User;
use App\Support\StudentSpreadsheetHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_admin_students(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->get(route('admin.students.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_search_filter_and_paginate_students(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tingkat = Tingkat::factory()->create(['kode_tingkat' => 'VII', 'nama_tingkat' => 'Kelas VII']);
        $kelasA = Kelas::factory()->create(['tingkat_id' => $tingkat->id, 'nama_kelas' => 'VII A']);
        $kelasB = Kelas::factory()->create(['tingkat_id' => $tingkat->id, 'nama_kelas' => 'VII B']);

        Student::factory()->withNama('Alya Putri')->create([
            'nama_panggilan' => 'Alya',
            'jenis_kelamin' => 'P',
            'kelas_id' => $kelasA->id,
        ]);

        for ($i = 1; $i <= 10; $i++) {
            Student::factory()->withNama('Zaky Siswa '.str_pad((string) $i, 2, '0', STR_PAD_LEFT))->create([
                'jenis_kelamin' => 'L',
                'kelas_id' => $kelasB->id,
            ]);
        }

        // Page 1 shows 10 out of 11 total -> 2 pages
        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('Data Siswa')
            ->assertSee('Alya Putri')
            ->assertSee('Total:')
            ->assertSee('11')
            ->assertSee('Menampilkan')
            ->assertSee('?page=2');

        // Search by name
        $this->actingAs($admin)
            ->get(route('admin.students.index', ['search' => 'Alya']))
            ->assertOk()
            ->assertSee('Alya Putri')
            ->assertDontSee('Zaky Siswa 01');

        // Filter by kelas & jenis kelamin
        $this->actingAs($admin)
            ->get(route('admin.students.index', ['kelas_id' => $kelasA->id, 'jenis_kelamin' => 'P']))
            ->assertOk()
            ->assertSee('Alya Putri')
            ->assertDontSee('Zaky Siswa 01');
    }

    public function test_admin_can_create_and_update_all_separate_student_pages_and_documents(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tingkat = Tingkat::factory()->create(['kode_tingkat' => 'VII', 'nama_tingkat' => 'Kelas VII']);
        $kelas = Kelas::factory()->create(['tingkat_id' => $tingkat->id, 'nama_kelas' => 'VII A']);
        $docKk = StudentDocument::factory()->create([
            'name' => 'Kartu Keluarga (KK)',
            'max_size_mb' => 2,
            'is_required' => true,
        ]);
        $docKtp = StudentDocument::factory()->create([
            'name' => 'KTP Ayah',
            'max_size_mb' => 1,
            'is_required' => true,
        ]);

        // Create page
        $this->actingAs($admin)
            ->get(route('admin.students.create'))
            ->assertOk()
            ->assertSee('Tambah Data Siswa')
            ->assertSee('Keterangan Pribadi Siswa')
            ->assertSee('Keterangan Tempat Tinggal')
            ->assertSee('Keterangan Kesehatan');

        $avatarFile = UploadedFile::fake()->image('siswa.jpg', 200, 200);

        $this->actingAs($admin)
            ->post(route('admin.students.store'), [
                'nisn' => '0135482999',
                'nik' => '3217011203130099',
                'avatar' => $avatarFile,
                'nama' => 'Bima Pratama',
                'nama_panggilan' => 'Bima',
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Cimahi',
                'tanggal_lahir' => '2013-03-12',
                'agama' => 'Islam',
                'kewarganegaraan' => 'Indonesia',
                'anak_ke' => 2,
                'jumlah_saudara_kandung' => 2,
                'jumlah_saudara_tiri' => 0,
                'jumlah_saudara_angkat' => 0,
                'status_anak' => 'Anak Kandung',
                'bahasa_sehari_hari' => 'Indonesia',
                'alamat' => 'Jl. Raya Cipatat No. 10',
                'no_telepon' => '081298765432',
                'tinggal_dengan' => 'Orang Tua',
                'jarak_ke_sekolah_km' => 2.5,
                'golongan_darah' => 'B',
                'penyakit_pernah_diderita' => 'Tidak ada',
                'kelainan_jasmani' => 'Tidak ada',
                'tinggi_badan_cm' => 155,
                'berat_badan_kg' => 46,
                'lingkar_kepala_cm' => 55,
            ])
            ->assertRedirect();

        $student = Student::where('nisn', '0135482999')->firstOrFail();
        $this->assertSame('Bima Pratama', $student->nama);
        $this->assertSame('0135482999', $student->nisn);
        $this->assertSame('3217011203130099', $student->nik);
        $this->assertNotNull($student->user_id);
        $this->assertSame('0135482999@smpn3cipatat.sch.id', $student->user->email);
        $this->assertSame(User::ROLE_SISWA, $student->user->role);
        $this->assertTrue(Hash::check('12032013', $student->user->password));
        $this->assertNotNull($student->avatar);
        Storage::disk('public')->assertExists($student->avatar);

        // Halaman 1: Data Siswa (generate-nipd button, loading spinner, and avatar adjuster visible when empty)
        $editResponse = $this->actingAs($admin)
            ->get(route('admin.students.edit', $student))
            ->assertOk()
            ->assertSee('Bima Pratama')
            ->assertSee('Generate NIPD')
            ->assertSee('generate-nipd-form', false)
            ->assertSee('generate-nipd-spinner', false)
            ->assertSee('Generating...')
            ->assertSee('avatar-adjust-trigger', false)
            ->assertSee('avatar-adjust-modal', false)
            ->assertSee('Pilih gambar terlebih dahulu.')
            ->assertSee('Apakah Anda yakin ingin generate NIPD pada siswa');

        $html = $editResponse->getContent();
        $this->assertLessThan(
            strpos($html, 'id="generate-nipd-btn"'),
            strpos($html, 'id="generate-nipd-form"'),
            'Hidden generate-nipd-form should render before generate-nipd-btn script.'
        );

        $expectedPrefix = now()->format('y').config('school.npsn', '01234');
        $this->actingAs($admin)
            ->post(route('admin.students.generate-nipd', $student))
            ->assertRedirect(route('admin.students.edit', $student))
            ->assertSessionHas('toast_success');

        $student->refresh();
        $this->assertSame($expectedPrefix.'001', $student->nipd);

        // Generate button disappears once NIPD is filled
        $this->actingAs($admin)
            ->get(route('admin.students.edit', $student))
            ->assertOk()
            ->assertDontSee('id="generate-nipd-btn"', false);

        // Halaman 2: Orang Tua & Wali (dropdowns pendidikan & penghasilan)
        $this->actingAs($admin)
            ->get(route('admin.students.parents', $student))
            ->assertOk()
            ->assertSee('Keterangan Tentang Ayah Kandung')
            ->assertSee('Keterangan Tentang Ibu Kandung')
            ->assertSee('Keterangan Tentang Wali')
            ->assertSee('&lt;500 rb', false)
            ->assertSee('2 jt–3,5 jt');

        $this->actingAs($admin)
            ->put(route('admin.students.parents.update', $student), [
                'ayah_nama' => 'Dedi Pratama',
                'ayah_tempat_lahir' => 'Bandung',
                'ayah_tanggal_lahir' => '1980-01-10',
                'ayah_agama' => 'Islam',
                'ayah_pendidikan' => 'D4 / S1',
                'ayah_pekerjaan' => 'Pegawai Swasta',
                'ayah_penghasilan_per_bulan' => '>3,5 jt',
                'ayah_alamat' => 'Jl. Raya Cipatat No. 10',
                'ayah_no_wa' => '081211112222',
                'ayah_status_hidup' => 'Masih Hidup',
                'ibu_nama' => 'Rina Kartika',
                'ibu_pendidikan' => 'SMA / SMK / Sederajat',
                'ibu_penghasilan_per_bulan' => '1 jt–2 jt',
                'ibu_status_hidup' => 'Meninggal Dunia',
                'ibu_tahun_meninggal' => 2022,
                'wali_nama' => 'Surya Pratama',
                'wali_kewarganegaraan' => 'Indonesia',
            ])
            ->assertRedirect(route('admin.students.parents', $student))
            ->assertSessionHas('toast_success');

        // Halaman 3: Riwayat Pendidikan
        $this->actingAs($admin)
            ->get(route('admin.students.education', $student))
            ->assertOk()
            ->assertSee('Pendidikan Sebelumnya')
            ->assertSee('Diterima di Sekolah Ini');

        $this->actingAs($admin)
            ->put(route('admin.students.education.update', $student), [
                'tamatan_sd_mi' => 'SDN 2 Cipatat',
                'tanggal_lulus_sd' => '2026-06-12',
                'nomor_sttb' => 'STTB-001',
                'lama_belajar' => '6 Tahun',
                'pindahan_dari_sekolah' => '',
                'alasan_pindahan' => '',
                'kelas_id' => $kelas->id,
                'tanggal_diterima' => '2026-07-13',
            ])
            ->assertRedirect(route('admin.students.education', $student))
            ->assertSessionHas('toast_success');

        // Halaman 4: Kegemaran & Prestasi
        $this->actingAs($admin)
            ->get(route('admin.students.hobbies', $student))
            ->assertOk()
            ->assertSee('Kegemaran Siswa')
            ->assertSee('Prestasi / Kejuaraan');

        $this->actingAs($admin)
            ->put(route('admin.students.hobbies.update', $student), [
                'kegemaran_kesenian' => 'Gitar Akustik',
                'kegemaran_olahraga' => 'Bulu Tangkis',
                'prestasi_1' => 'Juara 1 Bulu Tangkis Pelajar 2025',
                'prestasi_2' => 'Juara 2 Lomba Cerdas Cermat',
                'prestasi_3' => '',
            ])
            ->assertRedirect(route('admin.students.hobbies', $student))
            ->assertSessionHas('toast_success');

        $student->refresh();
        $this->assertSame('Dedi Pratama', $student->ayah_nama);
        $this->assertSame(2022, $student->ibu_tahun_meninggal);
        $this->assertSame($kelas->id, $student->kelas_id);
        $this->assertSame('Juara 1 Bulu Tangkis Pelajar 2025', $student->prestasi_1);

        // Halaman 5: Berkas Siswa (Upload + Preview + Size Limit Enforcement + Delete)
        $this->actingAs($admin)
            ->get(route('admin.students.documents', $student))
            ->assertOk()
            ->assertSee('Upload Berkas Siswa')
            ->assertSee('Preview Berkas')
            ->assertSee('Kartu Keluarga (KK)')
            ->assertSee('KTP Ayah');

        // Reject oversized file (> 1 MB for KTP Ayah)
        $tooBigFile = UploadedFile::fake()->create('ktp-ayah.pdf', 1500, 'application/pdf');
        $this->actingAs($admin)
            ->post(route('admin.students.documents.store', $student), [
                'student_document_id' => $docKtp->id,
                'file' => $tooBigFile,
            ])
            ->assertSessionHasErrors('file');

        // Upload valid image for KK
        $kkFile = UploadedFile::fake()->image('kk.jpg', 400, 300);
        $this->actingAs($admin)
            ->post(route('admin.students.documents.store', $student), [
                'student_document_id' => $docKk->id,
                'file' => $kkFile,
            ])
            ->assertRedirect(route('admin.students.documents', $student))
            ->assertSessionHas('toast_success');

        $submission = StudentDocumentSubmission::where('student_id', $student->id)
            ->where('student_document_id', $docKk->id)
            ->firstOrFail();

        Storage::disk('local')->assertExists($submission->file_path);

        // Preview file endpoint works
        $this->actingAs($admin)
            ->get(route('admin.students.documents.file', [$student, $submission]))
            ->assertOk();

        // Deleting student cleans up uploaded files and avatar
        $storedPath = $submission->file_path;
        $storedAvatar = $student->avatar;
        $this->actingAs($admin)
            ->delete(route('admin.students.destroy', $student))
            ->assertRedirect(route('admin.students.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseMissing('students', ['id' => $student->id]);
        Storage::disk('local')->assertMissing($storedPath);
        Storage::disk('public')->assertMissing($storedAvatar);
    }

    public function test_nipd_sequence_increments_and_yatim_piatu_locks_parent_status_while_keeping_fields_editable(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $prefix = now()->format('y').config('school.npsn', '01234');

        $firstStudent = Student::factory()->create(['nipd' => $prefix.'001']);
        $yatimStudent = Student::factory()->withNama('Rafi Yatim')->create([
            'status_anak' => 'Yatim',
            'ayah_status_hidup' => 'Meninggal Dunia',
        ]);
        $yatimPiatuStudent = Student::factory()->withNama('Sari Yatim Piatu')->create([
            'status_anak' => 'Yatim Piatu',
            'ayah_status_hidup' => 'Meninggal Dunia',
            'ibu_status_hidup' => 'Meninggal Dunia',
        ]);

        // Second NIPD generated is 002
        $this->actingAs($admin)
            ->post(route('admin.students.generate-nipd', $yatimStudent))
            ->assertRedirect(route('admin.students.edit', $yatimStudent));

        $this->assertSame($prefix.'002', $yatimStudent->fresh()->nipd);

        // Yatim locks father status to Meninggal Dunia in UI, still allows filling father details
        $this->actingAs($admin)
            ->get(route('admin.students.parents', $yatimStudent))
            ->assertOk()
            ->assertSee('Terkunci otomatis karena status anak: Yatim.');

        // Even if someone posts ayah_status_hidup = 'Masih Hidup', backend keeps it Meninggal Dunia while saving other fields
        $this->actingAs($admin)
            ->put(route('admin.students.parents.update', $yatimStudent), [
                'ayah_nama' => 'Alm. Bapak Rafi',
                'ayah_pendidikan' => 'SMP / Sederajat',
                'ayah_pekerjaan' => 'Buruh',
                'ayah_penghasilan_per_bulan' => '500 rb–1 jt',
                'ayah_status_hidup' => 'Masih Hidup',
                'ayah_tahun_meninggal' => 2021,
                'ibu_nama' => 'Ibu Rafi',
                'ibu_status_hidup' => 'Masih Hidup',
            ])
            ->assertRedirect(route('admin.students.parents', $yatimStudent));

        $yatimStudent->refresh();
        $this->assertSame('Alm. Bapak Rafi', $yatimStudent->ayah_nama);
        $this->assertSame('Meninggal Dunia', $yatimStudent->ayah_status_hidup);
        $this->assertSame(2021, $yatimStudent->ayah_tahun_meninggal);
        $this->assertSame('Masih Hidup', $yatimStudent->ibu_status_hidup);

        // Yatim Piatu locks both father & mother statuses while allowing both names/fields to be filled
        $this->actingAs($admin)
            ->put(route('admin.students.parents.update', $yatimPiatuStudent), [
                'ayah_nama' => 'Alm. Ayah Sari',
                'ayah_status_hidup' => 'Masih Hidup',
                'ibu_nama' => 'Almh. Ibu Sari',
                'ibu_status_hidup' => 'Masih Hidup',
            ])
            ->assertRedirect(route('admin.students.parents', $yatimPiatuStudent));

        $yatimPiatuStudent->refresh();
        $this->assertSame('Alm. Ayah Sari', $yatimPiatuStudent->ayah_nama);
        $this->assertSame('Almh. Ibu Sari', $yatimPiatuStudent->ibu_nama);
        $this->assertSame('Meninggal Dunia', $yatimPiatuStudent->ayah_status_hidup);
        $this->assertSame('Meninggal Dunia', $yatimPiatuStudent->ibu_status_hidup);
    }

    public function test_generate_nipd_is_rate_limited_against_spam(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $students = Student::factory()->count(6)->create(['nipd' => null]);

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($admin)
                ->post(route('admin.students.generate-nipd', $students[$i]))
                ->assertRedirect(route('admin.students.edit', $students[$i]))
                ->assertSessionHas('toast_success');
        }

        // 6th request within 1 minute is blocked by rate limiter
        $this->actingAs($admin)
            ->from(route('admin.students.edit', $students[5]))
            ->post(route('admin.students.generate-nipd', $students[5]))
            ->assertRedirect(route('admin.students.edit', $students[5]))
            ->assertSessionHas('toast_error');

        $this->assertNull($students[5]->fresh()->nipd);
    }

    public function test_admin_can_filter_by_tingkat_and_kelas_and_see_gender_counts(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tingkat7 = Tingkat::factory()->create(['kode_tingkat' => 'VII', 'nama_tingkat' => 'Kelas VII']);
        $tingkat8 = Tingkat::factory()->create(['kode_tingkat' => 'VIII', 'nama_tingkat' => 'Kelas VIII']);
        $kelas7A = Kelas::factory()->create(['tingkat_id' => $tingkat7->id, 'nama_kelas' => 'VII A']);
        $kelas7B = Kelas::factory()->create(['tingkat_id' => $tingkat7->id, 'nama_kelas' => 'VII B']);
        $kelas8A = Kelas::factory()->create(['tingkat_id' => $tingkat8->id, 'nama_kelas' => 'VIII A']);

        Student::factory()->withNama('Siswa 7A L1')->create(['kelas_id' => $kelas7A->id, 'jenis_kelamin' => 'L']);
        Student::factory()->withNama('Siswa 7A P1')->create(['kelas_id' => $kelas7A->id, 'jenis_kelamin' => 'P']);
        Student::factory()->withNama('Siswa 7B P2')->create(['kelas_id' => $kelas7B->id, 'jenis_kelamin' => 'P']);
        Student::factory()->withNama('Siswa 8A L2')->create(['kelas_id' => $kelas8A->id, 'jenis_kelamin' => 'L']);

        // All students: Total Siswa = 4, L = 2, P = 2
        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('Total Siswa = 4')
            ->assertSee('L = 2')
            ->assertSee('P = 2');

        // Filter by Tingkat VII: Total Siswa = 3, L = 1, P = 2
        $this->actingAs($admin)
            ->get(route('admin.students.index', ['tingkat_id' => $tingkat7->id]))
            ->assertOk()
            ->assertSee('Siswa 7A L1')
            ->assertSee('Siswa 7B P2')
            ->assertDontSee('Siswa 8A L2')
            ->assertSee('Total Siswa = 3')
            ->assertSee('L = 1')
            ->assertSee('P = 2');

        // Filter by Kelas VII A: Total Siswa = 2, L = 1, P = 1
        $this->actingAs($admin)
            ->get(route('admin.students.index', ['tingkat_id' => $tingkat7->id, 'kelas_id' => $kelas7A->id]))
            ->assertOk()
            ->assertSee('Siswa 7A L1')
            ->assertSee('Siswa 7A P1')
            ->assertDontSee('Siswa 7B P2')
            ->assertSee('Total Siswa = 2')
            ->assertSee('L = 1')
            ->assertSee('P = 1');
    }

    public function test_admin_can_export_and_import_students_as_xlsx_and_csv(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tingkat = Tingkat::factory()->create(['kode_tingkat' => 'VII', 'nama_tingkat' => 'Kelas VII']);
        $kelas = Kelas::factory()->create(['tingkat_id' => $tingkat->id, 'nama_kelas' => 'VII A']);

        Student::factory()->withNama('Siswa Ekspor')->create([
            'nisn' => '0130000001',
            'nik' => '3217010101130001',
            'jenis_kelamin' => 'P',
            'kelas_id' => $kelas->id,
        ]);

        // Export CSV respects filter
        $csvResponse = $this->actingAs($admin)
            ->get(route('admin.students.export', ['format' => 'csv', 'tingkat_id' => $tingkat->id]));
        $csvResponse->assertOk();
        $this->assertStringContainsString('Siswa Ekspor', $csvResponse->getContent());

        // Export XLSX & Template XLSX succeed
        $this->actingAs($admin)
            ->get(route('admin.students.export', ['format' => 'xlsx']))
            ->assertOk();

        $templateResponse = $this->actingAs($admin)
            ->get(route('admin.students.import-template', ['format' => 'csv']))
            ->assertOk();
        $this->assertStringContainsString('NIK', $templateResponse->getContent());

        $this->actingAs($admin)
            ->get(route('admin.students.import-template', ['format' => 'xlsx']))
            ->assertOk();

        // Import page renders with collapsible columns, real-time progress, duplicate modal, and error/success panels
        $this->actingAs($admin)
            ->get(route('admin.students.import'))
            ->assertOk()
            ->assertSee('Import Data Siswa')
            ->assertSee('Template Excel (.xlsx)')
            ->assertSee('data-prepare-url', false)
            ->assertSee('data-process-url', false)
            ->assertSee('data-report-url', false)
            ->assertSee('import-progress-bar', false)
            ->assertSee('import-stat-processed', false)
            ->assertSee('toggle-supported-columns-btn', false)
            ->assertSee('supported-columns-panel', false)
            ->assertSee('openColumns: false', false)
            ->assertSee('import-loading-banner', false)
            ->assertSee('import-submit-spinner', false)
            ->assertSee('duplicate-conflict-modal', false)
            ->assertSee('duplicate-apply-all-checkbox', false)
            ->assertSee('duplicate-skip-btn', false)
            ->assertSee('duplicate-retry-btn', false)
            ->assertSee('duplicate-cancel-btn', false)
            ->assertSee('copy-error-list-btn', false)
            ->assertSee('download-error-excel-btn', false)
            ->assertSee('download-success-excel-btn', false)
            ->assertSee('close-success-panel-btn', false)
            ->assertSee('Mengimpor Data...');

        // Import XLSX: 1 duplicate NISN (skipped) + 1 valid new Yatim student
        $xlsxPath = StudentSpreadsheetHelper::createXlsxFile([
            ['NISN', 'NIK', 'Nama Lengkap', 'Jenis Kelamin (L/P)', 'Kelas', 'Status Anak', 'Tanggal Lahir (YYYY-MM-DD)'],
            ['0130000001', '3217010101139999', 'Siswa Duplikat NISN', 'P', 'VII A', 'Anak Kandung', '2013-02-01'],
            ['0130000002', '3217010101130002', 'Siswa Impor Baru', 'Laki-laki', 'VII A', 'Yatim', '2013-08-17'],
        ]);

        $uploadedXlsx = new UploadedFile(
            $xlsxPath,
            'data-siswa.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->actingAs($admin)
            ->post(route('admin.students.import.store'), ['file' => $uploadedXlsx])
            ->assertRedirect(route('admin.students.index'))
            ->assertSessionHas('toast_success');

        @unlink($xlsxPath);

        $existing = Student::where('nisn', '0130000001')->firstOrFail();
        $this->assertSame('Siswa Ekspor', $existing->nama);

        $created = Student::where('nisn', '0130000002')->firstOrFail();
        $this->assertSame('3217010101130002', $created->nik);
        $this->assertSame('Siswa Impor Baru', $created->nama);
        $this->assertSame('L', $created->jenis_kelamin);
        $this->assertSame($kelas->id, $created->kelas_id);
        $this->assertSame('Meninggal Dunia', $created->ayah_status_hidup);

        // Import CSV with all 4 required columns
        $csvFile = UploadedFile::fake()->createWithContent(
            'siswa.csv',
            "nisn,nik,nama,tanggal_lahir,jenis_kelamin,kelas\n0130000003,3217010101130003,Siswa CSV Satu,2013-04-10,P,VII A\n"
        );

        $this->actingAs($admin)
            ->post(route('admin.students.import.store'), ['file' => $csvFile])
            ->assertRedirect(route('admin.students.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('users', [
            'name' => 'Siswa CSV Satu',
            'email' => '0130000003@smpn3cipatat.sch.id',
            'role' => User::ROLE_SISWA,
        ]);
        $csvStudent = Student::where('nisn', '0130000003')->firstOrFail();
        $this->assertSame('3217010101130003', $csvStudent->nik);
        $this->assertSame('P', $csvStudent->jenis_kelamin);
        $this->assertSame($kelas->id, $csvStudent->kelas_id);
        $this->assertTrue(Hash::check('10042013', $csvStudent->user->password));
    }

    public function test_bulk_import_handles_large_multi_chunk_xlsx_and_in_file_duplicates_efficiently(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tingkat = Tingkat::factory()->create(['kode_tingkat' => 'VII', 'nama_tingkat' => 'Kelas VII']);
        $kelas = Kelas::factory()->create(['tingkat_id' => $tingkat->id, 'nama_kelas' => 'VII A']);

        // 300 rows (exceeds 250-row chunk size) + 1 in-file duplicate NISN (safely skipped)
        $rows = [['nisn', 'nik', 'nama', 'tanggal_lahir', 'jenis_kelamin', 'kelas']];
        for ($i = 1; $i <= 300; $i++) {
            $rows[] = [
                '01400'.str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                '32170200000'.str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                'Siswa Massal '.$i,
                '2013-05-14',
                $i % 2 === 0 ? 'P' : 'L',
                'VII A',
            ];
        }
        $rows[] = ['0140000001', '3217020000099999', 'Siswa Massal 1 Duplikat', '2013-05-14', 'L', 'VII A'];

        $xlsxPath = StudentSpreadsheetHelper::createXlsxFile($rows);
        $uploadedXlsx = new UploadedFile(
            $xlsxPath,
            'massal-300.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->actingAs($admin)
            ->post(route('admin.students.import.store'), ['file' => $uploadedXlsx])
            ->assertRedirect(route('admin.students.index'))
            ->assertSessionHas('toast_success');

        @unlink($xlsxPath);

        $this->assertSame(300, Student::where('kelas_id', $kelas->id)->count());
        $this->assertDatabaseHas('students', [
            'nisn' => '0140000001',
        ]);
        $this->assertDatabaseHas('users', [
            'name' => 'Siswa Massal 1',
            'email' => '0140000001@smpn3cipatat.sch.id',
            'role' => User::ROLE_SISWA,
        ]);
    }

    public function test_real_time_chunked_ajax_import_processes_chunks_and_enforces_ownership(): void
    {
        Storage::fake('local');

        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $otherAdmin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tingkat = Tingkat::factory()->create(['kode_tingkat' => 'VII', 'nama_tingkat' => 'Kelas VII']);
        $kelas = Kelas::factory()->create(['tingkat_id' => $tingkat->id, 'nama_kelas' => 'VII A']);

        // 225 valid rows -> 2 chunks (200 + 25), plus 1 error row without nama
        $rows = [['nisn', 'nik', 'nama', 'tanggal_lahir', 'jenis_kelamin', 'kelas']];
        for ($i = 1; $i <= 225; $i++) {
            $rows[] = [
                '01500'.str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                '32170300000'.str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                'Siswa Realtime '.$i,
                '2013-06-20',
                $i % 2 === 0 ? 'P' : 'L',
                'VII A',
            ];
        }
        $rows[] = ['0150099999', '3217030000099999', '', '2013-06-20', 'L', 'VII A'];

        $xlsxPath = StudentSpreadsheetHelper::createXlsxFile($rows);
        $uploadedXlsx = new UploadedFile(
            $xlsxPath,
            'realtime-225.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $prepareResponse = $this->actingAs($admin)
            ->postJson(route('admin.students.import.prepare'), ['file' => $uploadedXlsx])
            ->assertOk()
            ->assertJson([
                'total_rows' => 225,
                'total_chunks' => 2,
                'errors_count' => 1,
            ]);

        @unlink($xlsxPath);

        $token = $prepareResponse->json('token');
        $this->assertNotEmpty($token);

        // Another admin cannot hijack or process this session
        $this->actingAs($otherAdmin)
            ->postJson(route('admin.students.import.process'), [
                'token' => $token,
            ])
            ->assertForbidden();

        // Batch 0 (200 rows)
        $this->actingAs($admin)
            ->postJson(route('admin.students.import.process'), [
                'token' => $token,
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'processing',
                'processed' => 200,
                'created' => 200,
                'created_total' => 200,
                'done' => false,
            ]);

        // Batch 1 (remaining 25 rows)
        $finalRes = $this->actingAs($admin)
            ->postJson(route('admin.students.import.process'), [
                'token' => $token,
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'done',
                'processed' => 25,
                'created' => 25,
                'created_total' => 225,
                'errors_count' => 1,
                'done' => true,
            ]);

        $this->assertCount(1, $finalRes->json('error_rows'));
        $this->assertSame(225, Student::where('kelas_id', $kelas->id)->count());
        $this->assertFalse(Storage::disk('local')->exists('imports/students/'.$token.'/manifest.json'));
    }

    public function test_import_validation_rejects_rows_missing_required_fields_and_downloads_error_report(): void
    {
        Storage::fake('local');

        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tingkat = Tingkat::factory()->create(['kode_tingkat' => 'VII', 'nama_tingkat' => 'Kelas VII']);
        Kelas::factory()->create(['tingkat_id' => $tingkat->id, 'nama_kelas' => 'VII A']);

        // Missing required header columns (no nik / tanggal_lahir) -> 422
        $badHeaderCsv = UploadedFile::fake()->createWithContent(
            'bad-header.csv',
            "nisn,nama,kelas\n0160000001,Siswa Header Kurang,VII A\n"
        );

        $this->actingAs($admin)
            ->postJson(route('admin.students.import.prepare'), ['file' => $badHeaderCsv])
            ->assertStatus(422)
            ->assertSee('NIK (nik)');

        // Valid headers, mix of valid row, empty/invalid tanggal_lahir rows (fallback Password123), and rows missing nisn / nama / nik
        $csvContent = implode("\n", [
            'nisn,nik,nama,tanggal_lahir,kelas',
            '0160000001,3217040000000001,Siswa Valid Satu,2013-07-01,VII A',
            ',3217040000000002,Tanpa NISN,2013-07-02,VII A',
            '0160000003,,Tanpa NIK,2013-07-03,VII A',
            '0160000004,3217040000000004,,2013-07-04,VII A',
            '0160000005,3217040000000005,Tanpa Tgl Lahir,,VII A',
            '0160000006,3217040000000006,Format Tgl Salah,bukan-tanggal,VII A',
        ]);
        $mixedCsv = UploadedFile::fake()->createWithContent('mixed.csv', $csvContent);

        $prepareRes = $this->actingAs($admin)
            ->postJson(route('admin.students.import.prepare'), ['file' => $mixedCsv])
            ->assertOk()
            ->assertJson([
                'total_rows' => 3,
                'errors_count' => 3,
            ]);

        $token = $prepareRes->json('token');

        $processRes = $this->actingAs($admin)
            ->postJson(route('admin.students.import.process'), ['token' => $token])
            ->assertOk()
            ->assertJson([
                'status' => 'done',
                'done' => true,
                'created_total' => 3,
                'errors_count' => 3,
            ]);

        $errorRows = $processRes->json('error_rows');
        $this->assertCount(3, $errorRows);
        $this->assertDatabaseHas('students', ['nisn' => '0160000001', 'nik' => '3217040000000001']);
        $this->assertDatabaseHas('students', ['nisn' => '0160000005', 'tanggal_lahir' => null]);
        $this->assertDatabaseHas('students', ['nisn' => '0160000006', 'tanggal_lahir' => null]);
        $this->assertDatabaseMissing('students', ['nik' => '3217040000000002']);
        $this->assertDatabaseMissing('students', ['nisn' => '0160000003']);

        $noDobUser = User::where('email', '0160000005@smpn3cipatat.sch.id')->firstOrFail();
        $badDobUser = User::where('email', '0160000006@smpn3cipatat.sch.id')->firstOrFail();
        $this->assertTrue(Hash::check('Password123', $noDobUser->password));
        $this->assertTrue(Hash::check('Password123', $badDobUser->password));

        // Download Excel error report
        $reportRes = $this->actingAs($admin)
            ->post(route('admin.students.import.report'), [
                'type' => 'errors',
                'rows' => $errorRows,
            ])
            ->assertOk();

        $this->assertStringContainsString(
            'data-error-import-siswa.xlsx',
            (string) $reportRes->headers->get('content-disposition')
        );
    }

    public function test_interactive_import_duplicate_check_supports_skip_apply_all_retry_and_cancel(): void
    {
        Storage::fake('local');

        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tingkat = Tingkat::factory()->create(['kode_tingkat' => 'VII', 'nama_tingkat' => 'Kelas VII']);
        Kelas::factory()->create(['tingkat_id' => $tingkat->id, 'nama_kelas' => 'VII A']);

        $existingA = Student::factory()->withNama('Siswa Terdaftar Satu')->create([
            'nisn' => '0170000001',
            'nik' => '3217050000000001',
        ]);
        $existingB = Student::factory()->withNama('Siswa Terdaftar Dua')->create([
            'nisn' => '0170000099',
            'nik' => '3217050000000002',
        ]);

        // Flow 1: Retry when still duplicate -> same popup, Retry after resolved -> continues & inserts
        $csvRetry = UploadedFile::fake()->createWithContent('retry-flow.csv', implode("\n", [
            'nisn,nik,nama,tanggal_lahir,kelas',
            '0170000010,3217050000000010,Siswa Lolos Sebelum Konflik,2013-01-10,VII A',
            '0170000001,3217050000000099,Siswa Konflik NISN,2013-01-11,VII A',
            '0170000011,3217050000000011,Siswa Setelah Konflik,2013-01-12,VII A',
        ]));

        $prep1 = $this->actingAs($admin)
            ->postJson(route('admin.students.import.prepare'), ['file' => $csvRetry])
            ->assertOk();
        $token1 = $prep1->json('token');

        // First call inserts row 1 ("Siswa Lolos Sebelum Konflik") and pauses on row 2 duplicate NISN
        $pause1 = $this->actingAs($admin)
            ->postJson(route('admin.students.import.process'), ['token' => $token1])
            ->assertOk()
            ->assertJson([
                'status' => 'duplicate',
                'done' => false,
                'created_total' => 1,
            ]);
        $this->assertStringContainsString(
            'NISN dengan nomor 0170000001 atas nama Siswa Terdaftar Satu sudah terdaftar di sistem.',
            (string) $pause1->json('duplicate.message')
        );

        // Retry while duplicate still exists -> popup appears again!
        $pauseRetrySame = $this->actingAs($admin)
            ->postJson(route('admin.students.import.process'), [
                'token' => $token1,
                'resolution' => 'retry',
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'duplicate',
                'done' => false,
            ]);
        $this->assertStringContainsString('0170000001', (string) $pauseRetrySame->json('duplicate.message'));

        // Conflict removed in system -> Retry succeeds and completes remaining rows!
        $existingA->delete();
        $this->actingAs($admin)
            ->postJson(route('admin.students.import.process'), [
                'token' => $token1,
                'resolution' => 'retry',
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'done',
                'done' => true,
                'created_total' => 3,
            ]);

        $this->assertDatabaseHas('students', ['nisn' => '0170000010']);
        $this->assertDatabaseHas('students', ['nisn' => '0170000001']);
        $this->assertDatabaseHas('users', [
            'email' => '0170000001@smpn3cipatat.sch.id',
            'name' => 'Siswa Konflik NISN',
        ]);
        $this->assertDatabaseHas('students', ['nisn' => '0170000011']);

        // Flow 2: Skip + Lakukan ke semua (apply_to_all), and Cancel keeping inserted rows + downloadable success list
        $csvSkipCancel = UploadedFile::fake()->createWithContent('skip-cancel.csv', implode("\n", [
            'nisn,nik,nama,tanggal_lahir,kelas',
            '0170000020,3217050000000020,Siswa Masuk Awal,2013-02-10,VII A',
            '0170000088,3217050000000002,Siswa Konflik NIK Satu,2013-02-11,VII A',
            '0170000021,3217050000000021,Siswa Masuk Tengah,2013-02-12,VII A',
            '0170000001,3217050000000088,Siswa Konflik NISN Lanjutan,2013-02-13,VII A',
        ]));

        $prep2 = $this->actingAs($admin)
            ->postJson(route('admin.students.import.prepare'), ['file' => $csvSkipCancel])
            ->assertOk();
        $token2 = $prep2->json('token');

        // Pauses on row 2 (duplicate NIK matching existingB)
        $pauseNik = $this->actingAs($admin)
            ->postJson(route('admin.students.import.process'), ['token' => $token2])
            ->assertOk()
            ->assertJson([
                'status' => 'duplicate',
                'created_total' => 1,
            ]);
        $this->assertStringContainsString(
            'NIK dengan nomor 3217050000000002 atas nama Siswa Terdaftar Dua sudah terdaftar di sistem.',
            (string) $pauseNik->json('duplicate.message')
        );

        // Cancel right at pause -> row 1 ("Siswa Masuk Awal") stays in DB, returns success_rows!
        $cancelRes = $this->actingAs($admin)
            ->postJson(route('admin.students.import.process'), [
                'token' => $token2,
                'resolution' => 'cancel',
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'cancelled',
                'done' => true,
                'created_total' => 1,
            ]);

        $successRows = $cancelRes->json('success_rows');
        $this->assertCount(1, $successRows);
        $this->assertSame('Siswa Masuk Awal', $successRows[0]['nama']);
        $this->assertDatabaseHas('students', ['nisn' => '0170000020']);
        $this->assertDatabaseMissing('students', ['nisn' => '0170000021']);
        $this->assertFalse(Storage::disk('local')->exists('imports/students/'.$token2.'/manifest.json'));

        // Download Excel for successfully imported rows after cancel
        $successReport = $this->actingAs($admin)
            ->post(route('admin.students.import.report'), [
                'type' => 'success',
                'rows' => $successRows,
            ])
            ->assertOk();
        $this->assertStringContainsString(
            'data-berhasil-import-siswa.xlsx',
            (string) $successReport->headers->get('content-disposition')
        );

        // Flow 3: Skip with apply_to_all = true skips ALL remaining duplicates without pausing again
        $csvApplyAll = UploadedFile::fake()->createWithContent('apply-all.csv', implode("\n", [
            'nisn,nik,nama,tanggal_lahir,kelas',
            '0170000088,3217050000000002,Duplikat Pertama,2013-03-01,VII A',
            '0170000030,3217050000000030,Siswa Valid ApplyAll,2013-03-02,VII A',
            '0170000001,3217050000000077,Duplikat Kedua Otomatis Skip,2013-03-03,VII A',
        ]));

        $prep3 = $this->actingAs($admin)
            ->postJson(route('admin.students.import.prepare'), ['file' => $csvApplyAll])
            ->assertOk();
        $token3 = $prep3->json('token');

        $this->actingAs($admin)
            ->postJson(route('admin.students.import.process'), ['token' => $token3])
            ->assertOk()
            ->assertJson(['status' => 'duplicate']);

        $this->actingAs($admin)
            ->postJson(route('admin.students.import.process'), [
                'token' => $token3,
                'resolution' => 'skip',
                'apply_to_all' => true,
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'done',
                'done' => true,
                'created_total' => 1,
                'skipped_total' => 2,
            ]);

        $this->assertDatabaseHas('students', ['nisn' => '0170000030']);
        $this->assertDatabaseHas('users', [
            'email' => '0170000030@smpn3cipatat.sch.id',
            'name' => 'Siswa Valid ApplyAll',
        ]);
    }

    public function test_export_template_and_import_support_daftar_peserta_didik_layout_roundtrip(): void
    {
        Storage::fake('local');

        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create([
            'name' => 'Admin TU',
            'email' => 'admin.tu@tusmp.sch.id',
        ]);
        $tingkat = Tingkat::factory()->create(['kode_tingkat' => 'VII', 'nama_tingkat' => 'Kelas VII']);
        $kelas = Kelas::factory()->create(['tingkat_id' => $tingkat->id, 'nama_kelas' => 'VII A']);

        $student = Student::factory()->withNama('Siswa Layout Baru')->create([
            'nipd' => '2601234001',
            'jenis_kelamin' => 'L',
            'nisn' => '0180000001',
            'tempat_lahir' => 'Bandung Barat',
            'tanggal_lahir' => '2013-09-15',
            'nik' => '3217061509130001',
            'no_kk' => '3217061001100001',
            'no_registrasi_akta_lahir' => '3217-LT-15092013-0001',
            'agama' => 'Islam',
            'alamat' => 'Kp. Merdeka',
            'rt' => '003',
            'rw' => '005',
            'dusun' => 'Mekarsari',
            'kelurahan' => 'Cipatat',
            'kecamatan' => 'Cipatat',
            'kode_pos' => '40554',
            'tinggal_dengan' => 'Orang Tua',
            'alat_transportasi' => 'Sepeda Motor',
            'no_telepon' => '081222333444',
            'email' => 'layout.baru@example.com',
            'penerima_kip' => true,
            'nomor_kip' => 'KIP-2026-001',
            'nama_di_kip' => 'Siswa Layout Baru',
            'layak_pip' => true,
            'alasan_layak_pip' => 'Pemegang KIP Aktif',
            'bank' => 'BRI',
            'nomor_rekening_bank' => '1234-5678-9012',
            'rekening_atas_nama' => 'Siswa Layout Baru',
            'ayah_nama' => 'Hendra Wijaya',
            'ayah_nik' => '3217060101780001',
            'ayah_tahun_lahir' => 1978,
            'ayah_pendidikan' => 'SMA / SMK / Sederajat',
            'ayah_pekerjaan' => 'Wiraswasta',
            'ayah_penghasilan_per_bulan' => '1 jt–2 jt',
            'ibu_nama' => 'Siti Rahma',
            'ibu_nik' => '3217060101820002',
            'ibu_tahun_lahir' => 1982,
            'ibu_pendidikan' => 'D4 / S1',
            'ibu_pekerjaan' => 'Guru',
            'ibu_penghasilan_per_bulan' => '2 jt–3,5 jt',
            'wali_nama' => 'Bambang W',
            'wali_nik' => '3217060101750003',
            'wali_tahun_lahir' => 1975,
            'tamatan_sd_mi' => 'SDN 1 Cipatat',
            'nomor_sttb' => 'DN-02/123456',
            'kelainan_jasmani' => 'Tidak ada',
            'anak_ke' => 2,
            'berat_badan_kg' => 44.5,
            'tinggi_badan_cm' => 153.0,
            'lingkar_kepala_cm' => 54.0,
            'jumlah_saudara_kandung' => 1,
            'jarak_ke_sekolah_km' => 2.5,
            'kelas_id' => $kelas->id,
        ]);

        // Verify CSV export follows exact 66-column 2-row merged Dapodik header format
        $csvExport = $this->actingAs($admin)
            ->get(route('admin.students.export', ['format' => 'csv']))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Daftar Peserta Didik', $csvExport);
        $this->assertStringContainsString((string) config('school.name'), $csvExport);
        $this->assertStringContainsString('Tanggal Unduh:', $csvExport);
        $this->assertStringContainsString('Pengunduh: Admin TU(admin.tu@tusmp.sch.id)', $csvExport);
        $this->assertStringContainsString('No,Nama,NIPD,JK,NISN,"Tempat Lahir","Tanggal Lahir",NIK,Agama,Alamat,RT,RW,Dusun,Kelurahan,Kecamatan,"Kode Pos","Jenis Tinggal","Alat Transportasi",Telepon,HP,E-Mail,SKHUN,"Penerima KPS","No. KPS","Data Ayah"', $csvExport);
        $this->assertStringContainsString('"Rombel Saat Ini"', $csvExport);
        $this->assertStringContainsString('"No Seri Ijazah"', $csvExport);

        // Verify XLSX export parses identically via StudentSpreadsheetHelper::readRows (Row 5 + Row 6 headers, Row 7 data)
        $xlsxBinary = $this->actingAs($admin)
            ->get(route('admin.students.export', ['format' => 'xlsx']))
            ->assertOk()
            ->getFile()
            ->getPathname();

        $parsedRows = StudentSpreadsheetHelper::readRows($xlsxBinary, 'xlsx');
        $this->assertSame('Daftar Peserta Didik', $parsedRows[0][0]);
        $this->assertSame('No', $parsedRows[4][0]);
        $this->assertSame('Nama', $parsedRows[4][1]);
        $this->assertSame('Data Ayah', $parsedRows[4][24]);
        $this->assertSame('Data Ibu', $parsedRows[4][30]);
        $this->assertSame('Data Wali', $parsedRows[4][36]);
        $this->assertSame('Rombel Saat Ini', $parsedRows[4][42]);
        $this->assertSame('Nama', $parsedRows[5][24]);
        $this->assertSame('Tahun Lahir', $parsedRows[5][25]);
        $this->assertSame('Jenjang Pendidikan', $parsedRows[5][26]);
        $this->assertSame('NIK', $parsedRows[5][29]);
        $this->assertSame('1', $parsedRows[6][0]);
        $this->assertSame('Siswa Layout Baru', $parsedRows[6][1]);
        $this->assertSame('Hendra Wijaya', $parsedRows[6][24]);
        $this->assertSame('Siti Rahma', $parsedRows[6][30]);
        $this->assertSame('Bambang W', $parsedRows[6][36]);

        // Delete original student, then re-import the exact exported XLSX file!
        $tempImportCopy = tempnam(sys_get_temp_dir(), 'tusmp_roundtrip_').'.xlsx';
        copy($xlsxBinary, $tempImportCopy);
        $student->delete();

        $uploadedRoundtrip = new UploadedFile(
            $tempImportCopy,
            'daftar-peserta-didik.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $prepare = $this->actingAs($admin)
            ->postJson(route('admin.students.import.prepare'), ['file' => $uploadedRoundtrip])
            ->assertOk()
            ->assertJson([
                'total_rows' => 1,
                'errors_count' => 0,
            ]);

        @unlink($tempImportCopy);

        $this->actingAs($admin)
            ->postJson(route('admin.students.import.process'), ['token' => $prepare->json('token')])
            ->assertOk()
            ->assertJson([
                'status' => 'done',
                'done' => true,
                'created_total' => 1,
            ]);

        $this->assertDatabaseHas('users', [
            'name' => 'Siswa Layout Baru',
            'email' => '0180000001@smpn3cipatat.sch.id',
            'role' => User::ROLE_SISWA,
        ]);
        $this->assertDatabaseHas('students', [
            'nisn' => '0180000001',
            'nik' => '3217061509130001',
            'no_kk' => '3217061001100001',
            'no_registrasi_akta_lahir' => '3217-LT-15092013-0001',
            'rt' => '003',
            'rw' => '005',
            'dusun' => 'Mekarsari',
            'kelurahan' => 'Cipatat',
            'kecamatan' => 'Cipatat',
            'kode_pos' => '40554',
            'tinggal_dengan' => 'Orang Tua',
            'alat_transportasi' => 'Sepeda Motor',
            'no_telepon' => '081222333444',
            'email' => 'layout.baru@example.com',
            'penerima_kip' => true,
            'nomor_kip' => 'KIP-2026-001',
            'nama_di_kip' => 'Siswa Layout Baru',
            'layak_pip' => true,
            'alasan_layak_pip' => 'Pemegang KIP Aktif',
            'bank' => 'BRI',
            'nomor_rekening_bank' => '1234-5678-9012',
            'rekening_atas_nama' => 'Siswa Layout Baru',
            'ayah_nama' => 'Hendra Wijaya',
            'ayah_nik' => '3217060101780001',
            'ayah_tahun_lahir' => 1978,
            'ayah_pendidikan' => 'SMA / SMK / Sederajat',
            'ayah_pekerjaan' => 'Wiraswasta',
            'ayah_penghasilan_per_bulan' => '1 jt–2 jt',
            'ibu_nama' => 'Siti Rahma',
            'ibu_nik' => '3217060101820002',
            'ibu_tahun_lahir' => 1982,
            'ibu_pendidikan' => 'D4 / S1',
            'wali_nama' => 'Bambang W',
            'wali_nik' => '3217060101750003',
            'wali_tahun_lahir' => 1975,
            'tamatan_sd_mi' => 'SDN 1 Cipatat',
            'nomor_sttb' => 'DN-02/123456',
            'anak_ke' => 2,
            'jumlah_saudara_kandung' => 1,
            'jarak_ke_sekolah_km' => 2.5,
            'kelas_id' => $kelas->id,
        ]);
    }

    public function test_student_validation_enforces_safe_sanitization_and_reasonable_bounds(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $student = Student::factory()->create();

        // Reject unsafe characters, malformed IDs, and unrealistic bounds on Halaman 1
        $this->actingAs($admin)
            ->from(route('admin.students.edit', $student))
            ->put(route('admin.students.update', $student), [
                'nisn' => '12345',
                'nik' => '987654321',
                'no_kk' => '112233',
                'nama' => '<script>alert(1)</script>',
                'tanggal_lahir' => '1980-01-01',
                'kode_pos' => '123',
                'tinggi_badan_cm' => 300,
                'berat_badan_kg' => 5,
                'lingkar_kepala_cm' => 120,
                'jarak_ke_sekolah_km' => 500,
                'anak_ke' => 30,
                'email' => 'bukan-email',
            ])
            ->assertRedirect(route('admin.students.edit', $student))
            ->assertSessionHasErrors([
                'nisn',
                'nik',
                'no_kk',
                'nama',
                'tanggal_lahir',
                'kode_pos',
                'tinggi_badan_cm',
                'berat_badan_kg',
                'lingkar_kepala_cm',
                'jarak_ke_sekolah_km',
                'anak_ke',
                'email',
            ]);

        // Valid input with spaces in numeric IDs + KIP disabled clears KIP subfields safely
        $this->actingAs($admin)
            ->put(route('admin.students.update', $student), [
                'nisn' => '0190 000 001',
                'nik' => '3217 0114 0513 0009',
                'no_kk' => '3217-0110-0110-0009',
                'nama' => '  Rina Kartika  ',
                'tanggal_lahir' => '2013-05-14',
                'kode_pos' => '40554',
                'alat_transportasi' => 'Angkutan Umum',
                'email' => 'RINA@EXAMPLE.COM',
                'tinggi_badan_cm' => 152,
                'berat_badan_kg' => 45,
                'lingkar_kepala_cm' => 53,
                'jarak_ke_sekolah_km' => 3.5,
                'anak_ke' => 1,
                'penerima_kip' => '0',
                'nomor_kip' => 'KIP-STALE',
                'nama_di_kip' => 'Stale Name',
                'layak_pip' => '1',
                'alasan_layak_pip' => 'Pemegang PKH',
                'bank' => 'BRI',
                'nomor_rekening_bank' => '0011223344',
                'rekening_atas_nama' => 'Rina Kartika',
            ])
            ->assertRedirect();

        $student->refresh();
        $this->assertSame('0190000001', $student->nisn);
        $this->assertSame('3217011405130009', $student->nik);
        $this->assertSame('3217011001100009', $student->no_kk);
        $this->assertSame('Rina Kartika', $student->nama);
        $this->assertSame('rina@example.com', $student->email);
        $this->assertSame('Angkutan Umum', $student->alat_transportasi);
        $this->assertFalse($student->penerima_kip);
        $this->assertNull($student->nomor_kip);
        $this->assertNull($student->nama_di_kip);
        $this->assertTrue($student->layak_pip);
        $this->assertSame('Pemegang PKH', $student->alasan_layak_pip);

        // Parent NIK & Tahun Lahir bounds validation + auto-fill tahun_lahir from tanggal_lahir
        $this->actingAs($admin)
            ->from(route('admin.students.parents', $student))
            ->put(route('admin.students.parents.update', $student), [
                'ayah_nik' => '12345',
                'ayah_tahun_lahir' => 1899,
            ])
            ->assertSessionHasErrors(['ayah_nik', 'ayah_tahun_lahir']);

        $this->actingAs($admin)
            ->put(route('admin.students.parents.update', $student), [
                'ayah_nama' => 'Dedi Kusuma',
                'ayah_nik' => '3217010101790001',
                'ayah_tanggal_lahir' => '1979-08-12',
                'ibu_nama' => 'Nani Suryani',
                'ibu_nik' => '3217010101830002',
                'ibu_tahun_lahir' => 1983,
            ])
            ->assertRedirect();

        $student->refresh();
        $this->assertSame('3217010101790001', $student->ayah_nik);
        $this->assertSame(1979, $student->ayah_tahun_lahir);
        $this->assertSame('3217010101830002', $student->ibu_nik);
        $this->assertSame(1983, $student->ibu_tahun_lahir);

        // Import validation rejects malformed 5-digit NISN & 8-digit NIK into error_rows, while out-of-range birth date falls back to Password123
        $badFormatCsv = UploadedFile::fake()->createWithContent('bad-format.csv', implode("\n", [
            'nisn,nik,nama,tanggal_lahir',
            '12345,3217011405130001,NISN Pendek,2013-05-14',
            '0190000099,12345678,NIK Pendek,2013-05-14',
            '0190000098,3217011405130098,Tgl Tidak Wajar,1985-01-01',
        ]));

        $this->actingAs($admin)
            ->postJson(route('admin.students.import.prepare'), ['file' => $badFormatCsv])
            ->assertOk()
            ->assertJson([
                'total_rows' => 1,
                'errors_count' => 2,
            ]);
    }

    public function test_import_auto_creates_missing_kelas_from_rombel_saat_ini_with_empty_tingkat(): void
    {
        Storage::fake('local');

        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tingkat7 = Tingkat::factory()->create(['kode_tingkat' => 'VII', 'nama_tingkat' => 'Kelas VII']);
        $existingKelas = Kelas::factory()->create([
            'tingkat_id' => $tingkat7->id,
            'nama_kelas' => 'VII A',
            'jumlah_siswa' => 30,
        ]);

        $csvContent = implode("\n", [
            'NISN,NIK,Nama,Tanggal Lahir,Rombel Saat Ini',
            '0195000001,3217070101130001,Siswa Kelas Lama,2013-01-01,VII A',
            '0195000002,3217070101130002,Siswa Rombel Baru 1,2013-02-02,VIII Unggulan',
            '0195000003,3217070101130003,Siswa Rombel Baru 2,2013-03-03,viii unggulan',
            ',3217070101130004,Siswa Eror Rombel,2013-04-04,Kelas Eror Tidak Dibuat',
        ]);
        $csvFile = UploadedFile::fake()->createWithContent('rombel-auto.csv', $csvContent);

        $prepare = $this->actingAs($admin)
            ->postJson(route('admin.students.import.prepare'), ['file' => $csvFile])
            ->assertOk()
            ->assertJson([
                'total_rows' => 3,
                'errors_count' => 1,
            ]);

        $this->actingAs($admin)
            ->postJson(route('admin.students.import.process'), ['token' => $prepare->json('token')])
            ->assertOk()
            ->assertJson([
                'status' => 'done',
                'done' => true,
                'created_total' => 3,
            ]);

        // New class created with null tingkat_id and student count = 2
        $autoKelas = Kelas::where('nama_kelas', 'VIII Unggulan')->firstOrFail();
        $this->assertNull($autoKelas->tingkat_id);
        $this->assertSame(2, $autoKelas->jumlah_siswa);

        // Failed validation row did NOT create orphan kelas
        $this->assertDatabaseMissing('kelas', ['nama_kelas' => 'Kelas Eror Tidak Dibuat']);

        // Existing class reused without modifying its tingkat_id
        $this->assertSame($tingkat7->id, $existingKelas->fresh()->tingkat_id);

        // Students linked cleanly to both classes
        $this->assertDatabaseHas('students', ['nisn' => '0195000001', 'kelas_id' => $existingKelas->id]);
        $this->assertDatabaseHas('students', ['nisn' => '0195000002', 'kelas_id' => $autoKelas->id]);
        $this->assertDatabaseHas('students', ['nisn' => '0195000003', 'kelas_id' => $autoKelas->id]);

        // Kelas index & edit page render cleanly when tingkat_id is null
        $this->actingAs($admin)
            ->get(route('admin.kelas.index'))
            ->assertOk()
            ->assertSee('VIII Unggulan');

        $this->actingAs($admin)
            ->put(route('admin.kelas.update', $autoKelas), [
                'tingkat_id' => '',
                'nama_kelas' => 'VIII Unggulan A',
                'jumlah_siswa' => 2,
            ])
            ->assertRedirect(route('admin.kelas.index'));

        $this->assertDatabaseHas('kelas', [
            'id' => $autoKelas->id,
            'nama_kelas' => 'VIII Unggulan A',
            'tingkat_id' => null,
        ]);
    }

    public function test_admin_can_delete_all_students_with_two_step_confirmation_and_file_cleanup(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();
        $doc = StudentDocument::factory()->create(['name' => 'KK Test']);

        $avatarPath = UploadedFile::fake()->image('s1.jpg', 100, 100)->store('avatars/students', 'public');
        $docPath = UploadedFile::fake()->create('kk.pdf', 100, 'application/pdf')->store('student-documents/1', 'local');

        $s1 = Student::factory()->create(['avatar' => $avatarPath]);
        $s2 = Student::factory()->create();

        StudentDocumentSubmission::create([
            'student_document_id' => $doc->id,
            'student_id' => $s1->id,
            'file_path' => $docPath,
            'submitted_at' => now(),
        ]);

        // Index shows Hapus Semua button and 2-step alert dialogs
        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('Hapus Semua')
            ->assertSee('delete-all-students-form', false)
            ->assertSee('Hapus semua data siswa?')
            ->assertSee('Konfirmasi Terakhir!');

        // Non-admin cannot destroy all
        $this->actingAs($guru)
            ->delete(route('admin.students.destroy-all'))
            ->assertForbidden();

        // Admin deletes all students and cleans up files
        $this->actingAs($admin)
            ->delete(route('admin.students.destroy-all'))
            ->assertRedirect(route('admin.students.index'))
            ->assertSessionHas('toast_success');

        $this->assertSame(0, Student::count());
        Storage::disk('public')->assertMissing($avatarPath);
        Storage::disk('local')->assertMissing($docPath);

        // Hapus Semua button is hidden when empty, and calling endpoint returns toast_error
        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertDontSee('id="delete-all-students-btn"', false);

        $this->actingAs($admin)
            ->delete(route('admin.students.destroy-all'))
            ->assertRedirect(route('admin.students.index'))
            ->assertSessionHas('toast_error');
    }

    public function test_student_name_role_and_password_sync_to_users_on_create_edit_and_import_and_student_can_login(): void
    {
        Storage::fake('local');

        $this->assertFalse(Schema::hasColumn('students', 'nama'));

        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        // 1. Create via Admin WITHOUT tanggal_lahir -> password defaults to Password123
        $this->actingAs($admin)
            ->post(route('admin.students.store'), [
                'nisn' => '0123456789',
                'nik' => '3217010101130099',
                'nama' => 'Siti Nurhaliza',
                'tanggal_lahir' => '',
            ])
            ->assertRedirect();

        $student = Student::where('nisn', '0123456789')->firstOrFail();
        $this->assertSame('Siti Nurhaliza', $student->nama);
        $this->assertSame('0123456789@smpn3cipatat.sch.id', $student->user->email);
        $this->assertSame(User::ROLE_SISWA, $student->user->role);
        $this->assertTrue(Hash::check('Password123', $student->user->password));

        // 2. Edit via Admin with new nama, new NISN, and valid tanggal_lahir -> updates name, email, and DDMMYYYY password
        $this->actingAs($admin)
            ->put(route('admin.students.update', $student), [
                'nisn' => '0123456790',
                'nik' => '3217010101130099',
                'nama' => 'Siti Nurhaliza Putri',
                'tanggal_lahir' => '2013-05-14',
            ])
            ->assertRedirect();

        $student->refresh();
        $this->assertSame('Siti Nurhaliza Putri', $student->nama);
        $this->assertSame('0123456790@smpn3cipatat.sch.id', $student->user->email);
        $this->assertSame(User::ROLE_SISWA, $student->user->role);
        $this->assertTrue(Hash::check('14052013', $student->user->password));

        // 3. Edit via Admin clearing tanggal_lahir -> password resets to Password123
        $this->actingAs($admin)
            ->put(route('admin.students.update', $student), [
                'nisn' => '0123456790',
                'nik' => '3217010101130099',
                'nama' => 'Siti Nurhaliza Putri',
                'tanggal_lahir' => '',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('Password123', $student->user->fresh()->password));

        // 4. Import CSV: one with valid tanggal_lahir, one missing tanggal_lahir, one invalid date format
        $csvFile = UploadedFile::fake()->createWithContent('login-sync.csv', implode("\n", [
            'nisn,nik,nama,tanggal_lahir',
            '0199000001,3217090101130001,Siswa Tgl Valid,2012-11-05',
            '0199000002,3217090101130002,Siswa Tgl Kosong,',
            '0199000003,3217090101130003,Siswa Tgl Salah,2013-02-30',
        ]));

        $this->actingAs($admin)
            ->post(route('admin.students.import.store'), ['file' => $csvFile])
            ->assertRedirect(route('admin.students.index'))
            ->assertSessionHas('toast_success');

        $validStudent = Student::where('nisn', '0199000001')->firstOrFail();
        $emptyDobStudent = Student::where('nisn', '0199000002')->firstOrFail();
        $invalidDobStudent = Student::where('nisn', '0199000003')->firstOrFail();

        $this->assertSame('Siswa Tgl Valid', $validStudent->nama);
        $this->assertSame('0199000001@smpn3cipatat.sch.id', $validStudent->user->email);
        $this->assertSame(User::ROLE_SISWA, $validStudent->user->role);
        $this->assertTrue(Hash::check('05112012', $validStudent->user->password));

        $this->assertNull($emptyDobStudent->tanggal_lahir);
        $this->assertTrue(Hash::check('Password123', $emptyDobStudent->user->password));

        $this->assertNull($invalidDobStudent->tanggal_lahir);
        $this->assertTrue(Hash::check('Password123', $invalidDobStudent->user->password));

        // 5. Verify imported students can authenticate via /login using {nisn}@smpn3cipatat.sch.id
        $this->post('/logout');

        $this->post('/login', [
            'email' => '0199000001@smpn3cipatat.sch.id',
            'password' => '05112012',
        ])->assertRedirect(route('siswa.dashboard', absolute: false));
        $this->assertAuthenticatedAs($validStudent->user);

        $this->post('/logout');

        $this->post('/login', [
            'email' => '0199000003@smpn3cipatat.sch.id',
            'password' => 'Password123',
        ])->assertRedirect(route('siswa.dashboard', absolute: false));
        $this->assertAuthenticatedAs($invalidDobStudent->user);
    }
}
