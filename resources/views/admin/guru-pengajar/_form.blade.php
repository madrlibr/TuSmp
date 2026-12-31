@php
    $isEdit = isset($guruPengajar);
@endphp

<div class="space-y-4">
    <div>
        <label for="guru-pengajar-kode" class="mb-1.5 block text-sm font-medium text-slate-800">Kode Guru</label>
        <input
            id="guru-pengajar-kode"
            name="kode_guru"
            type="text"
            value="{{ old('kode_guru', $guruPengajar->kode_guru ?? '') }}"
            required
            autofocus
            maxlength="30"
            placeholder="Contoh: GR-01"
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm uppercase text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:normal-case placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        />
        <p class="mt-1 text-xs text-slate-500">Kode unik guru pengajar (misal: GR-01, A1, 01).</p>
        @error('kode_guru')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="guru-pengajar-guru" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Guru</label>
        <select
            id="guru-pengajar-guru"
            name="guru_id"
            required
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        >
            <option value="">-- Pilih Guru --</option>
            @foreach ($gurus as $guruOption)
                <option value="{{ $guruOption->id }}" @selected((string) old('guru_id', $guruPengajar->guru_id ?? '') === (string) $guruOption->id)>
                    {{ $guruOption->nama_gelar }}@if ($guruOption->nip) - NIP {{ $guruOption->nip }}@endif
                </option>
            @endforeach
        </select>
        @error('guru_id')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="guru-pengajar-mapel" class="mb-1.5 block text-sm font-medium text-slate-800">Mata Pelajaran</label>
        <select
            id="guru-pengajar-mapel"
            name="mata_pelajaran_id"
            required
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        >
            <option value="">-- Pilih Mata Pelajaran --</option>
            @foreach ($mataPelajaranList as $mapelOption)
                <option value="{{ $mapelOption->id }}" @selected((string) old('mata_pelajaran_id', $guruPengajar->mata_pelajaran_id ?? '') === (string) $mapelOption->id)>
                    {{ $mapelOption->kode_pelajaran }} - {{ $mapelOption->nama_mata_pelajaran }}
                </option>
            @endforeach
        </select>
        @error('mata_pelajaran_id')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
        <a
            href="{{ route('admin.guru-pengajar.index', $filters ?? []) }}"
            class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
        >
            Batal
        </a>
        <button
            type="submit"
            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
        >
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Guru Pengajar' }}
        </button>
    </div>
</div>
