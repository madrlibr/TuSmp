<x-app-layout>
    <x-slot name="breadcrumb">Ruangan / Edit {{ $ruangan->nama_ruangan }}</x-slot>

    <x-slot name="header">
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Edit Ruangan</h1>
        <p class="mt-1 text-sm text-slate-600">{{ $ruangan->kode_ruangan }} · {{ $ruangan->nama_ruangan }}</p>
    </x-slot>

    <form method="POST" action="{{ route('admin.ruangan.update', $ruangan) }}" class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80">
        @csrf
        @method('PUT')
        <input type="hidden" name="filter_search" value="{{ $filters['search'] ?? '' }}">
        <input type="hidden" name="filter_status" value="{{ $filters['status'] ?? '' }}">
        <input type="hidden" name="filter_page" value="{{ $filters['page'] ?? '' }}">
        @include('admin.ruangan._form')
    </form>
</x-app-layout>
