<?php

namespace Tests\Feature\Admin;

use App\Models\Guru;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MataPelajaranManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_mata_pelajaran_management(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->get(route('admin.mata-pelajaran.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_search_filter_sort_and_see_total_data(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guru = Guru::create([
            'nama_lengkap' => 'Budi Santoso',
            'gelar' => 'S.Pd.',
            'nip' => '1987654321',
        ]);

        MataPelajaran::create([
            'kode_pelajaran' => 'MTK',
            'nama_mata_pelajaran' => 'Matematika',
            'guru_id' => $guru->id,
            'status' => MataPelajaran::STATUS_AKTIF,
        ]);
        MataPelajaran::create([
            'kode_pelajaran' => 'BIND',
            'nama_mata_pelajaran' => 'Bahasa Indonesia',
            'status' => MataPelajaran::STATUS_NONAKTIF,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.mata-pelajaran.index'))
            ->assertOk()
            ->assertSee('Mata Pelajaran')
            ->assertSee('Tambah Mata Pelajaran')
            ->assertSee('Export')
            ->assertSee('Import')
            ->assertSee('Matematika')
            ->assertSee('Budi Santoso, S.Pd.')
            ->assertSee('Total:')
            ->assertSee('2');

        $this->actingAs($admin)
            ->get(route('admin.mata-pelajaran.index', ['search' => 'Matematika']))
            ->assertOk()
            ->assertSee('Matematika')
            ->assertDontSee('Bahasa Indonesia');

        $this->actingAs($admin)
            ->get(route('admin.mata-pelajaran.index', ['status' => 'nonaktif']))
            ->assertOk()
            ->assertSee('Bahasa Indonesia')
            ->assertDontSee('Matematika');

        $this->actingAs($admin)
            ->get(route('admin.mata-pelajaran.index', ['guru_id' => $guru->id]))
            ->assertOk()
            ->assertSee('Matematika')
            ->assertDontSee('Bahasa Indonesia');

        $this->actingAs($admin)
            ->get(route('admin.mata-pelajaran.index', ['sort' => 'nama_mata_pelajaran', 'direction' => 'desc']))
            ->assertOk()
            ->assertSeeInOrder(['Matematika', 'Bahasa Indonesia']);
    }

    public function test_admin_can_create_edit_update_and_delete_on_separate_pages(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guru = Guru::create([
            'nama_lengkap' => 'Siti Aminah',
            'gelar' => 'M.Pd.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.mata-pelajaran.create'))
            ->assertOk()
            ->assertSee('Tambah Mata Pelajaran')
            ->assertSee('Kode Pelajaran')
            ->assertSee('Nama Mata Pelajaran');

        $this->actingAs($admin)
            ->post(route('admin.mata-pelajaran.store'), [
                'kode_pelajaran' => 'IPA',
                'nama_mata_pelajaran' => 'Ilmu Pengetahuan Alam',
                'guru_id' => $guru->id,
                'status' => MataPelajaran::STATUS_AKTIF,
            ])
            ->assertRedirect(route('admin.mata-pelajaran.index'))
            ->assertSessionHas('toast_success');

        $mataPelajaran = MataPelajaran::where('kode_pelajaran', 'IPA')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.mata-pelajaran.edit', ['mataPelajaran' => $mataPelajaran, 'search' => 'IPA']))
            ->assertOk()
            ->assertSee('Edit Mata Pelajaran')
            ->assertSee('Ilmu Pengetahuan Alam');

        $this->actingAs($admin)
            ->put(route('admin.mata-pelajaran.update', $mataPelajaran), [
                'kode_pelajaran' => 'IPAS',
                'nama_mata_pelajaran' => 'Ilmu Pengetahuan Alam dan Sosial',
                'guru_id' => $guru->id,
                'status' => MataPelajaran::STATUS_NONAKTIF,
                'filter_search' => 'IPA',
            ])
            ->assertRedirect(route('admin.mata-pelajaran.index', ['search' => 'IPA']))
            ->assertSessionHas('toast_success');

        $mataPelajaran->refresh();
        $this->assertSame('IPAS', $mataPelajaran->kode_pelajaran);
        $this->assertSame('Ilmu Pengetahuan Alam dan Sosial', $mataPelajaran->nama_mata_pelajaran);
        $this->assertSame(MataPelajaran::STATUS_NONAKTIF, $mataPelajaran->status);

        $this->actingAs($admin)
            ->delete(route('admin.mata-pelajaran.destroy', $mataPelajaran))
            ->assertRedirect(route('admin.mata-pelajaran.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseMissing('mata_pelajaran', ['id' => $mataPelajaran->id]);
    }

    public function test_admin_can_open_import_and_export_pages_and_download_files(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        MataPelajaran::create([
            'kode_pelajaran' => 'MTK',
            'nama_mata_pelajaran' => 'Matematika',
            'status' => MataPelajaran::STATUS_AKTIF,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.mata-pelajaran.import'))
            ->assertOk()
            ->assertSee('Import Mata Pelajaran')
            ->assertSee('Template XLSX');

        $this->actingAs($admin)
            ->get(route('admin.mata-pelajaran.import-template', ['format' => 'csv']))
            ->assertOk()
            ->assertSee('Kode Pelajaran');

        $this->actingAs($admin)
            ->get(route('admin.mata-pelajaran.export'))
            ->assertOk()
            ->assertSee('Export Mata Pelajaran')
            ->assertSee('Download Excel')
            ->assertSee('Download CSV');

        $csv = $this->actingAs($admin)
            ->get(route('admin.mata-pelajaran.export.download', ['format' => 'csv']));
        $csv->assertOk();
        $csv->assertSee('Matematika');

        $xlsx = $this->actingAs($admin)
            ->get(route('admin.mata-pelajaran.export.download', ['format' => 'xlsx']));
        $xlsx->assertOk();
        $this->assertStringStartsWith('PK', file_get_contents($xlsx->getFile()->getPathname()));

        $file = UploadedFile::fake()->createWithContent(
            'mata-pelajaran.csv',
            "Kode Pelajaran,Nama Mata Pelajaran,Guru Pengajar,Status\nBIND,Bahasa Indonesia,,aktif\n"
        );

        $this->actingAs($admin)
            ->post(route('admin.mata-pelajaran.import.store'), ['file' => $file])
            ->assertRedirect(route('admin.mata-pelajaran.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('mata_pelajaran', [
            'kode_pelajaran' => 'BIND',
            'nama_mata_pelajaran' => 'Bahasa Indonesia',
            'status' => 'aktif',
        ]);
    }

    public function test_validation_rejects_duplicate_kode_and_invalid_status(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        MataPelajaran::create([
            'kode_pelajaran' => 'MTK',
            'nama_mata_pelajaran' => 'Matematika',
            'status' => MataPelajaran::STATUS_AKTIF,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.mata-pelajaran.store'), [
                'kode_pelajaran' => 'MTK',
                'nama_mata_pelajaran' => 'Matematika Baru',
                'status' => 'tidak-valid',
            ])
            ->assertSessionHasErrors(['kode_pelajaran', 'status']);
    }
}
