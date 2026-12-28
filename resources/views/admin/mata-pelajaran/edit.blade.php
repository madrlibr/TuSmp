<x-app-layout>
    <x-slot name="breadcrumb">Edit Mata Pelajaran</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Edit Mata Pelajaran</h1>
                <p class="mt-1 text-sm text-slate-600">Perbarui data mata pelajaran <span class="font-medium text-slate-800">{{ $mataPelajaran->nama_mata_pelajaran }}</span>.</p>
            </div>
            <a
                href="{{ route('admin.mata-pelajaran.index', $filters ?? []) }}"
                class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                <span>Kembali</span>
            </a>
        </div>
    </x-slot>

    <div class="w-full rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
        <form method="POST" action="{{ route('admin.mata-pelajaran.update', $mataPelajaran) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="filter_search" value="{{ $filters['search'] ?? '' }}">
            <input type="hidden" name="filter_status" value="{{ $filters['status'] ?? '' }}">
            <input type="hidden" name="filter_guru_id" value="{{ $filters['guru_id'] ?? '' }}">
            <input type="hidden" name="filter_sort" value="{{ $filters['sort'] ?? '' }}">
            <input type="hidden" name="filter_direction" value="{{ $filters['direction'] ?? '' }}">
            <input type="hidden" name="filter_page" value="{{ $filters['page'] ?? '' }}">

            @include('admin.mata-pelajaran._form')
        </form>
    </div>
</x-app-layout>
