<?php

namespace Tests\Feature;

use App\Models\Agama;
use App\Models\BerkasGuru;
use App\Models\Guru;
use App\Models\PegawaiDokumen;
use App\Models\ProfilSekolah;
use App\Models\User;
use App\Services\RbacService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BerkasGuruTest extends TestCase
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
            'nama_sekolah' => 'SMK Nurul Islam Cianjur',
            'npsn' => '20211234',
            'alamat' => 'Jl. Raya Cianjur',
            'telepon' => '0263-123456',
            'email' => 'info@smknuris.sch.id',
            'kabupaten' => 'Cianjur',
        ]);
    }

    public function test_admin_can_view_berkas_guru_index(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.berkas-guru.index'));

        $response->assertOk();
        $response->assertSee('Master Jenis Berkas Arsip Guru');
        // Pastikan berkas bawaan ter-seed dan tampil
        $response->assertSee('SK Pengangkatan Awal / Berkala');
        $response->assertSee('Kartu Tanda Penduduk (KTP)');
    }

    public function test_admin_can_create_new_berkas_guru(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.berkas-guru.store'), [
                'nama_berkas' => 'Surat Bebas Narkoba',
                'kode' => 'bebas_narkoba',
                'kategori' => 'Kesejahteraan & Asuransi',
                'keterangan' => 'Hasil uji tes bebas narkoba dari RS/BNN.',
                'format_diizinkan' => 'pdf,jpg',
                'max_size_mb' => 3,
                'wajib' => '1',
                'status' => '1',
            ]);

        $response->assertRedirect(route('admin.berkas-guru.index'));
        $this->assertDatabaseHas('berkas_gurus', [
            'kode' => 'bebas_narkoba',
            'nama_berkas' => 'Surat Bebas Narkoba',
            'wajib' => true,
            'max_size_mb' => 3,
        ]);
    }

    public function test_admin_can_update_berkas_guru(): void
    {
        $berkas = BerkasGuru::create([
            'kode' => 'skck_lama',
            'nama_berkas' => 'SKCK Guru',
            'kategori' => 'Identitas Diri',
            'wajib' => false,
            'status' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->put(route('admin.berkas-guru.update', $berkas), [
                'nama_berkas' => 'Surat Keterangan Catatan Kepolisian (SKCK)',
                'kode' => 'skck_baru',
                'kategori' => 'Identitas Diri',
                'keterangan' => 'SKCK legalisir polres setempat.',
                'format_diizinkan' => 'pdf,png',
                'max_size_mb' => 4,
                'wajib' => '1',
                'status' => '1',
            ]);

        $response->assertRedirect(route('admin.berkas-guru.index'));
        $this->assertDatabaseHas('berkas_gurus', [
            'id' => $berkas->id,
            'kode' => 'skck_baru',
            'nama_berkas' => 'Surat Keterangan Catatan Kepolisian (SKCK)',
            'wajib' => true,
        ]);
    }

    public function test_admin_can_toggle_wajib_and_status(): void
    {
        $berkas = BerkasGuru::where('kode', 'karpeg')->first() ?? BerkasGuru::create([
            'kode' => 'karpeg',
            'nama_berkas' => 'Karpeg',
            'kategori' => 'Kepegawaian & SK',
            'wajib' => false,
            'status' => true,
        ]);

        // Toggle Wajib
        $responseWajib = $this->actingAs($this->admin)
            ->patch(route('admin.berkas-guru.toggle-wajib', $berkas));
        $responseWajib->assertRedirect();
        $berkas->refresh();
        $this->assertTrue($berkas->wajib);

        // Toggle Status
        $responseStatus = $this->actingAs($this->admin)
            ->patch(route('admin.berkas-guru.toggle-status', $berkas));
        $responseStatus->assertRedirect();
        $berkas->refresh();
        $this->assertFalse($berkas->status);
    }

    public function test_cannot_delete_berkas_guru_if_documents_exist(): void
    {
        $berkas = BerkasGuru::create([
            'kode' => 'sertifikat_kursus',
            'nama_berkas' => 'Sertifikat Kursus',
            'kategori' => 'Sertifikasi & Pelatihan',
            'status' => true,
        ]);

        $guru = Guru::create([
            'nama_lengkap' => 'Guru Pengunggah',
            'jenis_kelamin' => 'L',
            'agama_id' => $this->agama->id,
            'status_kepegawaian' => 'GTY',
            'status_aktif' => true,
        ]);

        PegawaiDokumen::create([
            'guru_id' => $guru->id,
            'kategori_dokumen' => 'sertifikat_kursus',
            'nama_dokumen' => 'Sertifikat Coding',
            'file_path' => 'pegawai-dokumen/test.pdf',
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.berkas-guru.destroy', $berkas));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('berkas_gurus', ['id' => $berkas->id]);
    }

    public function test_can_delete_unused_berkas_guru(): void
    {
        $berkas = BerkasGuru::create([
            'kode' => 'dokumen_usang',
            'nama_berkas' => 'Dokumen Usang',
            'kategori' => 'Lainnya',
            'status' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.berkas-guru.destroy', $berkas));

        $response->assertRedirect(route('admin.berkas-guru.index'));
        $this->assertDatabaseMissing('berkas_gurus', ['id' => $berkas->id]);
    }

    public function test_guru_kelengkapan_dokumen_dynamically_adapts_to_berkas_guru_settings(): void
    {
        // Pastikan hanya 1 dokumen wajib untuk test ini
        BerkasGuru::query()->update(['wajib' => false]);
        $wajibBerkas = BerkasGuru::where('kode', 'sk_pengangkatan')->first();
        $wajibBerkas->update(['wajib' => true, 'status' => true]);

        $guru = Guru::create([
            'nama_lengkap' => 'Guru Dynamic Test',
            'jenis_kelamin' => 'P',
            'agama_id' => $this->agama->id,
            'status_kepegawaian' => 'GTY',
            'status_aktif' => true,
        ]);

        $this->assertFalse($guru->kelengkapan_dokumen['is_core_complete']);
        $this->assertContains('sk_pengangkatan', $guru->kelengkapan_dokumen['missing_core']);

        // Unggah SK
        PegawaiDokumen::create([
            'guru_id' => $guru->id,
            'kategori_dokumen' => 'sk_pengangkatan',
            'nama_dokumen' => 'SK Pengangkatan 2026',
            'file_path' => 'pegawai-dokumen/sk.pdf',
        ]);

        $guru->refresh();
        $this->assertTrue($guru->kelengkapan_dokumen['is_core_complete']);
        $this->assertEmpty($guru->kelengkapan_dokumen['missing_core']);
    }

    public function test_upload_dokumen_accepts_newly_registered_berkas_guru_code(): void
    {
        Storage::fake('public');

        $berkas = BerkasGuru::create([
            'kode' => 'pakta_integritas',
            'nama_berkas' => 'Pakta Integritas Pendidik',
            'kategori' => 'Kepegawaian & SK',
            'status' => true,
        ]);

        $guru = Guru::create([
            'nama_lengkap' => 'Guru Upload Test',
            'jenis_kelamin' => 'L',
            'agama_id' => $this->agama->id,
            'status_kepegawaian' => 'Honor',
            'status_aktif' => true,
        ]);

        $file = UploadedFile::fake()->create('pakta.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->admin)
            ->post(route('admin.guru.dokumen.store', $guru), [
                'kategori_dokumen' => 'pakta_integritas',
                'nama_dokumen' => 'Pakta Integritas 2026',
                'nomor_dokumen' => '001/PI/2026',
                'file' => $file,
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('pegawai_dokumens', [
            'guru_id' => $guru->id,
            'kategori_dokumen' => 'pakta_integritas',
            'nama_dokumen' => 'Pakta Integritas 2026',
        ]);
    }
}
