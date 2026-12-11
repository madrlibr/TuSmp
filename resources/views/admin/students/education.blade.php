<x-app-layout>
    <x-slot name="breadcrumb">Riwayat Pendidikan</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $student->nama }}</h1>
                <p class="mt-1 text-sm text-slate-600">Halaman 3 · Keterangan Pendidikan Sebelumnya, Pindahan, dan Penerimaan di Sekolah Ini.</p>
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

    <form method="POST" action="{{ route('admin.students.education.update', $student) }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="filter_search" value="{{ $filters['search'] ?? '' }}">
        <input type="hidden" name="filter_tingkat_id" value="{{ $filters['tingkat_id'] ?? '' }}">
        <input type="hidden" name="filter_kelas_id" value="{{ $filters['kelas_id'] ?? '' }}">
        <input type="hidden" name="filter_jenis_kelamin" value="{{ $filters['jenis_kelamin'] ?? '' }}">
        <input type="hidden" name="filter_page" value="{{ $filters['page'] ?? '' }}">

        @include('students.partials._form_education')
    </form>
</x-app-layout>
