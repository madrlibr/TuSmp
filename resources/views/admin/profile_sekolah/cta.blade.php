<x-app-layout>
    <x-slot name="breadcrumb">Manajemen Profil</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">CTA &amp; Media Sosial</h1>
                <p class="mt-1 text-sm text-slate-600">Tombol PPDB / e-learning dan ikon media sosial di halaman utama &amp; footer.</p>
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

<form id="modul-cta" method="POST" action="{{ route('admin.profile_sekolah.cta.update') }}" class="scroll-mt-24 overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                @csrf
                @method('PUT')
                <div class="flex w-full items-center justify-between gap-3 border-b border-slate-200 p-5 text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <span class="min-w-0"><span class="block text-base font-semibold text-slate-900">CTA &amp; Media Sosial</span><span class="mt-0.5 block text-sm text-slate-600">Tombol PPDB / e-learning dan ikon media sosial di halaman utama &amp; footer.</span></span>
                    
                </div>
                <div id="panel-cta" class="space-y-4 p-5">
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ([
                            ['ppdb_url', 'Tautan PPDB', 'https://ppdb... (kosongkan = tombol ke kontak)', $profile->ppdb_url],
                            ['elearning_url', 'Tautan E-Learning / Portal Siswa', 'https://elearning... (kosongkan = halaman masuk)', $profile->elearning_url],
                            ['instagram_url', 'Instagram', 'https://instagram.com/namasekolah', $profile->instagram_url],
                            ['facebook_url', 'Facebook', 'https://facebook.com/namasekolah', $profile->facebook_url],
                            ['youtube_url', 'YouTube', 'https://youtube.com/@namasekolah', $profile->youtube_url],
                        ] as [$name, $label, $placeholder, $value])
                            <div>
                                <label for="cta-{{ $name }}" class="mb-1.5 block text-sm font-medium text-slate-800">{{ $label }} <span class="font-normal text-slate-500">(opsional)</span></label>
                                <input id="cta-{{ $name }}" name="{{ $name }}" type="url" value="{{ old($name, $value) }}" placeholder="{{ $placeholder }}" class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                                @error($name)<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                        <button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Simpan CTA &amp; Media Sosial</button>
                    </div>
                </div>
            </form>
    </div>

</x-app-layout>
