<?php

namespace Tests\Feature;

use App\Models\Agama;
use App\Models\Guru;
use App\Models\Kejuruan;
use App\Models\Kelas;
use App\Models\PegawaiDokumen;
use App\Models\Tingkat;
use App\Models\User;
use App\Services\GuruImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GuruImportAndDestroyAllTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'aktif' => true,
        ]);
    }

    public function test_halaman_guru_menampilkan_tombol_import_dan_hapus_semua(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.guru.index'))
            ->assertOk()
            ->assertSee('Import Guru')
            ->assertSee('Hapus Semua')
            ->assertSee('Konfirmasi Hapus Semua Data Guru');
    }

    public function test_admin_dapat_mengunduh_template_csv_dan_xlsx_guru(): void
    {
        $admin = $this->admin();

        $csvRes = $this->actingAs($admin)->get(route('admin.guru.import-template', ['format' => 'csv']));
        $csvRes->assertOk();
        $this->assertStringContainsString('Nama Lengkap', $csvRes->streamedContent());

        $xlsxRes = $this->actingAs($admin)->get(route('admin.guru.import-template', ['format' => 'xlsx']));
        $xlsxRes->assertOk();
    }

    public function test_import_guru_real_time_dan_update_existing_beserta_akun_login(): void
    {
        $admin = $this->admin();
        $islam = Agama::create(['kode' => 'ISL', 'nama' => 'Islam']);

        // Uji juga import dari berkas template .xlsx resmi secara langsung
        $xlsxTemplatePath = app(GuruImportService::class)->generateXlsxTemplateFile($admin);
        $xlsxResult = app(GuruImportService::class)->import($xlsxTemplatePath);
        @unlink($xlsxTemplatePath);
        $this->assertTrue($xlsxResult['status']);
        $this->assertSame(1, $xlsxResult['imported']);
        Guru::query()->delete();
        User::where('role', 'guru')->delete();

        $csvContent = implode("\n", [
            'Daftar Guru SMK',
            'No,Nama Lengkap,Gelar,JK,NUPTK,NIP,Tanggal Lahir,Agama,Email,Jabatan,Status Kepegawaian,Pendidikan Terakhir',
            '1,Ahmad Fauzi,S.Pd.,L,1234567890123456,198604102011011001,1986-04-10,Islam,ahmad.fauzi@sekolah.sch.id,Guru Pengajar,Tetap Yayasan,S1',
            '2,Siti Aminah,M.Pd.,P,6543210987654321,,15/08/1990,Islam,,Wakil Kepala Sekolah,Honorer,S2',
        ]);

        $file = UploadedFile::fake()->createWithContent('import_guru.csv', $csvContent);

        $prep = $this->actingAs($admin)
            ->postJson(route('admin.guru.import.prepare'), [
                'file_import' => $file,
                'update_existing' => 1,
                'reset_password' => 0,
            ]);

        $prep->assertOk()
            ->assertJson([
                'status' => true,
                'total_rows' => 2,
            ]);

        $batchId = $prep->json('batch_id');

        $chunk = $this->actingAs($admin)
            ->postJson(route('admin.guru.import.chunk'), [
                'batch_id' => $batchId,
            ]);

        $chunk->assertOk()
            ->assertJson([
                'status' => true,
                'imported' => 2,
                'updated' => 0,
                'completed' => true,
            ]);

        $this->assertSame(2, Guru::count());

        $ahmad = Guru::where('nuptk', '1234567890123456')->firstOrFail();
        $this->assertSame('Ahmad Fauzi', $ahmad->nama_lengkap);
        $this->assertSame('S.Pd.', $ahmad->gelar);
        $this->assertSame($islam->id, $ahmad->agama_id);
        $this->assertNotNull($ahmad->user);
        $this->assertSame('guru', $ahmad->user->role);
        $this->assertSame('ahmad.fauzi@sekolah.sch.id', $ahmad->user->email);
        $this->assertTrue(Hash::check('1986-04-10', $ahmad->user->password));

        $siti = Guru::where('nuptk', '6543210987654321')->firstOrFail();
        $this->assertSame('P', $siti->jenis_kelamin);
        $this->assertSame('1990-08-15', $siti->tanggal_lahir->format('Y-m-d'));
        $this->assertNotNull($siti->user);
        $this->assertTrue(Hash::check('1990-08-15', $siti->user->password));

        // Uji pembaruan data guru yang sudah ada berdasarkan NUPTK
        $updateCsv = implode("\n", [
            'Nama,NUPTK,JK,Tanggal Lahir,Jenis PTK',
            'Ahmad Fauzi Baru,1234567890123456,L,1986-04-10,Kepala Sekolah',
        ]);
        $updateFile = UploadedFile::fake()->createWithContent('update_guru.csv', $updateCsv);

        $this->actingAs($admin)
            ->post(route('admin.guru.import'), [
                'file_import' => $updateFile,
                'update_existing' => 1,
            ])
            ->assertRedirect(route('admin.guru.index'))
            ->assertSessionHas('success');

        $this->assertSame(2, Guru::count());
        $this->assertSame('Ahmad Fauzi Baru', $ahmad->fresh()->nama_lengkap);
        $this->assertSame('Kepala Sekolah', $ahmad->fresh()->jabatan);
    }

    public function test_hapus_semua_guru_memvalidasi_konfirmasi_dan_membersihkan_relasi_serta_storage(): void
    {
        Storage::fake('public');

        $admin = $this->admin();

        $guruUser1 = User::factory()->create(['role' => 'guru', 'email' => 'guru1@sekolah.id']);
        $guruUser2 = User::factory()->create(['role' => 'guru', 'email' => 'guru2@sekolah.id']);

        Storage::disk('public')->put('guru-photos/guru1.jpg', 'foto');
        Storage::disk('public')->put('pegawai-dokumen/sk1.pdf', 'pdf');

        $guru1 = Guru::create([
            'user_id' => $guruUser1->id,
            'nama_lengkap' => 'Guru Satu',
            'jenis_kelamin' => 'L',
            'jabatan' => 'Guru Pengajar',
            'status_kepegawaian' => 'Tetap Yayasan',
            'pendidikan_terakhir' => 'S1',
            'foto' => 'guru-photos/guru1.jpg',
        ]);

        $guru2 = Guru::create([
            'user_id' => $guruUser2->id,
            'nama_lengkap' => 'Staf TU',
            'jenis_kelamin' => 'P',
            'jabatan' => 'TU',
            'status_kepegawaian' => 'Honorer',
            'pendidikan_terakhir' => 'D3',
        ]);

        PegawaiDokumen::create([
            'guru_id' => $guru1->id,
            'kategori_dokumen' => 'sk_pengangkatan',
            'nama_dokumen' => 'SK Awal',
            'file_path' => 'pegawai-dokumen/sk1.pdf',
        ]);

        $tingkat = Tingkat::create(['kode' => 'X', 'nama' => 'Kelas X', 'urutan' => 1]);
        $kejuruan = Kejuruan::create(['kode' => 'TKJ', 'nama' => 'TKJ', 'status' => true]);
        $kelas = Kelas::create([
            'tingkat_id' => $tingkat->id,
            'kejuruan_id' => $kejuruan->id,
            'nama_kelas' => 'X TKJ 1',
            'guru_id' => $guru1->id,
            'wali_kelas' => $guru1->nama_lengkap,
            'status' => true,
        ]);

        // 1. Gagal bila kata konfirmasi salah
        $this->actingAs($admin)
            ->delete(route('admin.guru.destroy-all'), [
                'konfirmasi' => 'SALAH',
                'scope' => 'all',
            ])
            ->assertSessionHas('error');

        $this->assertSame(2, Guru::count());

        // 2. Hapus terfilter (hanya jabatan TU)
        $this->actingAs($admin)
            ->delete(route('admin.guru.destroy-all'), [
                'konfirmasi' => 'HAPUS SEMUA',
                'scope' => 'filtered',
                'jabatan' => 'TU',
            ])
            ->assertRedirect(route('admin.guru.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('gurus', ['id' => $guru2->id]);
        $this->assertDatabaseMissing('users', ['id' => $guruUser2->id]);
        $this->assertDatabaseHas('gurus', ['id' => $guru1->id]);

        // 3. Hapus seluruh guru yang tersisa
        $this->actingAs($admin)
            ->delete(route('admin.guru.destroy-all'), [
                'konfirmasi' => 'HAPUS SEMUA',
                'scope' => 'all',
            ])
            ->assertRedirect(route('admin.guru.index'))
            ->assertSessionHas('success');

        $this->assertSame(0, Guru::count());
        $this->assertDatabaseMissing('users', ['id' => $guruUser1->id]);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        Storage::disk('public')->assertMissing('guru-photos/guru1.jpg');
        Storage::disk('public')->assertMissing('pegawai-dokumen/sk1.pdf');

        $kelas->refresh();
        $this->assertNull($kelas->guru_id);
        $this->assertSame('-', $kelas->wali_kelas);
    }
}
