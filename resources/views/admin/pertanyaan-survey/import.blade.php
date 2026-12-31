<x-app-layout>
    <x-slot name="breadcrumb">Import Pertanyaan Survey</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Import Pertanyaan Survey</h1>
                <p class="mt-1 text-sm text-slate-600">Unggah file Excel (.xlsx) atau CSV untuk menambahkan pertanyaan survey secara massal.</p>
            </div>
            <a
                href="{{ route('admin.pertanyaan-survey.index') }}"
                class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                <span>Kembali</span>
            </a>
        </div>
    </x-slot>

    <div class="space-y-4">
        <!-- Download Format Card -->
        <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">1. Download Format / Template</h2>
                    <p class="mt-1 text-xs text-slate-600">
                        Gunakan template berikut dengan kolom: <span class="font-mono font-medium text-slate-800">Survey</span>, <span class="font-mono font-medium text-slate-800">Kategori</span>, <span class="font-mono font-medium text-slate-800">Pertanyaan</span>, <span class="font-mono font-medium text-slate-800">Urutan</span>, <span class="font-mono font-medium text-slate-800">Status</span>.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route('admin.pertanyaan-survey.import-template', ['format' => 'xlsx']) }}"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12" /><path d="m7 10 5 5 5-5" /><path d="M5 21h14" /></svg>
                        <span>Download Format XLSX</span>
                    </a>
                    <a
                        href="{{ route('admin.pertanyaan-survey.import-template', ['format' => 'csv']) }}"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12" /><path d="m7 10 5 5 5-5" /><path d="M5 21h14" /></svg>
                        <span>Download Format CSV</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Upload Form Card -->
        <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
            <h2 class="mb-4 text-sm font-semibold text-slate-900">2. Unggah File Import</h2>

            <form method="POST" action="{{ route('admin.pertanyaan-survey.import.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div>
                    <label for="import-default-kategori" class="mb-1.5 block text-sm font-medium text-slate-800">
                        Kategori Survey Default <span class="font-normal text-slate-500">(opsional)</span>
                    </label>
                    <select
                        id="import-default-kategori"
                        name="kategori_survey_id"
                        class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">-- Gunakan kolom Kategori dari file --</option>
                        @foreach ($kategoris as $kategoriOption)
                            <option value="{{ $kategoriOption->id }}" @selected((string) old('kategori_survey_id') === (string) $kategoriOption->id)>
                                {{ $kategoriOption->nama_kategori }}{{ $kategoriOption->survey ? ' — '.$kategoriOption->survey->judul : '' }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Dipakai bila kolom Kategori pada baris file dikosongkan.</p>
                    @error('kategori_survey_id')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="import-file" class="mb-1.5 block text-sm font-medium text-slate-800">File Excel / CSV</label>
                    <input
                        id="import-file"
                        name="file"
                        type="file"
                        accept=".xlsx,.csv"
                        required
                        class="block w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-900 file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-blue-800 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-white hover:file:bg-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-800"
                    />
                    <p class="mt-1 text-xs text-slate-500">Format yang didukung: <code>.xlsx</code> atau <code>.csv</code> (maksimal 5MB).</p>
                    @error('file')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                    <a
                        href="{{ route('admin.pertanyaan-survey.index') }}"
                        class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="17 8 12 3 7 8" /><line x1="12" x2="12" y1="3" y2="15" /></svg>
                        <span>Import Pertanyaan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
