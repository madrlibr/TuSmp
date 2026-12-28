<x-app-layout>
    <x-slot name="breadcrumb">Manajemen Profil</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Hero &amp; Tagline</h1>
                <p class="mt-1 text-sm text-slate-600">Tagline yang tampil di bawah nama sekolah pada banner halaman utama.</p>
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

<form id="modul-hero" method="POST" action="{{ route('admin.profile_sekolah.hero.update') }}" class="scroll-mt-24 overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                @csrf
                @method('PUT')
                <div class="flex w-full items-center justify-between gap-3 border-b border-slate-200 p-5 text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <span class="min-w-0"><span class="block text-base font-semibold text-slate-900">Hero &amp; Tagline</span><span class="mt-0.5 block text-sm text-slate-600">Tagline yang tampil di bawah nama sekolah pada banner halaman utama.</span></span>
                    
                </div>
                <div id="panel-hero" class="space-y-4 p-5">
                    <div>
                        <label for="school-tagline" class="mb-1.5 block text-sm font-medium text-slate-800">Tagline Hero <span class="font-normal text-slate-500">(opsional)</span></label>
                        <input id="school-tagline" name="tagline" type="text" value="{{ old('tagline', $profile->tagline) }}" placeholder="Contoh: Belajar, Berkarakter, Berprestasi" class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                        <p class="mt-1.5 text-xs text-slate-500">Kosongkan untuk memakai tagline bawaan: “Sekolah menengah pertama di Kecamatan Cipatat, Kabupaten Bandung Barat.”</p>
                        @error('tagline')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                        <button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Simpan Tagline</button>
                    </div>
                </div>
            </form>
    </div>

</x-app-layout>
