<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ __('Sign in') }} — {{ config('app.name', 'TU SMPN 3 Cipatat') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-white font-sans text-slate-900 antialiased">
        <section aria-labelledby="login-split-title" class="grid min-h-screen bg-white lg:grid-cols-2">
            <div class="flex flex-col bg-white px-4 py-6 sm:px-8 lg:px-12">
                <a href="{{ url('/') }}" class="flex w-fit items-center gap-2 rounded-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-blue-800 text-white shadow-xs">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z" /><path d="M2 12a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 12" /><path d="M2 17a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 17" /></svg>
                    </span>
                    <span class="text-[15px] font-semibold tracking-tight text-slate-900">TU SMPN 3 Cipatat</span>
                </a>

                <div class="flex grow items-center justify-center py-12">
                    <div class="w-full max-w-sm">
                        <h1 id="login-split-title" class="text-2xl font-semibold tracking-tight text-slate-900">Welcome back</h1>
                        <p class="mt-2 text-sm text-slate-600">Sign in to pick up where your team left off.</p>

                        @if (session('status'))
                            <div role="status" class="mt-6 rounded-lg bg-blue-50 p-3 text-[13px] text-blue-700 ring-1 ring-inset ring-blue-600/20">
                                {{ session('status') }}
                            </div>
                        @endif

                        <form id="login-split-form" method="POST" action="{{ route('login') }}" class="mt-8 space-y-4">
                            @csrf

                            @if ($errors->any())
                                <div id="login-split-error" role="alert" class="flex gap-2.5 rounded-lg bg-red-50 p-3 text-[13px] text-red-700 ring-1 ring-inset ring-red-600/20">
                                    <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><line x1="12" x2="12" y1="8" y2="12" /><line x1="12" x2="12.01" y1="16" y2="16" /></svg>
                                    <p>{{ $errors->first() }}</p>
                                </div>
                            @endif

                            <div>
                                <label for="login-split-email" class="mb-1.5 block text-sm font-medium text-slate-900">Work email</label>
                                <input
                                    id="login-split-email"
                                    name="email"
                                    type="email"
                                    value="{{ old('email') }}"
                                    autocomplete="email"
                                    required
                                    autofocus
                                    aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                                    placeholder="email@tusmp.sch.id"
                                    class="block h-10 w-full rounded-lg border-0 bg-blue-50/40 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 hover:ring-blue-300 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800 aria-[invalid=true]:ring-red-600"
                                />
                            </div>

                            <div>
                                <label for="login-split-password" class="mb-1.5 block text-sm font-medium text-slate-900">Password</label>
                                <div class="relative">
                                    <input
                                        id="login-split-password"
                                        name="password"
                                        type="password"
                                        autocomplete="current-password"
                                        required
                                        aria-invalid="{{ $errors->has('password') || $errors->has('email') ? 'true' : 'false' }}"
                                        class="block h-10 w-full rounded-lg border-0 bg-blue-50/40 pl-3 pr-10 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 hover:ring-blue-300 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800 aria-[invalid=true]:ring-red-600"
                                    />
                                    <button
                                        type="button"
                                        id="toggle-password-visibility"
                                        aria-label="Show password"
                                        aria-pressed="false"
                                        class="absolute inset-y-0 right-0 flex cursor-pointer items-center px-3 text-slate-500 transition-colors duration-150 hover:text-blue-800 focus-visible:outline-none focus-visible:text-blue-800"
                                    >
                                        <svg id="icon-eye-open" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                        <svg id="icon-eye-off" class="hidden size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49" />
                                            <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242" />
                                            <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143" />
                                            <path d="m2 2 20 20" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" id="login-split-submit" class="group mt-2 inline-flex h-10 w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800 active:translate-y-px disabled:cursor-not-allowed disabled:opacity-60">
                                <svg class="hidden size-4 animate-spin group-aria-busy:block motion-reduce:animate-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-6.219-8.56" /></svg>
                                <span id="login-split-submit-label">Sign in</span>
                            </button>

                            <a href="{{ url('/') }}" class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800 active:translate-y-px">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7" /><path d="M19 12H5" /></svg>
                                Kembali ke halaman utama
                            </a>
                        </form>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                    <p>© 2026 SMPN 3 Cipatat.</p>
                    <a href="#" class="rounded-sm transition-colors duration-150 hover:text-blue-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">Privacy</a>
                    <a href="#" class="rounded-sm transition-colors duration-150 hover:text-blue-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">Terms</a>
                </div>
            </div>

            <div class="hidden bg-white p-2 lg:block">
                <div class="relative isolate flex h-full flex-col justify-between overflow-hidden rounded-3xl bg-blue-800 p-10 ring-1 ring-blue-900/20 xl:p-14">
                    <div class="pointer-events-none absolute inset-0 -z-10 bg-[linear-gradient(to_right,currentColor_1px,transparent_1px),linear-gradient(to_bottom,currentColor_1px,transparent_1px)] [mask-image:radial-gradient(70%_60%_at_top_right,black_10%,transparent_100%)] bg-[length:32px_32px] text-white opacity-[0.09]"></div>
                    <p class="font-mono text-xs tracking-widest text-blue-100 uppercase">SMPN 3 Cipatat</p>
                    <div>
                        <h2 class="max-w-lg text-2xl font-medium tracking-tight text-balance text-white xl:text-3xl">
                            Selamat datang di Sistem TU SMPN 3 Cipatat
                        </h2>
                        <p class="mt-4 max-w-md text-sm leading-relaxed text-blue-100/90">
                            Portal terpadu layanan administrasi sekolah untuk Admin, Guru, Tendik, dan Siswa.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <script>
            document.getElementById('toggle-password-visibility')?.addEventListener('click', function () {
                const passwordInput = document.getElementById('login-split-password');
                const eyeOpen = document.getElementById('icon-eye-open');
                const eyeOff = document.getElementById('icon-eye-off');

                if (!passwordInput) {
                    return;
                }

                const isHidden = passwordInput.type === 'password';
                passwordInput.type = isHidden ? 'text' : 'password';
                this.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                this.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
                eyeOpen?.classList.toggle('hidden', isHidden);
                eyeOff?.classList.toggle('hidden', !isHidden);
            });

            document.getElementById('login-split-form')?.addEventListener('submit', function () {
                const submitButton = document.getElementById('login-split-submit');
                const submitLabel = document.getElementById('login-split-submit-label');

                if (submitButton) {
                    submitButton.setAttribute('aria-busy', 'true');
                    submitButton.disabled = true;
                }

                if (submitLabel) {
                    submitLabel.textContent = 'Signing in...';
                }
            });
        </script>
        <x-toast-alerts />
    </body>
</html>
