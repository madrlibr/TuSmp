<?php

namespace Tests\Feature\Admin;

use App\Models\ProfilSekolah;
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

        foreach (['sambutan', 'banners.index', 'hero', 'statistik', 'kontak', 'berita', 'agenda', 'galeri', 'cta', 'logo'] as $page) {
            $this->actingAs($tendik)
                ->get(route('admin.profile_sekolah.'.$page))
                ->assertForbidden();
        }
    }

    public function test_admin_can_update_profile_and_manage_banners(): void
    {
        Storage::fake('public');

        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.profile_sekolah.index'))
            ->assertOk()
            ->assertSee('Manajemen Profil')
            ->assertDontSee('<h1 class="text-2xl font-semibold tracking-tight text-slate-900">Profil Sekolah</h1>', false)
            ->assertSee('Profil &amp; Sambutan', false)
            ->assertSee('Logo Sekolah')
            ->assertSee('Banner')
            ->assertSee('Kontak &amp; Peta', false)
            ->assertSee('Berita &amp; Pengumuman', false)
            ->assertSee('Galeri Foto &amp; Video', false);

        // Halaman terpisah per bagian manajemen profil.
        $this->actingAs($admin)
            ->get(route('admin.profile_sekolah.sambutan'))
            ->assertOk()
            ->assertSee('Simpan Profil')
            ->assertDontSee('Unggah Foto Banner');

        $this->actingAs($admin)
            ->get(route('admin.profile_sekolah.banners.index'))
            ->assertOk()
            ->assertSee('Unggah Foto Banner')
            ->assertSee('multiple', false)
            ->assertSee('foto akan diunggah sekaligus')
            ->assertSee('Daftar Banner');

        $this->actingAs($admin)
            ->get(route('admin.profile_sekolah.kontak'))
            ->assertOk()
            ->assertSee('Simpan Kontak');

        $this->actingAs($admin)
            ->get(route('admin.profile_sekolah.berita'))
            ->assertOk()
            ->assertSee('Tambah Berita');

        $this->actingAs($admin)
            ->get(route('admin.profile_sekolah.galeri'))
            ->assertOk()
            ->assertSee('Tambah Galeri');

        foreach (['hero' => 'Simpan Tagline', 'statistik' => 'Simpan Statistik', 'cta' => 'Simpan CTA &amp; Media Sosial', 'agenda' => 'Kelola Kalender Libur', 'logo' => 'Simpan Logo'] as $page => $text) {
            $this->actingAs($admin)
                ->get(route('admin.profile_sekolah.'.$page))
                ->assertOk()
                ->assertSee($text, false);
        }

        $this->actingAs($admin)
            ->put(route('admin.profile_sekolah.update'), [
                'principal_name' => 'Dra. Siti Aminah, M.Pd.',
                'principal_title' => 'Kepala Sekolah',
                'welcome_message' => "Assalamu'alaikum.\n\nSelamat datang di sekolah kami.",
                'principal_photo' => UploadedFile::fake()->image('principal.jpg', 480, 600),
            ])
            ->assertRedirect(route('admin.profile_sekolah.sambutan'));

        $this->actingAs($admin)
            ->put(route('admin.profile_sekolah.kontak.update'), [
                'address' => 'Jl. Raya Cipatat No. 10, Kec. Cipatat, Kab. Bandung Barat',
                'phone' => '(022) 1234567',
                'email' => 'info@smpn3cipatat.sch.id',
                'whatsapp' => '0812-3456-7890',
                'operational_hours' => 'Senin–Jumat, 07.00–15.00 WIB',
                'map_embed_url' => '<iframe src="https://www.google.com/maps?q=SMPN+3+Cipatat&amp;output=embed"></iframe>',
                'map_url' => 'https://www.google.com/maps/search/?api=1&query=SMPN+3+Cipatat',
            ])
            ->assertRedirect(route('admin.profile_sekolah.kontak'));

        $profile = SchoolProfile::current();

        $this->assertNotNull($profile);
        $this->assertSame('Dra. Siti Aminah, M.Pd.', $profile->principal_name);
        $this->assertSame('Kepala Sekolah', $profile->principal_title);
        $this->assertStringContainsString('Selamat datang', $profile->welcome_message);
        $this->assertSame('Jl. Raya Cipatat No. 10, Kec. Cipatat, Kab. Bandung Barat', $profile->address);
        $this->assertSame('(022) 1234567', $profile->phone);
        $this->assertSame('info@smpn3cipatat.sch.id', $profile->email);
        $this->assertSame('0812-3456-7890', $profile->whatsapp);
        $this->assertSame('Senin–Jumat, 07.00–15.00 WIB', $profile->operational_hours);
        $this->assertSame('https://wa.me/6281234567890', $profile->whatsappUrl());
        $this->assertStringContainsString('output=embed', $profile->mapsEmbedUrl());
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
            ->assertSee('Sambutan Kepala Sekolah')
            ->assertSee('Hubungi &amp; kunjungi kami', false)
            ->assertSee('Jl. Raya Cipatat No. 10, Kec. Cipatat, Kab. Bandung Barat')
            ->assertSee('info@smpn3cipatat.sch.id')
            ->assertSee('Senin–Jumat, 07.00–15.00 WIB')
            ->assertSee('https://wa.me/6281234567890', false)
            ->assertSee('Peta lokasi SMPN 3 Cipatat');

        $this->actingAs($admin)
            ->delete(route('admin.profile_sekolah.banners.destroy', $banner))
            ->assertRedirect();

        $this->assertDatabaseMissing('school_banners', ['id' => $banner->id]);
        Storage::disk('public')->assertMissing($banner->image_path);
    }

    public function test_admin_can_upload_many_banner_photos_at_once(): void
    {
        Storage::fake('public');

        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $images = [];

        for ($i = 1; $i <= 12; $i++) {
            $images[] = UploadedFile::fake()->image('banner-'.$i.'.jpg', 800, 450);
        }

        $this->actingAs($admin)
            ->post(route('admin.profile_sekolah.banners.store'), [
                'images' => $images,
            ])
            ->assertRedirect()
            ->assertSessionHas('toast_success', '12 banner berhasil diunggah.');

        $this->assertSame(12, SchoolBanner::query()->count());
    }

    public function test_admin_can_upload_replace_and_remove_school_logo(): void
    {
        Storage::fake('public');

        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->put(route('admin.profile_sekolah.logo.update'), [
                'logo' => UploadedFile::fake()->image('logo.png', 512, 512),
            ])
            ->assertRedirect(route('admin.profile_sekolah.logo'))
            ->assertSessionHas('toast_success', 'Logo sekolah berhasil diperbarui.');

        $profile = SchoolProfile::current();

        $this->assertNotNull($profile?->logo);
        Storage::disk('public')->assertExists($profile->logo);
        $this->assertStringContainsString('storage/'.$profile->logo, $profile->logo_url);
        $this->assertSame($profile->logo_url, ProfilSekolah::first()?->logo_url);

        $firstLogoPath = $profile->logo;

        $this->actingAs($admin)
            ->put(route('admin.profile_sekolah.logo.update'), [
                'logo' => UploadedFile::fake()->image('logo-baru.png', 512, 512),
            ])
            ->assertRedirect(route('admin.profile_sekolah.logo'));

        $profile->refresh();
        Storage::disk('public')->assertMissing($firstLogoPath);
        Storage::disk('public')->assertExists($profile->logo);

        $secondLogoPath = $profile->logo;

        $this->actingAs($admin)
            ->put(route('admin.profile_sekolah.logo.update'), [
                'remove_logo' => '1',
            ])
            ->assertRedirect(route('admin.profile_sekolah.logo'));

        $profile->refresh();
        $this->assertNull($profile->logo);
        $this->assertNull($profile->logo_url);
        Storage::disk('public')->assertMissing($secondLogoPath);
    }
}
