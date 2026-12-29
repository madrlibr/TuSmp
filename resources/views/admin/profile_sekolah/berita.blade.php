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
                <div class="flex w-full items-center justify-between gap-3 border-b border-slate-200 p-5 text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <span class="min-w-0"><span class="block text-base font-semibold text-slate-900">Berita &amp; Pengumuman</span><span class="mt-0.5 block text-sm text-slate-600">Artikel terbaru yang tampil di halaman utama (maks. 4 item terakhir).</span></span>
                    
                </div>
                <div id="panel-berita" class="space-y-5 p-5">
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
                        <form method="POST" action="{{ route('admin.profile_sekolah.berita.destroy', $berita) }}" class="delete-berita-form" data-judul="{{ $berita->judul }}">@csrf @method('DELETE')<button type="submit" class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-red-600 hover:text-red-700">Hapus berita</button></form>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-8 text-center text-sm text-slate-500">Belum ada berita. Tambahkan melalui formulir di atas.</p>
                    @endforelse
                </div>
            </div>
    </div>

    <script>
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
                }
            });
        });
    </script>
</x-app-layout>
