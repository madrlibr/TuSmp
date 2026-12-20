<?php

namespace Tests\Feature\Admin;

use App\Models\Berita;
use App\Models\GaleriSekolah;
use App\Models\KalenderLibur;
use App\Models\SchoolProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicHomepageSectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_shows_new_sections_and_admin_can_manage_berita_and_galeri(): void
    {
        Storage::fake('public');

        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.profile_sekolah.index'))
            ->assertOk()
            ->assertSee('Hero &amp; Tagline', false)
            ->assertSee('Statistik / Data Sekolah')
            ->assertSee('Berita &amp; Pengumuman', false)
            ->assertSee('Agenda / Kalender Akademik')
            ->assertSee('Galeri Foto &amp; Video', false)
            ->assertSee('CTA &amp; Media Sosial', false);

        $this->actingAs($admin)
            ->put(route('admin.profile_sekolah.hero.update'), [
                'tagline' => 'Belajar, Berkarakter, Berprestasi',
            ])
            ->assertRedirect(route('admin.profile_sekolah.index', ['tab' => 'hero']));

        $this->actingAs($admin)
            ->put(route('admin.profile_sekolah.statistik.update'), [
                'achievement_count' => 12,
            ])
            ->assertRedirect(route('admin.profile_sekolah.index', ['tab' => 'statistik']));

        $this->actingAs($admin)
            ->put(route('admin.profile_sekolah.cta.update'), [
                'instagram_url' => 'https://instagram.com/smpn3cipatat',
                'ppdb_url' => 'https://ppdb.smps.example.id',
                'elearning_url' => 'https://elearning.smps.example.id',
            ])
            ->assertRedirect(route('admin.profile_sekolah.index', ['tab' => 'cta']));

        // Form lama (Sambutan/Kontak) tidak boleh menghapus isian modul baru.
        $this->actingAs($admin)
            ->put(route('admin.profile_sekolah.update'), [
                'principal_name' => 'Dra. Siti Aminah, M.Pd.',
            ])
            ->assertRedirect(route('admin.profile_sekolah.index', ['tab' => 'sambutan']));

        $this->actingAs($admin)
            ->put(route('admin.profile_sekolah.kontak.update'), [
                'address' => 'Jl. Raya Cipatat No. 10',
            ])
            ->assertRedirect(route('admin.profile_sekolah.index', ['tab' => 'kontak']));

        $profileAfterLegacyForms = SchoolProfile::current();
        $this->assertSame('Belajar, Berkarakter, Berprestasi', $profileAfterLegacyForms->tagline);
        $this->assertSame(12, $profileAfterLegacyForms->achievement_count);
        $this->assertSame('https://instagram.com/smpn3cipatat', $profileAfterLegacyForms->instagram_url);

        $this->actingAs($admin)
            ->post(route('admin.profile_sekolah.berita.store'), [
                'judul' => 'Pengumuman PPDB Dibuka',
                'kategori' => 'pengumuman',
                'ringkasan' => 'Pendaftaran peserta didik baru telah dibuka.',
                'tanggal_terbit' => now()->toDateString(),
                'image' => UploadedFile::fake()->image('berita.jpg', 800, 500),
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.profile_sekolah.index', ['tab' => 'berita']));

        $berita = Berita::query()->firstOrFail();
        $this->assertSame('Pengumuman PPDB Dibuka', $berita->judul);
        Storage::disk('public')->assertExists($berita->image_path);

        Berita::create([
            'judul' => 'Berita Nonaktif Tidak Tampil',
            'kategori' => 'berita',
            'tanggal_terbit' => now()->toDateString(),
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.profile_sekolah.galeri.store'), [
                'judul' => 'Video Profil Sekolah',
                'jenis' => 'video',
                'video_url' => 'https://www.youtube.com/watch?v=abc123XYZ-_',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.profile_sekolah.index', ['tab' => 'galeri']));

        $galeri = GaleriSekolah::query()->firstOrFail();
        $this->assertSame('https://www.youtube.com/embed/abc123XYZ-_', $galeri->youtubeEmbedUrl());

        KalenderLibur::create([
            'jenis' => 'satuan',
            'cakupan' => 'seluruh',
            'tipe' => 'acara',
            'tanggal_mulai' => now()->addWeek()->toDateString(),
            'tanggal_selesai' => now()->addWeek()->toDateString(),
            'keterangan' => 'Upacara Bendera Gabungan',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Belajar, Berkarakter, Berprestasi')
            ->assertSee('Data sekolah singkat')
            ->assertSee('Prestasi Tercatat')
            ->assertSee('12')
            ->assertSee('Pengumuman PPDB Dibuka')
            ->assertSee('Pendaftaran peserta didik baru telah dibuka.')
            ->assertDontSee('Berita Nonaktif Tidak Tampil')
            ->assertSee('Upacara Bendera Gabungan')
            ->assertSee('Video Profil Sekolah')
            ->assertSee('https://www.youtube.com/embed/abc123XYZ-_', false)
            ->assertSee('Daftar PPDB')
            ->assertSee('https://ppdb.smps.example.id', false)
            ->assertSee('https://elearning.smps.example.id', false)
            ->assertSee('https://instagram.com/smpn3cipatat', false);

        $this->actingAs($admin)
            ->put(route('admin.profile_sekolah.berita.update', $berita), [
                'judul' => 'Pengumuman PPDB Diperbarui',
                'kategori' => 'pengumuman',
                'tanggal_terbit' => now()->toDateString(),
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.profile_sekolah.index', ['tab' => 'berita']));

        $this->assertSame('Pengumuman PPDB Diperbarui', $berita->refresh()->judul);

        $this->actingAs($admin)
            ->delete(route('admin.profile_sekolah.berita.destroy', $berita))
            ->assertRedirect(route('admin.profile_sekolah.index', ['tab' => 'berita']));

        $this->assertDatabaseMissing('berita', ['id' => $berita->id]);

        $this->actingAs($admin)
            ->delete(route('admin.profile_sekolah.galeri.destroy', $galeri))
            ->assertRedirect(route('admin.profile_sekolah.index', ['tab' => 'galeri']));

        $this->assertDatabaseMissing('galeri_sekolah', ['id' => $galeri->id]);

        $profile = SchoolProfile::current();
        $this->assertSame('Belajar, Berkarakter, Berprestasi', $profile->tagline);
        $this->assertSame(12, $profile->achievement_count);
    }
}
