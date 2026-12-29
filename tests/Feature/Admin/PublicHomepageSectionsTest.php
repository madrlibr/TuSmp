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
            ->assertRedirect(route('admin.profile_sekolah.hero'));

        $this->actingAs($admin)
            ->put(route('admin.profile_sekolah.statistik.update'), [
                'achievement_count' => 12,
            ])
            ->assertRedirect(route('admin.profile_sekolah.statistik'));

        $this->actingAs($admin)
            ->put(route('admin.profile_sekolah.cta.update'), [
                'instagram_url' => 'https://instagram.com/smpn3cipatat',
                'ppdb_url' => 'https://ppdb.smps.example.id',
                'elearning_url' => 'https://elearning.smps.example.id',
            ])
            ->assertRedirect(route('admin.profile_sekolah.cta'));

        // Form lama (Sambutan/Kontak) tidak boleh menghapus isian modul baru.
        $this->actingAs($admin)
            ->put(route('admin.profile_sekolah.update'), [
                'principal_name' => 'Dra. Siti Aminah, M.Pd.',
            ])
            ->assertRedirect(route('admin.profile_sekolah.sambutan'));

        $this->actingAs($admin)
            ->put(route('admin.profile_sekolah.kontak.update'), [
                'address' => 'Jl. Raya Cipatat No. 10',
            ])
            ->assertRedirect(route('admin.profile_sekolah.kontak'));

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
            ->assertRedirect(route('admin.profile_sekolah.berita'));

        $berita = Berita::query()->where('judul', 'Pengumuman PPDB Dibuka')->firstOrFail();
        $this->assertSame('Pengumuman PPDB Dibuka', $berita->judul);
        Storage::disk('public')->assertExists($berita->image_path);

        $beritaNonaktif = Berita::create([
            'judul' => 'Berita Nonaktif Tidak Tampil',
            'kategori' => 'berita',
            'isi' => 'Isi berita nonaktif.',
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
            ->assertRedirect(route('admin.profile_sekolah.galeri'));

        $galeri = GaleriSekolah::query()->firstOrFail();
        $this->assertSame('https://www.youtube.com/embed/abc123XYZ-_', $galeri->youtubeEmbedUrl());

        $agenda = KalenderLibur::create([
            'jenis' => 'satuan',
            'cakupan' => 'seluruh',
            'tipe' => 'acara',
            'tanggal_mulai' => now()->addWeek()->toDateString(),
            'tanggal_selesai' => now()->addWeek()->toDateString(),
            'keterangan' => 'Upacara Bendera Gabungan',
        ]);

        SchoolProfile::current()?->update(['logo' => 'school/logo-sekolah.png']);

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
            ->assertSee(route('publik.berita.show', $berita), false)
            ->assertSee(route('publik.agenda.show', $agenda), false)
            ->assertSee(route('publik.galeri.show', $galeri), false)
            ->assertSee('storage/school/logo-sekolah.png', false)
            ->assertSee('Daftar PPDB')
            ->assertSee('https://ppdb.smps.example.id', false)
            ->assertSee('https://elearning.smps.example.id', false)
            ->assertSee('https://instagram.com/smpn3cipatat', false);

        $this->get(route('publik.berita.show', $berita))
            ->assertOk()
            ->assertSee('Pengumuman PPDB Dibuka')
            ->assertSee('Pendaftaran peserta didik baru telah dibuka.');

        $this->get(route('publik.berita.show', $beritaNonaktif))
            ->assertNotFound();

        $this->get(route('publik.agenda.show', $agenda))
            ->assertOk()
            ->assertSee('Upacara Bendera Gabungan');

        $this->get(route('publik.galeri.show', $galeri))
            ->assertOk()
            ->assertSee('Video Profil Sekolah')
            ->assertSee('https://www.youtube.com/embed/abc123XYZ-_', false);

        $this->actingAs($admin)
            ->put(route('admin.profile_sekolah.berita.update', $berita), [
                'judul' => 'Pengumuman PPDB Diperbarui',
                'kategori' => 'pengumuman',
                'tanggal_terbit' => now()->toDateString(),
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.profile_sekolah.berita'));

        $this->assertSame('Pengumuman PPDB Diperbarui', $berita->refresh()->judul);

        $this->actingAs($admin)
            ->delete(route('admin.profile_sekolah.berita.destroy', $berita))
            ->assertRedirect(route('admin.profile_sekolah.berita'));

        $this->assertDatabaseMissing('berita', ['id' => $berita->id]);

        $this->actingAs($admin)
            ->delete(route('admin.profile_sekolah.galeri.destroy', $galeri))
            ->assertRedirect(route('admin.profile_sekolah.galeri'));

        $this->assertDatabaseMissing('galeri_sekolah', ['id' => $galeri->id]);

        $profile = SchoolProfile::current();
        $this->assertSame('Belajar, Berkarakter, Berprestasi', $profile->tagline);
        $this->assertSame(12, $profile->achievement_count);
    }

    public function test_admin_berita_list_is_paginated_searchable_and_filterable(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        for ($i = 1; $i <= 12; $i++) {
            Berita::create([
                'judul' => 'Berita Uji '.$i,
                'kategori' => $i % 2 === 0 ? Berita::KATEGORI_PENGUMUMAN : Berita::KATEGORI_BERITA,
                'ringkasan' => 'Ringkasan uji '.$i,
                'tanggal_terbit' => now()->subDays($i)->toDateString(),
                'is_active' => $i !== 12,
            ]);
        }

        Berita::create([
            'judul' => 'Berita Unik Dicari',
            'kategori' => Berita::KATEGORI_BERITA,
            'tanggal_terbit' => now()->subDays(30)->toDateString(),
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.profile_sekolah.berita'))
            ->assertOk()
            ->assertSee('Tambah Berita')
            ->assertSee('dari 13 berita')
            ->assertSee('Berita Uji 1')
            ->assertDontSee('Berita Unik Dicari');

        $this->actingAs($admin)
            ->get(route('admin.profile_sekolah.berita', ['page' => 2]))
            ->assertOk()
            ->assertSee('Berita Unik Dicari');

        $this->actingAs($admin)
            ->get(route('admin.profile_sekolah.berita', ['q' => 'Unik Dicari']))
            ->assertOk()
            ->assertSee('Berita Unik Dicari')
            ->assertDontSee('Berita Uji 1');

        $this->actingAs($admin)
            ->get(route('admin.profile_sekolah.berita', ['kategori' => Berita::KATEGORI_BERITA, 'status' => 'nonaktif']))
            ->assertOk()
            ->assertSee('0 berita')
            ->assertDontSee('Berita Uji 1');
    }
}
