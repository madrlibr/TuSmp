<x-app-layout>
    <x-slot name="breadcrumb">Manajemen Profil</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Profil &amp; Sambutan</h1>
                <p class="mt-1 text-sm text-slate-600">Foto kepala sekolah, jabatan, dan sambutan yang tampil di halaman utama.</p>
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

<div id="modul-sambutan" class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
<div class="flex w-full items-center justify-between gap-3 border-b border-slate-200 p-5 text-left"><span class="min-w-0"><span class="block text-base font-semibold text-slate-900">Profil, Sambutan &amp; Kepala Sekolah</span><span class="mt-0.5 block text-sm text-slate-600">Foto kepala sekolah dan sambutan yang tampil di halaman utama.</span></span></div>
<div id="panel-sambutan" class="space-y-5 p-5">
<form
                        method="POST"
                        action="{{ route('admin.profile_sekolah.update') }}"
                        enctype="multipart/form-data"
                        class="space-y-5"
                    >
                        @csrf
                        @method('PUT')

                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                        <div class="shrink-0">
                            @if ($profile->principalPhotoUrl())
                                <img
                                    src="{{ $profile->principalPhotoUrl() }}"
                                    alt="Foto {{ $profile->principal_name ?: 'kepala sekolah' }}"
                                    width="112"
                                    height="140"
                                    class="h-28 w-24 rounded-xl object-cover ring-1 ring-slate-200"
                                >
                            @else
                                <div class="flex h-28 w-24 items-center justify-center rounded-xl bg-blue-50 text-lg font-semibold text-blue-800 ring-1 ring-blue-100">
                                    KS
                                </div>
                            @endif
                        </div>

                        <div class="min-w-0 flex-1">
                            <label for="principal-photo" class="mb-1.5 block text-sm font-medium text-slate-800">
                                Foto Kepala Sekolah <span class="font-normal text-slate-500">(opsional, maks. 5 MB)</span>
                            </label>
                            <input
                                id="principal-photo"
                                name="principal_photo"
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                class="block w-full cursor-pointer rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-600 file:mr-3 file:cursor-pointer file:border-0 file:bg-blue-800 file:px-3.5 file:py-2 file:text-xs file:font-medium file:text-white hover:file:bg-blue-900"
                            />
                            <p class="mt-1.5 text-xs text-slate-500">Gunakan foto portrait dengan rasio 4:5 agar hasilnya rapi.</p>

                            @if ($profile->principalPhotoUrl())
                                <label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-xs text-slate-600">
                                    <input type="checkbox" name="remove_principal_photo" value="1" class="rounded border-slate-300 text-blue-800 focus:ring-blue-800" />
                                    <span>Hapus foto saat ini</span>
                                </label>
                            @endif

                            @error('principal_photo')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="principal-name" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Kepala Sekolah</label>
                            <input
                                id="principal-name"
                                name="principal_name"
                                type="text"
                                value="{{ old('principal_name', $profile->principal_name) }}"
                                placeholder="Contoh: Nama Kepala Sekolah, S.Pd."
                                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                            />
                            @error('principal_name')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="principal-title" class="mb-1.5 block text-sm font-medium text-slate-800">Jabatan</label>
                            <input
                                id="principal-title"
                                name="principal_title"
                                type="text"
                                value="{{ old('principal_title', $profile->principal_title ?: 'Kepala Sekolah') }}"
                                placeholder="Kepala Sekolah"
                                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                            />
                            @error('principal_title')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="welcome-message" class="mb-1.5 block text-sm font-medium text-slate-800">Sambutan Kepala Sekolah</label>
                        <textarea
                            id="welcome-message"
                            name="welcome_message"
                            rows="9"
                            placeholder="Tulis sambutan hangat untuk siswa, orang tua, dan warga sekolah..."
                            class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2.5 text-sm leading-relaxed text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        >{{ old('welcome_message', $profile->welcome_message) }}</textarea>
                        <p class="mt-1.5 text-xs text-slate-500">Teks ini tampil di halaman utama. Gunakan paragraf baru untuk memisahkan bagian sambutan.</p>
                        @error('welcome_message')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                        <button
                            type="submit"
                            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                        >
                            Simpan Profil
                        </button>
                    </div>
                    </form>
</div>
</div>
    </div>

</x-app-layout>
