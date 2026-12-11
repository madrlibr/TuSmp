<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Support\AvatarImageHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_user_management(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_search_filter_and_paginate_users(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create([
            'name' => 'Admin Utama',
            'email' => 'admin.utama@tusmp.sch.id',
        ]);

        User::factory()->withRole(User::ROLE_GURU)->create([
            'name' => 'Guru Matematika',
            'email' => 'guru.mtk@tusmp.sch.id',
        ]);

        User::factory()->withRole(User::ROLE_SISWA)->count(11)->create();

        // Page 1 shows 10 items (13 total users -> 2 pages)
        $response = $this->actingAs($admin)->get(route('admin.users.index'));
        $response->assertOk()
            ->assertSee('Kelola User')
            ->assertSee('Menampilkan')
            ->assertSee('?page=2');

        // Search by name/email
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['search' => 'Guru Matematika']))
            ->assertOk()
            ->assertSee('guru.mtk@tusmp.sch.id')
            ->assertDontSee('admin.utama@tusmp.sch.id');

        // Filter by role
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['role' => User::ROLE_GURU]))
            ->assertOk()
            ->assertSee('Guru Matematika')
            ->assertSee('guru.mtk@tusmp.sch.id')
            ->assertDontSee('admin.utama@tusmp.sch.id');
    }

    public function test_admin_can_create_update_and_delete_users(): void
    {
        Storage::fake('public');

        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('Tambah User')
            ->assertSee('Foto Profil')
            ->assertSee('w-full rounded-xl', false)
            ->assertDontSee('max-w-2xl rounded-xl', false)
            ->assertSee('avatar-adjust-trigger', false)
            ->assertSee('avatar-adjust-modal', false)
            ->assertSee('Pilih foto terlebih dahulu.');

        $avatarFile = UploadedFile::fake()->image('profil.jpg', 200, 200);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Tendik Baru',
                'email' => 'tendik.baru@tusmp.sch.id',
                'password' => 'password123',
                'role' => User::ROLE_TENDIK,
                'avatar' => $avatarFile,
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('toast_success');

        $created = User::where('email', 'tendik.baru@tusmp.sch.id')->firstOrFail();
        $this->assertSame(User::ROLE_TENDIK, $created->role);
        $this->assertNotNull($created->avatar);
        Storage::disk('public')->assertExists($created->avatar);
        $firstAvatar = $created->avatar;
        $firstThumb = AvatarImageHelper::thumbPath($firstAvatar);
        Storage::disk('public')->assertExists($firstThumb);

        $this->actingAs($admin)
            ->get(route('admin.users.edit', $created))
            ->assertOk()
            ->assertSee('Edit User')
            ->assertSee($created->email)
            ->assertSee($created->avatarUrl())
            ->assertSee('w-full rounded-xl', false)
            ->assertDontSee('max-w-2xl rounded-xl', false)
            ->assertSee('avatar-adjust-trigger', false)
            ->assertSee('avatar-adjust-modal', false);

        $newAvatarFile = UploadedFile::fake()->image('profil-baru.png', 200, 200);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $created), [
                'name' => 'Tendik Updated',
                'email' => 'tendik.baru@tusmp.sch.id',
                'role' => User::ROLE_GURU,
                'avatar' => $newAvatarFile,
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('toast_success');

        $created->refresh();
        $this->assertSame('Tendik Updated', $created->name);
        $this->assertSame(User::ROLE_GURU, $created->role);
        $this->assertNotSame($firstAvatar, $created->avatar);
        Storage::disk('public')->assertMissing($firstAvatar);
        Storage::disk('public')->assertMissing($firstThumb);
        Storage::disk('public')->assertExists($created->avatar);
        $secondAvatar = $created->avatar;
        $secondThumb = AvatarImageHelper::thumbPath($secondAvatar);
        Storage::disk('public')->assertExists($secondThumb);

        $this->actingAs($admin)
            ->get('http://localhost:8000/admin/users')
            ->assertOk()
            ->assertSee('http://localhost:8000/storage/'.$created->avatar)
            ->assertSee('http://localhost:8000/storage/'.$secondThumb)
            ->assertSee('avatar-preview-trigger', false)
            ->assertSee('index-avatar-preview-modal', false)
            ->assertSee('decoding="async"', false);

        // Cannot delete self
        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('toast_error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // Can delete other user and clean up avatar
        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $created))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('toast_success');
        $this->assertDatabaseMissing('users', ['id' => $created->id]);
        Storage::disk('public')->assertMissing($secondAvatar);
        Storage::disk('public')->assertMissing($secondThumb);
    }
}
