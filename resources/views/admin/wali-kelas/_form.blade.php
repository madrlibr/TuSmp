@php
    $isEdit = isset($waliKelas);
    $selectedTahunAjaran = old('tahun_ajaran_id', $isEdit ? $waliKelas->tahun_ajaran_id : ($activeTahunAjaranId ?? ''));
    $selectedStatus = old('status', $isEdit ? $waliKelas->status : \App\Models\WaliKelas::STATUS_AKTIF);
@endphp

<div class="space-y-4">
    <div>
        <label for="wali-kelas-guru" class="mb-1.5 block text-sm font-medium text-slate-800">Guru / Wali Kelas</label>
        <select
            id="wali-kelas-guru"
            name="guru_id"
            required
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        >
            <option value="">-- Pilih Guru --</option>
            @foreach ($gurus as $guruOption)
                @php
                    $nipText = $guruOption->nip ?: $guruOption->nip_yayasan;
                @endphp
                <option value="{{ $guruOption->id }}" @selected((string) old('guru_id', $waliKelas->guru_id ?? '') === (string) $guruOption->id)>
                    {{ $guruOption->nama_gelar }}{{ $nipText ? ' — NIP: '.$nipText : '' }}
                </option>
            @endforeach
        </select>
        @error('guru_id')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="wali-kelas-kelas" class="mb-1.5 block text-sm font-medium text-slate-800">Kelas</label>
        <select
            id="wali-kelas-kelas"
            name="kelas_id"
            required
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        >
            <option value="">-- Pilih Kelas --</option>
            @foreach ($kelasList as $kelasOption)
                <option value="{{ $kelasOption->id }}" @selected((string) old('kelas_id', $waliKelas->kelas_id ?? '') === (string) $kelasOption->id)>
                    {{ $kelasOption->nama_kelas }}{{ $kelasOption->tingkat ? ' (Tingkat '.$kelasOption->tingkat->kode_tingkat.')' : '' }}
                </option>
            @endforeach
        </select>
        @error('kelas_id')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="wali-kelas-tahun-ajaran" class="mb-1.5 block text-sm font-medium text-slate-800">
                Tahun Ajaran <span class="font-normal text-slate-500">(opsional)</span>
            </label>
            <select
                id="wali-kelas-tahun-ajaran"
                name="tahun_ajaran_id"
                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
            >
                <option value="">Tidak ditentukan</option>
                @foreach ($tahunAjarans as $ta)
                    <option value="{{ $ta->id }}" @selected((string) $selectedTahunAjaran === (string) $ta->id)>
                        {{ $ta->nama }}{{ $ta->semester ? ' — '.ucfirst($ta->semester) : '' }}{{ $ta->is_active ? ' (Aktif)' : '' }}
                    </option>
                @endforeach
            </select>
            @error('tahun_ajaran_id')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="wali-kelas-status" class="mb-1.5 block text-sm font-medium text-slate-800">Status</label>
            <select
                id="wali-kelas-status"
                name="status"
                required
                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
            >
                @foreach (\App\Models\WaliKelas::STATUS_OPTIONS as $value => $label)
                    <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('status')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="wali-kelas-tanggal-mulai" class="mb-1.5 block text-sm font-medium text-slate-800">
                Tanggal Mulai <span class="font-normal text-slate-500">(opsional)</span>
            </label>
            <input
                id="wali-kelas-tanggal-mulai"
                name="tanggal_mulai"
                type="date"
                value="{{ old('tanggal_mulai', $isEdit && $waliKelas->tanggal_mulai ? $waliKelas->tanggal_mulai->format('Y-m-d') : '') }}"
                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
            />
            @error('tanggal_mulai')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="wali-kelas-tanggal-selesai" class="mb-1.5 block text-sm font-medium text-slate-800">
                Tanggal Selesai <span class="font-normal text-slate-500">(opsional)</span>
            </label>
            <input
                id="wali-kelas-tanggal-selesai"
                name="tanggal_selesai"
                type="date"
                value="{{ old('tanggal_selesai', $isEdit && $waliKelas->tanggal_selesai ? $waliKelas->tanggal_selesai->format('Y-m-d') : '') }}"
                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
            />
            @error('tanggal_selesai')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="wali-kelas-keterangan" class="mb-1.5 block text-sm font-medium text-slate-800">
            Keterangan <span class="font-normal text-slate-500">(opsional)</span>
        </label>
        <input
            id="wali-kelas-keterangan"
            name="keterangan"
            type="text"
            maxlength="255"
            value="{{ old('keterangan', $waliKelas->keterangan ?? '') }}"
            placeholder="Catatan penugasan, mis. SK Kepala Sekolah..."
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        />
        @error('keterangan')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
        <a
            href="{{ route('admin.wali-kelas.index', $filters ?? []) }}"
            class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
        >
            Batal
        </a>
        <button
            type="submit"
            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
        >
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Wali Kelas' }}
        </button>
    </div>
</div>
