<x-app-layout>
    <x-slot name="breadcrumb">Manajemen Profil</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Manajemen Profil</h1>
                <p class="mt-1 text-sm text-slate-600">Kelola foto banner, foto kepala sekolah, sambutan, kontak, dan peta yang tampil di halaman utama. Pilih bagian yang ingin diubah.</p>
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

    @php
        $profileMenus = [
            ['Profil & Sambutan', 'Foto kepala sekolah, jabatan, dan sambutan yang tampil di halaman utama.', route('admin.profile_sekolah.sambutan'), null, 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2'],
            ['Logo Sekolah', 'Logo resmi sekolah yang tampil pada kartu siswa dan dokumen sekolah.', route('admin.profile_sekolah.logo'), ($logoSet ?? false) ? 'Sudah diatur' : 'Belum diatur', 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z'],
            ['Banner', 'Foto yang tampil bergantian di bagian atas halaman utama.', route('admin.profile_sekolah.banners.index'), ($bannersCount ?? 0).' banner', 'M21 15l-5-5L5 21'],
            ['Hero & Tagline', 'Tagline yang tampil di bawah nama sekolah pada banner halaman utama.', route('admin.profile_sekolah.hero'), null, 'M12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z'],
            ['Statistik / Data Sekolah', 'Angka yang tampil pada strip statistik halaman utama.', route('admin.profile_sekolah.statistik'), null, 'M3 3v16a2 2 0 0 0 2 2h16M7 15v-3M12 15V7M17 15v-6'],
            ['Kontak & Peta', 'Alamat, telepon, email, WhatsApp, jam layanan, dan peta Google Maps.', route('admin.profile_sekolah.kontak'), null, 'M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z'],
            ['Berita & Pengumuman', 'Artikel terbaru yang tampil di halaman utama (maks. 4 item terakhir).', route('admin.profile_sekolah.berita'), ($beritasCount ?? 0).' berita', 'M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-4 0V9'],
            ['Agenda / Kalender Akademik', 'Agenda mendatang untuk seluruh sekolah yang tampil di halaman utama.', route('admin.profile_sekolah.agenda'), null, 'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z'],
            ['Galeri Foto & Video', 'Foto kegiatan (unggah) atau video YouTube yang tampil di halaman utama.', route('admin.profile_sekolah.galeri'), ($galerisCount ?? 0).' item', 'M21 15l-5-5L5 21M14 10a2 2 0 1 1 4 0 2 2 0 0 1-4 0z'],
            ['CTA & Media Sosial', 'Tombol PPDB / e-learning dan ikon media sosial di halaman utama & footer.', route('admin.profile_sekolah.cta'), null, 'M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71'],
        ];
    @endphp

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($profileMenus as [$label, $desc, $url, $badge, $path])
            <a href="{{ $url }}" class="group flex flex-col gap-3 rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 transition-colors duration-150 hover:bg-blue-50/40 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                <span class="flex items-start justify-between gap-3">
                    <span class="flex size-10 items-center justify-center rounded-lg bg-blue-50 text-blue-800 ring-1 ring-inset ring-blue-800/20">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}" /></svg>
                    </span>
                    @if ($badge)
                        <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20 tabular-nums">{{ $badge }}</span>
                    @endif
                </span>
                <span class="text-base font-semibold text-slate-900 group-hover:text-blue-800">{{ $label }}</span>
                <span class="text-sm text-slate-600">{{ $desc }}</span>
            </a>
        @endforeach
    </div>
</x-app-layout>
