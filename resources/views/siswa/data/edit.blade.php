<x-app-layout>
    <x-slot name="breadcrumb">Data Siswa</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Data Siswa</h1>
            <p class="mt-1 text-sm text-slate-600">Lengkapi data pribadi, keterangan tempat tinggal, dan kesehatan Anda.</p>
        </div>
    </x-slot>

    @include('students.partials._tabs', ['portalMode' => 'siswa'])

    <form method="POST" action="{{ route('siswa.data.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('students.partials._form_data', ['showAdminLinks' => false])
    </form>
</x-app-layout>
