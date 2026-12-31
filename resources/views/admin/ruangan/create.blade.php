<x-app-layout>
    <x-slot name="breadcrumb">Ruangan / Tambah Ruangan</x-slot>

    <x-slot name="header">
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Tambah Ruangan</h1>
        <p class="mt-1 text-sm text-slate-600">Buat ruangan baru beserta kode QR untuk absensi tendik.</p>
    </x-slot>

    <form method="POST" action="{{ route('admin.ruangan.store') }}" class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80">
        @csrf
        @include('admin.ruangan._form')
    </form>
</x-app-layout>
