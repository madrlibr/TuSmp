<x-app-layout>
    <x-slot name="breadcrumb">Manajemen Profil</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Manajemen Profil</h1>
                <p class="mt-1 text-sm text-slate-600">Kelola foto banner, foto kepala sekolah, sambutan, kontak, dan peta yang tampil di halaman utama.</p>
            </div>
            <a
                href="{{ url('/') }}"
                target="_blank"
                rel="noopener"
                class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h6v6" /><path d="M10 14 21 3" /><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" /></svg>
                <span>Lihat halaman</span>
            </a>
        </div>
    </x-slot>

    <div class="space-y-4">
            <div
                id="modul-sambutan"
                x-data="{ open: {{ (! request()->query('tab') || request()->query('tab') === 'sambutan' || request()->query('tab') === 'banner' || $errors->hasAny(['principal_name', 'principal_title', 'welcome_message', 'principal_photo', 'remove_principal_photo', 'images', 'images.*', 'alt_text', 'sort_order', 'is_active'])) ? 'true' : 'false' }} }"
                class="scroll-mt-24 overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80"
            >

                <button
                    type="button"
                    @click="open = !open"
                    :aria-expanded="open.toString()"
                    aria-controls="panel-sambutan"
                    class="flex w-full cursor-pointer items-center justify-between gap-3 border-b border-slate-200 p-5 text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <span class="min-w-0">
                        <span class="block text-base font-semibold text-slate-900">Profil, Sambutan &amp; Banner</span>
                        <span class="mt-0.5 block text-sm text-slate-600">Foto kepala sekolah, sambutan, dan banner yang tampil di halaman utama.</span>
                    </span>
                    <svg class="size-5 shrink-0 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                </button>

                <div id="panel-sambutan" x-show="open" x-cloak x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-1" class="space-y-5 p-5">
                    <form
                        method="POST"
                        action="{{ route('admin.profile_sekolah.update') }}"
                        enctype="multipart/form-data"
                        class="space-y-5"
                    >
                        @csrf
                        @method('PUT')

                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                        <div class="shrink-0">
                            @if ($profile->principalPhotoUrl())
                                <img
                                    src="{{ $profile->principalPhotoUrl() }}"
                                    alt="Foto {{ $profile->principal_name ?: 'kepala sekolah' }}"
                                    width="112"
                                    height="140"
                                    class="h-28 w-24 rounded-xl object-cover ring-1 ring-slate-200"
                                >
                            @else
                                <div class="flex h-28 w-24 items-center justify-center rounded-xl bg-blue-50 text-lg font-semibold text-blue-800 ring-1 ring-blue-100">
                                    KS
                                </div>
                            @endif
                        </div>

                        <div class="min-w-0 flex-1">
                            <label for="principal-photo" class="mb-1.5 block text-sm font-medium text-slate-800">
                                Foto Kepala Sekolah <span class="font-normal text-slate-500">(opsional, maks. 5 MB)</span>
                            </label>
                            <input
                                id="principal-photo"
                                name="principal_photo"
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                class="block w-full cursor-pointer rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-600 file:mr-3 file:cursor-pointer file:border-0 file:bg-blue-800 file:px-3.5 file:py-2 file:text-xs file:font-medium file:text-white hover:file:bg-blue-900"
                            />
                            <p class="mt-1.5 text-xs text-slate-500">Gunakan foto portrait dengan rasio 4:5 agar hasilnya rapi.</p>

                            @if ($profile->principalPhotoUrl())
                                <label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-xs text-slate-600">
                                    <input type="checkbox" name="remove_principal_photo" value="1" class="rounded border-slate-300 text-blue-800 focus:ring-blue-800" />
                                    <span>Hapus foto saat ini</span>
                                </label>
                            @endif

                            @error('principal_photo')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="principal-name" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Kepala Sekolah</label>
                            <input
                                id="principal-name"
                                name="principal_name"
                                type="text"
                                value="{{ old('principal_name', $profile->principal_name) }}"
                                placeholder="Contoh: Nama Kepala Sekolah, S.Pd."
                                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                            />
                            @error('principal_name')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="principal-title" class="mb-1.5 block text-sm font-medium text-slate-800">Jabatan</label>
                            <input
                                id="principal-title"
                                name="principal_title"
                                type="text"
                                value="{{ old('principal_title', $profile->principal_title ?: 'Kepala Sekolah') }}"
                                placeholder="Kepala Sekolah"
                                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                            />
                            @error('principal_title')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="welcome-message" class="mb-1.5 block text-sm font-medium text-slate-800">Sambutan Kepala Sekolah</label>
                        <textarea
                            id="welcome-message"
                            name="welcome_message"
                            rows="9"
                            placeholder="Tulis sambutan hangat untuk siswa, orang tua, dan warga sekolah..."
                            class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2.5 text-sm leading-relaxed text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        >{{ old('welcome_message', $profile->welcome_message) }}</textarea>
                        <p class="mt-1.5 text-xs text-slate-500">Teks ini tampil di halaman utama. Gunakan paragraf baru untuk memisahkan bagian sambutan.</p>
                        @error('welcome_message')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                        <button
                            type="submit"
                            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                        >
                            Simpan Profil
                        </button>
                    </div>
                    </form>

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

            {{-- Hero / Tagline --}}
            <form id="modul-hero" method="POST" action="{{ route('admin.profile_sekolah.hero.update') }}" x-data="{ open: {{ (request()->query('tab') === 'hero' || $errors->has('tagline')) ? 'true' : 'false' }} }" class="scroll-mt-24 overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                @csrf
                @method('PUT')
                <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-controls="panel-hero" class="flex w-full cursor-pointer items-center justify-between gap-3 border-b border-slate-200 p-5 text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <span class="min-w-0"><span class="block text-base font-semibold text-slate-900">Hero &amp; Tagline</span><span class="mt-0.5 block text-sm text-slate-600">Tagline yang tampil di bawah nama sekolah pada banner halaman utama.</span></span>
                    <svg class="size-5 shrink-0 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                </button>
                <div id="panel-hero" x-show="open" x-cloak class="space-y-4 p-5">
                    <div>
                        <label for="school-tagline" class="mb-1.5 block text-sm font-medium text-slate-800">Tagline Hero <span class="font-normal text-slate-500">(opsional)</span></label>
                        <input id="school-tagline" name="tagline" type="text" value="{{ old('tagline', $profile->tagline) }}" placeholder="Contoh: Belajar, Berkarakter, Berprestasi" class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                        <p class="mt-1.5 text-xs text-slate-500">Kosongkan untuk memakai tagline bawaan: “Sekolah menengah pertama di Kecamatan Cipatat, Kabupaten Bandung Barat.”</p>
                        @error('tagline')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                        <button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Simpan Tagline</button>
                    </div>
                </div>
            </form>

            {{-- Statistik / Data Sekolah --}}
            <form id="modul-statistik" method="POST" action="{{ route('admin.profile_sekolah.statistik.update') }}" x-data="{ open: {{ (request()->query('tab') === 'statistik' || $errors->has('achievement_count')) ? 'true' : 'false' }} }" class="scroll-mt-24 overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                @csrf
                @method('PUT')
                <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-controls="panel-statistik" class="flex w-full cursor-pointer items-center justify-between gap-3 border-b border-slate-200 p-5 text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <span class="min-w-0"><span class="block text-base font-semibold text-slate-900">Statistik / Data Sekolah</span><span class="mt-0.5 block text-sm text-slate-600">Angka yang tampil pada strip statistik halaman utama.</span></span>
                    <svg class="size-5 shrink-0 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                </button>
                <div id="panel-statistik" x-show="open" x-cloak class="space-y-4 p-5">
                    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                        @foreach ([['Siswa', $stats['siswa']], ['Rombel / Kelas', $stats['rombel']], ['Tingkat', $stats['tingkat']], ['Prestasi Tampil', $stats['prestasi_tampil']]] as [$label, $value])
                            <div class="rounded-xl bg-slate-50 px-4 py-3 ring-1 ring-slate-200">
                                <p class="text-xl font-semibold tabular-nums text-slate-900">{{ number_format((int) $value) }}</p>
                                <p class="mt-0.5 text-xs font-medium text-slate-500">{{ $label }}</p>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-xs text-slate-500">Jumlah siswa, rombel, dan tingkat dihitung otomatis dari data sekolah. Saat ini tercatat {{ number_format((int) $stats['prestasi_tercatat']) }} siswa berprestasi.</p>
                    <div>
                        <label for="school-achievement-count" class="mb-1.5 block text-sm font-medium text-slate-800">Jumlah Prestasi yang Ditampilkan <span class="font-normal text-slate-500">(opsional)</span></label>
                        <input id="school-achievement-count" name="achievement_count" type="number" min="0" value="{{ old('achievement_count', $profile->achievement_count) }}" placeholder="Otomatis dari data siswa bila kosong" class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                        <p class="mt-1.5 text-xs text-slate-500">Isi manual bila ingin menampilkan total prestasi sekolah. Kosongkan untuk memakai hitungan otomatis.</p>
                        @error('achievement_count')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                        <button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Simpan Statistik</button>
                    </div>
                </div>
            </form>

            <form
                id="modul-kontak"
                method="POST"
                action="{{ route('admin.profile_sekolah.kontak.update') }}"
                x-data="{ open: {{ (request()->query('tab') === 'kontak' || $errors->hasAny(['address', 'phone', 'email', 'whatsapp', 'operational_hours', 'map_embed_url', 'map_url'])) ? 'true' : 'false' }} }"
                class="scroll-mt-24 overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80"
            >
                @csrf
                @method('PUT')

                <button
                    type="button"
                    @click="open = !open"
                    :aria-expanded="open.toString()"
                    aria-controls="panel-kontak"
                    class="flex w-full cursor-pointer items-center justify-between gap-3 border-b border-slate-200 p-5 text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <span class="min-w-0">
                        <span class="block text-base font-semibold text-slate-900">Kontak &amp; Peta</span>
                        <span class="mt-0.5 block text-sm text-slate-600">Alamat, telepon, email, WhatsApp, jam layanan, dan peta Google Maps.</span>
                    </span>
                    <svg class="size-5 shrink-0 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                </button>

                <div id="panel-kontak" x-show="open" x-cloak x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-1" class="space-y-5 p-5">
                    <div>
                        <label for="school-address" class="mb-1.5 block text-sm font-medium text-slate-800">Alamat Sekolah</label>
                        <textarea
                            id="school-address"
                            name="address"
                            rows="3"
                            placeholder="Contoh: Jl. Raya Cipatat, Kec. Cipatat, Kab. Bandung Barat"
                            class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2.5 text-sm leading-relaxed text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        >{{ old('address', $profile->address) }}</textarea>
                        <p class="mt-1.5 text-xs text-slate-500">Dipakai juga untuk membuat peta otomatis bila kode embed kosong.</p>
                        @error('address')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="school-phone" class="mb-1.5 block text-sm font-medium text-slate-800">Nomor Telepon</label>
                            <input
                                id="school-phone"
                                name="phone"
                                type="tel"
                                value="{{ old('phone', $profile->phone) }}"
                                placeholder="Contoh: (022) 1234567"
                                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                            />
                            @error('phone')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="school-whatsapp" class="mb-1.5 block text-sm font-medium text-slate-800">WhatsApp</label>
                            <input
                                id="school-whatsapp"
                                name="whatsapp"
                                type="tel"
                                value="{{ old('whatsapp', $profile->whatsapp) }}"
                                placeholder="Contoh: 0812-3456-7890"
                                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                            />
                            <p class="mt-1.5 text-xs text-slate-500">Ditampilkan sebagai tombol WhatsApp (wa.me).</p>
                            @error('whatsapp')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="school-email" class="mb-1.5 block text-sm font-medium text-slate-800">Email Sekolah</label>
                            <input
                                id="school-email"
                                name="email"
                                type="email"
                                value="{{ old('email', $profile->email) }}"
                                placeholder="Contoh: info@smpn3cipatat.sch.id"
                                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                            />
                            @error('email')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="school-operational-hours" class="mb-1.5 block text-sm font-medium text-slate-800">Jam Layanan</label>
                            <input
                                id="school-operational-hours"
                                name="operational_hours"
                                type="text"
                                value="{{ old('operational_hours', $profile->operational_hours) }}"
                                placeholder="Contoh: Senin–Jumat, 07.00–15.00 WIB"
                                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                            />
                            @error('operational_hours')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="school-map-embed" class="mb-1.5 block text-sm font-medium text-slate-800">Kode Embed Peta (Google Maps)</label>
                        <textarea
                            id="school-map-embed"
                            name="map_embed_url"
                            rows="3"
                            placeholder="Tempel URL embed atau kode &lt;iframe ...&gt; dari Google Maps"
                            class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2.5 font-mono text-xs leading-relaxed text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        >{{ old('map_embed_url', $profile->map_embed_url) }}</textarea>
                        <p class="mt-1.5 text-xs text-slate-500">Buka Google Maps → Bagikan → Sematkan peta → salin kode iframe atau URL-nya. Kosongkan untuk membuat peta otomatis dari alamat di atas.</p>
                        @error('map_embed_url')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="school-map-url" class="mb-1.5 block text-sm font-medium text-slate-800">Tautan Buka di Google Maps</label>
                        <input
                            id="school-map-url"
                            name="map_url"
                            type="text"
                            value="{{ old('map_url', $profile->map_url) }}"
                            placeholder="Kosongkan untuk dibuat otomatis dari alamat"
                            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        />
                        <p class="mt-1.5 text-xs text-slate-500">Dipakai untuk tombol “Buka di Google Maps” / “Lihat rute”.</p>
                        @error('map_url')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>


                    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                        <button
                            type="submit"
                            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                        >
                            Simpan Kontak
                        </button>
                    </div>
                </div>
            </form>

            {{-- Berita & Pengumuman --}}
            <div id="modul-berita" x-data="{ open: {{ (request()->query('tab') === 'berita' || $errors->hasAny(['judul', 'kategori', 'ringkasan', 'isi', 'tanggal_terbit', 'image'])) ? 'true' : 'false' }} }" class="scroll-mt-24 overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-controls="panel-berita" class="flex w-full cursor-pointer items-center justify-between gap-3 border-b border-slate-200 p-5 text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <span class="min-w-0"><span class="block text-base font-semibold text-slate-900">Berita &amp; Pengumuman</span><span class="mt-0.5 block text-sm text-slate-600">Artikel terbaru yang tampil di halaman utama (maks. 4 item terakhir).</span></span>
                    <svg class="size-5 shrink-0 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                </button>
                <div id="panel-berita" x-show="open" x-cloak class="space-y-5 p-5">
                    @php $input = 'block w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800'; @endphp
                    <form method="POST" action="{{ route('admin.profile_sekolah.berita.store') }}" enctype="multipart/form-data" class="space-y-4 rounded-xl border border-slate-200 p-4">
                        @csrf
                        <h3 class="text-sm font-semibold text-slate-900">Tambah Berita / Pengumuman</h3>
                        <div><label class="mb-1.5 block text-sm font-medium text-slate-800" for="berita-judul-baru">Judul</label><input id="berita-judul-baru" name="judul" required value="{{ old('judul') }}" class="{{ $input }} h-10" placeholder="Judul berita atau pengumuman"></div>
                        <div class="grid gap-4 sm:grid-cols-3">
                            <div><label class="mb-1.5 block text-sm font-medium text-slate-800" for="berita-kategori-baru">Kategori</label><select id="berita-kategori-baru" name="kategori" class="{{ $input }} h-10">@foreach (\App\Models\Berita::KATEGORI_OPTIONS as $v => $l)<option value="{{ $v }}" @selected(old('kategori', 'berita') === $v)>{{ $l }}</option>@endforeach</select></div>
                            <div><label class="mb-1.5 block text-sm font-medium text-slate-800" for="berita-tanggal-baru">Tanggal Terbit</label><input id="berita-tanggal-baru" name="tanggal_terbit" type="date" required value="{{ old('tanggal_terbit', now()->toDateString()) }}" class="{{ $input }} h-10"></div>
                            <div><label class="mb-1.5 block text-sm font-medium text-slate-800" for="berita-gambar-baru">Foto (opsional)</label><input id="berita-gambar-baru" name="image" type="file" accept="image/png,image/jpeg,image/webp" class="block w-full cursor-pointer rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600 file:mr-3 file:border-0 file:bg-blue-800 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-white"></div>
                        </div>
                        <div><label class="mb-1.5 block text-sm font-medium text-slate-800" for="berita-ringkasan-baru">Ringkasan</label><textarea id="berita-ringkasan-baru" name="ringkasan" rows="3" class="{{ $input }} py-2.5" placeholder="Ditampilkan sebagai kutipan di halaman utama">{{ old('ringkasan') }}</textarea></div>
                        <div><label class="mb-1.5 block text-sm font-medium text-slate-800" for="berita-isi-baru">Isi Lengkap (opsional)</label><textarea id="berita-isi-baru" name="isi" rows="4" class="{{ $input }} py-2.5">{{ old('isi') }}</textarea></div>
                        <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-blue-800 focus:ring-blue-800"><span>Tampilkan di halaman utama</span></label>
                        <div class="flex justify-end"><button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white hover:bg-blue-900">Tambah Berita</button></div>
                        @error('judul')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    </form>

                    @forelse ($beritas as $berita)
                        <form method="POST" action="{{ route('admin.profile_sekolah.berita.update', $berita) }}" enctype="multipart/form-data" class="space-y-3 rounded-xl border border-slate-200 p-4">
                            @csrf @method('PUT')
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <h3 class="text-sm font-semibold text-slate-900">{{ $berita->judul }}</h3>
                                <span class="text-xs text-slate-500">{{ $berita->tanggal_terbit->translatedFormat('d F Y') }} · {{ $berita->kategoriLabel() }}</span>
                            </div>
                            <input name="judul" required value="{{ $berita->judul }}" class="{{ $input }} h-10" aria-label="Judul">
                            <div class="grid gap-3 sm:grid-cols-3">
                                <select name="kategori" class="{{ $input }} h-10" aria-label="Kategori">@foreach (\App\Models\Berita::KATEGORI_OPTIONS as $v => $l)<option value="{{ $v }}" @selected($berita->kategori === $v)>{{ $l }}</option>@endforeach</select>
                                <input name="tanggal_terbit" type="date" required value="{{ $berita->tanggal_terbit->toDateString() }}" class="{{ $input }} h-10" aria-label="Tanggal terbit">
                                <input name="image" type="file" accept="image/png,image/jpeg,image/webp" class="block w-full cursor-pointer rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600 file:mr-3 file:border-0 file:bg-blue-800 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-white" aria-label="Ganti foto">
                            </div>
                            <textarea name="ringkasan" rows="2" class="{{ $input }} py-2.5" aria-label="Ringkasan">{{ $berita->ringkasan }}</textarea>
                            @if ($berita->image_path)<label class="inline-flex cursor-pointer items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="remove_image" value="1" class="rounded border-slate-300 text-blue-800 focus:ring-blue-800">Hapus foto saat ini</label>@endif
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="is_active" value="1" @checked($berita->is_active) class="rounded border-slate-300 text-blue-800 focus:ring-blue-800"><span>Tampilkan</span></label>
                                <button type="submit" class="inline-flex h-8 cursor-pointer items-center rounded-md border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800">Simpan</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('admin.profile_sekolah.berita.destroy', $berita) }}" onsubmit="return confirm('Hapus berita ini?');">@csrf @method('DELETE')<button type="submit" class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-red-600 hover:text-red-700">Hapus berita</button></form>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-8 text-center text-sm text-slate-500">Belum ada berita. Tambahkan melalui formulir di atas.</p>
                    @endforelse
                </div>
            </div>

            {{-- Agenda / Kalender Akademik (dikelola di Jadwal & Agenda) --}}
            <div id="modul-agenda" x-data="{ open: {{ request()->query('tab') === 'agenda' ? 'true' : 'false' }} }" class="scroll-mt-24 overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-controls="panel-agenda" class="flex w-full cursor-pointer items-center justify-between gap-3 border-b border-slate-200 p-5 text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <span class="min-w-0"><span class="block text-base font-semibold text-slate-900">Agenda / Kalender Akademik</span><span class="mt-0.5 block text-sm text-slate-600">Agenda mendatang untuk seluruh sekolah yang tampil di halaman utama.</span></span>
                    <svg class="size-5 shrink-0 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                </button>
                <div id="panel-agenda" x-show="open" x-cloak class="space-y-4 p-5">
                    <p class="text-xs text-slate-500">Agenda dikelola melalui menu <span class="font-medium text-slate-700">Jadwal &amp; Agenda → Kalender Libur</span>. Entri bertipe acara/libur dengan cakupan “seluruh sekolah” akan tampil di sini dan di halaman utama.</p>
                    @forelse ($agendas as $agenda)
                        <div class="flex items-center gap-4 rounded-xl border border-slate-200 px-4 py-3">
                            <div class="flex size-12 shrink-0 flex-col items-center justify-center rounded-lg bg-blue-800 text-white" aria-hidden="true">
                                <span class="text-base font-semibold leading-none tabular-nums">{{ $agenda->tanggal_mulai->format('d') }}</span>
                                <span class="mt-0.5 text-[9px] font-semibold uppercase tracking-widest text-blue-200">{{ $agenda->tanggal_mulai->translatedFormat('M Y') }}</span>
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-900">{{ $agenda->keterangan ?: ($agenda->tipe === 'acara' ? 'Acara Sekolah' : 'Hari Libur') }}</p>
                                <p class="text-xs text-slate-500">{{ $agenda->tanggal_mulai->translatedFormat('l, d F Y') }}@if ($agenda->tanggal_selesai->ne($agenda->tanggal_mulai)) — {{ $agenda->tanggal_selesai->translatedFormat('d F Y') }}@endif</p>
                            </div>
                        </div>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-8 text-center text-sm text-slate-500">Belum ada agenda mendatang untuk seluruh sekolah.</p>
                    @endforelse
                    <div class="flex justify-end border-t border-slate-200 pt-4">
                        <a href="{{ route('admin.kalender-libur.index') }}" class="inline-flex h-9 items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Kelola Kalender Libur</a>
                    </div>
                </div>
            </div>

            {{-- Galeri --}}
            <div id="modul-galeri" x-data="{ open: {{ (request()->query('tab') === 'galeri' || $errors->hasAny(['judul_galeri', 'jenis', 'video_url'])) ? 'true' : 'false' }} }" class="scroll-mt-24 overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-controls="panel-galeri" class="flex w-full cursor-pointer items-center justify-between gap-3 border-b border-slate-200 p-5 text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <span class="min-w-0"><span class="block text-base font-semibold text-slate-900">Galeri Foto &amp; Video</span><span class="mt-0.5 block text-sm text-slate-600">Foto kegiatan (unggah) atau video YouTube yang tampil di halaman utama.</span></span>
                    <svg class="size-5 shrink-0 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                </button>
                <div id="panel-galeri" x-show="open" x-cloak class="space-y-5 p-5">
                    <form method="POST" action="{{ route('admin.profile_sekolah.galeri.store') }}" enctype="multipart/form-data" class="space-y-4 rounded-xl border border-slate-200 p-4">
                        @csrf
                        <h3 class="text-sm font-semibold text-slate-900">Tambah Galeri</h3>
                        <div class="grid gap-4 sm:grid-cols-3">
                            <div><label class="mb-1.5 block text-sm font-medium text-slate-800" for="galeri-judul-baru">Judul</label><input id="galeri-judul-baru" name="judul" value="{{ old('judul') }}" class="{{ $input }} h-10" placeholder="Contoh: Upacara Bendera"></div>
                            <div><label class="mb-1.5 block text-sm font-medium text-slate-800" for="galeri-jenis-baru">Jenis</label><select id="galeri-jenis-baru" name="jenis" class="{{ $input }} h-10"><option value="foto">Foto</option><option value="video">Video (YouTube)</option></select></div>
                            <div><label class="mb-1.5 block text-sm font-medium text-slate-800" for="galeri-gambar-baru">Foto / Thumbnail</label><input id="galeri-gambar-baru" name="image" type="file" accept="image/png,image/jpeg,image/webp" class="block w-full cursor-pointer rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600 file:mr-3 file:border-0 file:bg-blue-800 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-white"></div>
                        </div>
                        <div><label class="mb-1.5 block text-sm font-medium text-slate-800" for="galeri-video-baru">Tautan YouTube (untuk video)</label><input id="galeri-video-baru" name="video_url" type="url" value="{{ old('video_url') }}" class="{{ $input }} h-10" placeholder="https://www.youtube.com/watch?v=..."></div>
                        <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-blue-800 focus:ring-blue-800"><span>Tampilkan di halaman utama</span></label>
                        <div class="flex justify-end"><button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white hover:bg-blue-900">Tambah Galeri</button></div>
                        @error('video_url')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    </form>

                    @forelse ($galeris as $galeri)
                        <form method="POST" action="{{ route('admin.profile_sekolah.galeri.update', $galeri) }}" enctype="multipart/form-data" class="space-y-3 rounded-xl border border-slate-200 p-4">
                            @csrf @method('PUT')
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <h3 class="text-sm font-semibold text-slate-900">{{ $galeri->judul ?: ($galeri->isVideo() ? 'Video' : 'Foto') }} <span class="font-normal text-slate-500">· {{ ucfirst($galeri->jenis) }}</span></h3>
                                @if ($galeri->imageUrl())<img src="{{ $galeri->imageUrl() }}" alt="" class="h-14 w-20 rounded-lg object-cover ring-1 ring-slate-200">@endif
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <input name="judul" value="{{ $galeri->judul }}" class="{{ $input }} h-10" aria-label="Judul" placeholder="Judul">
                                <select name="jenis" class="{{ $input }} h-10" aria-label="Jenis"><option value="foto" @selected($galeri->jenis === 'foto')>Foto</option><option value="video" @selected($galeri->jenis === 'video')>Video (YouTube)</option></select>
                            </div>
                            <input name="video_url" type="url" value="{{ $galeri->video_url }}" class="{{ $input }} h-10" aria-label="Tautan YouTube" placeholder="Tautan YouTube">
                            <input name="image" type="file" accept="image/png,image/jpeg,image/webp" class="block w-full cursor-pointer rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600 file:mr-3 file:border-0 file:bg-blue-800 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-white" aria-label="Ganti foto">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="is_active" value="1" @checked($galeri->is_active) class="rounded border-slate-300 text-blue-800 focus:ring-blue-800"><span>Tampilkan</span></label>
                                <button type="submit" class="inline-flex h-8 cursor-pointer items-center rounded-md border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800">Simpan</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('admin.profile_sekolah.galeri.destroy', $galeri) }}" onsubmit="return confirm('Hapus item galeri ini?');">@csrf @method('DELETE')<button type="submit" class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-red-600 hover:text-red-700">Hapus galeri</button></form>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-8 text-center text-sm text-slate-500">Belum ada galeri. Tambahkan melalui formulir di atas.</p>
                    @endforelse
                </div>
            </div>

            {{-- CTA & Media Sosial --}}
            <form id="modul-cta" method="POST" action="{{ route('admin.profile_sekolah.cta.update') }}" x-data="{ open: {{ (request()->query('tab') === 'cta' || $errors->hasAny(['ppdb_url', 'elearning_url', 'instagram_url', 'facebook_url', 'youtube_url'])) ? 'true' : 'false' }} }" class="scroll-mt-24 overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                @csrf
                @method('PUT')
                <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-controls="panel-cta" class="flex w-full cursor-pointer items-center justify-between gap-3 border-b border-slate-200 p-5 text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <span class="min-w-0"><span class="block text-base font-semibold text-slate-900">CTA &amp; Media Sosial</span><span class="mt-0.5 block text-sm text-slate-600">Tombol PPDB / e-learning dan ikon media sosial di halaman utama &amp; footer.</span></span>
                    <svg class="size-5 shrink-0 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                </button>
                <div id="panel-cta" x-show="open" x-cloak class="space-y-4 p-5">
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ([
                            ['ppdb_url', 'Tautan PPDB', 'https://ppdb... (kosongkan = tombol ke kontak)', $profile->ppdb_url],
                            ['elearning_url', 'Tautan E-Learning / Portal Siswa', 'https://elearning... (kosongkan = halaman masuk)', $profile->elearning_url],
                            ['instagram_url', 'Instagram', 'https://instagram.com/namasekolah', $profile->instagram_url],
                            ['facebook_url', 'Facebook', 'https://facebook.com/namasekolah', $profile->facebook_url],
                            ['youtube_url', 'YouTube', 'https://youtube.com/@namasekolah', $profile->youtube_url],
                        ] as [$name, $label, $placeholder, $value])
                            <div>
                                <label for="cta-{{ $name }}" class="mb-1.5 block text-sm font-medium text-slate-800">{{ $label }} <span class="font-normal text-slate-500">(opsional)</span></label>
                                <input id="cta-{{ $name }}" name="{{ $name }}" type="url" value="{{ old($name, $value) }}" placeholder="{{ $placeholder }}" class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                                @error($name)<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                        <button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Simpan CTA &amp; Media Sosial</button>
                    </div>
                </div>
            </form>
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
                        confirmButtonColor: '#1e40af',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, hapus',
                        cancelButtonText: 'Batal',
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                } else {
                    form.submit();
                }
            });
        });
    </script>
</x-app-layout>
