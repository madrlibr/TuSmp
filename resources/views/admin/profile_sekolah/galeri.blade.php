<x-app-layout>
    <x-slot name="breadcrumb">Manajemen Profil</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Galeri Foto &amp; Video</h1>
                <p class="mt-1 text-sm text-slate-600">Foto kegiatan (unggah) atau video YouTube yang tampil di halaman utama.</p>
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
        <div id="modul-galeri" class="scroll-mt-24 overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <div class="flex w-full items-center justify-between gap-3 border-b border-slate-200 p-5 text-left">
                <span class="min-w-0"><span class="block text-base font-semibold text-slate-900">Galeri Foto &amp; Video</span><span class="mt-0.5 block text-sm text-slate-600">Foto kegiatan (unggah) atau video YouTube yang tampil di halaman utama.</span></span>
                <span class="inline-flex shrink-0 items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 tabular-nums">{{ $galeris->total() }} item</span>
            </div>

            <div id="panel-galeri" class="space-y-4 p-5">
                @php $input = 'block w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800'; @endphp

                <div x-data="{ open: {{ $errors->any() ? 'true' : 'false' }} }" class="overflow-hidden rounded-xl border border-slate-200">
                    <button
                        type="button"
                        @click="open = ! open"
                        :aria-expanded="open"
                        class="flex w-full cursor-pointer items-center justify-between gap-3 px-4 py-3 text-left transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        <span class="text-sm font-semibold text-slate-900">Tambah Galeri</span>
                        <svg class="size-4 shrink-0 text-slate-500 transition-transform duration-200" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                    </button>
                    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" class="border-t border-slate-200 p-4">
                        <form method="POST" action="{{ route('admin.profile_sekolah.galeri.store') }}" enctype="multipart/form-data" class="space-y-4">
                            @csrf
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
<<<<<<< HEAD
                    </div>
                </div>

                <form method="GET" action="{{ route('admin.profile_sekolah.galeri') }}" class="flex flex-wrap items-center gap-2">
                    <div class="relative min-w-52 flex-1">
                        <label for="galeri-search" class="sr-only">Cari galeri</label>
                        <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" /></svg>
                        <input id="galeri-search" name="q" type="search" value="{{ $search }}" placeholder="Cari judul galeri…" class="h-9 w-full rounded-lg border-0 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    </div>
                    <div>
                        <label for="galeri-filter-jenis" class="sr-only">Filter jenis</label>
                        <select id="galeri-filter-jenis" name="jenis" onchange="this.form.submit()" class="h-9 cursor-pointer rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                            <option value="">Semua jenis</option>
                            <option value="foto" @selected($jenisFilter === 'foto')>Foto</option>
                            <option value="video" @selected($jenisFilter === 'video')>Video</option>
                        </select>
                    </div>
                    <div>
                        <label for="galeri-filter-status" class="sr-only">Filter status</label>
                        <select id="galeri-filter-status" name="status" onchange="this.form.submit()" class="h-9 cursor-pointer rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                            <option value="">Semua status</option>
                            <option value="aktif" @selected($statusFilter === 'aktif')>Aktif</option>
                            <option value="nonaktif" @selected($statusFilter === 'nonaktif')>Nonaktif</option>
                        </select>
                    </div>
                    <button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Cari</button>
                    @if (filled($search) || filled($jenisFilter) || filled($statusFilter))
                        <a href="{{ route('admin.profile_sekolah.galeri') }}" class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Reset</a>
                    @endif
                </form>

                <div class="space-y-2">
                    @forelse ($galeris as $galeri)
                        <div x-data="{ open: false }" class="overflow-hidden rounded-xl ring-1 ring-slate-200/80">
                            <button
                                type="button"
                                @click="open = ! open"
                                :aria-expanded="open"
                                aria-controls="galeri-panel-{{ $galeri->id }}"
                                class="flex w-full cursor-pointer items-center gap-3 px-4 py-3 text-left transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                            >
                                @if ($galeri->imageUrl())
                                    <img src="{{ $galeri->imageUrl() }}" alt="" class="h-10 w-16 shrink-0 rounded-lg object-cover ring-1 ring-slate-200" loading="lazy">
                                @else
                                    <span class="relative flex h-10 w-16 shrink-0 items-center justify-center rounded-lg bg-slate-950 text-white" aria-hidden="true">
                                        <svg class="ml-0.5 size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m7 4 13 8-13 8z" /></svg>
                                    </span>
                                @endif
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-medium text-slate-900">{{ $galeri->judul ?: ($galeri->isVideo() ? 'Video kegiatan' : 'Foto kegiatan') }}</span>
                                    <span class="mt-0.5 block text-xs text-slate-500">{{ ucfirst($galeri->jenis) }} · Urutan {{ $galeri->sort_order }}</span>
                                </span>
                                <span class="hidden shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset sm:inline-flex {{ $galeri->is_active ? 'bg-blue-50 text-blue-800 ring-blue-800/20' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">{{ $galeri->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                <svg class="size-4 shrink-0 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                            </button>

                            <div id="galeri-panel-{{ $galeri->id }}" x-show="open" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" class="border-t border-slate-200 p-4">
                                <form method="POST" action="{{ route('admin.profile_sekolah.galeri.update', $galeri) }}" enctype="multipart/form-data" class="space-y-3">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="page" value="{{ $galeris->currentPage() }}">
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <input name="judul" value="{{ $galeri->judul }}" class="{{ $input }} h-10" aria-label="Judul" placeholder="Judul">
                                        <select name="jenis" class="{{ $input }} h-10" aria-label="Jenis"><option value="foto" @selected($galeri->jenis === 'foto')>Foto</option><option value="video" @selected($galeri->jenis === 'video')>Video (YouTube)</option></select>
                                    </div>
                                    <input name="video_url" type="url" value="{{ $galeri->video_url }}" class="{{ $input }} h-10" aria-label="Tautan YouTube" placeholder="Tautan YouTube">
                                    <input name="image" type="file" accept="image/png,image/jpeg,image/webp" class="block w-full cursor-pointer rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600 file:mr-3 file:border-0 file:bg-blue-800 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-white" aria-label="Ganti foto">
                                    @if ($galeri->image_path)<label class="inline-flex cursor-pointer items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="remove_image" value="1" class="rounded border-slate-300 text-blue-800 focus:ring-blue-800">Hapus foto saat ini</label>@endif
                                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
                                        <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="is_active" value="1" @checked($galeri->is_active) class="rounded border-slate-300 text-blue-800 focus:ring-blue-800"><span>Tampilkan</span></label>
                                        <button type="submit" class="inline-flex h-8 cursor-pointer items-center rounded-md border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Simpan</button>
                                    </div>
                                </form>
                                <form method="POST" action="{{ route('admin.profile_sekolah.galeri.destroy', $galeri) }}" class="delete-confirm-form border-t border-slate-100 pt-3" data-confirm-message="Hapus item galeri ini?">
                                    @csrf @method('DELETE')
                                    <input type="hidden" name="page" value="{{ $galeris->currentPage() }}">
                                    <button type="submit" class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-red-600 transition-colors duration-150 hover:text-red-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18" /><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" /><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" /></svg>
                                        <span>Hapus galeri</span>
                                    </button>
                                </form>
                            </div>
                        </div>
=======
                        <form method="POST" action="{{ route('admin.profile_sekolah.galeri.destroy', $galeri) }}" class="delete-galeri-form" data-judul="{{ $galeri->judul ?: ($galeri->isVideo() ? 'Video' : 'Foto') }}">@csrf @method('DELETE')<button type="submit" class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-red-600 hover:text-red-700">Hapus galeri</button></form>
>>>>>>> f6ddab409ab44c69fa84f464995ddb566f1248cc
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-8 text-center text-sm text-slate-500">Belum ada galeri{{ filled($search) ? ' yang cocok dengan pencarian' : '' }}. Tambahkan melalui formulir di atas.</p>
                    @endforelse
                </div>

                @if ($galeris->hasPages())
                    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                        <p class="text-sm text-slate-600 tabular-nums">Menampilkan {{ $galeris->firstItem() }}–{{ $galeris->lastItem() }} dari {{ $galeris->total() }} item</p>
                        <div>{{ $galeris->links() }}</div>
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
        document.querySelectorAll('.delete-galeri-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                const judul = form.getAttribute('data-judul') || 'item galeri ini';

                if (typeof window.Swal === 'function') {
                    window.Swal.fire({
                        title: 'Hapus item galeri?',
                        text: 'Galeri "' + judul + '" akan dihapus permanen.',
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
                } else if (window.confirm('Hapus item galeri "' + judul + '"?')) {
                    form.submit();
>>>>>>> f6ddab409ab44c69fa84f464995ddb566f1248cc
                }
            });
        });
    </script>
</x-app-layout>
