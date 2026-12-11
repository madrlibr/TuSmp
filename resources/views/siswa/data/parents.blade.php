<x-app-layout>
    <x-slot name="breadcrumb">Orang Tua &amp; Wali</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Data Orang Tua &amp; Wali</h1>
            <p class="mt-1 text-sm text-slate-600">Lengkapi keterangan tentang ayah kandung, ibu kandung, dan wali (jika ada).</p>
        </div>
    </x-slot>

    @include('students.partials._tabs', ['portalMode' => 'siswa'])

    <form method="POST" action="{{ route('siswa.data.parents.update') }}">
        @csrf
        @method('PUT')
        @include('students.partials._form_parents')
    </form>
</x-app-layout>
