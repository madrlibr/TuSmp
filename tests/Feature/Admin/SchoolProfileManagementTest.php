<?php

namespace Tests\Feature\Admin;

use App\Models\SchoolBanner;
use App\Models\SchoolProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchoolProfileManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_school_profile_management(): void
    {
        $tendik = User::factory()->withRole(User::ROLE_TENDIK)->create();

        $this->actingAs($tendik)
            ->get(route('admin.profile_sekolah.index'))
            ->assertForbidden();
    }

    public function test_admin_can_update_profile_and_manage_banners(): void
    {
        Storage::fake('public');

        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.profile_sekolah.index'))
            ->assertOk()
            ->assertSee('Profil Sekolah')
            ->assertSee('Kepala Sekolah &amp; Sambutan', false)
            ->assertSee('Unggah Foto Banner');

        $this->actingAs($admin)
            ->put(route('admin.profile_sekolah.update'), [
                'principal_name' => 'Dra. Siti Aminah, M.Pd.',
                'principal_title' => 'Kepala Sekolah',
                'welcome_message' => "Assalamu'alaikum.\n\nSelamat datang di sekolah kami.",
                'principal_photo' => UploadedFile::fake()->image('principal.jpg', 480, 600),
            ])
            ->assertRedirect(route('admin.profile_sekolah.index'));

        $profile = SchoolProfile::current();

        $this->assertNotNull($profile);
        $this->assertSame('Dra. Siti Aminah, M.Pd.', $profile->principal_name);
        $this->assertSame('Kepala Sekolah', $profile->principal_title);
        $this->assertStringContainsString('Selamat datang', $profile->welcome_message);
        $this->assertNotNull($profile->principal_photo);
        Storage::disk('public')->assertExists($profile->principal_photo);

        $this->actingAs($admin)
            ->post(route('admin.profile_sekolah.banners.store'), [
                'images' => [
                    UploadedFile::fake()->image('banner-1.jpg', 1600, 900),
                    UploadedFile::fake()->image('banner-2.jpg', 1600, 900),
                ],
            ])
            ->assertRedirect();

        $this->assertSame(2, SchoolBanner::query()->count());

        $banner = SchoolBanner::query()->ordered()->first();
        $this->assertNotNull($banner);
        Storage::disk('public')->assertExists($banner->image_path);

        $this->actingAs($admin)
            ->put(route('admin.profile_sekolah.banners.update', $banner), [
                'alt_text' => 'Kegiatan upacara bendera',
                'sort_order' => 5,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $banner->refresh();
        $this->assertSame('Kegiatan upacara bendera', $banner->alt_text);
        $this->assertSame(5, $banner->sort_order);
        $this->assertTrue($banner->is_active);

        $this->get('/')
            ->assertOk()
            ->assertSee('Dra. Siti Aminah, M.Pd.')
            ->assertSee('Kegiatan upacara bendera')
            ->assertSee('Sambutan Kepala Sekolah');

        $this->actingAs($admin)
            ->delete(route('admin.profile_sekolah.banners.destroy', $banner))
            ->assertRedirect();

        $this->assertDatabaseMissing('school_banners', ['id' => $banner->id]);
        Storage::disk('public')->assertMissing($banner->image_path);
    }
}
