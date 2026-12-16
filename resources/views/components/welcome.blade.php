@props([
    'banners' => collect(),
    'profile' => null,
])

@php
    $bannerCount = $banners->count();
    $principalName = $profile?->principal_name ?: 'Kepala SMPN 3 Cipatat';
    $principalTitle = $profile?->principal_title ?: 'Kepala Sekolah';
    $principalPhoto = $profile?->principalPhotoUrl();
    $welcomeMessage = $profile?->welcome_message ?: "Assalamu'alaikum warahmatullahi wabarakatuh.\n\nSelamat datang di SMPN 3 Cipatat. Kami berkomitmen menyediakan lingkungan belajar yang aman, nyaman, dan menyenangkan bagi seluruh siswa, serta ruang tumbuh yang seimbang untuk akademik, karakter, dan kebersamaan.\n\nSemoga website ini menjadi jembatan informasi yang bermanfaat bagi siswa, orang tua, guru, dan seluruh warga sekolah.";
    $contactAddress = $profile?->displayAddress() ?: (string) config('school.address', 'Kecamatan Cipatat, Kabupaten Bandung Barat');
    $schoolPhone = $profile?->phone;
    $schoolEmail = $profile?->email;
    $schoolWhatsappUrl = $profile?->whatsappUrl();
    $operationalHours = $profile?->operational_hours;
    $mapEmbedUrl = $profile?->mapsEmbedUrl() ?: 'https://www.google.com/maps?q='.urlencode($contactAddress).'&output=embed';
    $mapsUrl = $profile?->mapsUrl() ?: 'https://www.google.com/maps/search/?api=1&query='.urlencode($contactAddress);
@endphp

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>SMPN 3 Cipatat, profil sekolah</title>
        <meta name="description" content="Profil SMPN 3 Cipatat, sekolah menengah pertama di Kecamatan Cipatat, Kabupaten Bandung Barat, dan portal Tata Usaha untuk Admin, Guru, Tendik, dan Siswa.">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-white font-sans text-sea-950 antialiased">
        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-sea-950 focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-white focus:outline focus:outline-2 focus:outline-offset-2 focus:outline-sun-400">Langsung ke konten</a>

        <header
            x-data="{ open: null, mobile: false }"
            @keydown.escape.window="open = null; mobile = false"
            class="sticky top-0 z-40 border-b border-sea-100 bg-white/90 backdrop-blur supports-[backdrop-filter]:bg-white/80"
        >
            <nav class="mx-auto flex h-16 max-w-[90rem] items-center justify-between gap-6 px-4 sm:px-6 lg:px-8" aria-label="Navigasi utama">
                <a href="{{ url('/') }}" class="flex shrink-0 items-center gap-2 rounded-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400" aria-label="SMPN 3 Cipatat, beranda">
                    <span class="relative flex size-8 items-center justify-center rounded-lg bg-sea-950 text-white">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z" />
                            <path d="M2 12a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 12" />
                            <path d="M2 17a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 17" />
                        </svg>
                        <span class="absolute -right-0.5 -top-0.5 size-1.5 rounded-full bg-sun-400 ring-2 ring-white"></span>
                    </span>
                    <span class="text-[15px] font-semibold tracking-tight text-sea-950">SMPN 3 Cipatat</span>
                </a>

                <div class="hidden items-center gap-1 lg:flex">
                    <div class="relative" @mouseenter="open = 'profil'" @mouseleave="open = null" @click.outside="open = null">
                        <button
                            type="button"
                            @click="open = open === 'profil' ? null : 'profil'"
                            :aria-expanded="open === 'profil' ? 'true' : 'false'"
                            aria-controls="menu-profil"
                            aria-haspopup="true"
                            class="inline-flex items-center gap-1.5 rounded-md px-3 py-2 text-sm font-medium text-sea-700 transition-colors duration-150 hover:bg-sea-50 hover:text-sea-950 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400"
                        >
                            Profil
                            <svg class="size-3.5 text-sea-400 transition-transform duration-200" :class="{ 'rotate-180': open === 'profil' }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                        </button>

                        <div
                            id="menu-profil"
                            x-show="open === 'profil'"
                            x-cloak
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 -translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 -translate-y-1"
                            class="absolute left-0 top-full w-[34rem] pt-3"
                        >
                            <div class="rounded-xl border border-sea-100 bg-white p-2 shadow-lg shadow-sea-950/5">
                                <div class="grid grid-cols-2 gap-1">
                                    <a href="#sambutan" @click="open = null" class="group flex gap-3 rounded-lg p-3 transition-colors duration-150 hover:bg-sea-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">
                                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sea-50 text-sea-800">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 22v-4a2 2 0 1 0-4 0v4" /><path d="m18 10 4 2v8a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-8l4-2" /><path d="M18 5v17" /><path d="M6 5v17" /><path d="M2 5h20" /></svg>
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block text-sm font-medium text-sea-950">Sambutan kepala sekolah</span>
                                            <span class="mt-0.5 block text-[13px] leading-snug text-sea-600">Pesan dan arahan untuk warga sekolah.</span>
                                        </span>
                                    </a>

                                    <a href="#nilai" @click="open = null" class="group flex gap-3 rounded-lg p-3 transition-colors duration-150 hover:bg-sea-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">
                                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sea-50 text-sea-800">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76" /></svg>
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block text-sm font-medium text-sea-950">Arah belajar</span>
                                            <span class="mt-0.5 block text-[13px] leading-snug text-sea-600">Akademik, karakter, dan kebersamaan.</span>
                                        </span>
                                    </a>

                                    <a href="#jenjang" @click="open = null" class="group flex gap-3 rounded-lg p-3 transition-colors duration-150 hover:bg-sea-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">
                                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sea-50 text-sea-800">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z" /><path d="m6 10.5 6 2.75 6-2.75" /><path d="M6 15.5l6 2.75 6-2.75" /></svg>
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block text-sm font-medium text-sea-950">Jenjang</span>
                                            <span class="mt-0.5 block text-[13px] leading-snug text-sea-600">Kelas VII sampai kelas IX.</span>
                                        </span>
                                    </a>

                                    <a href="#kontak" @click="open = null" class="group flex gap-3 rounded-lg p-3 transition-colors duration-150 hover:bg-sea-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">
                                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sea-50 text-sea-800">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="14" x="2" y="3" rx="2" /><line x1="8" x2="16" y1="21" y2="21" /><line x1="12" x2="12" y1="17" y2="21" /></svg>
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block text-sm font-medium text-sea-950">Kontak &amp; lokasi</span>
                                            <span class="mt-0.5 block text-[13px] leading-snug text-sea-600">Alamat, kontak, dan peta sekolah.</span>
                                        </span>
                                    </a>
                                </div>

                                <div class="mt-1 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-sea-50 px-4 py-3">
                                    <p class="text-[13px] text-sea-700">Portal TU melayani Admin, Guru, Tendik, dan Siswa.</p>
                                    <a href="{{ route('login') }}" class="text-[13px] font-medium text-sea-900 underline decoration-sea-300 underline-offset-4 transition-colors duration-150 hover:decoration-sea-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">Masuk portal</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <a href="#nilai" class="rounded-md px-3 py-2 text-sm font-medium text-sea-700 transition-colors duration-150 hover:bg-sea-50 hover:text-sea-950 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">Akademik</a>
                    <a href="#jenjang" class="rounded-md px-3 py-2 text-sm font-medium text-sea-700 transition-colors duration-150 hover:bg-sea-50 hover:text-sea-950 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">Kesiswaan</a>
                    <a href="#kontak" class="rounded-md px-3 py-2 text-sm font-medium text-sea-700 transition-colors duration-150 hover:bg-sea-50 hover:text-sea-950 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">Kontak</a>
                </div>

                <div class="hidden items-center gap-2 lg:flex">
                    @auth
                        <a href="{{ route(auth()->user()->dashboardRouteName()) }}" class="inline-flex h-9 items-center justify-center rounded-lg bg-sea-950 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-sea-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-md px-3 py-2 text-sm font-medium text-sea-700 transition-colors duration-150 hover:text-sea-950 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">Masuk</a>
                    @endauth
                </div>

                <button
                    type="button"
                    @click="mobile = ! mobile"
                    :aria-expanded="mobile ? 'true' : 'false'"
                    :aria-label="mobile ? 'Tutup menu' : 'Buka menu'"
                    aria-controls="menu-mobile"
                    class="inline-flex size-10 items-center justify-center rounded-lg text-sea-700 transition-colors duration-150 hover:bg-sea-100 hover:text-sea-950 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400 lg:hidden"
                >
                    <svg x-show="! mobile" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" x2="20" y1="6" y2="6" /><line x1="4" x2="20" y1="12" y2="12" /><line x1="4" x2="20" y1="18" y2="18" /></svg>
                    <svg x-show="mobile" x-cloak class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18" /><path d="m6 6 12 12" /></svg>
                </button>
            </nav>

            <div id="menu-mobile" x-show="mobile" x-cloak class="border-t border-sea-100 bg-white lg:hidden">
                <div class="mx-auto max-w-[90rem] space-y-1 px-4 py-4 sm:px-6">
                    <a href="#profil" @click="mobile = false" class="block rounded-lg px-3 py-2.5 text-sm font-medium text-sea-700 hover:bg-sea-50 hover:text-sea-950 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">Profil</a>
                    <a href="#nilai" @click="mobile = false" class="block rounded-lg px-3 py-2.5 text-sm font-medium text-sea-700 hover:bg-sea-50 hover:text-sea-950 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">Akademik</a>
                    <a href="#jenjang" @click="mobile = false" class="block rounded-lg px-3 py-2.5 text-sm font-medium text-sea-700 hover:bg-sea-50 hover:text-sea-950 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">Kesiswaan</a>
                    <a href="#kontak" @click="mobile = false" class="block rounded-lg px-3 py-2.5 text-sm font-medium text-sea-700 hover:bg-sea-50 hover:text-sea-950 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">Kontak</a>

                    <div class="mt-3 border-t border-sea-100 pt-3">
                        @auth
                            <a href="{{ route(auth()->user()->dashboardRouteName()) }}" class="flex h-11 items-center justify-center rounded-lg bg-sea-950 px-4 text-sm font-medium text-white hover:bg-sea-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">Dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="flex h-11 items-center justify-center rounded-lg bg-sea-950 px-4 text-sm font-medium text-white hover:bg-sea-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">Masuk portal</a>
                        @endauth
                    </div>
                </div>
            </div>
        </header>

        <main id="main">
            <section class="relative" aria-label="Banner sekolah">
                <div
                    x-data="{
                        active: 0,
                        count: {{ $bannerCount }},
                        paused: false,
                        manualPause: false,
                        timer: null,
                        init() {
                            if (this.count > 1 && ! window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                                this.start();
                            }
                        },
                        start() {
                            this.stop();
                            if (this.count < 2) return;
                            this.timer = setInterval(() => {
                                if (! this.paused) this.next();
                            }, 6000);
                        },
                        stop() {
                            if (this.timer) {
                                clearInterval(this.timer);
                                this.timer = null;
                            }
                        },
                        next() {
                            this.active = (this.active + 1) % this.count;
                        },
                        prev() {
                            this.active = (this.active - 1 + this.count) % this.count;
                        },
                        go(index) {
                            this.active = index;
                            this.start();
                        },
                        pause() {
                            this.paused = true;
                        },
                        resume() {
                            this.paused = this.manualPause;
                        },
                        togglePause() {
                            this.manualPause = ! this.manualPause;
                            this.paused = this.manualPause;
                        },
                    }"
                    class="group relative isolate h-[480px] overflow-hidden bg-sea-950 sm:h-[560px] lg:h-[620px]"
                    tabindex="0"
                    @keydown.left.prevent="prev()"
                    @keydown.right.prevent="next()"
                    @mouseenter="pause()"
                    @mouseleave="resume()"
                    @focusin="pause()"
                    @focusout="resume()"
                    aria-roledescription="carousel"
                    aria-label="Foto kegiatan SMPN 3 Cipatat"
                >
                    @forelse ($banners as $banner)
                        <div
                            x-show="active === {{ $loop->index }}"
                            @if (! $loop->first) x-cloak @endif
                            x-transition:enter="transition ease-out duration-700"
                            x-transition:enter-start="opacity-0 scale-[1.02]"
                            x-transition:enter-end="opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-500"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                            class="absolute inset-0"
                            role="group"
                            aria-roledescription="slide"
                            aria-label="{{ $loop->iteration }} dari {{ $bannerCount }}"
                        >
                            <img
                                src="{{ $banner->imageUrl() }}"
                                alt="{{ $banner->alt_text ?: 'Foto kegiatan SMPN 3 Cipatat' }}"
                                class="size-full object-cover"
                                loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                decoding="async"
                                @if ($loop->first) fetchpriority="high" @endif
                            >
                        </div>
                    @empty
                        <div class="absolute inset-0 bg-gradient-to-br from-sea-950 via-sea-900 to-sea-800">
                            <div class="absolute -right-24 top-1/2 size-[30rem] -translate-y-1/2 rounded-full bg-sun-400/10 blur-3xl"></div>
                            <div class="absolute -left-20 top-10 size-64 rounded-full bg-sea-400/20 blur-3xl"></div>
                        </div>
                    @endforelse

                    <div class="absolute inset-0 bg-gradient-to-r from-sea-950/95 via-sea-950/70 to-sea-950/20"></div>
                    <div class="absolute inset-0 bg-gradient-to-t from-sea-950/80 via-transparent to-transparent"></div>

                    <div class="relative mx-auto flex h-full max-w-[90rem] flex-col justify-center px-4 py-16 sm:px-6 lg:px-8">
                        <div class="banner-fade-up max-w-2xl">
                            <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium tracking-wide text-sea-100 ring-1 ring-inset ring-white/20 backdrop-blur-sm">
                                <span class="size-1.5 rounded-full bg-sun-400"></span>
                                Selamat datang
                            </p>
                            <h1 class="mt-5 text-balance text-4xl font-semibold leading-[1.05] tracking-tight text-white sm:text-5xl lg:text-6xl">
                                SMPN 3 Cipatat
                            </h1>
                            <p class="mt-5 max-w-xl text-pretty text-base leading-relaxed text-sea-100 sm:text-lg">
                                Sekolah menengah pertama di Kecamatan Cipatat, Kabupaten Bandung Barat.
                            </p>
                            <div class="mt-8 flex flex-wrap items-center gap-3">
                                <a
                                    href="#sambutan"
                                    class="inline-flex h-12 items-center justify-center rounded-lg bg-sun-400 px-5 text-sm font-semibold text-sea-950 shadow-lg shadow-sea-950/20 transition-colors duration-150 hover:bg-sun-300 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                                >
                                    Kenali sekolah
                                </a>
                            </div>
                        </div>
                    </div>

                    @if ($bannerCount > 1)
                        <div class="absolute inset-x-0 bottom-0 z-10">
                            <div class="mx-auto flex max-w-[90rem] items-center justify-between gap-4 px-4 pb-5 sm:px-6 lg:px-8">
                                <div class="flex items-center gap-2" role="tablist" aria-label="Pilih banner">
                                    @foreach ($banners as $banner)
                                        <button
                                            type="button"
                                            @click="go({{ $loop->index }})"
                                            :aria-selected="active === {{ $loop->index }} ? 'true' : 'false'"
                                            :class="active === {{ $loop->index }} ? 'w-8 bg-sun-400' : 'w-2.5 bg-white/50 hover:bg-white'"
                                            class="h-1.5 rounded-full transition-all duration-300 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-sun-400"
                                            aria-label="Banner {{ $loop->iteration }}"
                                        ></button>
                                    @endforeach
                                </div>

                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click="togglePause()"
                                        :aria-pressed="manualPause ? 'true' : 'false'"
                                        :aria-label="manualPause ? 'Lanjutkan slideshow' : 'Jeda slideshow'"
                                        class="inline-flex size-9 items-center justify-center rounded-full bg-white/10 text-white ring-1 ring-inset ring-white/20 backdrop-blur-sm transition-colors duration-150 hover:bg-white hover:text-sea-950 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400"
                                    >
                                        <svg x-show="! manualPause" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect x="6" y="4" width="4" height="16" rx="1" />
                                            <rect x="14" y="4" width="4" height="16" rx="1" />
                                        </svg>
                                        <svg x-show="manualPause" x-cloak class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <path d="m7 4 13 8-13 8z" />
                                        </svg>
                                    </button>
                                    <span class="text-xs font-medium tabular-nums text-white/80" x-text="String(active + 1).padStart(2, '0') + ' / {{ str_pad((string) $bannerCount, 2, '0', STR_PAD_LEFT) }}'"></span>
                                </div>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="prev()"
                            aria-label="Banner sebelumnya"
                            class="absolute left-4 top-1/2 z-10 hidden size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-white ring-1 ring-inset ring-white/20 backdrop-blur-sm transition-colors duration-150 hover:bg-white hover:text-sea-950 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:inline-flex lg:left-8"
                        >
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                        </button>
                        <button
                            type="button"
                            @click="next()"
                            aria-label="Banner berikutnya"
                            class="absolute right-4 top-1/2 z-10 hidden size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-white ring-1 ring-inset ring-white/20 backdrop-blur-sm transition-colors duration-150 hover:bg-white hover:text-sea-950 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:inline-flex lg:right-8"
                        >
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                        </button>
                    @endif
                </div>
            </section>

            <section id="sambutan" class="scroll-mt-24 border-b border-sea-100 bg-white">
                <div class="mx-auto max-w-[90rem] px-4 py-20 sm:px-6 lg:px-8 lg:py-28">
                    <div class="grid items-start gap-10 lg:grid-cols-12 lg:gap-16">
                        <figure class="mx-auto w-full max-w-sm lg:col-span-4 lg:mx-0">
                            <div class="relative">
                                <div class="absolute -left-3 -top-3 size-16 rounded-tl-2xl border-l-2 border-t-2 border-sun-400" aria-hidden="true"></div>
                                <div class="absolute -bottom-3 -right-3 size-16 rounded-br-2xl border-b-2 border-r-2 border-sun-400" aria-hidden="true"></div>

                                <div class="aspect-[4/5] overflow-hidden rounded-2xl bg-sea-100 ring-1 ring-sea-200">
                                    @if ($principalPhoto)
                                        <img
                                            src="{{ $principalPhoto }}"
                                            alt="Foto {{ $principalName }}"
                                            class="size-full object-cover transition-transform duration-500 hover:scale-[1.03]"
                                            loading="lazy"
                                            decoding="async"
                                        >
                                    @else
                                        <div class="flex size-full flex-col items-center justify-center gap-3 bg-gradient-to-br from-sea-100 to-sea-200 text-sea-700">
                                            <span class="flex size-20 items-center justify-center rounded-full bg-white/70 text-2xl font-semibold text-sea-900 ring-1 ring-sea-200">KS</span>
                                            <span class="text-xs font-medium">Foto kepala sekolah</span>
                                        </div>
                                    @endif
                                </div>

                                <div class="absolute -bottom-5 left-6 inline-flex items-center gap-2 rounded-full bg-sun-400 px-4 py-2 text-xs font-semibold text-sea-950 shadow-lg shadow-sea-950/10">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-1 .008-1 1.031V20c0 1 0 1 1 1z" />
                                        <path d="M15 21c3 0 7-1 7-8V5c0-1.25-.757-2.017-2-2h-4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2h.75c0 2.25.25 4-2.75 4v3c0 1 0 1 1 1z" />
                                    </svg>
                                    Sambutan
                                </div>
                            </div>
                        </figure>

                        <div class="lg:col-span-8">
                            <p class="text-xs font-semibold uppercase tracking-[0.22em] text-sea-600">Sambutan Kepala Sekolah</p>
                            <h2 class="mt-3 text-balance text-3xl font-semibold tracking-tight text-sea-950 sm:text-4xl">
                                {{ $principalName }}
                            </h2>
                            <p class="mt-1 text-sm font-medium text-sea-600">{{ $principalTitle }}</p>

                            <div class="mt-6 max-w-2xl space-y-4 text-base leading-relaxed text-sea-800">
                                {!! nl2br(e($welcomeMessage)) !!}
                            </div>

                            <div class="mt-8 flex flex-wrap items-center gap-2 border-t border-sea-100 pt-6 text-sm">
                                <span class="text-sea-600">Salam hangat,</span>
                                <span class="font-semibold text-sea-950">{{ $principalName }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section id="kontak" class="scroll-mt-24 border-b border-sea-100 bg-sea-50/60" aria-labelledby="kontak-heading">
                <div class="mx-auto max-w-[90rem] px-4 py-20 sm:px-6 lg:px-8 lg:py-28">
                    <div class="max-w-2xl">
                        <p class="text-xs font-semibold uppercase tracking-[0.22em] text-sea-600">Kontak &amp; Lokasi</p>
                        <h2 id="kontak-heading" class="mt-3 text-balance text-3xl font-semibold tracking-tight text-sea-950 sm:text-4xl">
                            Hubungi &amp; kunjungi kami
                        </h2>
                        <p class="mt-4 text-pretty text-base leading-relaxed text-sea-700">
                            Kunjungi sekolah kami atau hubungi melalui kontak berikut untuk mendapatkan informasi lebih lanjut.
                        </p>
                    </div>

                    <div class="mt-10 grid items-start gap-8 lg:grid-cols-12 lg:gap-12">
                        <div class="lg:col-span-5">
                            <ul class="space-y-5">
                                <li class="flex gap-4">
                                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white text-sea-800 ring-1 ring-sea-100" aria-hidden="true">
                                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z" /><circle cx="12" cy="10" r="3" /></svg>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold text-sea-950">Alamat</span>
                                        <span class="mt-1 block whitespace-pre-line text-sm leading-relaxed text-sea-700">{{ $contactAddress }}</span>
                                    </span>
                                </li>

                                @if ($schoolPhone)
                                    <li class="flex gap-4">
                                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white text-sea-800 ring-1 ring-sea-100" aria-hidden="true">
                                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z" /></svg>
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block text-sm font-semibold text-sea-950">Telepon</span>
                                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', (string) $schoolPhone) }}" class="mt-1 block text-sm text-sea-700 transition-colors duration-150 hover:text-sea-950 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">{{ $schoolPhone }}</a>
                                        </span>
                                    </li>
                                @endif

                                @if ($schoolEmail)
                                    <li class="flex gap-4">
                                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white text-sea-800 ring-1 ring-sea-100" aria-hidden="true">
                                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2" /><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" /></svg>
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block text-sm font-semibold text-sea-950">Email</span>
                                            <a href="mailto:{{ $schoolEmail }}" class="mt-1 block break-all text-sm text-sea-700 transition-colors duration-150 hover:text-sea-950 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">{{ $schoolEmail }}</a>
                                        </span>
                                    </li>
                                @endif

                                @if ($operationalHours)
                                    <li class="flex gap-4">
                                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white text-sea-800 ring-1 ring-sea-100" aria-hidden="true">
                                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10" /><polyline points="12 6 12 12 16 14" /></svg>
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block text-sm font-semibold text-sea-950">Jam Layanan</span>
                                            <span class="mt-1 block text-sm leading-relaxed text-sea-700">{{ $operationalHours }}</span>
                                        </span>
                                    </li>
                                @endif
                            </ul>

                            <div class="mt-8 flex flex-wrap gap-3">
                                <a
                                    href="{{ $mapsUrl }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex h-11 items-center justify-center rounded-lg bg-sea-950 px-5 text-sm font-semibold text-white transition-colors duration-150 hover:bg-sea-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400"
                                >
                                    Buka di Google Maps
                                </a>
                                @if ($schoolWhatsappUrl)
                                    <a
                                        href="{{ $schoolWhatsappUrl }}"
                                        target="_blank"
                                        rel="noopener"
                                        class="inline-flex h-11 items-center justify-center rounded-lg bg-white px-5 text-sm font-semibold text-sea-900 ring-1 ring-inset ring-sea-200 transition-colors duration-150 hover:bg-sea-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400"
                                    >
                                        Chat WhatsApp
                                    </a>
                                @endif
                            </div>
                        </div>

                        <div class="lg:col-span-7">
                            <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-sea-200">
                                <iframe
                                    src="{{ $mapEmbedUrl }}"
                                    title="Peta lokasi SMPN 3 Cipatat"
                                    class="h-80 w-full sm:h-[28rem]"
                                    loading="lazy"
                                    referrerpolicy="no-referrer-when-downgrade"
                                    allowfullscreen
                                ></iframe>
                            </div>
                            <p class="mt-3 text-sm text-sea-600">{{ $contactAddress }}</p>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <footer class="border-t border-white/10 bg-sea-950 text-sea-100">
            <div class="mx-auto max-w-[90rem] px-4 py-14 sm:px-6 lg:px-8">
                <div class="grid gap-10 lg:grid-cols-12">
                    <div class="lg:col-span-5">
                        <a href="{{ url('/') }}" class="flex w-fit items-center gap-2 rounded-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400" aria-label="SMPN 3 Cipatat, beranda">
                            <span class="flex size-8 items-center justify-center rounded-lg bg-sun-400 text-sea-950">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z" />
                                    <path d="M2 12a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 12" />
                                    <path d="M2 17a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 17" />
                                </svg>
                            </span>
                            <span class="text-[15px] font-semibold tracking-tight text-white">SMPN 3 Cipatat</span>
                        </a>
                        <p class="mt-4 max-w-sm text-sm leading-relaxed text-sea-200">Sekolah menengah pertama di Kecamatan Cipatat, Kabupaten Bandung Barat.</p>
                    </div>

                    <div class="grid grid-cols-2 gap-8 sm:grid-cols-3 lg:col-span-7">
                        <div>
                            <h2 class="text-sm font-medium text-sun-300">Sekolah</h2>
                            <ul class="mt-3 space-y-2 text-sm text-sea-200">
                                <li><a href="#profil" class="rounded-sm transition-colors duration-150 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">Profil</a></li>
                                <li><a href="#nilai" class="rounded-sm transition-colors duration-150 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">Nilai</a></li>
                                <li><a href="#jenjang" class="rounded-sm transition-colors duration-150 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">Jenjang</a></li>
                                <li><a href="#kontak" class="rounded-sm transition-colors duration-150 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">Kontak &amp; Peta</a></li>
                            </ul>
                        </div>

                        <div>
                            <h2 class="text-sm font-medium text-sun-300">Layanan</h2>
                            <ul class="mt-3 space-y-2 text-sm text-sea-200">
                                <li><a href="#portal" class="rounded-sm transition-colors duration-150 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">Portal TU</a></li>
                                @auth
                                    <li><a href="{{ route(auth()->user()->dashboardRouteName()) }}" class="rounded-sm transition-colors duration-150 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">Dashboard</a></li>
                                @else
                                    <li><a href="{{ route('login') }}" class="rounded-sm transition-colors duration-150 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">Masuk</a></li>
                                @endauth
                            </ul>
                        </div>

                        <div>
                            <h2 class="text-sm font-medium text-sun-300">Lokasi</h2>
                            <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-sea-200">{{ $contactAddress }}</p>
                            <a href="#kontak" class="mt-2 inline-block rounded-sm text-sm transition-colors duration-150 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">Lihat peta</a>
                        </div>
                    </div>
                </div>

                <div class="mt-12 flex flex-col gap-2 border-t border-white/10 pt-6 text-xs text-sea-300 sm:flex-row sm:items-center sm:justify-between">
                    <p>© 2026 SMPN 3 Cipatat.</p>
                    <p>Sistem Informasi Tata Usaha.</p>
                </div>
            </div>
        </footer>
    </body>
</html>
