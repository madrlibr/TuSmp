<x-app-layout>
    <x-slot name="breadcrumb">Manajemen Profil</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Banner Halaman Utama</h1>
                <p class="mt-1 text-sm text-slate-600">Unggah dan atur foto banner yang tampil bergantian di bagian atas halaman utama.</p>
            </div>
            <a
                href="{{ url('/') }}"
                target="_blank"
                rel="noopener"
                class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
            >
                <span>Lihat halaman</span>
            </a>
        </div>
    </x-slot>

    <div class="space-y-4">

<div id="modul-banner" class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
<div class="flex w-full items-center justify-between gap-3 border-b border-slate-200 p-5 text-left"><span class="min-w-0"><span class="block text-base font-semibold text-slate-900">Banner Halaman Utama</span><span class="mt-0.5 block text-sm text-slate-600">Foto yang tampil bergantian di bagian atas halaman utama.</span></span></div>
<div id="panel-banner" class="space-y-5 p-5">
<div class="border-t border-slate-200 pt-5">
                        <h3 class="text-sm font-semibold text-slate-900">Unggah Foto Banner</h3>
                        <p class="mt-0.5 text-sm text-slate-600">Foto akan tampil bergantian di bagian atas halaman utama, satu modul dengan profil &amp; sambutan.</p>
                    </div>

                    <div class="grid gap-4 lg:grid-cols-2">
                        <div>
<form method="POST" action="{{ route('admin.profile_sekolah.banners.store') }}" enctype="multipart/form-data" class="space-y-4" x-data="{ files: [] }">
                    @csrf

                    <div>
                        <label for="banner-images" class="mb-1.5 block text-sm font-medium text-slate-800">Pilih Foto Banner</label>
                        <input
                            id="banner-images"
                            name="images[]"
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            multiple
                            required
                            class="block w-full cursor-pointer rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-600 file:mr-3 file:cursor-pointer file:border-0 file:bg-blue-800 file:px-3.5 file:py-2 file:text-xs file:font-medium file:text-white hover:file:bg-blue-900"
                            @change="files = Array.from($event.target.files).map((file) => file.name)"
                        />
                        <p x-show="files.length" x-cloak class="mt-1.5 text-xs font-medium text-blue-800" x-text="files.length + ' foto dipilih'"></p>
                        <p class="mt-1.5 text-xs text-slate-500">Bisa pilih beberapa foto sekaligus. Rekomendasi ukuran 1600 × 900 px, format JPG, PNG, atau WebP, maks. 5 MB per foto.</p>
                        @error('images')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                        @error('images.*')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        class="inline-flex h-9 w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4" /><path d="m6 10 6-6 6 6" /><path d="M4 20h16" /></svg>
                        <span>Unggah Banner</span>
                    </button>
                </form>
                        </div>
                        <div class="rounded-xl bg-blue-50 p-5 ring-1 ring-blue-100">
                <h2 class="text-sm font-semibold text-blue-900">Tips foto banner</h2>
                <ul class="mt-2 space-y-1.5 text-sm leading-relaxed text-blue-800">
                    <li>Gunakan foto lanskap yang terang dan tidak blur.</li>
                    <li>Hindari teks kecil pada foto karena akan tertutup lapisan gelap.</li>
                    <li>Urutan banner bisa diubah kapan saja melalui daftar di bawah.</li>
                </ul>
                    </div>
                    </div>

                    <div class="border-t border-slate-200 pt-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-semibold text-slate-900">Daftar Banner</h3>
                                <p class="mt-0.5 text-sm text-slate-600">Atur alt text, urutan tampil, dan status aktif setiap banner.</p>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                                {{ $banners->count() }} banner
                            </span>
                        </div>
                    </div>

                    <div class="space-y-3">
            @forelse ($banners as $banner)
                <div class="grid gap-4 rounded-xl border border-slate-200 p-3 sm:grid-cols-[12rem_1fr]">
                    <div class="relative overflow-hidden rounded-lg bg-slate-100">
                        <img
                            src="{{ $banner->imageUrl() }}"
                            alt="{{ $banner->alt_text ?: 'Banner SMPN 3 Cipatat' }}"
                            class="aspect-[16/10] w-full object-cover"
                            loading="lazy"
                        >
                        @unless ($banner->is_active)
                            <span class="absolute left-2 top-2 inline-flex items-center rounded-full bg-slate-950/75 px-2 py-0.5 text-[11px] font-medium text-white backdrop-blur-sm">Nonaktif</span>
                        @endunless
                    </div>

                    <div class="flex min-w-0 flex-col justify-between gap-3">
                        <form method="POST" action="{{ route('admin.profile_sekolah.banners.update', $banner) }}" class="space-y-3">
                            @csrf
                            @method('PUT')

                            <div class="grid gap-3 sm:grid-cols-[1fr_5.5rem]">
                                <div>
                                    <label for="banner-alt-{{ $banner->id }}" class="mb-1.5 block text-xs font-medium text-slate-700">Alt text</label>
                                    <input
                                        id="banner-alt-{{ $banner->id }}"
                                        name="alt_text"
                                        type="text"
                                        value="{{ $banner->alt_text }}"
                                        placeholder="Deskripsi singkat foto"
                                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                                    />
                                </div>
                                <div>
                                    <label for="banner-order-{{ $banner->id }}" class="mb-1.5 block text-xs font-medium text-slate-700">Urutan</label>
                                    <input
                                        id="banner-order-{{ $banner->id }}"
                                        name="sort_order"
                                        type="number"
                                        min="0"
                                        max="9999"
                                        value="{{ $banner->sort_order }}"
                                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 tabular-nums ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                                    />
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                                    <input type="checkbox" name="is_active" value="1" @checked($banner->is_active) class="rounded border-slate-300 text-blue-800 focus:ring-blue-800" />
                                    <span>Tampilkan di halaman utama</span>
                                </label>

                                <button
                                    type="submit"
                                    class="inline-flex h-8 cursor-pointer items-center rounded-md border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800"
                                >
                                    Simpan
                                </button>
                            </div>
                        </form>

                        <form
                            method="POST"
                            action="{{ route('admin.profile_sekolah.banners.destroy', $banner) }}"
                            class="delete-banner-form border-t border-slate-100 pt-3"
                            data-banner-alt="{{ $banner->alt_text ?: 'banner ini' }}"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-red-600 transition-colors duration-150 hover:text-red-700">
                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18" /><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" /><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" /></svg>
                                <span>Hapus banner</span>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-12 text-center">
                    <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-white text-slate-400 ring-1 ring-slate-200">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2" /><circle cx="9" cy="9" r="2" /><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21" /></svg>
                    </div>
                    <h3 class="mt-3 text-sm font-semibold text-slate-900">Belum ada banner</h3>
                    <p class="mt-1 text-sm text-slate-500">Unggah foto banner pertama melalui formulir di atas.</p>
                </div>
            @endforelse                    </div>
</div>
</div>
    </div>

<script>
        document.querySelectorAll('.delete-banner-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                const bannerAlt = form.getAttribute('data-banner-alt') || 'banner ini';

                if (typeof window.Swal === 'function') {
                    window.Swal.fire({
                        title: 'Hapus banner?',
                        text: 'Banner ' + bannerAlt + ' akan dihapus permanen.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc2626',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, hapus',
                        cancelButtonText: 'Batal',
                        reverseButtons: true,
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                } else if (window.confirm('Hapus banner ' + bannerAlt + '?')) {
                    form.submit();
                }
            });
        });
    </script>
</x-app-layout>
