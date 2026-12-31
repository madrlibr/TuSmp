<x-app-layout>
    <x-slot name="breadcrumb">
        <a href="{{ route('admin.guru-pengajar.index', $filters ?? []) }}" class="hover:text-blue-800">Guru Pengajar</a>
        <span class="mx-1.5 text-slate-400">/</span>
        <span class="text-slate-900">Edit</span>
    </x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Edit Guru Pengajar</h1>
            <p class="mt-1 text-sm text-slate-600">Perbarui kode guru, nama guru, atau mata pelajaran yang diampu.</p>
        </div>
    </x-slot>

    <div class="max-w-2xl overflow-hidden rounded-xl bg-white p-6 shadow-xs ring-1 ring-slate-200/80">
        <form method="POST" action="{{ route('admin.guru-pengajar.update', $guruPengajar) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="filter_search" value="{{ $filters['search'] ?? '' }}">
            <input type="hidden" name="filter_guru_id" value="{{ $filters['guru_id'] ?? '' }}">
            <input type="hidden" name="filter_mata_pelajaran_id" value="{{ $filters['mata_pelajaran_id'] ?? '' }}">
            <input type="hidden" name="filter_page" value="{{ $filters['page'] ?? '' }}">
            @include('admin.guru-pengajar._form')
        </form>
    </div>
</x-app-layout>
