@php
    $isEdit = isset($tahunAjaran);
    $semesterValue = old('semester', $tahunAjaran->semester ?? 'ganjil');
    $isActiveValue = (bool) old('is_active', $tahunAjaran->is_active ?? false);
@endphp

<div class="space-y-4">
    <div>
        <label for="ta-nama" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Tahun Ajaran</label>
        <input
            id="ta-nama"
            name="nama"
            type="text"
            value="{{ old('nama', $tahunAjaran->nama ?? '') }}"
            required
            autofocus
            maxlength="50"
            placeholder="Contoh: 2027/2028 - Ganjil"
            class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        />
        @error('nama')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="ta-semester" class="mb-1.5 block text-sm font-medium text-slate-800">Semester</label>
        <select id="ta-semester" name="semester" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
            <option value="ganjil" @selected($semesterValue === 'ganjil')>Ganjil</option>
            <option value="genap" @selected($semesterValue === 'genap')>Genap</option>
        </select>
        @error('semester')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="ta-mulai" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal Mulai</label>
            <input
                id="ta-mulai"
                name="tanggal_mulai"
                type="date"
                value="{{ old('tanggal_mulai', isset($tahunAjaran) ? $tahunAjaran->tanggal_mulai->format('Y-m-d') : '') }}"
                required
                class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
            />
            @error('tanggal_mulai')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="ta-selesai" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal Selesai</label>
            <input
                id="ta-selesai"
                name="tanggal_selesai"
                type="date"
                value="{{ old('tanggal_selesai', isset($tahunAjaran) ? $tahunAjaran->tanggal_selesai->format('Y-m-d') : '') }}"
                required
                class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
            />
            @error('tanggal_selesai')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-800">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked($isActiveValue) class="size-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800" />
        <span>Jadikan tahun ajaran aktif</span>
    </label>

    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
        <a
            href="{{ route('admin.tahun-ajaran.index') }}"
            class="inline-flex h-11 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
        >
            Batal
        </a>
        <button type="submit" class="inline-flex h-11 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Tahun Ajaran' }}
        </button>
    </div>
</div>
