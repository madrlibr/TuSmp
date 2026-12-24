<?php

namespace Tests\Feature;

use App\Models\Agama;
use App\Models\Guru;
use App\Models\PegawaiDokumen;
use App\Models\PegawaiKeluarga;
use App\Models\PegawaiRiwayatJabatan;
use App\Models\PegawaiRiwayatPendidikan;
use App\Models\ProfilSekolah;
use App\Models\User;
use App\Services\RbacService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PegawaiDukDanDossierTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Agama $agama;

    protected ProfilSekolah $profilSekolah;

    protected function setUp(): void
    {
        parent::setUp();

        RbacService::syncRegistryDatabase();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'aktif' => true,
        ]);

        $this->agama = Agama::create([
            'kode' => 'ISL',
            'nama' => 'Islam',
        ]);

        $this->profilSekolah = ProfilSekolah::create([
            'nama_sekolah' => 'SMK Negeri 1 Contoh',
            'npsn' => '12345678',
            'alamat' => 'Jl. Pendidikan No. 10',
            'telepon' => '021-1234567',
            'email' => 'info@smknegeri1contoh.sch.id',
            'kabupaten' => 'Kota Bandung',
        ]);
    }

    public function test_admin_dapat_melihat_halaman_duk_dengan_urutan_kepangkatan_yang_benar(): void
    {
        // 1. Buat 3 Guru dengan tingkat kepangkatan berbeda
        $guruJunior = Guru::create([
            'nama_lengkap' => 'Guru Junior III/a',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1995-05-10',
            'agama_id' => $this->agama->id,
            'status_kepegawaian' => 'PNS',
            'jabatan' => 'Guru Pengajar',
            'pangkat_golongan' => 'III/a',
            'tmt_golongan' => '2022-04-01',
            'tmt_kerja' => '2020-01-01',
            'masa_kerja_tahun' => 2,
            'masa_kerja_bulan' => 0,
            'pendidikan_terakhir' => 'S1',
            'status_aktif' => true,
        ]);

        $guruSenior = Guru::create([
            'nama_lengkap' => 'Guru Senior IV/b',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1975-02-15',
            'agama_id' => $this->agama->id,
            'status_kepegawaian' => 'PNS',
            'jabatan' => 'Kepala Sekolah',
            'pangkat_golongan' => 'IV/b',
            'tmt_golongan' => '2018-10-01',
            'tmt_kerja' => '2000-03-01',
            'masa_kerja_tahun' => 22,
            'masa_kerja_bulan' => 6,
            'pendidikan_terakhir' => 'S2',
            'status_aktif' => true,
        ]);

        $guruHonorer = Guru::create([
            'nama_lengkap' => 'Guru Honorer Non-Gol',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '1998-11-20',
            'agama_id' => $this->agama->id,
            'status_kepegawaian' => 'Honorer',
            'jabatan' => 'Guru Pengajar',
            'pangkat_golongan' => null,
            'tmt_kerja' => '2023-07-01',
            'masa_kerja_tahun' => 1,
            'masa_kerja_bulan' => 0,
            'pendidikan_terakhir' => 'S1',
            'status_aktif' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.guru.duk.index'));

        $response->assertOk();
        $response->assertSee('Daftar Urut Kepangkatan (DUK) Pegawai');
        $response->assertSee('Guru Senior IV/b');
        $response->assertSee('Guru Junior III/a');
        $response->assertSee('Guru Honorer Non-Gol');

        // Pastikan IV/b muncul sebelum III/a di urutan DUK
        $pegawais = $response->viewData('pegawais');
        $this->assertEquals($guruSenior->id, $pegawais[0]->id);
        $this->assertEquals($guruJunior->id, $pegawais[1]->id);
        $this->assertEquals($guruHonorer->id, $pegawais[2]->id);
    }

    public function test_admin_dapat_mencetak_dokumen_duk_format_kedinasan(): void
    {
        Guru::create([
            'nama_lengkap' => 'Drs. H. Mulyadi, M.Pd.',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1970-08-17',
            'agama_id' => $this->agama->id,
            'status_kepegawaian' => 'PNS',
            'jabatan' => 'Kepala Sekolah',
            'pangkat_golongan' => 'IV/b',
            'tmt_golongan' => '2019-04-01',
            'pendidikan_terakhir' => 'S2',
            'status_aktif' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.guru.duk.cetak'));

        $response->assertOk();
        $response->assertViewIs('pages.admin.guru.duk.cetak');
        $response->assertSee('DAFTAR URUT KEPANGKATAN');
        $response->assertSee('Drs. H. Mulyadi, M.Pd.');
    }

    public function test_admin_dapat_ekspor_csv_duk(): void
    {
        Guru::create([
            'nama_lengkap' => 'Siti Nurhaliza, S.Pd.',
            'nip' => '198501012010012001',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '1985-01-01',
            'agama_id' => $this->agama->id,
            'status_kepegawaian' => 'PNS',
            'jabatan' => 'Guru Pengajar',
            'pangkat_golongan' => 'III/c',
            'tmt_golongan' => '2021-04-01',
            'pendidikan_terakhir' => 'S1',
            'status_aktif' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.guru.duk.export'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $content = $response->streamedContent();
        $this->assertStringContainsString('NO URUT', $content);
        $this->assertStringContainsString('Siti Nurhaliza, S.Pd.', $content);
        $this->assertStringContainsString('198501012010012001', $content);
        $this->assertStringContainsString('III/c', $content);
    }

    public function test_admin_dapat_melihat_rekap_arsip_dan_update_lokasi_fisik(): void
    {
        $guru = Guru::create([
            'nama_lengkap' => 'Bambang Sudarmono, S.Kom.',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1990-03-25',
            'agama_id' => $this->agama->id,
            'status_kepegawaian' => 'Tetap Yayasan',
            'jabatan' => 'Guru Pengajar',
            'pendidikan_terakhir' => 'S1',
            'status_aktif' => true,
        ]);

        // Rekap arsip
        $response = $this->actingAs($this->admin)->get(route('admin.guru.arsip.index'));
        $response->assertOk();
        $response->assertSee('Pengelolaan Arsip');
        $response->assertSee('Bambang Sudarmono, S.Kom.');

        // Update lokasi arsip fisik
        $updateResponse = $this->actingAs($this->admin)->post(route('admin.guru.arsip.lokasi', $guru), [
            'lokasi_arsip_fisik' => 'Lemari A / Bantex 05',
        ]);

        $updateResponse->assertRedirect();
        $this->assertDatabaseHas('gurus', [
            'id' => $guru->id,
            'lokasi_arsip_fisik' => 'Lemari A / Bantex 05',
        ]);
    }

    public function test_admin_dapat_mencetak_lembar_buku_induk_pegawai(): void
    {
        $guru = Guru::create([
            'nama_lengkap' => 'Dra. Hj. Nurjanah, M.Pd.',
            'nik' => '3201010101750001',
            'nip' => '197501012000032001',
            'jenis_kelamin' => 'P',
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '1975-01-01',
            'agama_id' => $this->agama->id,
            'status_kepegawaian' => 'PNS',
            'jabatan' => 'Guru Ahli Madya',
            'pangkat_golongan' => 'IV/a',
            'tmt_golongan' => '2019-10-01',
            'pendidikan_terakhir' => 'S2',
            'jurusan_prodi' => 'Magister Manajemen Pendidikan',
            'nama_institusi' => 'Universitas Pendidikan Indonesia',
            'tahun_lulus' => '2010',
            'status_aktif' => true,
            'karpeg' => 'F123456',
            'nomor_taspen' => '197501012000032001-T',
            'nomor_bpjs' => '000123456789',
            'nomor_serdik' => 'SERDIK-2012-9988',
            'lokasi_arsip_fisik' => 'Bantex Pensiun 01',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.guru.cetak-buku-induk', $guru));

        $response->assertOk();
        $response->assertViewIs('pages.admin.guru.buku-induk-cetak');
        $response->assertSee('BUKU INDUK PEGAWAI / GURU');
        $response->assertSee('Dra. Hj. Nurjanah, M.Pd.');
        $response->assertSee('F123456');
        $response->assertSee('Bantex Pensiun 01');
    }

    public function test_pengelolaan_susunan_keluarga_pegawai(): void
    {
        $guru = Guru::create([
            'nama_lengkap' => 'Ahmad Fauzi, S.Pd.',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1988-06-15',
            'agama_id' => $this->agama->id,
            'status_kepegawaian' => 'Tetap Yayasan',
            'jabatan' => 'Guru Pengajar',
            'pendidikan_terakhir' => 'S1',
            'status_aktif' => true,
        ]);

        // 1. Tambah Suami/Istri
        $storeResponse = $this->actingAs($this->admin)->post(route('admin.guru.keluarga.store', $guru), [
            'nama' => 'Rina Marlina',
            'hubungan' => 'istri',
            'nik' => '3201020202900001',
            'tempat_lahir' => 'Cimahi',
            'tanggal_lahir' => '1990-02-02',
            'jenis_kelamin' => 'P',
            'pekerjaan' => 'Ibu Rumah Tangga',
            'dapat_tunjangan' => '1',
            'keterangan' => 'Tanggungan istri sah',
        ]);

        $storeResponse->assertRedirect();
        $this->assertDatabaseHas('pegawai_keluargas', [
            'guru_id' => $guru->id,
            'nama' => 'Rina Marlina',
            'hubungan' => 'istri',
            'dapat_tunjangan' => true,
        ]);

        $keluarga = PegawaiKeluarga::where('guru_id', $guru->id)->first();

        // 2. Hapus Anggota Keluarga
        $destroyResponse = $this->actingAs($this->admin)->delete(route('admin.guru.keluarga.destroy', [$guru, $keluarga]));
        $destroyResponse->assertRedirect();
        $this->assertDatabaseMissing('pegawai_keluargas', [
            'id' => $keluarga->id,
        ]);
    }

    public function test_pengelolaan_riwayat_pendidikan_pegawai(): void
    {
        $guru = Guru::create([
            'nama_lengkap' => 'Hendro Prasetyo, M.T.',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1985-09-09',
            'agama_id' => $this->agama->id,
            'status_kepegawaian' => 'PNS',
            'jabatan' => 'Guru Kejuruan',
            'pendidikan_terakhir' => 'S2',
            'status_aktif' => true,
        ]);

        // Tambah Riwayat S1
        $storeResponse = $this->actingAs($this->admin)->post(route('admin.guru.pendidikan.store', $guru), [
            'jenjang' => 'D4/S1',
            'nama_institusi' => 'Institut Teknologi Bandung',
            'jurusan_prodi' => 'Teknik Elektro',
            'tahun_masuk' => '2003',
            'tahun_lulus' => '2007',
            'nomor_ijazah' => 'ITB-TE-2007-001',
            'gelar' => 'S.T.',
        ]);

        $storeResponse->assertRedirect();
        $this->assertDatabaseHas('pegawai_riwayat_pendidikans', [
            'guru_id' => $guru->id,
            'nama_institusi' => 'Institut Teknologi Bandung',
            'nomor_ijazah' => 'ITB-TE-2007-001',
        ]);

        $pendidikan = PegawaiRiwayatPendidikan::where('guru_id', $guru->id)->first();

        // Hapus Riwayat
        $destroyResponse = $this->actingAs($this->admin)->delete(route('admin.guru.pendidikan.destroy', [$guru, $pendidikan]));
        $destroyResponse->assertRedirect();
        $this->assertDatabaseMissing('pegawai_riwayat_pendidikans', [
            'id' => $pendidikan->id,
        ]);
    }

    public function test_pengelolaan_riwayat_jabatan_pegawai(): void
    {
        $guru = Guru::create([
            'nama_lengkap' => 'Endang Suherman, S.Pd.',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1982-12-12',
            'agama_id' => $this->agama->id,
            'status_kepegawaian' => 'PNS',
            'jabatan' => 'Guru Pengajar',
            'pendidikan_terakhir' => 'S1',
            'status_aktif' => true,
        ]);

        // Tambah Riwayat Jabatan
        $storeResponse = $this->actingAs($this->admin)->post(route('admin.guru.jabatan.store', $guru), [
            'jenis' => 'jabatan',
            'nama_jabatan_pangkat' => 'Wakil Kepala Sekolah Bidang Kurikulum',
            'golongan_ruang' => 'III/d',
            'no_sk' => '821/010/DISDIK/2022',
            'tanggal_sk' => '2022-07-01',
            'tmt' => '2022-07-15',
            'pejabat_penetap' => 'Kepala Dinas Pendidikan',
        ]);

        $storeResponse->assertRedirect();
        $this->assertDatabaseHas('pegawai_riwayat_jabatans', [
            'guru_id' => $guru->id,
            'nama_jabatan_pangkat' => 'Wakil Kepala Sekolah Bidang Kurikulum',
            'no_sk' => '821/010/DISDIK/2022',
        ]);

        $jabatan = PegawaiRiwayatJabatan::where('guru_id', $guru->id)->first();

        // Hapus Riwayat
        $destroyResponse = $this->actingAs($this->admin)->delete(route('admin.guru.jabatan.destroy', [$guru, $jabatan]));
        $destroyResponse->assertRedirect();
        $this->assertDatabaseMissing('pegawai_riwayat_jabatans', [
            'id' => $jabatan->id,
        ]);
    }

    public function test_pengelolaan_berkas_digital_perorangan(): void
    {
        Storage::fake('public');

        $guru = Guru::create([
            'nama_lengkap' => 'Dewi Sartika, S.Pd.',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '1992-04-21',
            'agama_id' => $this->agama->id,
            'status_kepegawaian' => 'Tetap Yayasan',
            'jabatan' => 'Guru Pengajar',
            'pendidikan_terakhir' => 'S1',
            'status_aktif' => true,
        ]);

        $fakePdf = UploadedFile::fake()->create('sk_pengangkatan_2023.pdf', 300, 'application/pdf');

        // 1. Unggah Berkas Digital
        $storeResponse = $this->actingAs($this->admin)->post(route('admin.guru.dokumen.store', $guru), [
            'kategori_dokumen' => 'sk_pengangkatan',
            'nama_dokumen' => 'SK Pengangkatan Guru Tetap Yayasan 2023',
            'nomor_dokumen' => 'YYS/099/SK/2023',
            'tanggal_terbit' => '2023-01-10',
            'lokasi_fisik' => 'Bantex 01 Map Hijau',
            'file' => $fakePdf,
        ]);

        $storeResponse->assertRedirect();

        $this->assertDatabaseHas('pegawai_dokumens', [
            'guru_id' => $guru->id,
            'kategori_dokumen' => 'sk_pengangkatan',
            'nama_dokumen' => 'SK Pengangkatan Guru Tetap Yayasan 2023',
            'nomor_dokumen' => 'YYS/099/SK/2023',
            'file_nama_asli' => 'sk_pengangkatan_2023.pdf',
        ]);

        $dokumen = PegawaiDokumen::where('guru_id', $guru->id)->first();
        $this->assertNotNull($dokumen->file_path);
        Storage::disk('public')->assertExists($dokumen->file_path);

        // 2. Download Berkas
        $downloadResponse = $this->actingAs($this->admin)->get(route('admin.guru.dokumen.download', [$guru, $dokumen]));
        $downloadResponse->assertOk();

        // 3. Hapus Berkas Digital
        $destroyResponse = $this->actingAs($this->admin)->delete(route('admin.guru.dokumen.destroy', [$guru, $dokumen]));
        $destroyResponse->assertRedirect();

        $this->assertDatabaseMissing('pegawai_dokumens', [
            'id' => $dokumen->id,
        ]);
        Storage::disk('public')->assertMissing($dokumen->file_path);
    }

    public function test_admin_dapat_mengubah_dan_menghapus_foto_profil_pegawai_melalui_endpoint_foto(): void
    {
        Storage::fake('public');

        $guru = Guru::create([
            'nama_lengkap' => 'Guru Foto Test',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1992-06-15',
            'status_kepegawaian' => 'Tetap Yayasan',
            'jabatan' => 'Guru Produktif',
            'pendidikan_terakhir' => 'S1',
            'status_aktif' => true,
        ]);

        $fakePhoto = UploadedFile::fake()->image('guru_profile.jpg', 400, 400);

        // 1. Upload Foto Profil Baru
        $response = $this->actingAs($this->admin)->post(route('admin.guru.foto.update', $guru), [
            'foto' => $fakePhoto,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $guru->refresh();
        $this->assertNotNull($guru->foto);
        Storage::disk('public')->assertExists($guru->foto);

        // 2. Ganti Foto Profil dengan yang baru
        $fakePhotoNew = UploadedFile::fake()->image('guru_profile_new.png', 400, 400);
        $oldPhoto = $guru->foto;

        $responseUpdate = $this->actingAs($this->admin)->post(route('admin.guru.foto.update', $guru), [
            'foto' => $fakePhotoNew,
        ]);

        $responseUpdate->assertRedirect();
        $guru->refresh();
        $this->assertNotEquals($oldPhoto, $guru->foto);
        Storage::disk('public')->assertMissing($oldPhoto);
        Storage::disk('public')->assertExists($guru->foto);

        // 3. Hapus Foto Profil
        $responseDestroy = $this->actingAs($this->admin)->delete(route('admin.guru.foto.destroy', $guru));
        $responseDestroy->assertRedirect();
        $responseDestroy->assertSessionHas('success');

        $guru->refresh();
        $this->assertNull($guru->foto);
    }

    public function test_admin_dapat_mengubah_dan_menghapus_foto_profil_pegawai_melalui_form_update(): void
    {
        Storage::fake('public');

        $guru = Guru::create([
            'nama_lengkap' => 'Guru Form Test',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '1995-04-10',
            'status_kepegawaian' => 'Tetap Yayasan',
            'jabatan' => 'Guru BP',
            'pendidikan_terakhir' => 'S1',
            'status_aktif' => true,
        ]);

        $fakePhoto = UploadedFile::fake()->image('foto_awal.jpg', 300, 300);

        // 1. Update guru dengan foto
        $updateData = [
            'nama_lengkap' => 'Guru Form Test Diperbarui',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '1995-04-10',
            'status_kepegawaian' => 'Tetap Yayasan',
            'jabatan' => 'Guru BP',
            'pendidikan_terakhir' => 'S1',
            'status_aktif' => true,
            'foto' => $fakePhoto,
        ];

        $res1 = $this->actingAs($this->admin)->put(route('admin.guru.update', $guru), $updateData);
        $res1->assertRedirect(route('admin.guru.index'));

        $guru->refresh();
        $this->assertNotNull($guru->foto);
        Storage::disk('public')->assertExists($guru->foto);

        // 2. Update guru dengan checkbox hapus_foto
        $updateDataRemove = [
            'nama_lengkap' => 'Guru Form Test Diperbarui',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '1995-04-10',
            'status_kepegawaian' => 'Tetap Yayasan',
            'jabatan' => 'Guru BP',
            'pendidikan_terakhir' => 'S1',
            'status_aktif' => true,
            'hapus_foto' => '1',
        ];

        $res2 = $this->actingAs($this->admin)->put(route('admin.guru.update', $guru), $updateDataRemove);
        $res2->assertRedirect(route('admin.guru.index'));

        $guru->refresh();
        $this->assertNull($guru->foto);
    }

    public function test_setiap_tab_dossier_guru_memiliki_halaman_url_tersendiri_tanpa_hash(): void
    {
        $guru = Guru::create([
            'nama_lengkap' => 'Ahmad Yusuf Tab Test, S.Kom.',
            'nip_yayasan' => 'YYS-2024-999',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1990-08-15',
            'agama_id' => $this->agama->id,
            'status_kepegawaian' => 'Tetap Yayasan',
            'jabatan' => 'Guru & Wali Kelas',
            'pendidikan_terakhir' => 'S1',
            'status_aktif' => true,
        ]);

        PegawaiKeluarga::create([
            'guru_id' => $guru->id,
            'nama' => 'Siti Khadijah',
            'hubungan' => 'istri',
        ]);

        PegawaiRiwayatPendidikan::create([
            'guru_id' => $guru->id,
            'jenjang' => 'S1',
            'nama_institusi' => 'STMIK Cianjur',
            'tahun_lulus' => '2014',
        ]);

        PegawaiRiwayatJabatan::create([
            'guru_id' => $guru->id,
            'jenis' => 'jabatan',
            'nama_jabatan_pangkat' => 'Kepala Lab Komputer',
            'no_sk' => '800/01/SK/2018',
            'tmt' => '2018-07-01',
        ]);

        PegawaiDokumen::create([
            'guru_id' => $guru->id,
            'kategori_dokumen' => 'sk_pengangkatan',
            'nama_dokumen' => 'SK Yayasan 2018',
            'nomor_dokumen' => '800/01/SK/2018',
            'file_path' => 'dokumen-pegawai/dummy.pdf',
            'file_name' => 'dummy.pdf',
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
        ]);

        // 1. Tab Ringkasan (admin.guru.show)
        $resRingkasan = $this->actingAs($this->admin)->get(route('admin.guru.show', $guru));
        $resRingkasan->assertOk();
        $resRingkasan->assertViewHas('tab', 'ringkasan');
        $resRingkasan->assertSee('Data Identitas Pribadi');
        $resRingkasan->assertSee(route('admin.guru.keluarga', $guru));

        // 2. Tab Keluarga (admin.guru.keluarga)
        $resKeluarga = $this->actingAs($this->admin)->get(route('admin.guru.keluarga', $guru));
        $resKeluarga->assertOk();
        $resKeluarga->assertViewHas('tab', 'keluarga');
        $resKeluarga->assertSee('Susunan Anggota Keluarga Pegawai');
        $resKeluarga->assertSee('Siti Khadijah');

        // 3. Tab Pendidikan (admin.guru.pendidikan)
        $resPendidikan = $this->actingAs($this->admin)->get(route('admin.guru.pendidikan', $guru));
        $resPendidikan->assertOk();
        $resPendidikan->assertViewHas('tab', 'pendidikan');
        $resPendidikan->assertSee('Riwayat Pendidikan Formal Pegawai');
        $resPendidikan->assertSee('STMIK Cianjur');

        // 4. Tab Jabatan (admin.guru.jabatan)
        $resJabatan = $this->actingAs($this->admin)->get(route('admin.guru.jabatan', $guru));
        $resJabatan->assertOk();
        $resJabatan->assertViewHas('tab', 'jabatan');
        $resJabatan->assertSee('Riwayat Mutasi Jabatan');
        $resJabatan->assertSee('Kepala Lab Komputer');

        // 5. Tab Berkas (admin.guru.berkas)
        $resBerkas = $this->actingAs($this->admin)->get(route('admin.guru.berkas', $guru));
        $resBerkas->assertOk();
        $resBerkas->assertViewHas('tab', 'berkas');
        $resBerkas->assertSee('Lemari Berkas Digital');
        $resBerkas->assertSee('SK Yayasan 2018');

        // Pastikan URL menggunakan NIP Yayasan dan bukan hash
        $this->assertStringContainsString('admin/guru/YYS-2024-999/keluarga', route('admin.guru.keluarga', $guru));
        $this->assertStringContainsString('admin/guru/YYS-2024-999/berkas', route('admin.guru.berkas', $guru));
    }
}
