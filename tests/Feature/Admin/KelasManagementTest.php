<?php

namespace Tests\Feature\Admin;

use App\Models\Kelas;
use App\Models\Student;
use App\Models\Tingkat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KelasManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_kelas_management(): void
    {
        $tendik = User::factory()->withRole(User::ROLE_TENDIK)->create();

        $this->actingAs($tendik)
            ->get(route('admin.kelas.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_search_filter_paginate_and_see_total_data(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $tingkat7 = Tingkat::factory()->create([
            'nama_tingkat' => 'Kelas VII',
            'kode_tingkat' => 'VII',
        ]);
        $tingkat8 = Tingkat::factory()->create([
            'nama_tingkat' => 'Kelas VIII',
            'kode_tingkat' => 'VIII',
        ]);

        Kelas::factory()->create([
            'tingkat_id' => $tingkat7->id,
            'nama_kelas' => 'VII Unggulan',
            'jumlah_siswa' => 34,
        ]);

        for ($i = 1; $i <= 10; $i++) {
            Kelas::factory()->create([
                'tingkat_id' => $tingkat8->id,
                'nama_kelas' => 'VIII-'.$i,
                'jumlah_siswa' => 30,
            ]);
        }

        // Page 1 shows 10 items out of 11 total -> 2 pages
        $this->actingAs($admin)
            ->get(route('admin.kelas.index'))
            ->assertOk()
            ->assertSee('Akademik Siswa')
            ->assertSee('sidebar-kelas-dropdown', false)
            ->assertSee('Kelola Kelas')
            ->assertSee('Nama Kelas')
            ->assertSee('Kode Tingkat')
            ->assertSee('Jumlah Siswa')
            ->assertSee('Total:')
            ->assertSee('11')
            ->assertSee('Menampilkan')
            ->assertSee('?page=2');

        // Search by nama_kelas
        $this->actingAs($admin)
            ->get(route('admin.kelas.index', ['search' => 'Unggulan']))
            ->assertOk()
            ->assertSee('VII Unggulan')
            ->assertSee('VII')
            ->assertSee('34')
            ->assertDontSee('VIII-1');

        // Filter by tingkat_id
        $this->actingAs($admin)
            ->get(route('admin.kelas.index', ['tingkat_id' => $tingkat7->id]))
            ->assertOk()
            ->assertSee('VII Unggulan')
            ->assertDontSee('VIII-1');
    }

    public function test_admin_can_create_edit_update_and_delete_kelas_on_separate_pages(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tingkat7 = Tingkat::factory()->create([
            'nama_tingkat' => 'Kelas VII',
            'kode_tingkat' => 'VII',
        ]);
        $tingkat8 = Tingkat::factory()->create([
            'nama_tingkat' => 'Kelas VIII',
            'kode_tingkat' => 'VIII',
        ]);

        // Separate create page
        $this->actingAs($admin)
            ->get(route('admin.kelas.create'))
            ->assertOk()
            ->assertSee('Tambah Kelas')
            ->assertSee('Tingkat')
            ->assertSee('Nama Kelas')
            ->assertSee('Jumlah Siswa');

        $this->actingAs($admin)
            ->post(route('admin.kelas.store'), [
                'tingkat_id' => $tingkat7->id,
                'nama_kelas' => 'VII A',
                'jumlah_siswa' => 32,
            ])
            ->assertRedirect(route('admin.kelas.index'))
            ->assertSessionHas('toast_success');

        $kelas = Kelas::where('nama_kelas', 'VII A')->firstOrFail();
        $this->assertSame($tingkat7->id, $kelas->tingkat_id);
        $this->assertSame(32, $kelas->jumlah_siswa);

        // Separate edit page
        $this->actingAs($admin)
            ->get(route('admin.kelas.edit', ['kelas' => $kelas, 'search' => 'VII']))
            ->assertOk()
            ->assertSee('Edit Kelas')
            ->assertSee('VII A')
            ->assertSee('32');

        $this->actingAs($admin)
            ->put(route('admin.kelas.update', $kelas), [
                'tingkat_id' => $tingkat8->id,
                'nama_kelas' => 'VIII A',
                'jumlah_siswa' => 29,
                'filter_search' => 'VIII',
            ])
            ->assertRedirect(route('admin.kelas.index', ['search' => 'VIII']))
            ->assertSessionHas('toast_success');

        $kelas->refresh();
        $this->assertSame($tingkat8->id, $kelas->tingkat_id);
        $this->assertSame('VIII A', $kelas->nama_kelas);
        $this->assertSame(29, $kelas->jumlah_siswa);

        // Delete kelas
        $this->actingAs($admin)
            ->delete(route('admin.kelas.destroy', $kelas))
            ->assertRedirect(route('admin.kelas.index'))
            ->assertSessionHas('toast_success');
        $this->assertDatabaseMissing('kelas', ['id' => $kelas->id]);
    }

    public function test_admin_can_bulk_update_tingkat_and_clear_tingkat_for_selected_kelas(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tendik = User::factory()->withRole(User::ROLE_TENDIK)->create();

        $tingkat7 = Tingkat::factory()->create([
            'nama_tingkat' => 'Kelas VII',
            'kode_tingkat' => 'VII',
        ]);
        $tingkat8 = Tingkat::factory()->create([
            'nama_tingkat' => 'Kelas VIII',
            'kode_tingkat' => 'VIII',
        ]);

        $kelas7A = Kelas::factory()->create(['tingkat_id' => null, 'nama_kelas' => '7A']);
        $kelas7B = Kelas::factory()->create(['tingkat_id' => null, 'nama_kelas' => '7B']);
        $kelas8A = Kelas::factory()->create(['tingkat_id' => $tingkat8->id, 'nama_kelas' => '8A']);

        // Index renders checkboxes and bulk tingkat UI
        $this->actingAs($admin)
            ->get(route('admin.kelas.index'))
            ->assertOk()
            ->assertSee('id="select-all-kelas"', false)
            ->assertSee('kelas-row-checkbox', false)
            ->assertSee('Atur Tingkat')
            ->assertSee('Hapus Terpilih')
            ->assertSee('Hapus Semua');

        // Non-admin forbidden
        $this->actingAs($tendik)
            ->patch(route('admin.kelas.bulk-tingkat'), [
                'kelas_ids' => [$kelas7A->id],
                'tingkat_id' => $tingkat7->id,
            ])
            ->assertForbidden();

        // Validation failure when no kelas selected or tingkat missing
        $this->actingAs($admin)
            ->patch(route('admin.kelas.bulk-tingkat'), [
                'kelas_ids' => [],
                'tingkat_id' => '',
            ])
            ->assertSessionHasErrors(['kelas_ids', 'tingkat_id']);

        // Bulk assign tingkat to 7A and 7B while preserving filters
        $this->actingAs($admin)
            ->patch(route('admin.kelas.bulk-tingkat'), [
                'kelas_ids' => [$kelas7A->id, $kelas7B->id],
                'tingkat_id' => $tingkat7->id,
                'filter_search' => '7',
            ])
            ->assertRedirect(route('admin.kelas.index', ['search' => '7']))
            ->assertSessionHas('toast_success');

        $this->assertSame($tingkat7->id, $kelas7A->fresh()->tingkat_id);
        $this->assertSame($tingkat7->id, $kelas7B->fresh()->tingkat_id);
        $this->assertSame($tingkat8->id, $kelas8A->fresh()->tingkat_id);

        // Bulk clear tingkat using 'none'
        $this->actingAs($admin)
            ->patch(route('admin.kelas.bulk-tingkat'), [
                'kelas_ids' => [$kelas7B->id],
                'tingkat_id' => 'none',
            ])
            ->assertRedirect(route('admin.kelas.index'))
            ->assertSessionHas('toast_success');

        $this->assertSame($tingkat7->id, $kelas7A->fresh()->tingkat_id);
        $this->assertNull($kelas7B->fresh()->tingkat_id);
    }

    public function test_admin_can_bulk_destroy_and_destroy_all_kelas(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $kelas1 = Kelas::factory()->create(['tingkat_id' => null, 'nama_kelas' => '7A']);
        $kelas2 = Kelas::factory()->create(['tingkat_id' => null, 'nama_kelas' => '7B']);
        $kelas3 = Kelas::factory()->create(['tingkat_id' => null, 'nama_kelas' => '8A']);

        $student = Student::factory()->create(['kelas_id' => $kelas3->id]);

        // Non-admin cannot bulk destroy or destroy all
        $this->actingAs($guru)
            ->delete(route('admin.kelas.bulk-destroy'), ['kelas_ids' => [$kelas1->id]])
            ->assertForbidden();

        $this->actingAs($guru)
            ->delete(route('admin.kelas.destroy-all'))
            ->assertForbidden();

        // Bulk destroy selected kelas1 & kelas2
        $this->actingAs($admin)
            ->delete(route('admin.kelas.bulk-destroy'), [
                'kelas_ids' => [$kelas1->id, $kelas2->id],
                'filter_search' => '7',
            ])
            ->assertRedirect(route('admin.kelas.index', ['search' => '7']))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseMissing('kelas', ['id' => $kelas1->id]);
        $this->assertDatabaseMissing('kelas', ['id' => $kelas2->id]);
        $this->assertDatabaseHas('kelas', ['id' => $kelas3->id]);

        // Destroy all remaining kelas; students remain intact with kelas_id = null
        $this->actingAs($admin)
            ->delete(route('admin.kelas.destroy-all'))
            ->assertRedirect(route('admin.kelas.index'))
            ->assertSessionHas('toast_success');

        $this->assertSame(0, Kelas::count());
        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'kelas_id' => null,
        ]);

        // Hapus Semua button is hidden when empty, and calling endpoint returns toast_error
        $this->actingAs($admin)
            ->get(route('admin.kelas.index'))
            ->assertOk()
            ->assertDontSee('id="delete-all-kelas-btn"', false);

        $this->actingAs($admin)
            ->delete(route('admin.kelas.destroy-all'))
            ->assertRedirect(route('admin.kelas.index'))
            ->assertSessionHas('toast_error');
    }
}
