<x-app-layout>
    <x-slot name="breadcrumb">Kegemaran &amp; Prestasi</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Kegemaran &amp; Prestasi</h1>
            <p class="mt-1 text-sm text-slate-600">Isi kegemaran kesenian, olah raga, serta prestasi/kejuaraan yang pernah diraih.</p>
        </div>
    </x-slot>

    @include('students.partials._tabs', ['portalMode' => 'siswa'])

    <form method="POST" action="{{ route('siswa.data.hobbies.update') }}">
        @csrf
        @method('PUT')
        @include('students.partials._form_hobbies')
    </form>
</x-app-layout>
