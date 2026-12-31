<x-app-layout>
    <x-slot name="breadcrumb">
        <a href="{{ route('admin.guru-pengajar.index') }}" class="hover:text-blue-800">Guru Pengajar</a>
        <span class="mx-1.5 text-slate-400">/</span>
        <span class="text-slate-900">Tambah</span>
    </x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Tambah Guru Pengajar</h1>
            <p class="mt-1 text-sm text-slate-600">Masukkan kode guru, pilih nama guru, dan tentukan mata pelajaran yang diampu.</p>
        </div>
    </x-slot>

    <div class="max-w-2xl overflow-hidden rounded-xl bg-white p-6 shadow-xs ring-1 ring-slate-200/80">
        <form method="POST" action="{{ route('admin.guru-pengajar.store') }}">
            @csrf
            @include('admin.guru-pengajar._form')
        </form>
    </div>
</x-app-layout>
