<?php

namespace Tests\Feature\Admin\Tendik;

use App\Models\Agama;
use App\Models\Tendik;
use App\Models\User;
use App\Services\TendikImport\TendikImportSchema;
use App\Services\TendikImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TendikManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function test_halaman_tendik_menampilkan_menu_import_dan_hapus_semua(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.tendik.index'))
            ->assertOk()
            ->assertSee('Data Tendik')
            ->assertSee('Import Tendik')
            ->assertSee('Hapus Semua')
            ->assertSee('Konfirmasi Hapus Semua Data Tendik');
    }

    public function test_template_import_tendik_berisi_51_kolom_sesuai_spesifikasi(): void
    {
        $this->assertCount(51, TendikImportSchema::HEADERS);
        $this->assertCount(51, TendikImportSchema::SAMPLE_ROW);

        $admin = $this->admin();

        $csvRes = $this->actingAs($admin)->get(route('admin.tendik.import-template', ['format' => 'csv']));
        $csvRes->assertOk();
        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString('Nama,NUPTK,JK', $csvContent);
        $this->assertStringContainsString('NUKS', $csvContent);

        $xlsxRes = $this->actingAs($admin)->get(route('admin.tendik.import-template', ['format' => 'xlsx']));
        $xlsxRes->assertOk();
    }

    public function test_import_tendik_real_time_dan_update_existing_dengan_51_kolom(): void
    {
        $admin = $this->admin();
        $islam = Agama::create(['kode' => 'ISL', 'nama' => 'Islam']);

        // Uji import dari template .xlsx resmi secara langsung
        $xlsxPath = app(TendikImportService::class)->generateXlsxTemplateFile($admin);
        $xlsxResult = app(TendikImportService::class)->import($xlsxPath);
        @unlink($xlsxPath);

        $this->assertTrue($xlsxResult['status']);
        $this->assertSame(1, $xlsxResult['imported']);
        $sample = Tendik::firstOrFail();
        $this->assertSame('Dedi Suryadi', $sample->nama_lengkap);
        $this->assertSame($islam->id, $sample->agama_id);
        $this->assertSame('-6.8351234', $sample->lintang);
        $this->assertSame('107.3456789', $sample->bujur);

        Tendik::query()->delete();
        User::where('role', User::ROLE_TENDIK)->delete();

        $header = implode("\t", TendikImportSchema::HEADERS);
        $row1 = implode("\t", [
            '1', 'Rudi Hartono', '1111222233334444', 'L', 'Bandung', '1987-06-20', '198706202012011003',
            'PNS', 'Tenaga Administrasi Sekolah', 'Islam', 'Jl. Merdeka No. 5', '001', '002', 'Cipatat', 'Cipatat',
            'Cipatat', '40554', '022123456', '081234567899', 'rudi.hartono@tusmp.sch.id', 'Kepala TU',
            'SK-CPNS-01', '2012-01-01', 'SK-ANGKAT-01', '2013-01-01', 'Pemkab Bandung Barat', 'III/a', 'APBD',
            'Aminah', 'Kawin', 'Dewi', '198901012015012001', 'Guru', '2013-02-01',
            'Tidak', 'Ya', 'Tidak', 'Ya', '123456789000111', 'Rudi Hartono', 'ID',
            'BJB', '0099887766', 'Rudi Hartono', '3217012006870001', '3217010101110002',
            'KPG-01', 'KRS-01', '-6.835', '107.345', 'NUKS-001',
        ]);

        $file = UploadedFile::fake()->createWithContent('import_tendik.csv', $header."\n".$row1);

        $prep = $this->actingAs($admin)->postJson(route('admin.tendik.import.prepare'), [
            'file_import' => $file,
            'update_existing' => 1,
            'reset_password' => 0,
        ]);

        $prep->assertOk()->assertJson([
            'status' => true,
            'total_rows' => 1,
        ]);

        $chunk = $this->actingAs($admin)->postJson(route('admin.tendik.import.chunk'), [
            'batch_id' => $prep->json('batch_id'),
        ]);

        $chunk->assertOk()->assertJson([
            'status' => true,
            'imported' => 1,
            'updated' => 0,
            'completed' => true,
        ]);

        $rudi = Tendik::where('nuptk', '1111222233334444')->firstOrFail();
        $this->assertSame('Rudi Hartono', $rudi->nama_lengkap);
        $this->assertSame('Kepala TU', $rudi->tugas_tambahan);
        $this->assertSame('BJB', $rudi->bank);
        $this->assertSame('NUKS-001', $rudi->nuks);
        $this->assertFalse($rudi->sudah_lisensi_kepala_sekolah);
        $this->assertTrue($rudi->pernah_diklat_kepengawasan);
        $this->assertFalse($rudi->keahlian_braille);
        $this->assertTrue($rudi->keahlian_bahasa_isyarat);
        $this->assertNotNull($rudi->user);
        $this->assertSame(User::ROLE_TENDIK, $rudi->user->role);
        $this->assertTrue(Hash::check('1987-06-20', $rudi->user->password));

        // Update existing by NUPTK
        $updateCsv = implode("\n", [
            'Nama,NUPTK,Tugas Tambahan',
            'Rudi Hartono Updated,1111222233334444,Operator Dapodik',
        ]);
        $updateFile = UploadedFile::fake()->createWithContent('update_tendik.csv', $updateCsv);

        $this->actingAs($admin)->post(route('admin.tendik.import'), [
            'file_import' => $updateFile,
            'update_existing' => 1,
        ])->assertRedirect(route('admin.tendik.index'))
            ->assertSessionHas('success');

        $this->assertSame(1, Tendik::count());
        $this->assertSame('Rudi Hartono Updated', $rudi->fresh()->nama_lengkap);
        $this->assertSame('Operator Dapodik', $rudi->fresh()->tugas_tambahan);
        $this->assertSame('BJB', $rudi->fresh()->bank);
    }

    public function test_crud_manual_dan_hapus_semua_tendik(): void
    {
        $admin = $this->admin();

        // Store
        $this->actingAs($admin)->post(route('admin.tendik.store'), [
            'nama_lengkap' => 'Siti Rohmah',
            'nuptk' => '9999888877776666',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '1992-04-15',
            'jenis_ptk' => 'Tenaga Administrasi Sekolah',
            'status_kepegawaian' => 'Tenaga Honor Sekolah',
            'email' => 'siti.rohmah@tusmp.sch.id',
            'keahlian_braille' => 1,
            'status_aktif' => 1,
        ])->assertRedirect(route('admin.tendik.index'))
            ->assertSessionHas('success');

        $tendik = Tendik::where('nuptk', '9999888877776666')->firstOrFail();
        $this->assertTrue($tendik->keahlian_braille);
        $this->assertNotNull($tendik->user);

        // Show & Edit
        $this->actingAs($admin)->get(route('admin.tendik.show', $tendik))->assertOk()->assertSee('Siti Rohmah');
        $this->actingAs($admin)->get(route('admin.tendik.edit', $tendik))->assertOk()->assertSee('Siti Rohmah');

        // Update
        $this->actingAs($admin)->put(route('admin.tendik.update', $tendik), [
            'nama_lengkap' => 'Siti Rohmah S.Kom',
            'nuptk' => '9999888877776666',
            'jenis_kelamin' => 'P',
            'jenis_ptk' => 'Operator Sekolah',
            'status_aktif' => 1,
        ])->assertRedirect(route('admin.tendik.index'))
            ->assertSessionHas('success');

        $this->assertSame('Siti Rohmah S.Kom', $tendik->fresh()->nama_lengkap);

        // Toggle status
        $this->actingAs($admin)->patch(route('admin.tendik.toggle-status', $tendik))
            ->assertRedirect(route('admin.tendik.index'));
        $this->assertFalse($tendik->fresh()->status_aktif);

        // Destroy all invalid confirmation
        $this->actingAs($admin)->delete(route('admin.tendik.destroy-all'), [
            'konfirmasi' => 'SALAH',
            'scope' => 'all',
        ])->assertSessionHas('error');
        $this->assertSame(1, Tendik::count());

        // Destroy all valid
        $userId = $tendik->user_id;
        $this->actingAs($admin)->delete(route('admin.tendik.destroy-all'), [
            'konfirmasi' => 'HAPUS SEMUA',
            'scope' => 'all',
        ])->assertRedirect(route('admin.tendik.index'))
            ->assertSessionHas('success');

        $this->assertSame(0, Tendik::count());
        $this->assertDatabaseMissing('users', ['id' => $userId]);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }
}
