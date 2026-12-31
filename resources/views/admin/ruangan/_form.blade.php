@php
    $isEdit = isset($ruangan);
@endphp

<div class="space-y-4">
    <div>
        <label for="ruangan-kode" class="mb-1.5 block text-sm font-medium text-slate-800">Kode Ruangan</label>
        <input
            id="ruangan-kode"
            name="kode_ruangan"
            type="text"
            value="{{ old('kode_ruangan', $ruangan->kode_ruangan ?? '') }}"
            required
            autofocus
            maxlength="30"
            placeholder="Contoh: TU-01"
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        />
        @error('kode_ruangan')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="ruangan-nama" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Ruangan</label>
        <input
            id="ruangan-nama"
            name="nama_ruangan"
            type="text"
            value="{{ old('nama_ruangan', $ruangan->nama_ruangan ?? '') }}"
            required
            maxlength="100"
            placeholder="Contoh: Ruang Tata Usaha"
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        />
        @error('nama_ruangan')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="ruangan-keterangan" class="mb-1.5 block text-sm font-medium text-slate-800">Keterangan <span class="font-normal text-slate-500">(opsional)</span></label>
        <input
            id="ruangan-keterangan"
            name="keterangan"
            type="text"
            value="{{ old('keterangan', $ruangan->keterangan ?? '') }}"
            maxlength="255"
            placeholder="Contoh: Lantai 1, sayap barat"
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        />
        @error('keterangan')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <label class="flex items-center gap-2.5 text-sm text-slate-800">
        <input
            type="checkbox"
            name="status_aktif"
            value="1"
            @checked(old('status_aktif', $ruangan->status_aktif ?? true))
            class="size-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800"
        />
        <span>Ruangan aktif (QR dapat dipakai untuk scan)</span>
    </label>

    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
        <a
            href="{{ route('admin.ruangan.index', $filters ?? []) }}"
            class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
        >
            Batal
        </a>
        <button
            type="submit"
            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
        >
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Ruangan' }}
        </button>
    </div>
</div>
