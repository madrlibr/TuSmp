<x-app-layout>
    <x-slot name="breadcrumb">Tambah Siswa</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Tambah Data Siswa</h1>
                <p class="mt-1 text-sm text-slate-600">Langkah awal: isi identitas pribadi, tempat tinggal, dan kesehatan siswa. Setelah disimpan, Anda dapat melengkapi data orang tua, pendidikan, kegemaran, dan berkas.</p>
            </div>
            <a
                href="{{ route('admin.students.index') }}"
                class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                <span>Kembali</span>
            </a>
        </div>
    </x-slot>

    <form method="POST" action="{{ route('admin.students.store') }}" enctype="multipart/form-data">
        @csrf
        @include('students.partials._form_data', [
            'showAdminLinks' => true,
            'backUrl' => route('admin.students.index'),
        ])
    </form>
</x-app-layout>
