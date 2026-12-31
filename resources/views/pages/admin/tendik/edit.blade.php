@extends('layouts.admin')

@section('content')
<div class="mx-auto max-w-5xl space-y-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <nav class="mb-1 flex items-center gap-2 text-xs text-slate-500">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-blue-800">Dashboard</a>
                <span>/</span>
                <a href="{{ route('admin.tendik.index') }}" class="hover:text-blue-800">Data Tendik</a>
                <span>/</span>
                <span class="font-semibold text-slate-800">Edit Tendik</span>
            </nav>
            <h1 class="text-lg font-bold tracking-tight text-slate-900 md:text-xl">Edit Data Tendik</h1>
        </div>
        <a href="{{ route('admin.tendik.index') }}" class="inline-flex h-9 items-center rounded-md border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            Kembali ke Daftar
        </a>
    </div>

    <form method="POST" action="{{ route('admin.tendik.update', $tendik) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('pages.admin.tendik._form', ['submitLabel' => 'Perbarui Tendik'])
    </form>
</div>
@endsection
