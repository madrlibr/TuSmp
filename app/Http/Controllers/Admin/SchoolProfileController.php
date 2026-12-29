<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use App\Models\GaleriSekolah;
use App\Models\KalenderLibur;
use App\Models\Kelas;
use App\Models\SchoolBanner;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\Tingkat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SchoolProfileController extends Controller
{
    /**
     * Show the school profile management hub (one card per sub-page).
     */
    public function index(): View
    {
        return view('admin.profile_sekolah.index', [
            'bannersCount' => SchoolBanner::query()->count(),
            'beritasCount' => Berita::query()->count(),
            'galerisCount' => GaleriSekolah::query()->count(),
            'logoSet' => filled(SchoolProfile::current()?->logo),
        ]);
    }

    /**
     * Principal photo, name, title and welcome message page.
     */
    public function sambutan(): View
    {
        return view('admin.profile_sekolah.sambutan', [
            'profile' => $this->profileOrNew(),
        ]);
    }

    /**
     * Homepage banner upload and list page.
     */
    public function banners(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        return view('admin.profile_sekolah.banner', [
            'banners' => SchoolBanner::query()
                ->ordered()
                ->when($search !== '', fn ($query) => $query->where('alt_text', 'like', '%'.$search.'%'))
                ->when($status === 'aktif', fn ($query) => $query->where('is_active', true))
                ->when($status === 'nonaktif', fn ($query) => $query->where('is_active', false))
                ->paginate(10)
                ->withQueryString(),
            'search' => $search,
            'statusFilter' => $status,
        ]);
    }

    /**
     * Hero tagline page.
     */
    public function hero(): View
    {
        return view('admin.profile_sekolah.hero', [
            'profile' => $this->profileOrNew(),
        ]);
    }

    /**
     * Homepage statistics page.
     */
    public function statistik(): View
    {
        $profile = $this->profileOrNew();

        return view('admin.profile_sekolah.statistik', [
            'profile' => $profile,
            'stats' => $this->schoolStats($profile),
        ]);
    }

    /**
     * Contact & map page.
     */
    public function kontak(): View
    {
        return view('admin.profile_sekolah.kontak', [
            'profile' => $this->profileOrNew(),
        ]);
    }

    /**
     * News/announcement page.
     */
    public function berita(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $kategori = (string) $request->query('kategori', '');
        $status = (string) $request->query('status', '');

        return view('admin.profile_sekolah.berita', [
            'beritas' => Berita::query()
                ->orderByDesc('tanggal_terbit')
                ->orderByDesc('id')
                ->when($search !== '', fn ($query) => $query->where(function ($q) use ($search) {
                    $q->where('judul', 'like', '%'.$search.'%')
                        ->orWhere('ringkasan', 'like', '%'.$search.'%');
                }))
                ->when(array_key_exists($kategori, Berita::KATEGORI_OPTIONS), fn ($query) => $query->where('kategori', $kategori))
                ->when($status === 'aktif', fn ($query) => $query->where('is_active', true))
                ->when($status === 'nonaktif', fn ($query) => $query->where('is_active', false))
                ->paginate(10)
                ->withQueryString(),
            'search' => $search,
            'kategoriFilter' => $kategori,
            'statusFilter' => $status,
        ]);
    }

    /**
     * Upcoming agenda preview page (managed via Kalender Libur).
     */
    public function agenda(): View
    {
        return view('admin.profile_sekolah.agenda', [
            'agendas' => KalenderLibur::query()
                ->where('cakupan', 'seluruh')
                ->whereDate('tanggal_selesai', '>=', now()->toDateString())
                ->orderBy('tanggal_mulai')
                ->limit(5)
                ->get(),
        ]);
    }

    /**
     * Gallery photo/video page.
     */
    public function galeri(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $jenis = (string) $request->query('jenis', '');
        $status = (string) $request->query('status', '');

        return view('admin.profile_sekolah.galeri', [
            'galeris' => GaleriSekolah::query()
                ->ordered()
                ->when($search !== '', fn ($query) => $query->where(function ($q) use ($search) {
                    $q->where('judul', 'like', '%'.$search.'%')
                        ->orWhere('alt_text', 'like', '%'.$search.'%');
                }))
                ->when(in_array($jenis, [GaleriSekolah::JENIS_FOTO, GaleriSekolah::JENIS_VIDEO], true), fn ($query) => $query->where('jenis', $jenis))
                ->when($status === 'aktif', fn ($query) => $query->where('is_active', true))
                ->when($status === 'nonaktif', fn ($query) => $query->where('is_active', false))
                ->paginate(10)
                ->withQueryString(),
            'search' => $search,
            'jenisFilter' => $jenis,
            'statusFilter' => $status,
        ]);
    }

    /**
     * CTA & social media links page.
     */
    public function cta(): View
    {
        return view('admin.profile_sekolah.cta', [
            'profile' => $this->profileOrNew(),
        ]);
    }

    /**
     * School logo page.
     */
    public function logo(): View
    {
        return view('admin.profile_sekolah.logo', [
            'profile' => $this->profileOrNew(),
        ]);
    }

    /**
     * The singleton school profile, or an unsaved instance for empty forms.
     */
    private function profileOrNew(): SchoolProfile
    {
        return SchoolProfile::current() ?? new SchoolProfile([
            'principal_title' => 'Kepala Sekolah',
        ]);
    }

    /**
     * Homepage statistics: automatic counts plus the manual achievement total.
     *
     * @return array<string, int>
     */
    private function schoolStats(SchoolProfile $profile): array
    {
        $prestasiTercatat = Student::query()
            ->where(function ($query) {
                $query->where(function ($q) {
                    $q->whereNotNull('prestasi_1')->where('prestasi_1', '!=', '');
                })
                    ->orWhere(function ($q) {
                        $q->whereNotNull('prestasi_2')->where('prestasi_2', '!=', '');
                    })
                    ->orWhere(function ($q) {
                        $q->whereNotNull('prestasi_3')->where('prestasi_3', '!=', '');
                    });
            })
            ->count();

        return [
            'siswa' => Student::query()->count(),
            'rombel' => Kelas::query()->count(),
            'tingkat' => Tingkat::query()->count(),
            'prestasi_tercatat' => $prestasiTercatat,
            'prestasi_tampil' => $profile->achievement_count ?? $prestasiTercatat,
        ];
    }

    /**
     * Update the principal photo, name, and welcome message.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'principal_name' => ['nullable', 'string', 'max:150'],
            'principal_title' => ['nullable', 'string', 'max:150'],
            'welcome_message' => ['nullable', 'string', 'max:5000'],
            'principal_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_principal_photo' => ['nullable', 'boolean'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'achievement_count' => ['nullable', 'integer', 'min:0', 'max:999999'],
        ]);

        $profile = SchoolProfile::query()->firstOrCreate([], [
            'principal_title' => 'Kepala Sekolah',
        ]);

        $payload = [
            'principal_name' => filled($validated['principal_name'] ?? null)
                ? trim((string) $validated['principal_name'])
                : null,
            'principal_title' => filled($validated['principal_title'] ?? null)
                ? trim((string) $validated['principal_title'])
                : 'Kepala Sekolah',
            'welcome_message' => filled($validated['welcome_message'] ?? null)
                ? trim((string) $validated['welcome_message'])
                : null,
        ];

        // Tagline & prestasi kini dikelola modul Hero/Statistik tersendiri;
        // hanya diubah bila ikut dikirim formulir ini.
        if ($request->exists('tagline')) {
            $payload['tagline'] = filled($validated['tagline'] ?? null)
                ? trim((string) $validated['tagline'])
                : null;
        }

        if ($request->exists('achievement_count')) {
            $payload['achievement_count'] = ($validated['achievement_count'] ?? null) !== null
                ? (int) $validated['achievement_count']
                : null;
        }

        if ($request->hasFile('principal_photo')) {
            $this->deleteStoredFile($profile->principal_photo);
            $payload['principal_photo'] = $request->file('principal_photo')
                ->store('school/principal', 'public');
        } elseif ($request->boolean('remove_principal_photo')) {
            $this->deleteStoredFile($profile->principal_photo);
            $payload['principal_photo'] = null;
        }

        $profile->update($payload);

        return redirect()
            ->route('admin.profile_sekolah.sambutan')
            ->with('toast_success', 'Profil sekolah berhasil diperbarui.');
    }

    /**
     * Update the contact & map module (separate from principal/welcome).
     */
    public function updateContact(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'operational_hours' => ['nullable', 'string', 'max:255'],
            'map_embed_url' => ['nullable', 'string', 'max:2000'],
            'map_url' => ['nullable', 'string', 'max:1000'],
            'instagram_url' => ['nullable', 'string', 'max:255'],
            'facebook_url' => ['nullable', 'string', 'max:255'],
            'youtube_url' => ['nullable', 'string', 'max:255'],
            'ppdb_url' => ['nullable', 'string', 'max:255'],
            'elearning_url' => ['nullable', 'string', 'max:255'],
        ]);

        $profile = SchoolProfile::query()->firstOrCreate([], [
            'principal_title' => 'Kepala Sekolah',
        ]);

        $payload = [];

        $contactFields = ['address', 'phone', 'email', 'whatsapp', 'operational_hours', 'map_embed_url', 'map_url'];

        foreach ($contactFields as $field) {
            $payload[$field] = filled($validated[$field] ?? null)
                ? trim((string) $validated[$field])
                : null;
        }

        // CTA & media sosial kini dikelola modul tersendiri;
        // hanya diubah bila ikut dikirim formulir ini.
        foreach (['instagram_url', 'facebook_url', 'youtube_url', 'ppdb_url', 'elearning_url'] as $field) {
            if ($request->exists($field)) {
                $payload[$field] = filled($validated[$field] ?? null)
                    ? trim((string) $validated[$field])
                    : null;
            }
        }

        $profile->update($payload);

        return redirect()
            ->route('admin.profile_sekolah.kontak')
            ->with('toast_success', 'Kontak & peta berhasil diperbarui.');
    }

    /**
     * Update the hero tagline shown on the homepage banner.
     */
    public function updateHero(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tagline' => ['nullable', 'string', 'max:255'],
        ]);

        $profile = SchoolProfile::query()->firstOrCreate([], [
            'principal_title' => 'Kepala Sekolah',
        ]);

        $profile->update([
            'tagline' => filled($validated['tagline'] ?? null)
                ? trim((string) $validated['tagline'])
                : null,
        ]);

        return redirect()
            ->route('admin.profile_sekolah.hero')
            ->with('toast_success', 'Tagline hero berhasil diperbarui.');
    }

    /**
     * Update the manually-managed achievement count for the homepage stats.
     * Student/rombel/tingkat counts are computed automatically.
     */
    public function updateStatistik(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'achievement_count' => ['nullable', 'integer', 'min:0', 'max:999999'],
        ]);

        $profile = SchoolProfile::query()->firstOrCreate([], [
            'principal_title' => 'Kepala Sekolah',
        ]);

        $profile->update([
            'achievement_count' => ($validated['achievement_count'] ?? null) !== null
                ? (int) $validated['achievement_count']
                : null,
        ]);

        return redirect()
            ->route('admin.profile_sekolah.statistik')
            ->with('toast_success', 'Statistik sekolah berhasil diperbarui.');
    }

    /**
     * Update CTA links (PPDB, e-learning) and social media URLs.
     */
    public function updateCallToAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ppdb_url' => ['nullable', 'string', 'max:255'],
            'elearning_url' => ['nullable', 'string', 'max:255'],
            'instagram_url' => ['nullable', 'string', 'max:255'],
            'facebook_url' => ['nullable', 'string', 'max:255'],
            'youtube_url' => ['nullable', 'string', 'max:255'],
        ]);

        $profile = SchoolProfile::query()->firstOrCreate([], [
            'principal_title' => 'Kepala Sekolah',
        ]);

        $payload = [];

        foreach (array_keys($validated) as $field) {
            $payload[$field] = filled($validated[$field] ?? null)
                ? trim((string) $validated[$field])
                : null;
        }

        $profile->update($payload);

        return redirect()
            ->route('admin.profile_sekolah.cta')
            ->with('toast_success', 'CTA & media sosial berhasil diperbarui.');
    }

    /**
     * Update the official school logo shown on student cards and documents.
     */
    public function updateLogo(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        $profile = SchoolProfile::query()->firstOrCreate([], [
            'principal_title' => 'Kepala Sekolah',
        ]);

        $payload = [];

        if ($request->hasFile('logo')) {
            $this->deleteStoredFile($profile->logo);
            $payload['logo'] = $request->file('logo')->store('school/logo', 'public');
        } elseif ($request->boolean('remove_logo')) {
            $this->deleteStoredFile($profile->logo);
            $payload['logo'] = null;
        }

        if ($payload !== []) {
            $profile->update($payload);
        }

        return redirect()
            ->route('admin.profile_sekolah.logo')
            ->with('toast_success', 'Logo sekolah berhasil diperbarui.');
    }

    /**
     * Upload one or more banner images.
     */
    public function storeBanner(Request $request): RedirectResponse
    {
        $request->validate([
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'images.required' => 'Pilih minimal satu foto banner terlebih dahulu.',
            'images.*.image' => 'Semua berkas banner harus berupa gambar.',
            'images.*.mimes' => 'Format foto banner harus JPG, PNG, atau WebP.',
            'images.*.max' => 'Ukuran setiap foto banner maksimal 5 MB.',
        ]);

        $nextOrder = (int) SchoolBanner::query()->max('sort_order');
        $uploaded = 0;

        foreach ($request->file('images', []) as $image) {
            SchoolBanner::create([
                'image_path' => $image->store('school/banners', 'public'),
                'alt_text' => 'Foto kegiatan SMPN 3 Cipatat',
                'sort_order' => ++$nextOrder,
                'is_active' => true,
            ]);

            $uploaded++;
        }

        return back()->with(
            'toast_success',
            $uploaded.' banner berhasil diunggah.'
        );
    }

    /**
     * Update the alt text, display order, and active status of a banner.
     */
    public function updateBanner(Request $request, SchoolBanner $banner): RedirectResponse
    {
        $validated = $request->validate([
            'alt_text' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $banner->update([
            'alt_text' => filled($validated['alt_text'] ?? null)
                ? trim((string) $validated['alt_text'])
                : null,
            'sort_order' => (int) ($validated['sort_order'] ?? $banner->sort_order),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('toast_success', 'Banner berhasil diperbarui.');
    }

    /**
     * Delete a banner image and its database record.
     */
    public function destroyBanner(SchoolBanner $banner): RedirectResponse
    {
        $this->deleteStoredFile($banner->image_path);
        $banner->delete();

        return back()->with('toast_success', 'Banner berhasil dihapus.');
    }

    /**
     * Create a news/announcement item for the homepage.
     */
    public function storeBerita(Request $request): RedirectResponse
    {
        $validated = $this->validateBerita($request);

        $payload = $this->beritaPayload($request, $validated);

        if ($request->hasFile('image')) {
            $payload['image_path'] = $request->file('image')->store('school/berita', 'public');
        }

        Berita::create($payload);

        return redirect()
            ->route('admin.profile_sekolah.berita')
            ->with('toast_success', 'Berita berhasil ditambahkan.');
    }

    public function updateBerita(Request $request, Berita $berita): RedirectResponse
    {
        $validated = $this->validateBerita($request, isUpdate: true);

        $payload = $this->beritaPayload($request, $validated, existing: $berita);

        if ($request->hasFile('image')) {
            $this->deleteStoredFile($berita->image_path);
            $payload['image_path'] = $request->file('image')->store('school/berita', 'public');
        } elseif ($request->boolean('remove_image')) {
            $this->deleteStoredFile($berita->image_path);
            $payload['image_path'] = null;
        }

        $berita->update($payload);

        return redirect()
            ->route('admin.profile_sekolah.berita', $this->pageQuery($request))
            ->with('toast_success', 'Berita berhasil diperbarui.');
    }

    public function destroyBerita(Request $request, Berita $berita): RedirectResponse
    {
        $this->deleteStoredFile($berita->image_path);
        $berita->delete();

        return redirect()
            ->route('admin.profile_sekolah.berita', $this->pageQuery($request))
            ->with('toast_success', 'Berita berhasil dihapus.');
    }

    public function storeGaleri(Request $request): RedirectResponse
    {
        $validated = $this->validateGaleri($request);

        $payload = $this->galeriPayload($request, $validated);

        if ($request->hasFile('image')) {
            $payload['image_path'] = $request->file('image')->store('school/galeri', 'public');
        }

        GaleriSekolah::create($payload);

        return redirect()
            ->route('admin.profile_sekolah.galeri')
            ->with('toast_success', 'Galeri berhasil ditambahkan.');
    }

    public function updateGaleri(Request $request, GaleriSekolah $galeri): RedirectResponse
    {
        $validated = $this->validateGaleri($request, isUpdate: true);

        $payload = $this->galeriPayload($request, $validated, existing: $galeri);

        if ($request->hasFile('image')) {
            $this->deleteStoredFile($galeri->image_path);
            $payload['image_path'] = $request->file('image')->store('school/galeri', 'public');
        } elseif ($request->boolean('remove_image')) {
            $this->deleteStoredFile($galeri->image_path);
            $payload['image_path'] = null;
        }

        $galeri->update($payload);

        return redirect()
            ->route('admin.profile_sekolah.galeri', $this->pageQuery($request))
            ->with('toast_success', 'Galeri berhasil diperbarui.');
    }

    public function destroyGaleri(Request $request, GaleriSekolah $galeri): RedirectResponse
    {
        $this->deleteStoredFile($galeri->image_path);
        $galeri->delete();

        return redirect()
            ->route('admin.profile_sekolah.galeri', $this->pageQuery($request))
            ->with('toast_success', 'Galeri berhasil dihapus.');
    }

    /**
     * Preserve the current list page when redirecting after an update/delete.
     *
     * @return array<string, int>
     */
    private function pageQuery(Request $request): array
    {
        $page = (int) $request->input('page', 1);

        return $page > 1 ? ['page' => $page] : [];
    }

    private function validateBerita(Request $request, bool $isUpdate = false): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'in:'.implode(',', array_keys(Berita::KATEGORI_OPTIONS))],
            'ringkasan' => ['nullable', 'string', 'max:2000'],
            'isi' => ['nullable', 'string', 'max:10000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'tanggal_terbit' => ['required', 'date'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'remove_image' => ['nullable', 'boolean'],
        ]);
    }

    private function beritaPayload(Request $request, array $validated, ?Berita $existing = null): array
    {
        return [
            'judul' => trim((string) $validated['judul']),
            'kategori' => (string) $validated['kategori'],
            'ringkasan' => filled($validated['ringkasan'] ?? null) ? trim((string) $validated['ringkasan']) : null,
            'isi' => filled($validated['isi'] ?? null) ? trim((string) $validated['isi']) : null,
            'tanggal_terbit' => $validated['tanggal_terbit'],
            'sort_order' => (int) ($validated['sort_order'] ?? $existing?->sort_order ?? 0),
            'is_active' => $request->boolean('is_active'),
            'image_path' => $existing?->image_path,
        ];
    }

    private function validateGaleri(Request $request, bool $isUpdate = false): array
    {
        return $request->validate([
            'judul' => ['nullable', 'string', 'max:255'],
            'jenis' => ['required', 'string', 'in:foto,video'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'video_url' => ['nullable', 'string', 'max:255', 'required_if:jenis,video'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'remove_image' => ['nullable', 'boolean'],
        ], [
            'video_url.required_if' => 'Tautan video wajib diisi untuk jenis video.',
        ]);
    }

    private function galeriPayload(Request $request, array $validated, ?GaleriSekolah $existing = null): array
    {
        $isVideo = ($validated['jenis'] ?? null) === 'video';

        return [
            'judul' => filled($validated['judul'] ?? null) ? trim((string) $validated['judul']) : null,
            'jenis' => (string) $validated['jenis'],
            'video_url' => $isVideo && filled($validated['video_url'] ?? null) ? trim((string) $validated['video_url']) : null,
            'alt_text' => filled($validated['alt_text'] ?? null) ? trim((string) $validated['alt_text']) : null,
            'sort_order' => (int) ($validated['sort_order'] ?? $existing?->sort_order ?? 0),
            'is_active' => $request->boolean('is_active'),
            'image_path' => $existing?->image_path,
        ];
    }

    /**
     * Remove a file from the public disk when it exists.
     */
    private function deleteStoredFile(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
