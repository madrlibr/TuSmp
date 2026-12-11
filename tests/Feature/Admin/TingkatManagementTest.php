<?php

namespace Tests\Feature\Admin;

use App\Models\Kelas;
use App\Models\Tingkat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TingkatManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_tingkat_management(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->get(route('admin.tingkat.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_search_paginate_and_see_rombel_count_and_total_data(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $tingkatTujuh = Tingkat::factory()->create([
            'nama_tingkat' => 'Kelas VII',
            'kode_tingkat' => 'VII',
        ]);

        Kelas::factory()->count(3)->create([
            'tingkat_id' => $tingkatTujuh->id,
        ]);

        for ($i = 1; $i <= 11; $i++) {
            Tingkat::factory()->create([
                'nama_tingkat' => 'Tingkat Tambahan '.$i,
                'kode_tingkat' => 'T'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            ]);
        }

        // Page 1 shows 10 items out of 12 total -> 2 pages, sidebar span & dropdown present
        $this->actingAs($admin)
            ->get(route('admin.tingkat.index'))
            ->assertOk()
            ->assertSee('Akademik Siswa')
            ->assertSee('sidebar-kelas-dropdown', false)
            ->assertSee('Kelola Tingkat')
            ->assertSee('Total:')
            ->assertSee('12')
            ->assertSee('Menampilkan')
            ->assertSee('?page=2');

        // Search by nama_tingkat or kode_tingkat
        $this->actingAs($admin)
            ->get(route('admin.tingkat.index', ['search' => 'VII']))
            ->assertOk()
            ->assertSee('Kelas VII')
            ->assertSee('VII')
            ->assertSee('3')
            ->assertSee('rombel')
            ->assertDontSee('Tingkat Tambahan 1');
    }

    public function test_admin_can_create_edit_update_and_delete_tingkat_on_separate_pages(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        // Separate create page
        $this->actingAs($admin)
            ->get(route('admin.tingkat.create'))
            ->assertOk()
            ->assertSee('Tambah Tingkat')
            ->assertSee('Nama Tingkat')
            ->assertSee('Kode Tingkat');

        $this->actingAs($admin)
            ->post(route('admin.tingkat.store'), [
                'nama_tingkat' => 'Kelas VIII',
                'kode_tingkat' => 'VIII',
            ])
            ->assertRedirect(route('admin.tingkat.index'))
            ->assertSessionHas('toast_success');

        $tingkat = Tingkat::where('kode_tingkat', 'VIII')->firstOrFail();
        $this->assertSame('Kelas VIII', $tingkat->nama_tingkat);

        // Separate edit page
        $this->actingAs($admin)
            ->get(route('admin.tingkat.edit', ['tingkat' => $tingkat, 'search' => 'VIII']))
            ->assertOk()
            ->assertSee('Edit Tingkat')
            ->assertSee('Kelas VIII')
            ->assertSee('VIII');

        $this->actingAs($admin)
            ->put(route('admin.tingkat.update', $tingkat), [
                'nama_tingkat' => 'Kelas Delapan',
                'kode_tingkat' => '8',
                'filter_search' => '8',
            ])
            ->assertRedirect(route('admin.tingkat.index', ['search' => '8']))
            ->assertSessionHas('toast_success');

        $tingkat->refresh();
        $this->assertSame('Kelas Delapan', $tingkat->nama_tingkat);
        $this->assertSame('8', $tingkat->kode_tingkat);

        // Cannot delete tingkat while kelas still references it
        $kelas = Kelas::factory()->create([
            'tingkat_id' => $tingkat->id,
            'nama_kelas' => '8A',
            'jumlah_siswa' => 30,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.tingkat.destroy', $tingkat))
            ->assertRedirect(route('admin.tingkat.index'))
            ->assertSessionHas('toast_error');
        $this->assertDatabaseHas('tingkat', ['id' => $tingkat->id]);

        // Can delete after kelas is removed
        $kelas->delete();

        $this->actingAs($admin)
            ->delete(route('admin.tingkat.destroy', $tingkat))
            ->assertRedirect(route('admin.tingkat.index'))
            ->assertSessionHas('toast_success');
        $this->assertDatabaseMissing('tingkat', ['id' => $tingkat->id]);
    }
}
