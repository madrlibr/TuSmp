@php
    $sekolah = 'SMPN 3 Cipatat';
    $dashboardUrl = null;

    try {
        if (auth()->check()) {
            $dashboardUrl = route(auth()->user()->dashboardRouteName());
        }
    } catch (\Throwable) {
        $dashboardUrl = null;
    }
@endphp

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">

        <title>Halaman Tidak Ditemukan (404) — {{ $sekolah }}</title>
        <meta name="description" content="Halaman yang Anda cari tidak tersedia di situs {{ $sekolah }}.">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-white font-sans text-sea-950 antialiased">
        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-sea-950 focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-white focus:outline focus:outline-2 focus:outline-offset-2 focus:outline-sun-400">Langsung ke konten</a>

        <header class="sticky top-0 z-40 border-b border-sea-100 bg-white/90 backdrop-blur supports-[backdrop-filter]:bg-white/80">
            <nav class="mx-auto flex h-16 max-w-[90rem] items-center justify-between gap-6 px-4 sm:px-6 lg:px-8" aria-label="Navigasi halaman">
                <a href="{{ url('/') }}" class="flex shrink-0 items-center gap-2 rounded-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400" aria-label="{{ $sekolah }}, beranda">
                    <span class="relative flex size-8 items-center justify-center rounded-lg bg-sea-950 text-white">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z" />
                            <path d="M2 12a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 12" />
                            <path d="M2 17a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 17" />
                        </svg>
                        <span class="absolute -right-0.5 -top-0.5 size-1.5 rounded-full bg-sun-400 ring-2 ring-white"></span>
                    </span>
                    <span class="text-[15px] font-semibold tracking-tight text-sea-950">{{ $sekolah }}</span>
                </a>

                <div class="flex items-center gap-2">
                    <a href="{{ url('/') }}" class="rounded-md px-3 py-2 text-sm font-medium text-sea-700 transition-colors duration-150 hover:bg-sea-50 hover:text-sea-950 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">
                        Beranda
                    </a>

                    @if ($dashboardUrl)
                        <a href="{{ $dashboardUrl }}" class="inline-flex h-9 items-center justify-center rounded-lg bg-sea-950 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-sea-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex h-9 items-center justify-center rounded-lg bg-sea-950 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-sea-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">
                            Masuk Portal
                        </a>
                    @endif
                </div>
            </nav>
        </header>

        <main id="main" class="relative isolate flex flex-1 items-center overflow-hidden bg-gradient-to-b from-white to-sea-50/70">
            <div class="pointer-events-none absolute inset-0 flex items-center justify-center overflow-hidden" aria-hidden="true">
                <span class="select-none text-[14rem] font-bold leading-none tracking-tighter text-sea-950/5 sm:text-[22rem] lg:text-[30rem]">404</span>
            </div>

            <div class="relative mx-auto w-full max-w-2xl px-4 py-20 text-center sm:px-6 lg:py-28">
                <p class="inline-flex items-center gap-2 rounded-full bg-white px-3.5 py-1.5 text-xs font-semibold uppercase tracking-[0.18em] text-sea-800 ring-1 ring-inset ring-sea-200">
                    <span class="size-1.5 rounded-full bg-sun-400"></span>
                    Kesalahan 404
                </p>

                <h1 class="mt-6 text-balance text-4xl font-semibold leading-[1.08] tracking-tight text-sea-950 sm:text-5xl lg:text-6xl">
                    Halaman Tidak Ditemukan
                </h1>

                <p class="mx-auto mt-5 max-w-xl text-base leading-relaxed text-sea-600 sm:text-lg">
                    Maaf, halaman yang Anda cari tidak tersedia, sudah dipindahkan, atau alamatnya salah ketik. Silakan kembali ke beranda untuk melanjutkan.
                </p>

                <div class="mt-9 flex flex-col items-center justify-center gap-3 sm:flex-row">
                    <a href="{{ url('/') }}" class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-sea-950 px-6 text-sm font-semibold text-white transition-colors duration-150 hover:bg-sea-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400 sm:w-auto">
                        Kembali ke Beranda
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14" /><path d="m12 5 7 7-7 7" /></svg>
                    </a>

                    @if ($dashboardUrl)
                        <a href="{{ $dashboardUrl }}" class="inline-flex h-11 w-full items-center justify-center rounded-lg border border-sea-200 bg-white px-6 text-sm font-semibold text-sea-800 transition-colors duration-150 hover:bg-sea-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400 sm:w-auto">
                            Buka Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex h-11 w-full items-center justify-center rounded-lg border border-sea-200 bg-white px-6 text-sm font-semibold text-sea-800 transition-colors duration-150 hover:bg-sea-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400 sm:w-auto">
                            Masuk Portal
                        </a>
                    @endif
                </div>

                <p class="mt-7 text-sm text-sea-600">
                    Butuh bantuan?
                    <a href="{{ url('/') }}#kontak" class="font-medium text-sea-900 underline decoration-sea-300 underline-offset-4 transition-colors duration-150 hover:decoration-sea-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">
                        Hubungi Tata Usaha
                    </a>
                </p>
            </div>
        </main>

        <footer class="border-t border-sea-100 bg-white">
            <div class="mx-auto flex max-w-[90rem] flex-col items-center justify-between gap-2 px-4 py-5 text-center text-xs text-sea-500 sm:flex-row sm:px-6 sm:text-left lg:px-8">
                <p>&copy; {{ date('Y') }} {{ $sekolah }}. Hak cipta dilindungi.</p>
                <div class="flex items-center gap-4">
                    <a href="{{ url('/') }}#berita" class="transition-colors duration-150 hover:text-sea-900">Berita</a>
                    <a href="{{ url('/') }}#agenda" class="transition-colors duration-150 hover:text-sea-900">Agenda</a>
                    <a href="{{ url('/') }}#galeri" class="transition-colors duration-150 hover:text-sea-900">Galeri</a>
                    <a href="{{ url('/') }}#kontak" class="transition-colors duration-150 hover:text-sea-900">Kontak</a>
                </div>
            </div>
        </footer>
    </body>
</html>
