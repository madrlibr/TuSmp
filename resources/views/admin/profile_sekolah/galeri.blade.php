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
                <div class="flex w-full items-center justify-between gap-3 border-b border-slate-200 p-5 text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <span class="min-w-0"><span class="block text-base font-semibold text-slate-900">Galeri Foto &amp; Video</span><span class="mt-0.5 block text-sm text-slate-600">Foto kegiatan (unggah) atau video YouTube yang tampil di halaman utama.</span></span>
                    
                </div>
                <div id="panel-galeri" class="space-y-5 p-5">
                    @php $input = 'block w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800'; @endphp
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
                        <form method="POST" action="{{ route('admin.profile_sekolah.galeri.destroy', $galeri) }}" class="delete-galeri-form" data-judul="{{ $galeri->judul ?: ($galeri->isVideo() ? 'Video' : 'Foto') }}">@csrf @method('DELETE')<button type="submit" class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-red-600 hover:text-red-700">Hapus galeri</button></form>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-8 text-center text-sm text-slate-500">Belum ada galeri. Tambahkan melalui formulir di atas.</p>
                    @endforelse
                </div>
            </div>
    </div>

    <script>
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
                }
            });
        });
    </script>
</x-app-layout>
