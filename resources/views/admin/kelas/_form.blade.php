@php
    $isEdit = isset($kelas);
@endphp

<div class="space-y-4">
    <div>
        <label for="kelas-tingkat" class="mb-1.5 block text-sm font-medium text-slate-800">
            Tingkat <span class="font-normal text-slate-500">(opsional)</span>
        </label>
        <select
            id="kelas-tingkat"
            name="tingkat_id"
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        >
            <option value="">Belum diatur / Kosong</option>
            @foreach ($tingkats as $tingkatOption)
                <option value="{{ $tingkatOption->id }}" @selected((string) old('tingkat_id', $kelas->tingkat_id ?? '') === (string) $tingkatOption->id)>
                    {{ $tingkatOption->kode_tingkat }} — {{ $tingkatOption->nama_tingkat }}
                </option>
            @endforeach
        </select>
        @error('tingkat_id')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="kelas-nama" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Kelas</label>
        <input
            id="kelas-nama"
            name="nama_kelas"
            type="text"
            value="{{ old('nama_kelas', $kelas->nama_kelas ?? '') }}"
            required
            autofocus
            placeholder="Contoh: VII A"
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        />
        @error('nama_kelas')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="kelas-jumlah-siswa" class="mb-1.5 block text-sm font-medium text-slate-800">Jumlah Siswa</label>
        <input
            id="kelas-jumlah-siswa"
            name="jumlah_siswa"
            type="number"
            min="0"
            max="1000"
            step="1"
            value="{{ old('jumlah_siswa', $kelas->jumlah_siswa ?? 0) }}"
            required
            placeholder="0"
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800 tabular-nums"
        />
        @error('jumlah_siswa')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
        <a
            href="{{ route('admin.kelas.index', $filters ?? []) }}"
            class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
        >
            Batal
        </a>
        <button
            type="submit"
            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
        >
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Kelas' }}
        </button>
    </div>
</div>
