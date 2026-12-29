<x-app-layout>
    <x-slot name="breadcrumb">Data Siswa</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $student->nama }}</h1>
                <p class="mt-1 text-sm text-slate-600">Halaman 1 · Data Pribadi, Keterangan Tempat Tinggal, dan Kesehatan Siswa.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('admin.students.buku-induk', $student) }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3.5 text-sm font-medium text-blue-800 shadow-xs transition-colors duration-150 hover:bg-blue-100"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H19a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H6.5a1 1 0 0 1 0-5H20" /><path d="M8 7h6" /><path d="M8 11h8" /></svg>
                    <span>Buku Induk (PDF)</span>
                </a>
                <a
                    href="{{ route('admin.students.index', $filters ?? []) }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                    <span>Daftar Siswa</span>
                </a>
            </div>
        </div>
    </x-slot>

    @include('students.partials._tabs', ['portalMode' => 'admin'])

    @if (blank($student->nipd))
        <form id="generate-nipd-form" method="POST" action="{{ route('admin.students.generate-nipd', $student) }}" class="hidden">
            @csrf
            <input type="hidden" name="filter_search" value="{{ $filters['search'] ?? '' }}">
            <input type="hidden" name="filter_tingkat_id" value="{{ $filters['tingkat_id'] ?? '' }}">
            <input type="hidden" name="filter_kelas_id" value="{{ $filters['kelas_id'] ?? '' }}">
            <input type="hidden" name="filter_jenis_kelamin" value="{{ $filters['jenis_kelamin'] ?? '' }}">
            <input type="hidden" name="filter_page" value="{{ $filters['page'] ?? '' }}">
        </form>
    @endif

    <form method="POST" action="{{ route('admin.students.update', $student) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <input type="hidden" name="filter_search" value="{{ $filters['search'] ?? '' }}">
        <input type="hidden" name="filter_tingkat_id" value="{{ $filters['tingkat_id'] ?? '' }}">
        <input type="hidden" name="filter_kelas_id" value="{{ $filters['kelas_id'] ?? '' }}">
        <input type="hidden" name="filter_jenis_kelamin" value="{{ $filters['jenis_kelamin'] ?? '' }}">
        <input type="hidden" name="filter_page" value="{{ $filters['page'] ?? '' }}">

        @include('students.partials._form_data', [
            'showAdminLinks' => true,
            'canGenerateNipd' => true,
            'backUrl' => route('admin.students.index', $filters ?? []),
        ])
    </form>
</x-app-layout>
