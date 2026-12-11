<x-app-layout>
    <x-slot name="breadcrumb">Berkas Siswa</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Berkas Siswa</h1>
            <p class="mt-1 text-sm text-slate-600">Pilih jenis berkas (KK, KTP Ayah, Pas Foto, dll), lihat preview file, lalu unggah sesuai batas ukuran.</p>
        </div>
    </x-slot>

    @include('students.partials._tabs', ['portalMode' => 'siswa'])

    @include('students.partials._documents', [
        'uploadAction' => route('siswa.berkas.store'),
        'fileRouteName' => 'siswa.berkas.file',
        'deleteRouteName' => 'siswa.berkas.destroy',
        'fileRouteParams' => [],
        'hiddenFilterInputs' => [],
    ])
</x-app-layout>
