<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolBanner;
use App\Models\SchoolProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SchoolProfileController extends Controller
{
    /**
     * Show the school profile and banner management page.
     */
    public function index(): View
    {
        $profile = SchoolProfile::current();

        if (! $profile) {
            $profile = new SchoolProfile([
                'principal_title' => 'Kepala Sekolah',
            ]);
        }

        $banners = SchoolBanner::query()
            ->ordered()
            ->get();

        return view('admin.profile_sekolah.index', [
            'profile' => $profile,
            'banners' => $banners,
        ]);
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
            ->route('admin.profile_sekolah.index', ['tab' => 'sambutan'])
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
            ->route('admin.profile_sekolah.index', ['tab' => 'kontak'])
            ->with('toast_success', 'Kontak & peta berhasil diperbarui.');
    }

    /**
     * Upload one or more banner images.
     */
    public function storeBanner(Request $request): RedirectResponse
    {
        $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:10'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'images.required' => 'Pilih minimal satu foto banner terlebih dahulu.',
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
     * Remove a file from the public disk when it exists.
     */
    private function deleteStoredFile(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
