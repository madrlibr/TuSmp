<x-app-layout>
    <x-slot name="breadcrumb">Impor Absensi</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Impor Absensi</h1>
            <p class="mt-1 text-sm text-slate-600">Unggah data absensi dari XLSX atau CSV. Setiap impor tercatat di log audit.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-4">
        <form method="POST" action="{{ route('admin.absensi-import.store') }}" enctype="multipart/form-data" class="space-y-4 rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80">
            @csrf

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div>
                <label for="import-tahun" class="mb-1.5 block text-sm font-medium text-slate-800">Tahun Ajaran (opsional)</label>
                <select id="import-tahun" name="tahun_ajaran_id" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Tanpa tahun ajaran</option>
                    @foreach ($tahunAjarans as $tahun)
                        <option value="{{ $tahun->id }}" @selected((string) old('tahun_ajaran_id') === (string) $tahun->id)>{{ $tahun->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="import-jenis" class="mb-1.5 block text-sm font-medium text-slate-800">Jenis Absensi</label>
                <select id="import-jenis" name="jenis" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="siswa" @selected(old('jenis', 'siswa') === 'siswa')>Siswa (kolom nisn)</option>
                    <option value="guru" @selected(old('jenis') === 'guru')>Guru (kolom user_id)</option>
                </select>
            </div>

            <div>
                <label for="import-file" class="mb-1.5 block text-sm font-medium text-slate-800">File Absensi</label>
                <input id="import-file" name="file" type="file" accept=".xlsx,.csv" required class="block w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-900 focus:border-blue-800 focus:ring-blue-800" />
                <p class="mt-1 text-xs text-slate-500">Format: XLSX/CSV, maksimal 5 MB. Kolom: nisn atau user_id, tanggal, mode, waktu, status, keterangan.</p>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                <a href="{{ route('admin.absensi-import.template') }}" class="inline-flex h-11 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Template Siswa</a>
                <a href="{{ route('admin.absensi-import.template', ['jenis' => 'guru']) }}" class="inline-flex h-11 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Template Guru</a>
                <button type="submit" class="inline-flex h-11 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Impor Data</button>
            </div>
        </form>

        <p class="text-xs text-slate-500">Baris dengan NISN tidak ditemukan, format tanggal/waktu salah, atau data sudah ada akan dihitung sebagai gagal.</p>
    </div>
</x-app-layout>
