@php
    $isEdit = isset($mataPelajaran);
@endphp

<div class="space-y-4">
    <div>
        <label for="mata-pelajaran-kode" class="mb-1.5 block text-sm font-medium text-slate-800">Kode Pelajaran</label>
        <input
            id="mata-pelajaran-kode"
            name="kode_pelajaran"
            type="text"
            value="{{ old('kode_pelajaran', $mataPelajaran->kode_pelajaran ?? '') }}"
            required
            autofocus
            maxlength="30"
            placeholder="Contoh: MTK"
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm uppercase text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:normal-case placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        />
        <p class="mt-1 text-xs text-slate-500">Kode unik singkat untuk mata pelajaran (misal: MTK, BIND, IPA).</p>
        @error('kode_pelajaran')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="mata-pelajaran-nama" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Mata Pelajaran</label>
        <input
            id="mata-pelajaran-nama"
            name="nama_mata_pelajaran"
            type="text"
            value="{{ old('nama_mata_pelajaran', $mataPelajaran->nama_mata_pelajaran ?? '') }}"
            required
            maxlength="150"
            placeholder="Contoh: Matematika"
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        />
        @error('nama_mata_pelajaran')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="mata-pelajaran-guru" class="mb-1.5 block text-sm font-medium text-slate-800">
            Guru Pengajar <span class="font-normal text-slate-500">(opsional)</span>
        </label>
        <select
            id="mata-pelajaran-guru"
            name="guru_id"
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        >
            <option value="">Belum diatur / Kosong</option>
            @foreach ($gurus as $guruOption)
                <option value="{{ $guruOption->id }}" @selected((string) old('guru_id', $mataPelajaran->guru_id ?? '') === (string) $guruOption->id)>
                    {{ $guruOption->nama_gelar }}@if ($guruOption->nip) - NIP {{ $guruOption->nip }}@endif
                </option>
            @endforeach
        </select>
        @error('guru_id')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="mata-pelajaran-status" class="mb-1.5 block text-sm font-medium text-slate-800">Status</label>
        <select
            id="mata-pelajaran-status"
            name="status"
            required
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800 sm:max-w-xs"
        >
            @foreach ($statusOptions as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $mataPelajaran->status ?? \App\Models\MataPelajaran::STATUS_AKTIF) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('status')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
        <a
            href="{{ route('admin.mata-pelajaran.index', $filters ?? []) }}"
            class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
        >
            Batal
        </a>
        <button
            type="submit"
            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
        >
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Mata Pelajaran' }}
        </button>
    </div>
</div>
