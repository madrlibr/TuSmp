<x-app-layout>
    <x-slot name="breadcrumb">Isi Jadwal Pelajaran</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Isi Jadwal Pelajaran</h1>
                <p class="mt-1 text-sm text-slate-600">Pilih mata pelajaran untuk sel jadwal berikut.</p>
            </div>
            <a
                href="{{ route('admin.jadwal-pelajaran.index', array_filter(['hari' => $hari, 'tingkat_id' => $selectedTingkatId !== '' ? $selectedTingkatId : null], fn ($value) => filled($value))) }}"
                class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                <span>Kembali</span>
            </a>
        </div>
    </x-slot>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
            <h2 class="text-sm font-semibold text-slate-900">Detail Slot</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-slate-500">Hari</dt>
                    <dd class="text-right font-semibold uppercase text-slate-900">{{ $labelHari }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-slate-500">Jam Ke</dt>
                    <dd class="text-right font-semibold text-slate-900 tabular-nums">{{ $jam->urutan }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-slate-500">Waktu</dt>
                    <dd class="text-right font-semibold text-slate-900 tabular-nums">{{ $jam->jam_mulai }} - {{ $jam->jam_selesai }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-slate-500">KBM</dt>
                    <dd class="text-right font-semibold text-slate-900 tabular-nums">{{ $jam->kbmLabel() }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3 border-t border-slate-200 pt-3">
                    <dt class="text-slate-500">Kelas</dt>
                    <dd class="text-right font-semibold text-slate-900">{{ $kelas->nama_kelas }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-slate-500">Tingkat</dt>
                    <dd class="text-right text-slate-700">
                        @if ($kelas->tingkat)
                            {{ $kelas->tingkat->kode_tingkat }} - {{ $kelas->tingkat->nama_tingkat }}
                        @else
                            -
                        @endif
                    </dd>
                </div>
            </dl>
        </div>

        <div class="lg:col-span-2">
            <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
                @if ($mapels->isEmpty())
                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-6 text-center text-sm text-slate-600">
                        Belum ada data mata pelajaran.
                        <a href="{{ route('admin.mata-pelajaran.create') }}" class="font-medium text-blue-800 hover:underline">Tambah Mata Pelajaran</a>
                    </div>
                @else
                    <form method="POST" action="{{ route('admin.jadwal-pelajaran.cell.update') }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="hari" value="{{ $hari }}">
                        <input type="hidden" name="kelas_id" value="{{ $kelas->id }}">
                        <input type="hidden" name="jam_pelajaran_id" value="{{ $jam->id }}">
                        <input type="hidden" name="tingkat_id" value="{{ $selectedTingkatId }}">

                        <div>
                            <label for="jadwal-mapel" class="mb-1.5 block text-sm font-medium text-slate-800">Mata Pelajaran</label>
                            <select
                                id="jadwal-mapel"
                                name="mata_pelajaran_id"
                                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                            >
                                <option value="">-- Kosongkan sel jadwal ini --</option>
                                @foreach ($mapels as $mapel)
                                    <option value="{{ $mapel->id }}" @selected((string) old('mata_pelajaran_id', $existing->mata_pelajaran_id ?? '') === (string) $mapel->id)>
                                        {{ $mapel->kode_pelajaran }} - {{ $mapel->nama_mata_pelajaran }}@if ($mapel->status !== \App\Models\MataPelajaran::STATUS_AKTIF) (Nonaktif)@endif
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-slate-500">Pilih opsi "-- Kosongkan sel jadwal ini --" lalu simpan untuk menghapus mata pelajaran pada sel ini.</p>
                            @error('mata_pelajaran_id')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                            @error('hari')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                            <a
                                href="{{ route('admin.jadwal-pelajaran.index', array_filter(['hari' => $hari, 'tingkat_id' => $selectedTingkatId !== '' ? $selectedTingkatId : null], fn ($value) => filled($value))) }}"
                                class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                            >
                                Batal
                            </a>
                            <button
                                type="submit"
                                class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                            >
                                Simpan Jadwal
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
