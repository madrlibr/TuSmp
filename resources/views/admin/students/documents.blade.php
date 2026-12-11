<x-app-layout>
    <x-slot name="breadcrumb">Berkas Siswa</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $student->nama }}</h1>
                <p class="mt-1 text-sm text-slate-600">Halaman 5 · Upload dan Preview Berkas Persyaratan Siswa (KK, KTP, Pas Foto, dll).</p>
            </div>
            <a
                href="{{ route('admin.students.index', $filters ?? []) }}"
                class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                <span>Daftar Siswa</span>
            </a>
        </div>
    </x-slot>

    @include('students.partials._tabs', ['portalMode' => 'admin'])

    @include('students.partials._documents', [
        'uploadAction' => route('admin.students.documents.store', $student),
        'fileRouteName' => 'admin.students.documents.file',
        'deleteRouteName' => 'admin.students.documents.destroy',
        'fileRouteParams' => ['student' => $student],
        'hiddenFilterInputs' => [
            'filter_search' => $filters['search'] ?? '',
            'filter_tingkat_id' => $filters['tingkat_id'] ?? '',
            'filter_kelas_id' => $filters['kelas_id'] ?? '',
            'filter_jenis_kelamin' => $filters['jenis_kelamin'] ?? '',
            'filter_page' => $filters['page'] ?? '',
        ],
    ])
</x-app-layout>
