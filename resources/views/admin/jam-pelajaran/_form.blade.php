@php
    $isEdit = isset($jamPelajaran);
    $selectedHari = old('hari', $isEdit ? $jamPelajaran->hariList() : ['senin', 'selasa', 'rabu', 'kamis', 'jumat']);
    $selectedTipe = old('tipe', $jamPelajaran->tipe ?? \App\Models\JamPelajaran::TIPE_PELAJARAN);
    $kbmJam = old('kbm_jam', $isEdit ? intdiv((int) $jamPelajaran->kbm_menit, 60) : 0);
    $kbmMenit = old('kbm_menit', $isEdit ? (int) $jamPelajaran->kbm_menit % 60 : 0);
@endphp

<div x-data="{ tipe: @js($selectedTipe) }" class="space-y-4">
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="jam-pelajaran-urutan" class="mb-1.5 block text-sm font-medium text-slate-800">Urutan / Jam Ke</label>
            <input
                id="jam-pelajaran-urutan"
                name="urutan"
                type="number"
                min="1"
                max="999"
                step="1"
                value="{{ old('urutan', $jamPelajaran->urutan ?? '') }}"
                required
                autofocus
                placeholder="Contoh: 1"
                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 tabular-nums ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
            />
            @error('urutan')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="jam-pelajaran-tipe" class="mb-1.5 block text-sm font-medium text-slate-800">Tipe Kegiatan</label>
            <select
                id="jam-pelajaran-tipe"
                name="tipe"
                x-model="tipe"
                required
                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
            >
                @foreach (\App\Models\JamPelajaran::TIPE_OPTIONS as $value => $label)
                    <option value="{{ $value }}" @selected($selectedTipe === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('tipe')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="jam-pelajaran-nama" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Kegiatan</label>
        <input
            id="jam-pelajaran-nama"
            name="nama_kegiatan"
            type="text"
            value="{{ old('nama_kegiatan', $jamPelajaran->nama_kegiatan ?? '') }}"
            required
            maxlength="100"
            placeholder="Contoh: Matematika / Istirahat Ke-1"
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        />
        @error('nama_kegiatan')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="jam-pelajaran-mulai" class="mb-1.5 block text-sm font-medium text-slate-800">Jam Mulai</label>
            <input
                id="jam-pelajaran-mulai"
                name="jam_mulai"
                type="time"
                value="{{ old('jam_mulai', $jamPelajaran->jam_mulai ?? '') }}"
                required
                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 tabular-nums ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
            />
            @error('jam_mulai')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="jam-pelajaran-selesai" class="mb-1.5 block text-sm font-medium text-slate-800">Jam Selesai</label>
            <input
                id="jam-pelajaran-selesai"
                name="jam_selesai"
                type="time"
                value="{{ old('jam_selesai', $jamPelajaran->jam_selesai ?? '') }}"
                required
                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 tabular-nums ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
            />
            @error('jam_selesai')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div x-show="tipe !== 'istirahat'" x-cloak>
        <div class="mb-2">
            <span class="block text-sm font-medium text-slate-800">Durasi KBM</span>
            <p class="mt-0.5 text-xs text-slate-500">Isi berapa jam dan berapa menit kegiatan belajar mengajar untuk slot ini. Kosongkan atau isi 0 untuk istirahat.</p>
        </div>
        <div class="grid max-w-md gap-4 sm:grid-cols-2">
            <div>
                <label for="jam-pelajaran-kbm-jam" class="mb-1.5 block text-sm font-medium text-slate-800">Jam</label>
                <input
                    id="jam-pelajaran-kbm-jam"
                    name="kbm_jam"
                    type="number"
                    min="0"
                    max="12"
                    step="1"
                    value="{{ $kbmJam }}"
                    :disabled="tipe === 'istirahat'"
                    class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 tabular-nums ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                />
                @error('kbm_jam')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="jam-pelajaran-kbm-menit" class="mb-1.5 block text-sm font-medium text-slate-800">Menit</label>
                <input
                    id="jam-pelajaran-kbm-menit"
                    name="kbm_menit"
                    type="number"
                    min="0"
                    max="59"
                    step="1"
                    value="{{ $kbmMenit }}"
                    :disabled="tipe === 'istirahat'"
                    class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 tabular-nums ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                />
                @error('kbm_menit')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    <div>
        <span class="mb-1.5 block text-sm font-medium text-slate-800">Hari Berlaku</span>
        <div class="flex flex-wrap gap-2">
            @foreach (\App\Models\JamPelajaran::HARI_OPTIONS as $value => $label)
                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 transition-colors duration-150 hover:bg-white">
                    <input
                        type="checkbox"
                        name="hari[]"
                        value="{{ $value }}"
                        @checked(in_array($value, (array) $selectedHari, true))
                        class="size-4 cursor-pointer rounded border-slate-300 text-blue-800 focus:ring-blue-800"
                    />
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
        @error('hari')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
        @error('hari.*')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="jam-pelajaran-status" class="mb-1.5 block text-sm font-medium text-slate-800">Status</label>
        <select
            id="jam-pelajaran-status"
            name="status"
            required
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800 sm:max-w-xs"
        >
            @foreach (\App\Models\JamPelajaran::STATUS_OPTIONS as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $jamPelajaran->status ?? \App\Models\JamPelajaran::STATUS_AKTIF) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('status')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
        <a
            href="{{ route('admin.jam-pelajaran.index', $filters ?? []) }}"
            class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
        >
            Batal
        </a>
        <button
            type="submit"
            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
        >
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Jam Pelajaran' }}
        </button>
    </div>
</div>
