<x-app-layout>
    <x-slot name="breadcrumb">Riwayat Pendidikan</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Riwayat Pendidikan</h1>
            <p class="mt-1 text-sm text-slate-600">Lengkapi riwayat pendidikan SD/MI asal, keterangan pindahan (jika ada), dan kelas diterima.</p>
        </div>
    </x-slot>

    @include('students.partials._tabs', ['portalMode' => 'siswa'])

    <form method="POST" action="{{ route('siswa.data.education.update') }}">
        @csrf
        @method('PUT')
        @include('students.partials._form_education')
    </form>
</x-app-layout>
