@php
    $isEdit = isset($jamPelajaran);
    $selectedHari = old('hari', $isEdit ? $jamPelajaran->hariList() : ['senin', 'selasa', 'rabu', 'kamis', 'jumat']);
    $selectedTipe = old('tipe', $jamPelajaran->tipe ?? \App\Models\JamPelajaran::TIPE_PELAJARAN);
    $jamMulai = old('jam_mulai', $jamPelajaran->jam_mulai ?? '');
    $jamSelesai = old('jam_selesai', $jamPelajaran->jam_selesai ?? '');
    $durasiKbmAwal = \App\Models\JamPelajaran::hitungKbmMenit($selectedTipe, $jamMulai, $jamSelesai);
@endphp

<div
    x-data="{
        tipe: @js($selectedTipe),
        mulai: @js($jamMulai),
        selesai: @js($jamSelesai),
        get durasiKbmMenit() {
            if (this.tipe === 'istirahat') {
                return 0;
            }
            const toMinutes = (value) => {
                if (!value || !/^\d{2}:\d{2}/.test(value)) {
                    return null;
                }
                const parts = value.slice(0, 5).split(':').map(Number);
                return parts[0] * 60 + parts[1];
            };
            const start = toMinutes(this.mulai);
            const end = toMinutes(this.selesai);
            if (start === null || end === null || end <= start) {
                return 0;
            }
            return end - start;
        },
        get durasiKbmLabel() {
            const total = this.durasiKbmMenit;
            const hours = Math.floor(total / 60);
            const minutes = total % 60;
            if (hours > 0 && minutes > 0) {
                return hours + ' Jam ' + minutes + ' Menit';
            }
            if (hours > 0) {
                return hours + ' Jam';
            }
            return minutes + ' Menit';
        },
    }"
    class="space-y-4"
>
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
                value="{{ $jamMulai }}"
                x-model="mulai"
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
                value="{{ $jamSelesai }}"
                x-model="selesai"
                required
                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 tabular-nums ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
            />
            @error('jam_selesai')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <span class="block text-sm font-medium text-slate-800">Durasi KBM</span>
        <p class="mt-0.5 text-xs text-slate-500">Durasi KBM dihitung otomatis dari jam mulai dan jam selesai. Jika tipe kegiatan Istirahat, durasi KBM menjadi 0.</p>
        <div class="mt-2">
            <span
                class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-sm font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20 tabular-nums"
                x-text="durasiKbmLabel"
            >{{ \App\Models\JamPelajaran::formatMenit($durasiKbmAwal) }}</span>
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
