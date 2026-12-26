<?php

namespace Tests\Feature\Admin;

use App\Models\RbacModule;
use App\Models\RbacPermission;
use App\Models\User;
use App\Services\Rbac\HakAksesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacHakAksesTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_rbac_management(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($guru)
            ->get(route('admin.hak-akses.index'))
            ->assertForbidden();

        $this->actingAs($guru)
            ->get(route('admin.hak-akses.edit', $admin))
            ->assertForbidden();

        $this->actingAs($guru)
            ->put(route('admin.hak-akses.update', $admin), [])
            ->assertForbidden();

        $this->actingAs($guru)
            ->delete(route('admin.hak-akses.destroy', $admin))
            ->assertForbidden();
    }

    public function test_admin_can_view_user_list_with_add_access_action_and_filters(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create([
            'name' => 'Admin RBAC',
            'email' => 'admin.rbac@tusmp.sch.id',
        ]);
        $guru = User::factory()->withRole(User::ROLE_GURU)->create([
            'name' => 'Guru Sasaran',
            'email' => 'guru.sasaran@tusmp.sch.id',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.hak-akses.index'));

        $response->assertOk()
            ->assertSee('Hak Akses RBAC')
            ->assertSee('Tambah Hak Akses')
            ->assertSee('Guru Sasaran')
            ->assertSee('guru.sasaran@tusmp.sch.id')
            ->assertSee('Default role')
            ->assertSee(RbacModule::query()->aktif()->count().' modul tersedia')
            ->assertSee(route('admin.hak-akses.index'), false)
            ->assertSee('>Hak Akses</span>', false);

        $this->actingAs($admin)
            ->get(route('admin.hak-akses.index', ['search' => 'Guru Sasaran']))
            ->assertOk()
            ->assertSee('guru.sasaran@tusmp.sch.id')
            ->assertDontSee('admin.rbac@tusmp.sch.id');

        $this->actingAs($admin)
            ->get(route('admin.hak-akses.index', ['role' => User::ROLE_GURU]))
            ->assertOk()
            ->assertSee('Guru Sasaran')
            ->assertDontSee('admin.rbac@tusmp.sch.id');

        $this->assertNotNull($guru);
    }

    public function test_admin_can_open_access_editor_and_see_expandable_module_crud_checkboxes(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $usersModule = RbacModule::where('kode', 'users')->firstOrFail();
        $absensiModule = RbacModule::where('kode', 'absensi_scan')->firstOrFail();

        $response = $this->actingAs($admin)->get(route('admin.hak-akses.edit', $guru));

        $response->assertOk()
            ->assertSee('Tambah Hak Akses')
            ->assertSee('Daftar Modul & Hak Akses CRUD')
            ->assertSee('Kelola User')
            ->assertSee('Hak Akses RBAC')
            ->assertSee('Lihat')
            ->assertSee('Tambah')
            ->assertSee('Ubah')
            ->assertSee('Hapus')
            ->assertSee('name="permissions['.$usersModule->id.'][view]"', false)
            ->assertSee('name="permissions['.$usersModule->id.'][create]"', false)
            ->assertSee('name="permissions['.$usersModule->id.'][update]"', false)
            ->assertSee('name="permissions['.$usersModule->id.'][delete]"', false)
            ->assertSee('aria-controls="modul-panel-'.$usersModule->id.'"', false)
            ->assertSee('id="modul-panel-'.$usersModule->id.'"', false)
            ->assertSee('id="izin-'.$usersModule->id.'-view"', false);

        $html = $response->getContent();

        // Guru default: absensi scan view/create checked, kelola user tidak.
        $this->assertMatchesRegularExpression('/id="izin-'.$absensiModule->id.'-view"[^>]*checked/', $html);
        $this->assertMatchesRegularExpression('/id="izin-'.$absensiModule->id.'-create"[^>]*checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/id="izin-'.$absensiModule->id.'-delete"[^>]*checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/id="izin-'.$usersModule->id.'-view"[^>]*checked/', $html);
    }

    public function test_admin_can_grant_module_crud_permissions_to_user(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();
        $usersModule = RbacModule::where('kode', 'users')->firstOrFail();
        $kelasModule = RbacModule::where('kode', 'kelas')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.hak-akses.update', $guru), [
                'permissions' => [
                    $usersModule->id => ['view' => '1', 'create' => '1', 'delete' => '1'],
                    $kelasModule->id => ['view' => '1'],
                ],
            ])
            ->assertRedirect(route('admin.hak-akses.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('rbac_permissions', [
            'user_id' => $guru->id,
            'rbac_module_id' => $usersModule->id,
            'can_view' => true,
            'can_create' => true,
            'can_update' => false,
            'can_delete' => true,
        ]);
        $this->assertDatabaseHas('rbac_permissions', [
            'user_id' => $guru->id,
            'rbac_module_id' => $kelasModule->id,
            'can_view' => true,
            'can_create' => false,
            'can_update' => false,
            'can_delete' => false,
        ]);

        $service = app(HakAksesService::class);
        $this->assertTrue($service->can($guru, 'users', 'view'));
        $this->assertTrue($service->can($guru, 'users', 'create'));
        $this->assertFalse($service->can($guru, 'users', 'update'));
        $this->assertTrue($guru->canAksesModul('kelas', 'view'));
        $this->assertFalse($guru->canAksesModul('kelas', 'update'));

        // Form yang disimpan ulang dengan nilai default role akan menghapus override.
        $this->actingAs($admin)
            ->put(route('admin.hak-akses.update', $guru), [
                'permissions' => [
                    $usersModule->id => [],
                    $kelasModule->id => [],
                ],
            ])
            ->assertRedirect(route('admin.hak-akses.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseMissing('rbac_permissions', [
            'user_id' => $guru->id,
            'rbac_module_id' => $usersModule->id,
        ]);
    }

    public function test_admin_cannot_remove_own_rbac_management_access(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->put(route('admin.hak-akses.update', $admin), [])
            ->assertSessionHasErrors('permissions');

        $this->assertDatabaseMissing('rbac_permissions', [
            'user_id' => $admin->id,
        ]);
    }

    public function test_admin_can_reset_user_permissions_to_role_default(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();
        $usersModule = RbacModule::where('kode', 'users')->firstOrFail();

        RbacPermission::create([
            'user_id' => $guru->id,
            'rbac_module_id' => $usersModule->id,
            'can_view' => true,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.hak-akses.destroy', $guru))
            ->assertRedirect(route('admin.hak-akses.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseMissing('rbac_permissions', [
            'user_id' => $guru->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.hak-akses.destroy', $guru))
            ->assertRedirect(route('admin.hak-akses.index'))
            ->assertSessionHas('toast_error');
    }

    public function test_permission_override_is_enforced_by_module_middleware(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $target = User::factory()->withRole(User::ROLE_GURU)->create();
        $hakAksesModule = RbacModule::where('kode', 'hak_akses')->firstOrFail();

        RbacPermission::create([
            'user_id' => $admin->id,
            'rbac_module_id' => $hakAksesModule->id,
            'can_view' => true,
            'can_create' => false,
            'can_update' => false,
            'can_delete' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.hak-akses.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.hak-akses.edit', $target))
            ->assertOk();

        $this->actingAs($admin)
            ->put(route('admin.hak-akses.update', $target), [])
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('admin.hak-akses.destroy', $target))
            ->assertForbidden();
    }
}
