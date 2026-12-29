<x-app-layout>
    <x-slot name="breadcrumb">Export Mata Pelajaran</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Export Mata Pelajaran</h1>
                <p class="mt-1 text-sm text-slate-600">Pilih filter data lalu unduh hasilnya dalam format Excel (.xlsx) atau CSV.</p>
            </div>
            <a
                href="{{ route('admin.mata-pelajaran.index', $filterQuery) }}"
                class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                <span>Kembali</span>
            </a>
        </div>
    </x-slot>

    <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
        <form method="GET" action="{{ route('admin.mata-pelajaran.export') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
            <div class="lg:col-span-2">
                <label for="export-search" class="mb-1.5 block text-sm font-medium text-slate-800">Cari</label>
                <input
                    id="export-search"
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari kode, nama, atau guru..."
                    class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                />
            </div>

            <div>
                <label for="export-guru" class="mb-1.5 block text-sm font-medium text-slate-800">Guru Pengajar</label>
                <select
                    id="export-guru"
                    name="guru_id"
                    class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                >
                    <option value="">Semua Guru</option>
                    @foreach ($gurus as $guruOption)
                        <option value="{{ $guruOption->id }}" @selected((string) $selectedGuruId === (string) $guruOption->id)>{{ $guruOption->nama_gelar }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="export-status" class="mb-1.5 block text-sm font-medium text-slate-800">Status</label>
                <select
                    id="export-status"
                    name="status"
                    class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                >
                    <option value="">Semua Status</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2 lg:col-span-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4">
                <p class="text-xs text-slate-500 tabular-nums">
                    Data siap diexport: <span class="font-semibold text-slate-800">{{ $total }}</span> mata pelajaran
                </p>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                    >
                        Terapkan Filter
                    </button>
                    <a
                        href="{{ route('admin.mata-pelajaran.export.download', array_merge($filterQuery, ['format' => 'xlsx'])) }}"
                        class="inline-flex h-9 items-center gap-2 rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V3" /><path d="m7 10 5 5 5-5" /><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /></svg>
                        <span>Download Excel</span>
                    </a>
                    <a
                        href="{{ route('admin.mata-pelajaran.export.download', array_merge($filterQuery, ['format' => 'csv'])) }}"
                        class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V3" /><path d="m7 10 5 5 5-5" /><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /></svg>
                        <span>Download CSV</span>
                    </a>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
