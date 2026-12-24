@extends('layouts.admin')

@section('content')
<div class="mx-auto max-w-2xl space-y-4">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Ubah Jenis Berkas Guru</h1>
        <p class="mt-1 text-sm text-slate-600">{{ $berkasGuru->nama_berkas }}</p>
    </div>

    <form method="POST" action="{{ route('admin.berkas-guru.update', $berkasGuru) }}" class="space-y-4 rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80">
        @csrf
        @method('PUT')
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="bg-nama" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Berkas</label>
                <input id="bg-nama" name="nama_berkas" type="text" required value="{{ old('nama_berkas', $berkasGuru->nama_berkas) }}" class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
            </div>
            <div>
                <label for="bg-kode" class="mb-1.5 block text-sm font-medium text-slate-800">Kode</label>
                <input id="bg-kode" name="kode" type="text" value="{{ old('kode', $berkasGuru->kode) }}" class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="bg-kategori" class="mb-1.5 block text-sm font-medium text-slate-800">Kategori</label>
                <select id="bg-kategori" name="kategori" required class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    @foreach ($kategoriList as $kode => $label)
                        <option value="{{ $kode }}" @selected(old('kategori', $berkasGuru->kategori) === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="bg-urutan" class="mb-1.5 block text-sm font-medium text-slate-800">Urutan</label>
                <input id="bg-urutan" name="urutan" type="number" min="1" value="{{ old('urutan', $berkasGuru->urutan) }}" class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
            </div>
        </div>
        <div>
            <label for="bg-keterangan" class="mb-1.5 block text-sm font-medium text-slate-800">Keterangan</label>
            <textarea id="bg-keterangan" name="keterangan" rows="2" class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">{{ old('keterangan', $berkasGuru->keterangan) }}</textarea>
        </div>
        <div class="flex gap-6">
            <label class="flex min-h-11 cursor-pointer items-center gap-2 text-sm text-slate-800">
                <input type="checkbox" name="wajib" value="1" @checked(old('wajib', $berkasGuru->wajib)) class="size-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800"> Wajib
            </label>
            <label class="flex min-h-11 cursor-pointer items-center gap-2 text-sm text-slate-800">
                <input type="checkbox" name="status" value="1" @checked(old('status', $berkasGuru->status)) class="size-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800"> Aktif
            </label>
        </div>
        <div class="flex justify-end gap-2.5 border-t border-slate-200 pt-4">
            <a href="{{ route('admin.berkas-guru.index') }}" class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white hover:bg-blue-900">Simpan Perubahan</button>
        </div>
    </form>
</div>
@endsection
