<x-app-layout>
    <x-slot name="breadcrumb">Download &amp; Export Jadwal Pelajaran</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Download &amp; Export Jadwal Pelajaran</h1>
                <p class="mt-1 text-sm text-slate-600">Pilih cakupan hari dan tingkat, lalu unduh jadwal dalam format PDF atau Excel.</p>
            </div>
            <a
                href="{{ route('admin.jadwal-pelajaran.index', array_filter(['hari' => $hari, 'tingkat_id' => $selectedTingkatId !== '' ? $selectedTingkatId : null], fn ($value) => filled($value))) }}"
                class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                <span>Kembali ke Jadwal</span>
            </a>
        </div>
    </x-slot>

    <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
        <form method="GET" action="{{ route('admin.jadwal-pelajaran.export') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
            <div>
                <label for="export-hari" class="mb-1.5 block text-sm font-medium text-slate-800">Hari</label>
                <select
                    id="export-hari"
                    name="hari"
                    class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                >
                    @foreach ($hariOptions as $value => $label)
                        <option value="{{ $value }}" @selected($hari === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="export-tingkat" class="mb-1.5 block text-sm font-medium text-slate-800">Tingkat</label>
                <select
                    id="export-tingkat"
                    name="tingkat_id"
                    class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                >
                    <option value="">Semua Tingkat</option>
                    @foreach ($tingkats as $tingkat)
                        <option value="{{ $tingkat->id }}" @selected((string) $selectedTingkatId === (string) $tingkat->id)>{{ $tingkat->kode_tingkat }} - {{ $tingkat->nama_tingkat }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2 lg:col-span-2">
                <p class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs leading-5 text-slate-600">
                    Baris waktu yang belum memiliki mata pelajaran tidak akan muncul di file PDF maupun Excel. Jumlah kelas terpilih: <span class="font-semibold text-slate-800">{{ $kelasList->count() }}</span>.
                </p>
            </div>

            <div class="sm:col-span-2 lg:col-span-4">
                <button
                    type="submit"
                    class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                >
                    Terapkan Filter
                </button>
            </div>
        </form>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Jadwal Hari {{ $labelHari }}</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ count($singleDays) > 0 ? 'Tersedia '.count($singleDays[0]['rows']).' baris jadwal yang akan diexport.' : 'Belum ada jadwal terisi pada hari ini.' }}
                    </p>
                </div>
                <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20">Per Hari</span>
            </div>

            <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-200 pt-4">
                <a
                    href="{{ route('admin.jadwal-pelajaran.export.pdf', array_filter(['hari' => $hari, 'tingkat_id' => $selectedTingkatId !== '' ? $selectedTingkatId : null], fn ($value) => filled($value))) }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V3" /><path d="m7 10 5 5 5-5" /><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /></svg>
                    <span>Download PDF</span>
                </a>
                <a
                    href="{{ route('admin.jadwal-pelajaran.export.excel', array_filter(['hari' => $hari, 'tingkat_id' => $selectedTingkatId !== '' ? $selectedTingkatId : null], fn ($value) => filled($value))) }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V3" /><path d="m7 10 5 5 5-5" /><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /></svg>
                    <span>Export Excel</span>
                </a>
            </div>
        </div>

        <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Jadwal Semua Hari</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ count($allDays) > 0 ? 'Hari dengan jadwal terisi: '.implode(', ', array_map(static fn (array $day): string => $day['label'], $allDays)).'.' : 'Belum ada jadwal terisi pada semua hari.' }}
                    </p>
                </div>
                <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20">Semua Hari</span>
            </div>

            <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-200 pt-4">
                <a
                    href="{{ route('admin.jadwal-pelajaran.export.pdf', array_filter(['semua' => 1, 'tingkat_id' => $selectedTingkatId !== '' ? $selectedTingkatId : null], fn ($value) => filled($value))) }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V3" /><path d="m7 10 5 5 5-5" /><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /></svg>
                    <span>Download PDF Semua Hari</span>
                </a>
                <a
                    href="{{ route('admin.jadwal-pelajaran.export.excel', array_filter(['semua' => 1, 'tingkat_id' => $selectedTingkatId !== '' ? $selectedTingkatId : null], fn ($value) => filled($value))) }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V3" /><path d="m7 10 5 5 5-5" /><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /></svg>
                    <span>Export Excel Semua Hari</span>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
