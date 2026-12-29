<x-app-layout>
    <x-slot name="breadcrumb">Manajemen Profil</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Berita &amp; Pengumuman</h1>
                <p class="mt-1 text-sm text-slate-600">Artikel terbaru yang tampil di halaman utama (maks. 4 item terakhir).</p>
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
        <div id="modul-berita" class="scroll-mt-24 overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <div class="flex w-full items-center justify-between gap-3 border-b border-slate-200 p-5 text-left">
                <span class="min-w-0"><span class="block text-base font-semibold text-slate-900">Berita &amp; Pengumuman</span><span class="mt-0.5 block text-sm text-slate-600">Artikel terbaru yang tampil di halaman utama (maks. 4 item terakhir).</span></span>
                <span class="inline-flex shrink-0 items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 tabular-nums">{{ $beritas->total() }} berita</span>
            </div>

            <div id="panel-berita" class="space-y-4 p-5">
                @php $input = 'block w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800'; @endphp

                <div x-data="{ open: {{ $errors->any() ? 'true' : 'false' }} }" class="overflow-hidden rounded-xl border border-slate-200">
                    <button
                        type="button"
                        @click="open = ! open"
                        :aria-expanded="open"
                        class="flex w-full cursor-pointer items-center justify-between gap-3 px-4 py-3 text-left transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        <span class="text-sm font-semibold text-slate-900">Tambah Berita / Pengumuman</span>
                        <svg class="size-4 shrink-0 text-slate-500 transition-transform duration-200" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                    </button>
                    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" class="border-t border-slate-200 p-4">
                        <form method="POST" action="{{ route('admin.profile_sekolah.berita.store') }}" enctype="multipart/form-data" class="space-y-4">
                            @csrf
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
<<<<<<< HEAD
                    </div>
                </div>

                <form method="GET" action="{{ route('admin.profile_sekolah.berita') }}" class="flex flex-wrap items-center gap-2">
                    <div class="relative min-w-52 flex-1">
                        <label for="berita-search" class="sr-only">Cari berita</label>
                        <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" /></svg>
                        <input id="berita-search" name="q" type="search" value="{{ $search }}" placeholder="Cari judul atau ringkasan…" class="h-9 w-full rounded-lg border-0 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    </div>
                    <div>
                        <label for="berita-filter-kategori" class="sr-only">Filter kategori</label>
                        <select id="berita-filter-kategori" name="kategori" onchange="this.form.submit()" class="h-9 cursor-pointer rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                            <option value="">Semua kategori</option>
                            @foreach (\App\Models\Berita::KATEGORI_OPTIONS as $v => $l)<option value="{{ $v }}" @selected($kategoriFilter === $v)>{{ $l }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label for="berita-filter-status" class="sr-only">Filter status</label>
                        <select id="berita-filter-status" name="status" onchange="this.form.submit()" class="h-9 cursor-pointer rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                            <option value="">Semua status</option>
                            <option value="aktif" @selected($statusFilter === 'aktif')>Aktif</option>
                            <option value="nonaktif" @selected($statusFilter === 'nonaktif')>Nonaktif</option>
                        </select>
                    </div>
                    <button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Cari</button>
                    @if (filled($search) || filled($kategoriFilter) || filled($statusFilter))
                        <a href="{{ route('admin.profile_sekolah.berita') }}" class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Reset</a>
                    @endif
                </form>

                <div class="space-y-2">
                    @forelse ($beritas as $berita)
                        <div x-data="{ open: false }" class="overflow-hidden rounded-xl ring-1 ring-slate-200/80">
                            <button
                                type="button"
                                @click="open = ! open"
                                :aria-expanded="open"
                                aria-controls="berita-panel-{{ $berita->id }}"
                                class="flex w-full cursor-pointer items-center gap-3 px-4 py-3 text-left transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                            >
                                @if ($berita->imageUrl())
                                    <img src="{{ $berita->imageUrl() }}" alt="" class="h-10 w-16 shrink-0 rounded-lg object-cover ring-1 ring-slate-200" loading="lazy">
                                @else
                                    <span class="flex h-10 w-16 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-[10px] font-semibold uppercase tracking-wide text-blue-800 ring-1 ring-inset ring-blue-800/20" aria-hidden="true">{{ $berita->kategoriLabel() }}</span>
                                @endif
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-medium text-slate-900">{{ $berita->judul }}</span>
                                    <span class="mt-0.5 block text-xs text-slate-500 tabular-nums">{{ $berita->tanggal_terbit->translatedFormat('d F Y') }} · {{ $berita->kategoriLabel() }}</span>
                                </span>
                                <span class="hidden shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset sm:inline-flex {{ $berita->is_active ? 'bg-blue-50 text-blue-800 ring-blue-800/20' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">{{ $berita->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                <svg class="size-4 shrink-0 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                            </button>

                            <div id="berita-panel-{{ $berita->id }}" x-show="open" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" class="border-t border-slate-200 p-4">
                                <form method="POST" action="{{ route('admin.profile_sekolah.berita.update', $berita) }}" enctype="multipart/form-data" class="space-y-3">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="page" value="{{ $beritas->currentPage() }}">
                                    <input name="judul" required value="{{ $berita->judul }}" class="{{ $input }} h-10" aria-label="Judul">
                                    <div class="grid gap-3 sm:grid-cols-3">
                                        <select name="kategori" class="{{ $input }} h-10" aria-label="Kategori">@foreach (\App\Models\Berita::KATEGORI_OPTIONS as $v => $l)<option value="{{ $v }}" @selected($berita->kategori === $v)>{{ $l }}</option>@endforeach</select>
                                        <input name="tanggal_terbit" type="date" required value="{{ $berita->tanggal_terbit->toDateString() }}" class="{{ $input }} h-10" aria-label="Tanggal terbit">
                                        <input name="image" type="file" accept="image/png,image/jpeg,image/webp" class="block w-full cursor-pointer rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600 file:mr-3 file:border-0 file:bg-blue-800 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-white" aria-label="Ganti foto">
                                    </div>
                                    <textarea name="ringkasan" rows="2" class="{{ $input }} py-2.5" aria-label="Ringkasan">{{ $berita->ringkasan }}</textarea>
                                    <textarea name="isi" rows="3" class="{{ $input }} py-2.5" aria-label="Isi lengkap" placeholder="Isi lengkap (opsional)">{{ $berita->isi }}</textarea>
                                    @if ($berita->image_path)<label class="inline-flex cursor-pointer items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="remove_image" value="1" class="rounded border-slate-300 text-blue-800 focus:ring-blue-800">Hapus foto saat ini</label>@endif
                                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
                                        <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="is_active" value="1" @checked($berita->is_active) class="rounded border-slate-300 text-blue-800 focus:ring-blue-800"><span>Tampilkan</span></label>
                                        <button type="submit" class="inline-flex h-8 cursor-pointer items-center rounded-md border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Simpan</button>
                                    </div>
                                </form>
                                <form method="POST" action="{{ route('admin.profile_sekolah.berita.destroy', $berita) }}" class="delete-confirm-form border-t border-slate-100 pt-3" data-confirm-message="Hapus berita ini?">
                                    @csrf @method('DELETE')
                                    <input type="hidden" name="page" value="{{ $beritas->currentPage() }}">
                                    <button type="submit" class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-red-600 transition-colors duration-150 hover:text-red-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18" /><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" /><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" /></svg>
                                        <span>Hapus berita</span>
                                    </button>
                                </form>
                            </div>
                        </div>
=======
                        <form method="POST" action="{{ route('admin.profile_sekolah.berita.destroy', $berita) }}" class="delete-berita-form" data-judul="{{ $berita->judul }}">@csrf @method('DELETE')<button type="submit" class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-red-600 hover:text-red-700">Hapus berita</button></form>
>>>>>>> f6ddab409ab44c69fa84f464995ddb566f1248cc
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-8 text-center text-sm text-slate-500">Belum ada berita{{ filled($search) ? ' yang cocok dengan pencarian' : '' }}. Tambahkan melalui formulir di atas.</p>
                    @endforelse
                </div>

                @if ($beritas->hasPages())
                    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                        <p class="text-sm text-slate-600 tabular-nums">Menampilkan {{ $beritas->firstItem() }}–{{ $beritas->lastItem() }} dari {{ $beritas->total() }} berita</p>
                        <div>{{ $beritas->links() }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
<<<<<<< HEAD
        document.querySelectorAll('.delete-confirm-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                const message = form.getAttribute('data-confirm-message') || 'Hapus data ini?';
                if (typeof window.Swal === 'function') {
                    event.preventDefault();
                    window.Swal.fire({
                        title: 'Hapus data?',
                        text: message,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#1e40af',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, hapus',
                        cancelButtonText: 'Batal',
                    }).then(function (result) {
                        if (result.isConfirmed) form.submit();
                    });
                } else if (! window.confirm(message)) {
                    event.preventDefault();
=======
        document.querySelectorAll('.delete-berita-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                const judul = form.getAttribute('data-judul') || 'berita ini';

                if (typeof window.Swal === 'function') {
                    window.Swal.fire({
                        title: 'Hapus berita?',
                        text: 'Berita "' + judul + '" akan dihapus permanen.',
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
                } else if (window.confirm('Hapus berita "' + judul + '"?')) {
                    form.submit();
>>>>>>> f6ddab409ab44c69fa84f464995ddb566f1248cc
                }
            });
        });
    </script>
</x-app-layout>
