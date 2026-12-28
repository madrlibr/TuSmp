<x-app-layout>
    <x-slot name="breadcrumb">Import Mata Pelajaran</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Import Mata Pelajaran</h1>
                <p class="mt-1 text-sm text-slate-600">Unggah berkas Excel (.xlsx) atau CSV untuk menambah atau memperbarui data mata pelajaran.</p>
            </div>
            <a
                href="{{ route('admin.mata-pelajaran.index') }}"
                class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                <span>Kembali</span>
            </a>
        </div>
    </x-slot>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
                <form method="POST" action="{{ route('admin.mata-pelajaran.import.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label for="mata-pelajaran-file" class="mb-1.5 block text-sm font-medium text-slate-800">Berkas Import</label>
                        <input
                            id="mata-pelajaran-file"
                            name="file"
                            type="file"
                            accept=".xlsx,.csv"
                            required
                            class="block w-full cursor-pointer rounded-lg border-0 bg-slate-50 text-sm text-slate-700 ring-1 ring-inset ring-slate-200 file:mr-3 file:cursor-pointer file:rounded-l-lg file:border-0 file:bg-blue-800 file:px-4 file:py-2.5 file:text-sm file:font-medium file:text-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        />
                        <p class="mt-1.5 text-xs text-slate-500">Format .xlsx atau .csv, maksimal 5MB. Data dengan kode pelajaran yang sudah ada akan diperbarui.</p>
                        @error('file')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                        <a
                            href="{{ route('admin.mata-pelajaran.index') }}"
                            class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                        >
                            Batal
                        </a>
                        <button
                            type="submit"
                            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                        >
                            Proses Import
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
            <h2 class="text-sm font-semibold text-slate-900">Format Berkas</h2>
            <p class="mt-1 text-xs text-slate-600">Gunakan template berikut agar kolom terbaca dengan benar:</p>
            <ul class="mt-3 space-y-2 text-sm text-slate-700">
                <li class="flex items-start gap-2"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-blue-800"></span><span><span class="font-medium">Kode Pelajaran</span> (wajib, unik)</span></li>
                <li class="flex items-start gap-2"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-blue-800"></span><span><span class="font-medium">Nama Mata Pelajaran</span> (wajib)</span></li>
                <li class="flex items-start gap-2"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-blue-800"></span><span><span class="font-medium">Guru Pengajar</span> (nama guru atau NIP, opsional)</span></li>
                <li class="flex items-start gap-2"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-blue-800"></span><span><span class="font-medium">Status</span> (aktif / nonaktif, default aktif)</span></li>
            </ul>
            <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-200 pt-4">
                <a
                    href="{{ route('admin.mata-pelajaran.import-template', ['format' => 'xlsx']) }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V3" /><path d="m7 10 5 5 5-5" /><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /></svg>
                    <span>Template XLSX</span>
                </a>
                <a
                    href="{{ route('admin.mata-pelajaran.import-template', ['format' => 'csv']) }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V3" /><path d="m7 10 5 5 5-5" /><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /></svg>
                    <span>Template CSV</span>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
