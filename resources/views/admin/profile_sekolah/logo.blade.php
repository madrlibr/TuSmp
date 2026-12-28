<x-app-layout>
    <x-slot name="breadcrumb">Manajemen Profil</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Logo Sekolah</h1>
                <p class="mt-1 text-sm text-slate-600">Logo resmi sekolah yang tampil pada kartu siswa dan dokumen sekolah.</p>
            </div>
            <a
                href="{{ url('/') }}"
                target="_blank"
                rel="noopener"
                class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
            >
                <span>Lihat halaman</span>
            </a>
        </div>
    </x-slot>

    <div class="space-y-4">

<div id="modul-logo" class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
<div class="flex w-full items-center justify-between gap-3 border-b border-slate-200 p-5 text-left"><span class="min-w-0"><span class="block text-base font-semibold text-slate-900">Logo Sekolah</span><span class="mt-0.5 block text-sm text-slate-600">Logo resmi sekolah yang tampil pada kartu siswa dan dokumen sekolah.</span></span></div>
<div id="panel-logo" class="space-y-5 p-5">
<form
                        method="POST"
                        action="{{ route('admin.profile_sekolah.logo.update') }}"
                        enctype="multipart/form-data"
                        class="space-y-5"
                    >
                        @csrf
                        @method('PUT')

                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                        <div class="shrink-0">
                            @if ($profile->logo_url)
                                <img
                                    src="{{ $profile->logo_url }}"
                                    alt="Logo {{ config('school.name') }}"
                                    width="112"
                                    height="112"
                                    class="h-28 w-28 rounded-xl bg-white object-contain p-2 ring-1 ring-slate-200"
                                >
                            @else
                                <div class="flex h-28 w-28 items-center justify-center rounded-xl bg-blue-50 text-lg font-semibold text-blue-800 ring-1 ring-blue-100">
                                    Logo
                                </div>
                            @endif
                        </div>

                        <div class="min-w-0 flex-1">
                            <label for="school-logo" class="mb-1.5 block text-sm font-medium text-slate-800">
                                Logo Sekolah <span class="font-normal text-slate-500">(opsional, maks. 5 MB)</span>
                            </label>
                            <input
                                id="school-logo"
                                name="logo"
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                class="block w-full cursor-pointer rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-600 file:mr-3 file:cursor-pointer file:border-0 file:bg-blue-800 file:px-3.5 file:py-2 file:text-xs file:font-medium file:text-white hover:file:bg-blue-900"
                            />
                            <p class="mt-1.5 text-xs text-slate-500">Gunakan PNG berlatar transparan (atau JPG/WebP) berbentuk persegi agar logo tampil rapi pada kartu siswa dan dokumen.</p>

                            @if ($profile->logo_url)
                                <label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-xs text-slate-600">
                                    <input type="checkbox" name="remove_logo" value="1" class="rounded border-slate-300 text-blue-800 focus:ring-blue-800" />
                                    <span>Hapus logo saat ini</span>
                                </label>
                            @endif

                            @error('logo')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                        <button
                            type="submit"
                            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                        >
                            Simpan Logo
                        </button>
                    </div>
                    </form>
</div>
</div>
    </div>

</x-app-layout>
