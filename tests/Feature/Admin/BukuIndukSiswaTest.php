<?php

namespace Tests\Feature\Admin;

use App\Models\Kelas;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\TahunAjaran;
use App\Models\Tingkat;
use App\Models\User;
use App\Services\Akademik\BukuIndukSiswaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BukuIndukSiswaTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_tidak_bisa_mengunduh_buku_induk_siswa(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();
        $siswaUser = User::factory()->withRole(User::ROLE_SISWA)->create();
        $student = Student::factory()->withNama('Siswa Uji Akses')->create();

        $this->actingAs($guru)
            ->get(route('admin.students.buku-induk', $student))
            ->assertForbidden();

        $this->actingAs($siswaUser)
            ->get(route('admin.students.buku-induk', $student))
            ->assertForbidden();
    }

    public function test_halaman_daftar_dan_kelola_siswa_menampilkan_aksi_buku_induk(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $student = Student::factory()->withNama('Rizky Saputra')->create([
            'nisn' => '0135482901',
        ]);

        $bukuIndukUrl = route('admin.students.buku-induk', $student);

        foreach ([
            route('admin.students.index'),
            route('admin.students.edit', $student),
            route('admin.students.parents', $student),
            route('admin.students.education', $student),
            route('admin.students.hobbies', $student),
            route('admin.students.documents', $student),
        ] as $pageUrl) {
            $this->actingAs($admin)
                ->get($pageUrl)
                ->assertOk()
                ->assertSee($bukuIndukUrl, false)
                ->assertSee('Buku Induk');
        }
    }

    public function test_admin_bisa_mengunduh_pdf_buku_induk_smpn_dengan_logo_sekolah_foto_profil_dan_semua_data(): void
    {
        Storage::fake('public');

        $logoPath = UploadedFile::fake()->image('logo-sekolah.png', 160, 160)->store('school', 'public');
        $avatarPath = UploadedFile::fake()->image('foto-siswa.jpg', 300, 400)->store('avatars', 'public');

        SchoolProfile::query()->create([
            'logo' => $logoPath,
            'address' => 'Jl. Raya Cipatat No. 12, Kec. Cipatat, Kab. Bandung Barat',
        ]);

        $tahunAjaran = TahunAjaran::query()->create([
            'nama' => '2025/2026',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2025-07-14',
            'tanggal_selesai' => '2026-06-20',
            'aktif' => true,
        ]);

        $tingkat = Tingkat::factory()->create([
            'kode_tingkat' => 'VII',
            'nama_tingkat' => 'Kelas VII',
        ]);

        $kelas = Kelas::factory()->create([
            'tingkat_id' => $tingkat->id,
            'nama_kelas' => 'VII A',
        ]);

        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $student = Student::factory()->withNama('Nadia Putri Lestari')->create([
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nisn' => '0135482777',
            'nipd' => '2501234007',
            'nik' => '3217015404130007',
            'no_kk' => '3217011001100007',
            'no_registrasi_akta_lahir' => '3217-LT-14042013-0007',
            'avatar' => $avatarPath,
            'nama_panggilan' => 'Nadia',
            'jenis_kelamin' => 'P',
            'tempat_lahir' => 'Bandung Barat',
            'tanggal_lahir' => '2013-04-14',
            'agama' => 'Islam',
            'kewarganegaraan' => 'Indonesia',
            'anak_ke' => 1,
            'jumlah_saudara_kandung' => 2,
            'jumlah_saudara_tiri' => 0,
            'jumlah_saudara_angkat' => 0,
            'status_anak' => 'Anak Kandung',
            'bahasa_sehari_hari' => 'Indonesia / Sunda',
            'alamat' => 'Jl. Raya Cipatat No. 45',
            'rt' => '002',
            'rw' => '005',
            'dusun' => 'Cipatat Hilir',
            'kelurahan' => 'Cipatat',
            'kecamatan' => 'Cipatat',
            'kode_pos' => '40554',
            'no_telepon' => '081234567890',
            'email' => 'nadia.putri@smpn3cipatat.sch.id',
            'tinggal_dengan' => 'Orang Tua',
            'alat_transportasi' => 'Jalan Kaki',
            'jarak_ke_sekolah_km' => 1.5,
            'golongan_darah' => 'O',
            'penyakit_pernah_diderita' => 'Tidak ada',
            'kelainan_jasmani' => 'Tidak ada',
            'tinggi_badan_cm' => 152,
            'berat_badan_kg' => 44,
            'lingkar_kepala_cm' => 53,
            'tamatan_sd_mi' => 'SDN 1 Cipatat',
            'tanggal_lulus_sd' => '2025-06-10',
            'nomor_sttb' => 'DN-02/D-SD/25/000123',
            'lama_belajar' => '6 Tahun',
            'pindahan_dari_sekolah' => null,
            'alasan_pindahan' => null,
            'tanggal_diterima' => '2025-07-14',
            'penerima_kip' => true,
            'nomor_kip' => 'KIP-2025-9988',
            'nama_di_kip' => 'NADIA PUTRI LESTARI',
            'layak_pip' => true,
            'alasan_layak_pip' => 'Pemegang KIP',
            'bank' => 'BRI',
            'nomor_rekening_bank' => '1234-01-009988-50-1',
            'rekening_atas_nama' => 'NADIA PUTRI LESTARI',
            'ayah_nama' => 'HENDRA SAPUTRA',
            'ayah_nik' => '3217011205800001',
            'ayah_tempat_lahir' => 'Bandung',
            'ayah_tanggal_lahir' => '1980-05-12',
            'ayah_agama' => 'Islam',
            'ayah_pendidikan' => 'SMA / SMK / Sederajat',
            'ayah_pekerjaan' => 'Wiraswasta',
            'ayah_penghasilan_per_bulan' => '2 jt–3,5 jt',
            'ayah_alamat' => 'Jl. Raya Cipatat No. 45',
            'ayah_no_wa' => '081298765432',
            'ayah_status_hidup' => 'Masih Hidup',
            'ibu_nama' => 'SITI ROHMAH',
            'ibu_nik' => '3217016008830002',
            'ibu_tempat_lahir' => 'Cimahi',
            'ibu_tanggal_lahir' => '1983-08-20',
            'ibu_agama' => 'Islam',
            'ibu_pendidikan' => 'D4 / S1',
            'ibu_pekerjaan' => 'Guru',
            'ibu_penghasilan_per_bulan' => '2 jt–3,5 jt',
            'ibu_alamat' => 'Jl. Raya Cipatat No. 45',
            'ibu_no_wa' => '081298765433',
            'ibu_status_hidup' => 'Masih Hidup',
            'kegemaran_kesenian' => 'Seni Tari Jaipong',
            'kegemaran_olahraga' => 'Bulu Tangkis',
            'prestasi_1' => 'Juara 1 Tari Tradisional Kecamatan',
        ]);

        $service = app(BukuIndukSiswaService::class);
        $payload = $service->buildPayload($student);

        $this->assertStringStartsWith('data:image/png;base64,', $payload['school']['logo_data_uri']);
        $this->assertNotNull($payload['photo_masuk_data_uri']);
        $this->assertStringStartsWith('data:image/jpeg;base64,', $payload['photo_masuk_data_uri']);

        $renderedHtml = view('admin.students.buku-induk-pdf', $payload)->render();

        $this->assertStringContainsString('BUKU INDUK PESERTA DIDIK', $renderedHtml);
        $this->assertStringContainsString('SEKOLAH MENENGAH PERTAMA NEGERI', $renderedHtml);
        $this->assertStringContainsString('(SMPN)', $renderedHtml);
        $this->assertStringContainsString('KHUSUS LEMBAR BUKU INDUK SMPN', $renderedHtml);
        $this->assertStringNotContainsString('SEKOLAH MENENGAH KEJURUAN', $renderedHtml);
        $this->assertStringNotContainsString('Bidang Keahlian', $renderedHtml);

        $this->assertStringContainsString('Nadia Putri Lestari', $renderedHtml);
        $this->assertStringContainsString('0135482777', $renderedHtml);
        $this->assertStringContainsString('2501234007', $renderedHtml);
        $this->assertStringContainsString('3217015404130007', $renderedHtml);
        $this->assertStringContainsString('3217-LT-14042013-0007', $renderedHtml);
        $this->assertStringContainsString('SDN 1 Cipatat', $renderedHtml);
        $this->assertStringContainsString('VII A', $renderedHtml);
        $this->assertStringContainsString('HENDRA SAPUTRA', $renderedHtml);
        $this->assertStringContainsString('SITI ROHMAH', $renderedHtml);
        $this->assertStringContainsString('Seni Tari Jaipong', $renderedHtml);
        $this->assertStringContainsString('Juara 1 Tari Tradisional Kecamatan', $renderedHtml);
        $this->assertStringContainsString('KIP-2025-9988', $renderedHtml);
        $this->assertStringContainsString('Waktu diterima', $renderedHtml);
        $this->assertStringContainsString($payload['photo_masuk_data_uri'], $renderedHtml);

        $preview = $this->actingAs($admin)
            ->get(route('admin.students.buku-induk', $student));

        $preview->assertOk()
            ->assertSee('Pratinjau Buku Induk Peserta Didik')
            ->assertSee('Download PDF');

        $response = $this->actingAs($admin)
            ->get(route('admin.students.buku-induk', ['student' => $student, 'download' => 1]));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment;', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('buku-induk-0135482777-nadia-putri-lestari.pdf', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }

    public function test_data_siswa_yang_kosong_otomatis_menjadi_strip_di_buku_induk(): void
    {
        Storage::fake('public');

        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $userSiswa = User::factory()->withRole(User::ROLE_SISWA)->create([
            'name' => 'Siswa Data Minimal',
            'email' => '0139998887@smpn3cipatat.sch.id',
            'avatar' => null,
        ]);

        $student = Student::query()->create([
            'user_id' => $userSiswa->id,
            'nisn' => '0139998887',
        ]);

        $service = app(BukuIndukSiswaService::class);
        $payload = $service->buildPayload($student);

        $this->assertNull($payload['photo_masuk_data_uri']);
        $this->assertSame('-', $payload['header']['nipd']);
        $this->assertSame('-', $payload['peserta_didik']['nama_panggilan']);
        $this->assertSame('-', $payload['peserta_didik']['jenis_kelamin']);
        $this->assertSame('-', $payload['peserta_didik']['ttl']);
        $this->assertSame('-', $payload['peserta_didik']['nik']);
        $this->assertSame('-', $payload['peserta_didik']['no_kk']);
        $this->assertSame('-', $payload['peserta_didik']['no_akta_lahir']);
        $this->assertSame('-', $payload['peserta_didik']['agama']);
        $this->assertSame('-', $payload['peserta_didik']['anak_ke']);
        $this->assertSame('-', $payload['tempat_tinggal']['alamat']);
        $this->assertSame('-', $payload['tempat_tinggal']['rt_rw']);
        $this->assertSame('-', $payload['tempat_tinggal']['jarak_ke_sekolah']);
        $this->assertSame('-', $payload['kesehatan']['golongan_darah']);
        $this->assertSame('-', $payload['kesehatan']['tinggi_badan']);
        $this->assertSame('-', $payload['kesehatan']['berat_badan']);
        $this->assertSame('-', $payload['pendidikan']['tamatan_dari']);
        $this->assertSame('-', $payload['pendidikan']['diterima_kelas']);
        $this->assertSame('-', $payload['ayah']['nama']);
        $this->assertSame('-', $payload['ibu']['nama']);
        $this->assertSame('-', $payload['wali']['nama']);
        $this->assertSame('-', $payload['kegemaran']['kesenian']);
        $this->assertSame('-', $payload['kegemaran']['prestasi_1']);
        $this->assertSame('-', $payload['perkembangan']['rekening_penyaluran']);
        $this->assertSame('-', $payload['selesai_pendidikan']['melanjutkan_ke']);

        $response = $this->actingAs($admin)
            ->get(route('admin.students.buku-induk', ['student' => $student, 'download' => 1]));

        $response->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }

    public function test_admin_bisa_mengakses_modul_buku_induk_index_dan_kurikulum_merdeka(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $student = Student::factory()->withNama('Abdi Luhung Putra')->create([
            'nisn' => '3138158438',
            'nipd' => '262707001',
        ]);

        $this->actingAs($guru)
            ->get(route('admin.buku-induk.index'))
            ->assertForbidden();

        $this->actingAs($guru)
            ->get(route('admin.buku-induk.kurikulum-merdeka'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.buku-induk.index'))
            ->assertOk()
            ->assertSee('Buku Induk Peserta Didik')
            ->assertSee('Buku Induk Kurikulum Merdeka')
            ->assertSee('Abdi Luhung Putra')
            ->assertSee(route('admin.students.buku-induk', $student), false);

        $this->actingAs($admin)
            ->get(route('admin.buku-induk.kurikulum-merdeka'))
            ->assertOk()
            ->assertSee('BUKU INDUK')
            ->assertSee('KURIKULUM MERDEKA')
            ->assertSee('II. NOMOR URUT PESERTA DIDIK DALAM BUKU INDUK REGISTER')
            ->assertSee('II. LEMBAR BUKU INDUK SISWA')
            ->assertSee('IV. DATA NILAI KURIKULUM MERDEKA PESERTA DIDIK SISWA / SISWI SMP')
            ->assertSee('Abdi Luhung Putra');

        $pdfPage = $this->actingAs($admin)
            ->get(route('admin.buku-induk.kurikulum-merdeka.pdf', ['scope' => 'page', 'page_type' => 'cover']));
        $pdfPage->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $pdfPage->getContent());

        $pdfAll = $this->actingAs($admin)
            ->get(route('admin.buku-induk.kurikulum-merdeka.pdf', ['scope' => 'all']));
        $pdfAll->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $pdfAll->getContent());
    }
}
