@php
    $schoolLogo = $profile?->logo_url ?? null;
@endphp

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} — SMPN 3 Cipatat</title>
        @if ($schoolLogo)
            <link rel="icon" href="{{ $schoolLogo }}">
        @endif
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-sea-50/60 font-sans text-sea-950 antialiased">
        <header class="border-b border-sea-100 bg-white/90 backdrop-blur">
            <div class="mx-auto flex h-16 max-w-[90rem] items-center justify-between px-4 sm:px-6 lg:px-8">
                <a href="{{ url('/') }}" class="flex items-center gap-2 rounded-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400" aria-label="SMPN 3 Cipatat, beranda">
                    @if ($schoolLogo)
                        <img src="{{ $schoolLogo }}" alt="Logo SMPN 3 Cipatat" class="size-9 rounded-lg object-contain">
                    @else
                        <span class="flex size-9 items-center justify-center rounded-lg bg-sea-950 text-xs font-semibold text-white">3</span>
                    @endif
                    <span class="text-[15px] font-semibold tracking-tight">SMPN 3 Cipatat</span>
                </a>
                <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 rounded-md px-3 py-2 text-sm font-medium text-sea-700 transition-colors duration-150 hover:bg-sea-50 hover:text-sea-950 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sun-400">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                    {{ $backLabel }}
                </a>
            </div>
        </header>

        <main class="mx-auto max-w-4xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <article class="overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-sea-100">
                @if ($videoEmbedUrl)
                    <iframe src="{{ $videoEmbedUrl }}" title="{{ $title }}" class="aspect-video w-full bg-sea-950" frameborder="0" allow="accelerometer; autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>
                @elseif ($imageUrl)
                    <img src="{{ $imageUrl }}" alt="{{ $imageAlt }}" class="aspect-[16/9] w-full object-cover">
                @endif

                <div class="px-5 py-6 sm:px-8 sm:py-8">
                    <p class="text-xs font-semibold uppercase tracking-[0.22em] text-sea-600">{{ $kicker }}</p>
                    <h1 class="mt-2 text-balance text-2xl font-semibold tracking-tight sm:text-3xl">{{ $title }}</h1>
                    @if ($meta)
                        <p class="mt-2 text-sm text-sea-600">{{ $meta }}</p>
                    @endif
                    @if ($body)
                        <div class="mt-5 whitespace-pre-line text-base leading-relaxed text-sea-800">
                            {!! nl2br(e($body)) !!}
                        </div>
                    @endif
                </div>
            </article>
        </main>
    </body>
</html>
