@php
    $isEdit = isset($tingkat);
@endphp

<div class="space-y-4">
    <div>
        <label for="tingkat-nama" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Tingkat</label>
        <input
            id="tingkat-nama"
            name="nama_tingkat"
            type="text"
            value="{{ old('nama_tingkat', $tingkat->nama_tingkat ?? '') }}"
            required
            autofocus
            placeholder="Contoh: Kelas VII"
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        />
        @error('nama_tingkat')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="tingkat-kode" class="mb-1.5 block text-sm font-medium text-slate-800">Kode Tingkat</label>
        <input
            id="tingkat-kode"
            name="kode_tingkat"
            type="text"
            value="{{ old('kode_tingkat', $tingkat->kode_tingkat ?? '') }}"
            required
            placeholder="Contoh: VII"
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        />
        <p class="mt-1 text-xs text-slate-500">Kode singkat unik untuk tingkat (misal: VII, VIII, IX).</p>
        @error('kode_tingkat')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    @if ($isEdit)
        <div class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs text-slate-600">
            Jumlah rombel terdaftar pada tingkat ini:
            <span class="font-semibold text-slate-900">{{ $tingkat->kelas_count ?? $tingkat->kelas()->count() }} rombel</span>
            (dihitung otomatis dari data kelas).
        </div>
    @endif

    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
        <a
            href="{{ route('admin.tingkat.index', $filters ?? []) }}"
            class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
        >
            Batal
        </a>
        <button
            type="submit"
            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
        >
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Tingkat' }}
        </button>
    </div>
</div>
