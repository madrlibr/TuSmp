<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'TU SMPN 3 Cipatat') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            @keyframes tu-masuk {
                from { opacity: 0; }
                to { opacity: 1; }
            }
            @keyframes tu-putar {
                to { transform: rotate(360deg); }
            }
            .tu-masuk { animation: tu-masuk 400ms ease-out; }
            .tu-putar { animation: tu-putar 800ms linear infinite; }

            /* Sidebar siswa: latar putih, profil biru solid */
            .sidebar-siswa a,
            .sidebar-siswa button,
            .sidebar-siswa span,
            .sidebar-siswa div { color: #334155; }
            .sidebar-siswa [aria-current="page"] { background: #eff6ff !important; color: #1d4ed8 !important; }
            .sidebar-siswa a:hover,
            .sidebar-siswa button:hover { background: #f1f5f9 !important; color: #1d4ed8 !important; }
            .sidebar-siswa .bg-white\/15 { background: #eff6ff !important; }
            .sidebar-siswa .bg-white\/10 { background: #f1f5f9 !important; }
            .sidebar-siswa .border-white\/20 { border-color: #e2e8f0 !important; }
            .sidebar-siswa .text-blue-200 { color: #64748b !important; }
            .sidebar-siswa .bg-blue-800,
            .sidebar-siswa .bg-blue-800 * { color: #ffffff !important; }
            .sidebar-siswa .bg-blue-800 { background: #1e40af !important; }
            .sidebar-siswa .bg-blue-800 button:hover { background: rgba(255, 255, 255, 0.15) !important; color: #ffffff !important; }

            @media (prefers-reduced-motion: reduce) {
                .tu-masuk, .tu-putar { animation: none; }
            }
        </style>
    </head>
    <body class="bg-white font-sans text-slate-900 antialiased">
        <div
            id="tu-app-shell"
            x-data="{
                sidebarOpen: false,
                accountOpen: false,
                memuat: true,
                palette: false,
                cariMenu: '',
                indeks: 0,
                menuPalette: [],
                aksesCepat: [],
                hasil: [],
                totalHasil: 0,
                adaPencarian: false,
                fokusSebelumPalette: null,
                normalisasiTeks(teks) {
                    return String(teks || '')
                        .toLowerCase()
                        .normalize('NFD')
                        .replace(/[\u0300-\u036f]/g, '')
                        .replace(/[^a-z0-9\s]+/g, ' ')
                        .replace(/\s+/g, ' ')
                        .trim();
                },
                kategoriMenu(href) {
                    const p = String(href || '').toLowerCase();
                    if (p.includes('/dashboard')) return 'Utama';
                    if (p.includes('/admin/students') || p.includes('/admin/kelas') || p.includes('/admin/wali-kelas') || p.includes('/admin/tingkat') || p.includes('/admin/naik-kelas') || p.includes('/admin/alumni') || p.includes('/admin/cetak-kartu-masal') || p.includes('/admin/mata-pelajaran') || p.includes('/admin/jam-pelajaran') || p.includes('/admin/jadwal-pelajaran')) return 'Akademik';
                    if (p.includes('/absensi') || p.includes('/admin/rekap') || p.includes('/admin/koreksi-massal') || p.includes('/admin/absensi-import')) return 'Absensi';
                    if (p.includes('/admin/users') || p.includes('/admin/manajemen-password') || p.includes('/admin/hak-akses')) return 'Akun';
                    if (p.includes('/admin/documents') || p.includes('/admin/berkas-guru') || p.includes('/admin/lokasi-arsip')) return 'Arsip';
                    if (p.includes('/admin/guru')) return 'Kepegawaian';
                    if (p.includes('/admin/profile_sekolah')) return 'Konten';
                    if (p.includes('/admin/survey') || p.includes('/admin/kategori-survey') || p.includes('/admin/pertanyaan-survey') || p.includes('/admin/hasil-survey')) return 'Manajemen Survey';
                    if (p.includes('/admin/tahun-ajaran') || p.includes('/admin/jadwal-harian') || p.includes('/admin/kalender-libur')) return 'Jadwal';
                    return 'Menu';
                },
                hrefAman(href) {
                    try {
                        const url = new URL(href, window.location.origin);
                        if ((url.protocol === 'http:' || url.protocol === 'https:') && url.origin === window.location.origin) {
                            return url.pathname + url.search + url.hash;
                        }
                    } catch (error) {
                        return null;
                    }

                    return null;
                },
                bukaPalette() {
                    if (this.palette) {
                        this.$refs.cariMenu?.focus();
                        return;
                    }

                    this.fokusSebelumPalette = document.activeElement;

                    if (this.menuPalette.length === 0) {
                        const terlihat = new Set();
                        const daftar = [];

                        document.querySelectorAll('#tu-sidebar a').forEach((a) => {
                            const label = (a.textContent || '').trim();
                            const href = this.hrefAman(a.getAttribute('href') || '');
                            if (!label || !href || terlihat.has(href)) {
                                return;
                            }
                            terlihat.add(href);

                            const kategori = this.kategoriMenu(href);
                            const cariLabel = this.normalisasiTeks(label);
                            const cariKategori = this.normalisasiTeks(kategori);

                            daftar.push({
                                label: label,
                                href: href,
                                kategori: kategori,
                                cariLabel: cariLabel,
                                cariKategori: cariKategori,
                                cari: cariLabel + ' ' + cariKategori,
                            });
                        });

                        this.menuPalette = daftar;

                        const prioritas = ['Data Siswa', 'Scan Absensi', 'Absensi Manual', 'Rekap Absensi', 'Manajemen Password', 'Kelola User'];
                        const cepat = [];
                        prioritas.forEach((nama) => {
                            const cocok = daftar.find((item) => item.label.toLowerCase() === nama.toLowerCase());
                            if (cocok && !cepat.includes(cocok)) {
                                cepat.push(cocok);
                            }
                        });
                        for (const item of daftar) {
                            if (cepat.length >= 6) {
                                break;
                            }
                            if (!cepat.includes(item)) {
                                cepat.push(item);
                            }
                        }
                        this.aksesCepat = cepat.slice(0, 6);
                    }

                    this.palette = true;
                    this.cariMenu = '';
                    this.indeks = 0;
                    this.perbaruiHasil('');
                    this.$nextTick(() => this.$refs.cariMenu?.focus());
                },
                tutupPalette() {
                    this.palette = false;
                    const target = this.fokusSebelumPalette;
                    this.fokusSebelumPalette = null;
                    if (target && typeof target.focus === 'function') {
                        this.$nextTick(() => {
                            if (document.contains(target)) {
                                target.focus();
                            }
                        });
                    }
                },
                perbaruiHasil(nilaiQuery) {
                    const sumber = nilaiQuery !== undefined ? nilaiQuery : this.cariMenu;
                    const q = this.normalisasiTeks(sumber).slice(0, 80);
                    const tokens = q === '' ? [] : q.split(' ').filter(Boolean).slice(0, 6);

                    this.indeks = 0;
                    this.adaPencarian = tokens.length > 0;

                    if (tokens.length === 0) {
                        this.hasil = this.menuPalette.slice(0, 40);
                        this.totalHasil = this.menuPalette.length;
                        return;
                    }

                    const skor = [];
                    for (const item of this.menuPalette) {
                        if (!tokens.every((token) => item.cari.includes(token))) {
                            continue;
                        }

                        let nilai = 0;
                        if (item.cariLabel === q) {
                            nilai += 1000;
                        } else if (item.cariLabel.startsWith(q)) {
                            nilai += 600;
                        } else if (item.cariLabel.includes(q)) {
                            nilai += 250;
                        }

                        const kataLabel = item.cariLabel.split(' ');
                        if (tokens.every((token) => kataLabel.some((kata) => kata.startsWith(token)))) {
                            nilai += 120;
                        }

                        if (item.cariKategori.includes(q)) {
                            nilai += 30;
                        }

                        nilai -= Math.min(item.cariLabel.length, 60) * 0.1;
                        skor.push({ item: item, nilai: nilai });
                    }

                    skor.sort((a, b) => b.nilai - a.nilai || a.item.label.localeCompare(b.item.label, 'id'));
                    this.totalHasil = skor.length;
                    this.hasil = skor.slice(0, 40).map((entri) => entri.item);
                },
                pindahPilihan(arah) {
                    if (this.hasil.length === 0) {
                        return;
                    }

                    const posisiBaru = Math.max(0, Math.min(this.indeks + arah, this.hasil.length - 1));
                    this.indeks = posisiBaru;
                    this.$nextTick(() => {
                        const el = document.getElementById('palette-opsi-' + posisiBaru);
                        if (el) {
                            el.scrollIntoView({ block: 'nearest' });
                        }
                    });
                },
                trapFokus(event) {
                    const panel = this.$refs.palettePanel;
                    if (!panel) {
                        return;
                    }

                    const focusables = [...panel.querySelectorAll('button:not([disabled]), input:not([disabled]), [href], [tabindex]:not([tabindex=\'-1\'])')]
                        .filter((el) => el.offsetParent !== null);
                    if (focusables.length === 0) {
                        return;
                    }

                    const pertama = focusables[0];
                    const terakhir = focusables[focusables.length - 1];
                    if (event.shiftKey && document.activeElement === pertama) {
                        event.preventDefault();
                        terakhir.focus();
                    } else if (!event.shiftKey && document.activeElement === terakhir) {
                        event.preventDefault();
                        pertama.focus();
                    }
                },
                pilihMenu(item) {
                    if (!item || !item.href) {
                        return;
                    }

                    const href = this.hrefAman(item.href);
                    if (!href) {
                        return;
                    }

                    this.palette = false;
                    this.fokusSebelumPalette = null;
                    window.location.assign(href);
                },
            }"
            x-init="window.setTimeout(function () { memuat = false; }, 400)"
            @keydown.escape.window="sidebarOpen = false; accountOpen = false; if (palette) { tutupPalette(); }"
            @keydown.ctrl.k.window.prevent="bukaPalette()"
            @keydown.meta.k.window.prevent="bukaPalette()"
            class="flex min-h-screen bg-slate-50"
        >
            <div
                x-show="memuat"
                x-cloak
                x-transition:enter="transition-opacity duration-200"
                x-transition:leave="transition-opacity duration-300 ease-out"
                x-transition:leave-end="opacity-0"
                class="pointer-events-none fixed inset-0 z-[100] flex items-center justify-center bg-white/85 backdrop-blur-sm"
                role="status"
                aria-label="Memuat halaman"
            >
                <div class="tu-putar size-10 rounded-full border-4 border-blue-100 border-t-blue-800"></div>
            </div>

            <!-- Sidebar -->
            <aside
                id="tu-sidebar"
                :class="[
                    sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                    '{{ Auth::user()->hasRole('siswa') ? 'sidebar-siswa !bg-white !text-slate-800 border-r border-slate-200' : 'bg-blue-800 text-white' }}'
                ]"
                class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col shadow-2xl transition-transform duration-300 ease-out will-change-transform lg:sticky lg:top-0 lg:h-screen lg:w-64 lg:shrink-0 lg:shadow-none"
            >
                @if (Auth::user()->hasRole('siswa'))
                    @php $siswaSidebar = Auth::user()->student; @endphp
                    <div class="relative shrink-0 rounded-b-[2rem] bg-blue-800 px-4 pt-5 pb-7 text-center text-white shadow-lg">
                        <button
                            type="button"
                            @click="sidebarOpen = false"
                            aria-label="Tutup menu"
                            class="absolute top-3 right-3 inline-flex size-9 cursor-pointer items-center justify-center rounded-lg text-white/80 transition-colors duration-150 hover:bg-white/15 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white lg:hidden"
                        >
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18" /><path d="m6 6 12 12" /></svg>
                        </button>

                        <div class="mx-auto flex size-16 items-center justify-center overflow-hidden rounded-full bg-white/20 text-lg font-bold text-white ring-4 ring-white/60">
                            @if ($siswaSidebar?->avatarThumbUrl())
                                <img src="{{ $siswaSidebar->avatarThumbUrl() }}" alt="{{ $siswaSidebar->nama }}" class="size-full object-cover" />
                            @else
                                {{ $siswaSidebar?->initials() ?? Auth::user()->initials() }}
                            @endif
                        </div>
                        <p class="mt-2 truncate text-sm font-semibold">{{ $siswaSidebar?->nama ?? Auth::user()->name }}</p>
                        <p class="mt-0.5 font-mono text-[11px] text-white/80">{{ $siswaSidebar?->nisn ?? '-' }}</p>
                    </div>
                @else
                    <div class="flex items-center gap-1 px-3 pt-3">
                        <div class="relative flex min-w-0 flex-1 items-center gap-2.5 rounded-lg p-2 transition-colors duration-150 hover:bg-white/10">
                            <span aria-hidden="true" class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-white text-sm font-bold text-blue-800 shadow-xs">
                                TU
                            </span>
                            <span class="min-w-0 flex-1">
                                <a href="{{ route(Auth::user()->dashboardRouteName()) }}" class="block w-full truncate text-left text-sm font-semibold text-white after:absolute after:inset-0 after:rounded-lg focus-visible:outline-none">
                                    TU SMPN 3 Cipatat
                                </a>
                                <span class="block truncate text-xs text-blue-200">
                                    Portal · {{ Auth::user()->roleLabel() }}
                                </span>
                            </span>
                        </div>

                        <button
                            type="button"
                            @click="sidebarOpen = false"
                            aria-label="Close menu"
                            class="inline-flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-lg text-blue-200 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white lg:hidden"
                        >
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18" /><path d="m6 6 12 12" /></svg>
                        </button>
                    </div>
                @endif

                <nav aria-label="Main" class="no-scrollbar flex min-h-0 flex-1 flex-col gap-1 overflow-y-auto p-3">
                    <ul class="flex flex-col gap-1">
                        <li>
                            <a
                                href="{{ route(Auth::user()->dashboardRouteName()) }}"
                                @if (request()->routeIs('*.dashboard', 'dashboard')) aria-current="page" @endif
                                class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                            >
                                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="9" x="3" y="3" rx="1" /><rect width="7" height="5" x="14" y="3" rx="1" /><rect width="7" height="9" x="14" y="12" rx="1" /><rect width="7" height="5" x="3" y="16" rx="1" /></svg>
                                <span class="truncate">Dashboard</span>
                            </a>
                        </li>

                        @php
                            $tuUser = Auth::user();
                            $bisaUsers = $tuUser->canAksesModul('users', 'view');
                            $bisaPassword = $tuUser->canAksesModul('manajemen_password', 'view');
                            $bisaHakAkses = $tuUser->canAksesModul('hak_akses', 'view');
                            $bisaAdministrasi = $bisaUsers || $bisaPassword || $bisaHakAkses;

                            $bisaDocuments = $tuUser->canAksesModul('documents', 'view');
                            $bisaTahunAjaran = $tuUser->canAksesModul('tahun_ajaran', 'view');
                            $bisaProfilSekolah = $tuUser->canAksesModul('profile_sekolah', 'view');

                            $bisaGuru = $tuUser->canAksesModul('guru', 'view');
                            $bisaTendik = $tuUser->canAksesModul('tendik', 'view');
                            $bisaBerkasGuru = $tuUser->canAksesModul('berkas_guru', 'view');
                            $bisaLokasiArsip = $tuUser->canAksesModul('lokasi_arsip', 'view');
                            $bisaKepegawaian = $bisaGuru || $bisaTendik || $bisaBerkasGuru || $bisaLokasiArsip;

                            $bisaStudents = $tuUser->canAksesModul('students', 'view');
                            $bisaKelas = $tuUser->canAksesModul('kelas', 'view');
                            $bisaWaliKelas = $tuUser->canAksesModul('wali_kelas', 'view');
                            $bisaTingkat = $tuUser->canAksesModul('tingkat', 'view');
                            $bisaMapel = $tuUser->canAksesModul('mata_pelajaran', 'view');
                            $bisaGuruPengajar = $tuUser->canAksesModul('guru_pengajar', 'view');
                            $bisaJamPelajaran = $tuUser->canAksesModul('jam_pelajaran', 'view');
                            $bisaJadwalPelajaran = $tuUser->canAksesModul('jadwal_pelajaran', 'view');
                            $bisaCetakKartu = $tuUser->canAksesModul('cetak_kartu', 'view');
                            $bisaNaikKelas = $tuUser->canAksesModul('naik_kelas', 'view');
                            $bisaAlumni = $tuUser->canAksesModul('alumni', 'view');
                            $bisaAkademikSiswa = $bisaStudents || $bisaKelas || $bisaWaliKelas || $bisaTingkat || $bisaMapel || $bisaGuruPengajar || $bisaJamPelajaran || $bisaJadwalPelajaran || $bisaCetakKartu || $bisaNaikKelas || $bisaAlumni;

                            $bisaScan = $tuUser->canAksesModul('absensi_scan', 'view');
                            $bisaManual = $tuUser->canAksesModul('absensi_manual', 'view');
                            $bisaKoreksi = $tuUser->canAksesModul('absensi_koreksi', 'view');
                            $bisaKoreksiMassal = $tuUser->canAksesModul('absensi_koreksi_massal', 'view');
                            $bisaRekap = $tuUser->canAksesModul('absensi_rekap', 'view');
                            $bisaImportAbsensi = $tuUser->canAksesModul('absensi_import', 'view');
                            $bisaPengaturanLokasi = $tuUser->canAksesModul('pengaturan_lokasi', 'view');
                            $bisaRekapitulasi = $bisaRekap || $bisaImportAbsensi;
                            $bisaAbsensi = $bisaScan || $bisaManual || $bisaKoreksi || $bisaKoreksiMassal || $bisaRekapitulasi || $bisaPengaturanLokasi;

                            $bisaSurvey = $tuUser->canAksesModul('survey', 'view');
                            $bisaKategoriSurvey = $tuUser->canAksesModul('kategori_survey', 'view');
                            $bisaPertanyaanSurvey = $tuUser->canAksesModul('pertanyaan_survey', 'view');
                            $bisaHasilSurvey = $tuUser->canAksesModul('hasil_survey', 'view');
                            $bisaManajemenSurvey = $bisaSurvey || $bisaKategoriSurvey || $bisaPertanyaanSurvey || $bisaHasilSurvey;

                            $isWaliKelasAktif = $tuUser->hasRole('guru') && \App\Models\WaliKelas::query()
                                ->aktif()
                                ->whereHas('guru', fn ($query) => $query->where('user_id', $tuUser->id))
                                ->exists();

                            $bisaPortalSiswa = $tuUser->hasRole('siswa') && $tuUser->canAksesModul('portal_siswa', 'view');
                        @endphp

                        @if ($bisaAdministrasi)
                            <li>
                                <span aria-hidden="true" class="my-2 block h-px w-full bg-white/20"></span>
                                <span id="sidebar-administrasi-section" class="block px-2.5 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-blue-200">
                                    Administrasi TU
                                </span>
                                <ul id="sidebar-administrasi-dropdown" aria-labelledby="sidebar-administrasi-section" class="flex flex-col gap-1">
                                    @if ($bisaUsers)
                                    <li>
                                        <a
                                            href="{{ route('admin.users.index') }}"
                                            @if (request()->routeIs('admin.users.*')) aria-current="page" @endif
                                            class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                        >
                                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><path d="M16 3.128a4 4 0 0 1 0 7.744" /><path d="M22 21v-2a4 4 0 0 0-3-3.87" /><circle cx="9" cy="7" r="4" /></svg>
                                            <span class="truncate">Kelola User</span>
                                        </a>
                                    </li>
                                    @endif
                                    @if ($bisaPassword)
                                    <li>
                                        <a
                                            href="{{ route('admin.manajemen-password.index') }}"
                                            @if (request()->routeIs('admin.manajemen-password.*')) aria-current="page" @endif
                                            class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                        >
                                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2" /><path d="M7 11V7a5 5 0 0 1 10 0v4" /></svg>
                                            <span class="truncate">Manajemen Password</span>
                                        </a>
                                    </li>
                                    @endif
                                    @if ($bisaHakAkses)
                                    <li>
                                        <a
                                            href="{{ route('admin.hak-akses.index') }}"
                                            @if (request()->routeIs('admin.hak-akses.*')) aria-current="page" @endif
                                            class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                        >
                                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z" /><path d="m9 12 2 2 4-4" /></svg>
                                            <span class="truncate">Hak Akses</span>
                                        </a>
                                    </li>
                                    @endif
                                </ul>
                            </li>
                        @endif

                        @if ($bisaDocuments)

                            <li x-data="{ open: {{ request()->routeIs('admin.documents.*') ? 'true' : 'false' }} }">
                                <button
                                    type="button"
                                    @click="open = !open"
                                    :aria-expanded="open.toString()"
                                    aria-controls="sidebar-arsip-dropdown"
                                    class="flex h-10 w-full cursor-pointer items-center justify-between gap-2.5 rounded-lg px-2.5 text-sm font-medium transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white lg:h-9 {{ request()->routeIs('admin.documents.*') ? 'bg-white/15 text-white' : 'text-blue-100' }}"
                                >
                                    <span class="flex min-w-0 items-center gap-2.5">
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="5" x="2" y="3" rx="1" /><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8" /><path d="M10 12h4" /></svg>
                                        <span class="truncate">Arsip &amp; Surat</span>
                                    </span>
                                    <svg
                                        class="size-4 shrink-0 transition-transform duration-200"
                                        :class="{ 'rotate-180': open }"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.75"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true"
                                    >
                                        <path d="m6 9 6 6 6-6" />
                                    </svg>
                                </button>

                                <ul
                                    id="sidebar-arsip-dropdown"
                                    x-show="open"
                                    x-cloak
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0 -translate-y-1"
                                    x-transition:enter-end="opacity-100 translate-y-0"
                                    x-transition:leave="transition ease-in duration-100"
                                    x-transition:leave-start="opacity-100 translate-y-0"
                                    x-transition:leave-end="opacity-0 -translate-y-1"
                                    class="mt-1 space-y-1 pl-4"
                                >
                                        <li>
                                            <a
                                                href="{{ route('admin.documents.index') }}"
                                                @if (request()->routeIs('admin.documents.*')) aria-current="page" @endif
                                                class="flex h-9 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs"
                                            >
                                                <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" /><path d="M14 2v4a2 2 0 0 0 2 2h4" /><path d="M10 13H8" /><path d="M16 17H8" /><path d="M16 13h-2" /></svg>
                                                <span class="truncate">Document Siswa</span>
                                            </a>
                                        </li>
                                </ul>
                            </li>
                        @endif

                        @if ($bisaTahunAjaran)
                            <li x-data="{ open: {{ request()->routeIs('admin.tahun-ajaran.*', 'admin.jadwal-harian.*', 'admin.kalender-libur.*') ? 'true' : 'false' }} }">
                                <button
                                    type="button"
                                    @click="open = !open"
                                    :aria-expanded="open.toString()"
                                    aria-controls="sidebar-jadwal-dropdown"
                                    class="flex h-10 w-full cursor-pointer items-center justify-between gap-2.5 rounded-lg px-2.5 text-sm font-medium transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white lg:h-9 {{ request()->routeIs('admin.tahun-ajaran.*', 'admin.jadwal-harian.*', 'admin.kalender-libur.*') ? 'bg-white/15 text-white' : 'text-blue-100' }}"
                                >
                                    <span class="flex min-w-0 items-center gap-2.5">
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2" /><path d="M16 2v4" /><path d="M8 2v4" /><path d="M3 10h18" /></svg>
                                        <span class="truncate">Jadwal &amp; Agenda</span>
                                    </span>
                                    <svg
                                        class="size-4 shrink-0 transition-transform duration-200"
                                        :class="{ 'rotate-180': open }"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.75"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true"
                                    >
                                        <path d="m6 9 6 6 6-6" />
                                    </svg>
                                </button>

                                <ul
                                    id="sidebar-jadwal-dropdown"
                                    x-show="open"
                                    x-cloak
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0 -translate-y-1"
                                    x-transition:enter-end="opacity-100 translate-y-0"
                                    x-transition:leave="transition ease-in duration-100"
                                    x-transition:leave-start="opacity-100 translate-y-0"
                                    x-transition:leave-end="opacity-0 -translate-y-1"
                                    class="mt-1 space-y-1 pl-4"
                                >
                                        <li>
                                            <a
                                                href="{{ route('admin.tahun-ajaran.index') }}"
                                                @if (request()->routeIs('admin.tahun-ajaran.*')) aria-current="page" @endif
                                                class="flex h-9 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs"
                                            >
                                                <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4" /><path d="M16 2v4" /><rect width="18" height="18" x="3" y="4" rx="2" /><path d="M3 10h18" /></svg>
                                                <span class="truncate">Tahun Ajaran</span>
                                            </a>
                                        </li>
                                </ul>
                            </li>
                        @endif
                    </ul>

                    @if ($bisaProfilSekolah)
                        <span aria-hidden="true" class="my-2 block h-px w-full bg-white/20"></span>

                        <div>
                            <span id="sidebar-konten-section" class="block px-2.5 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-blue-200">
                                Konten Sekolah
                            </span>
                            <ul aria-labelledby="sidebar-konten-section" class="flex flex-col gap-1">
                                <li x-data="{ open: {{ request()->routeIs('admin.profile_sekolah.*') ? 'true' : 'false' }} }">
                                    <button
                                        type="button"
                                        @click="open = !open"
                                        :aria-expanded="open.toString()"
                                        aria-controls="sidebar-profile-sekolah-dropdown"
                                        class="flex h-10 w-full cursor-pointer items-center justify-between gap-2.5 rounded-lg px-2.5 text-sm font-medium transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white lg:h-9 {{ request()->routeIs('admin.profile_sekolah.*') ? 'bg-white/15 text-white' : 'text-blue-100' }}"
                                    >
                                        <span class="flex min-w-0 items-center gap-2.5">
                                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18" /><path d="M5 21V7l8-4v18" /><path d="M19 21V11l-6-4" /><path d="M9 9v.01" /><path d="M9 12v.01" /><path d="M9 15v.01" /><path d="M9 18v.01" /></svg>
                                            <span class="truncate">Manajemen Profil</span>
                                        </span>
                                        <svg
                                            class="size-4 shrink-0 transition-transform duration-200"
                                            :class="{ 'rotate-180': open }"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.75"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            aria-hidden="true"
                                        >
                                            <path d="m6 9 6 6 6-6" />
                                        </svg>
                                    </button>

                                    <ul
                                        id="sidebar-profile-sekolah-dropdown"
                                        x-show="open"
                                        x-cloak
                                        x-transition:enter="transition ease-out duration-150"
                                        x-transition:enter-start="opacity-0 -translate-y-1"
                                        x-transition:enter-end="opacity-100 translate-y-0"
                                        x-transition:leave="transition ease-in duration-100"
                                        x-transition:leave-start="opacity-100 translate-y-0"
                                        x-transition:leave-end="opacity-0 -translate-y-1"
                                        class="mt-1 space-y-1 pl-4"
                                    >
                                        @foreach ([
                                            'Umum' => [
                                                ['sambutan', 'Profil & Sambutan', 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2'],
                                                ['logo', 'Logo Sekolah', 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z'],
                                            ],
                                            'Halaman Depan' => [
                                                ['banners.index', 'Banner', 'M21 15l-5-5L5 21M14 10a2 2 0 1 1 4 0 2 2 0 0 1-4 0z'],
                                                ['hero', 'Hero & Tagline', 'M12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z'],
                                                ['statistik', 'Statistik Sekolah', 'M3 3v16a2 2 0 0 0 2 2h16M7 15v-3M12 15V7M17 15v-6'],
                                            ],
                                            'Konten' => [
                                                ['berita', 'Berita & Pengumuman', 'M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-4 0V9'],
                                                ['agenda', 'Agenda', 'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z'],
                                                ['galeri', 'Galeri', 'M21 15l-5-5L5 21M14 10a2 2 0 1 1 4 0 2 2 0 0 1-4 0z'],
                                            ],
                                            'Kontak & Tautan' => [
                                                ['kontak', 'Kontak & Peta', 'M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z'],
                                                ['cta', 'CTA & Media Sosial', 'M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71'],
                                            ],
                                        ] as $groupLabel => $items)
                                            <li aria-hidden="true" class="px-2.5 pt-2 pb-1 text-[11px] font-semibold uppercase tracking-wider text-blue-200/80">{{ $groupLabel }}</li>
                                            @foreach ($items as [$tab, $label, $path])
                                                <li>
                                                    <a
                                                        href="{{ route('admin.profile_sekolah.'.$tab) }}"
                                                        @if (request()->routeIs('admin.profile_sekolah.'.$tab)) aria-current="page" @endif
                                                        class="flex h-9 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs"
                                                    >
                                                        <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}" /></svg>
                                                        <span class="truncate">{{ $label }}</span>
                                                    </a>
                                                </li>
                                            @endforeach
                                        @endforeach
                                    </ul>
                                </li>
                            </ul>
                        </div>
                    @endif

                    @if ($bisaKepegawaian)
                        <span aria-hidden="true" class="my-2 block h-px w-full bg-white/20"></span>

                        <div>
                            <span id="sidebar-kepegawaian-section" class="block px-2.5 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-blue-200">
                                Kepegawaian
                            </span>
                            <ul aria-labelledby="sidebar-kepegawaian-section" class="flex flex-col gap-1">
                                @if ($bisaGuru)
                                <li>
                                    <a
                                        href="{{ route('admin.guru.index') }}"
                                        @if (request()->routeIs('admin.guru.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                                        <span class="truncate">Data Guru</span>
                                    </a>
                                </li>
                                @endif
                                @if ($bisaTendik)
                                <li>
                                    <a
                                        href="{{ route('admin.tendik.index') }}"
                                        @if (request()->routeIs('admin.tendik.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                        <span class="truncate">Data Tendik</span>
                                    </a>
                                </li>
                                @endif
                                @if (Auth::user()->hasRole('admin'))
                                <li>
                                    <a
                                        href="{{ route('admin.ruangan.index') }}"
                                        @if (request()->routeIs('admin.ruangan.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
                                        <span class="truncate">Ruangan &amp; QR</span>
                                    </a>
                                </li>
                                @endif
                                @if ($bisaBerkasGuru)
                                <li>
                                    <a
                                        href="{{ route('admin.berkas-guru.index') }}"
                                        @if (request()->routeIs('admin.berkas-guru.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>
                                        <span class="truncate">Jenis Berkas Guru</span>
                                    </a>
                                </li>
                                @endif
                                @if ($bisaLokasiArsip)
                                <li>
                                    <a
                                        href="{{ route('admin.lokasi-arsip.index') }}"
                                        @if (request()->routeIs('admin.lokasi-arsip.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="5" x="2" y="3" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/></svg>
                                        <span class="truncate">Lokasi Arsip</span>
                                    </a>
                                </li>
                                @endif
                            </ul>
                        </div>
                    @endif

                    @if ($bisaAkademikSiswa)
                        <span aria-hidden="true" class="my-2 block h-px w-full bg-white/20"></span>

                        <div>
                            <span id="sidebar-akademik-siswa-section" class="block px-2.5 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-blue-200">
                                Akademik Siswa
                            </span>
                            <ul aria-labelledby="sidebar-akademik-siswa-section" class="flex flex-col gap-1">
                                @if ($bisaStudents)
                                <li>
                                    <a
                                        href="{{ route('admin.students.index') }}"
                                        @if (request()->routeIs('admin.students.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 20a6 6 0 0 0-12 0" /><circle cx="12" cy="10" r="4" /><circle cx="12" cy="12" r="10" /></svg>
                                        <span class="truncate">Data Siswa</span>
                                    </a>
                                </li>
                                @endif

                                <li>
                                    <a
                                        href="{{ route('admin.buku-induk.index') }}"
                                        @if (request()->routeIs('admin.buku-induk.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H19a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H6.5a1 1 0 0 1 0-5H20" /><path d="M8 7h6" /><path d="M8 11h8" /></svg>
                                        <span class="truncate">Buku Induk</span>
                                    </a>
                                </li>

                                @if ($bisaKelas || $bisaTingkat)
                                <li x-data="{ open: {{ request()->routeIs('admin.kelas.*', 'admin.tingkat.*') ? 'true' : 'false' }} }">
                                    <button
                                        type="button"
                                        @click="open = !open"
                                        :aria-expanded="open.toString()"
                                        aria-controls="sidebar-kelas-dropdown"
                                        class="flex h-10 w-full cursor-pointer items-center justify-between gap-2.5 rounded-lg px-2.5 text-sm font-medium transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white lg:h-9 {{ request()->routeIs('admin.kelas.*', 'admin.tingkat.*') ? 'bg-white/15 text-white' : 'text-blue-100' }}"
                                    >
                                        <span class="flex min-w-0 items-center gap-2.5">
                                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 10v6M2 10l10-5 10 5-10 5z" /><path d="M6 12v5c3 3 9 3 12 0v-5" /></svg>
                                            <span class="truncate">Kelas</span>
                                        </span>
                                        <svg
                                            class="size-4 shrink-0 transition-transform duration-200"
                                            :class="{ 'rotate-180': open }"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.75"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            aria-hidden="true"
                                        >
                                            <path d="m6 9 6 6 6-6" />
                                        </svg>
                                    </button>

                                    <ul
                                        id="sidebar-kelas-dropdown"
                                        x-show="open"
                                        x-cloak
                                        x-transition:enter="transition ease-out duration-150"
                                        x-transition:enter-start="opacity-0 -translate-y-1"
                                        x-transition:enter-end="opacity-100 translate-y-0"
                                        x-transition:leave="transition ease-in duration-100"
                                        x-transition:leave-start="opacity-100 translate-y-0"
                                        x-transition:leave-end="opacity-0 -translate-y-1"
                                        class="mt-1 space-y-1 pl-4"
                                    >
                                        @if ($bisaKelas)
                                        <li>
                                            <a
                                                href="{{ route('admin.kelas.index') }}"
                                                @if (request()->routeIs('admin.kelas.*')) aria-current="page" @endif
                                                class="flex h-9 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs"
                                            >
                                                <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9h18v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9Z" /><path d="m3 9 2.45-4.9A2 2 0 0 1 7.24 3h9.52a2 2 0 0 1 1.8 1.1L21 9" /><path d="M12 3v6" /></svg>
                                                <span class="truncate">Kelas</span>
                                            </a>
                                        </li>
                                        @endif
                                        @if ($bisaTingkat)
                                        <li>
                                            <a
                                                href="{{ route('admin.tingkat.index') }}"
                                                @if (request()->routeIs('admin.tingkat.*')) aria-current="page" @endif
                                                class="flex h-9 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs"
                                            >
                                                <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2 2 7l10 5 10-5-10-5Z" /><path d="m2 17 10 5 10-5" /><path d="m2 12 10 5 10-5" /></svg>
                                                <span class="truncate">Tingkat</span>
                                            </a>
                                        </li>
                                        @endif
                                    </ul>
                                </li>
                                @endif

                                @if ($bisaWaliKelas)
                                <li>
                                    <a
                                        href="{{ route('admin.wali-kelas.index') }}"
                                        @if (request()->routeIs('admin.wali-kelas.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="m16 11 2 2 4-4" /></svg>
                                        <span class="truncate">Wali Kelas</span>
                                    </a>
                                </li>
                                @endif

                                @if ($bisaMapel)
                                <li>
                                    <a
                                        href="{{ route('admin.mata-pelajaran.index') }}"
                                        @if (request()->routeIs('admin.mata-pelajaran.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H19a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H6.5a1 1 0 0 1 0-5H20" /></svg>
                                        <span class="truncate">Mata Pelajaran</span>
                                    </a>
                                </li>
                                @endif

                                @if ($bisaGuruPengajar)
                                <li>
                                    <a
                                        href="{{ route('admin.guru-pengajar.index') }}"
                                        @if (request()->routeIs('admin.guru-pengajar.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" /><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" /></svg>
                                        <span class="truncate">Guru Pengajar</span>
                                    </a>
                                </li>
                                @endif

                                @if ($bisaJamPelajaran)
                                <li>
                                    <a
                                        href="{{ route('admin.jam-pelajaran.index') }}"
                                        @if (request()->routeIs('admin.jam-pelajaran.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="M12 6v6l4 2" /></svg>
                                        <span class="truncate">Jam Pelajaran</span>
                                    </a>
                                </li>
                                @endif

                                @if ($bisaJadwalPelajaran)
                                <li>
                                    <a
                                        href="{{ route('admin.jadwal-pelajaran.index') }}"
                                        @if (request()->routeIs('admin.jadwal-pelajaran.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2" /><path d="M16 2v4" /><path d="M8 2v4" /><path d="M3 10h18" /></svg>
                                        <span class="truncate">Jadwal Pelajaran</span>
                                    </a>
                                </li>
                                @endif

                                @if ($bisaCetakKartu)
                                <li>
                                    <a
                                        href="{{ route('admin.cetak-kartu-masal.index') }}"
                                        @if (request()->routeIs('admin.cetak-kartu-masal.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="13" x="3" y="3" rx="2"/><path d="M7 21h10"/><circle cx="9" cy="9" r="2"/><path d="M15 8h3"/><path d="M15 12h3"/></svg>
                                        <span class="truncate">Cetak Kartu Siswa</span>
                                    </a>
                                </li>
                                @endif

                                @if ($bisaNaikKelas)
                                <li>
                                    <a
                                        href="{{ route('admin.naik-kelas.index') }}"
                                        @if (request()->routeIs('admin.naik-kelas.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5" /><path d="m5 12 7-7 7 7" /></svg>
                                        <span class="truncate">Naik Kelas</span>
                                    </a>
                                </li>
                                @endif

                                @if ($bisaAlumni)
                                <li>
                                    <a
                                        href="{{ route('admin.alumni.index') }}"
                                        @if (request()->routeIs('admin.alumni.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 10v6M2 10l10-5 10 5-10 5z" /><path d="M6 12v5c3 3 9 3 12 0v-5" /></svg>
                                        <span class="truncate">Alumni</span>
                                    </a>
                                </li>
                                @endif

                            </ul>
                        </div>
                    @endif

                    @if ($bisaAbsensi && ! $tuUser->hasRole('guru'))
                        <span aria-hidden="true" class="my-2 block h-px w-full bg-white/20"></span>

                        <div data-menu="absensi" x-data="{ buka: true }">
                            <button
                                type="button"
                                id="sidebar-absensi-section"
                                @click="buka = !buka"
                                :aria-expanded="buka.toString()"
                                aria-controls="sidebar-absensi-menu"
                                class="flex h-10 w-full cursor-pointer items-center justify-between gap-2 rounded-lg px-2.5 text-[11px] font-semibold uppercase tracking-wider text-blue-200 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white"
                            >
                                <span class="flex items-center gap-2.5">
                                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8V6a2 2 0 0 1 2-2h2"/><path d="M16 4h2a2 2 0 0 1 2 2v2"/><path d="M20 16v2a2 2 0 0 1-2 2h-2"/><path d="M8 20H6a2 2 0 0 1-2-2v-2"/><path d="M8 8v8"/><path d="M16 8v8"/></svg>
                                    Absensi
                                </span>
                                <svg class="size-3.5 shrink-0 transition-transform duration-200" :class="{ 'rotate-180': ! buka }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <ul id="sidebar-absensi-menu" aria-labelledby="sidebar-absensi-section" x-show="buka" x-cloak class="flex flex-col gap-1">
                                @if ($bisaScan)
                                <li>
                                    <a
                                        href="{{ route('absensi.scan') }}"
                                        @if (request()->routeIs('absensi.scan*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8V6a2 2 0 0 1 2-2h2"/><path d="M16 4h2a2 2 0 0 1 2 2v2"/><path d="M20 16v2a2 2 0 0 1-2 2h-2"/><path d="M8 20H6a2 2 0 0 1-2-2v-2"/><path d="M8 8v8"/><path d="M16 8v8"/></svg>
                                        <span class="truncate">Scan Absensi</span>
                                    </a>
                                </li>
                                @endif
                                @if ($bisaManual)
                                <li>
                                    <a
                                        href="{{ route('absensi.manual') }}"
                                        @if (request()->routeIs('absensi.manual*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                        <span class="truncate">Absensi Manual</span>
                                    </a>
                                </li>
                                @endif
                                @if ($bisaKoreksi)
                                <li>
                                    <a
                                        href="{{ route('absensi.koreksi.index') }}"
                                        @if (request()->routeIs('absensi.koreksi.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                        <span class="truncate">Koreksi Absensi</span>
                                    </a>
                                </li>
                                @endif
                                @if ($bisaKoreksiMassal)
                                <li>
                                    <a
                                        href="{{ route('admin.koreksi-massal.index') }}"
                                        @if (request()->routeIs('admin.koreksi-massal.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                                        <span class="truncate">Koreksi Massal</span>
                                    </a>
                                </li>
                                @endif
                                @if ($bisaRekapitulasi)
                                <li data-menu="rekapitulasi" x-data="{ buka: true }">
                                    <button
                                        type="button"
                                        @click="buka = !buka"
                                        :aria-expanded="buka.toString()"
                                        class="flex h-10 w-full cursor-pointer items-center justify-between gap-2 rounded-lg px-2.5 text-[11px] font-semibold uppercase tracking-wider text-blue-200 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white"
                                    >
                                        <span>Rekapitulasi</span>
                                        <svg class="size-3.5 shrink-0 transition-transform duration-200" :class="{ 'rotate-180': ! buka }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                    </button>
                                    <ul x-show="buka" x-cloak class="mt-1 flex flex-col gap-1 pl-4">
                                        @if ($bisaRekap)
                                        <li>
                                            <a
                                                href="{{ route('admin.rekap.index') }}"
                                                @if (request()->routeIs('admin.rekap.*')) aria-current="page" @endif
                                                class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                            >
                                                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="M7 16v-4"/><path d="M12 16V8"/><path d="M17 16v-6"/></svg>
                                                <span class="truncate">Rekap Absensi</span>
                                            </a>
                                        </li>
                                        <li>
                                            <a
                                                href="{{ route('admin.rekap.guru.index') }}"
                                                @if (request()->routeIs('admin.rekap.guru.*')) aria-current="page" @endif
                                                class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                            >
                                                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                                                <span class="truncate">Rekap Guru</span>
                                            </a>
                                        </li>
                                        @endif
                                        @if ($bisaImportAbsensi)
                                        <li>
                                            <a
                                                href="{{ route('admin.absensi-import.index') }}"
                                                @if (request()->routeIs('admin.absensi-import.*')) aria-current="page" @endif
                                                class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                            >
                                                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
                                                <span class="truncate">Impor Absensi</span>
                                            </a>
                                        </li>
                                        @endif
                                    </ul>
                                </li>
                                @endif
                                @if ($bisaPengaturanLokasi)
                                <li data-menu="pengaturan">
                                    <a
                                        href="{{ route('admin.pengaturan-lokasi.index') }}"
                                        @if (request()->routeIs('admin.pengaturan-lokasi.*', 'admin.jadwal-harian.*', 'admin.kalender-libur.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Z"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.7 1.7 0 0 0-1.88-.34 1.7 1.7 0 0 0-1 1.55V21a2 2 0 1 1-4 0v-.09A1.7 1.7 0 0 0 9 19.4a1.7 1.7 0 0 0-1.88.34l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.7 1.7 0 0 0 4.63 15a1.7 1.7 0 0 0-1.55-1H3a2 2 0 1 1 0-4h.09A1.7 1.7 0 0 0 4.6 9a1.7 1.7 0 0 0-.34-1.88l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.7 1.7 0 0 0 9 4.63h.09A1.7 1.7 0 0 0 10 3.08V3a2 2 0 1 1 4 0v.09A1.7 1.7 0 0 0 15 4.6a1.7 1.7 0 0 0 1.88-.34l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.7 1.7 0 0 0 19.37 9v.09A1.7 1.7 0 0 0 20.92 10H21a2 2 0 1 1 0 4h-.09A1.7 1.7 0 0 0 19.4 15Z"/></svg>
                                        <span class="truncate">Pengaturan Absensi &amp; Jadwal</span>
                                    </a>
                                </li>
                                @endif
                            </ul>
                        </div>
                    @endif

                    @if ($bisaManajemenSurvey)
                        <span aria-hidden="true" class="my-2 block h-px w-full bg-white/20"></span>

                        <div>
                            <span id="sidebar-manajemen-survey-section" class="block px-2.5 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-blue-200">
                                Manajemen Survey
                            </span>
                            <ul aria-labelledby="sidebar-manajemen-survey-section" class="flex flex-col gap-1">
                                @if ($bisaSurvey)
                                <li>
                                    <a
                                        href="{{ route('admin.survey.index') }}"
                                        @if (request()->routeIs('admin.survey.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="8" height="4" x="8" y="2" rx="1" ry="1" /><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" /><path d="M12 11h4" /><path d="M12 16h4" /><path d="M8 11h.01" /><path d="M8 16h.01" /></svg>
                                        <span class="truncate">Data Survey</span>
                                    </a>
                                </li>
                                @endif
                                @if ($bisaKategoriSurvey)
                                <li>
                                    <a
                                        href="{{ route('admin.kategori-survey.index') }}"
                                        @if (request()->routeIs('admin.kategori-survey.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z" /><path d="M7 7h.01" /></svg>
                                        <span class="truncate">Kategori Survey</span>
                                    </a>
                                </li>
                                @endif
                                @if ($bisaPertanyaanSurvey)
                                <li>
                                    <a
                                        href="{{ route('admin.pertanyaan-survey.index') }}"
                                        @if (request()->routeIs('admin.pertanyaan-survey.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3" /><path d="M12 17h.01" /></svg>
                                        <span class="truncate">Pertanyaan Survey</span>
                                    </a>
                                </li>
                                @endif
                                @if ($bisaHasilSurvey)
                                <li>
                                    <a
                                        href="{{ route('admin.hasil-survey.index') }}"
                                        @if (request()->routeIs('admin.hasil-survey.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18" /><path d="M7 16v-4" /><path d="M12 16V8" /><path d="M17 16v-6" /></svg>
                                        <span class="truncate">Hasil Survey</span>
                                    </a>
                                </li>
                                @endif
                            </ul>
                        </div>
                    @endif

                    @if (Auth::user()->hasRole('guru') && $bisaAbsensi)
                        <span aria-hidden="true" class="my-2 block h-px w-full bg-white/20"></span>

                        <div>
                            <span id="sidebar-guru-absensi-section" class="block px-2.5 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-blue-200">
                                Absensi
                            </span>
                            <ul aria-labelledby="sidebar-guru-absensi-section" class="flex flex-col gap-1">
                                @if ($bisaScan)
                                <li>
                                    <a
                                        href="{{ route('absensi.scan') }}"
                                        @if (request()->routeIs('absensi.scan*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8V6a2 2 0 0 1 2-2h2"/><path d="M16 4h2a2 2 0 0 1 2 2v2"/><path d="M20 16v2a2 2 0 0 1-2 2h-2"/><path d="M8 20H6a2 2 0 0 1-2-2v-2"/><path d="M8 8v8"/><path d="M16 8v8"/></svg>
                                        <span class="truncate">Scan Absensi</span>
                                    </a>
                                </li>
                                @endif
                                <li>
                                    <a
                                        href="{{ route('guru.absensi.index') }}"
                                        @if (request()->routeIs('guru.absensi.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M9 16h6"/></svg>
                                        <span class="truncate">Absen Mandiri</span>
                                    </a>
                                </li>
                                @if ($bisaManual)
                                <li>
                                    <a
                                        href="{{ route('absensi.manual') }}"
                                        @if (request()->routeIs('absensi.manual*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                        <span class="truncate">Absensi Manual</span>
                                    </a>
                                </li>
                                @endif
                                @if ($bisaKoreksi)
                                <li>
                                    <a
                                        href="{{ route('absensi.koreksi.index') }}"
                                        @if (request()->routeIs('absensi.koreksi.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                        <span class="truncate">Koreksi Absensi</span>
                                    </a>
                                </li>
                                @endif
                                @if ($bisaKoreksiMassal)
                                <li>
                                    <a
                                        href="{{ route('admin.koreksi-massal.index') }}"
                                        @if (request()->routeIs('admin.koreksi-massal.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                                        <span class="truncate">Koreksi Massal</span>
                                    </a>
                                </li>
                                @endif
                                @if ($bisaImportAbsensi)
                                <li>
                                    <a
                                        href="{{ route('admin.absensi-import.index') }}"
                                        @if (request()->routeIs('admin.absensi-import.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
                                        <span class="truncate">Impor Absensi</span>
                                    </a>
                                </li>
                                @endif
                                @if ($bisaRekap)
                                <li>
                                    <a
                                        href="{{ route('admin.rekap.index') }}"
                                        @if (request()->routeIs('admin.rekap.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="M7 16v-4"/><path d="M12 16V8"/><path d="M17 16v-6"/></svg>
                                        <span class="truncate">Rekap Absensi</span>
                                    </a>
                                </li>
                                @endif
                                @if ($bisaRekap)
                                <li>
                                    <a
                                        href="{{ route('admin.rekap.tendik.index') }}"
                                        @if (request()->routeIs('admin.rekap.tendik.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="M7 16v-4"/><path d="M12 16V8"/><path d="M17 16v-6"/></svg>
                                        <span class="truncate">Rekap Tendik</span>
                                    </a>
                                </li>
                                @endif
                            </ul>
                        </div>
                    @endif

                    @if (Auth::user()->hasRole('tendik'))
                        <span aria-hidden="true" class="my-2 block h-px w-full bg-white/20"></span>

                        <div>
                            <span id="sidebar-tendik-absensi-section" class="block px-2.5 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-blue-200">
                                Absensi
                            </span>
                            <ul aria-labelledby="sidebar-tendik-absensi-section" class="flex flex-col gap-1">
                                @if ($bisaScan)
                                <li>
                                    <a
                                        href="{{ route('absensi.scan') }}"
                                        @if (request()->routeIs('absensi.scan*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8V6a2 2 0 0 1 2-2h2"/><path d="M16 4h2a2 2 0 0 1 2 2v2"/><path d="M20 16v2a2 2 0 0 1-2 2h-2"/><path d="M8 20H6a2 2 0 0 1-2-2v-2"/><path d="M8 8v8"/><path d="M16 8v8"/></svg>
                                        <span class="truncate">Scan Absensi</span>
                                    </a>
                                </li>
                                @endif
                                <li>
                                    <a
                                        href="{{ route('tendik.absensi.index') }}"
                                        @if (request()->routeIs('tendik.absensi.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M9 16h6"/></svg>
                                        <span class="truncate">Absen Mandiri</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    @endif

                    @if ($isWaliKelasAktif)
                        <span aria-hidden="true" class="my-2 block h-px w-full bg-white/20"></span>

                        <div>
                            <span id="sidebar-guru-wali-section" class="block px-2.5 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-blue-200">
                                Wali Kelas
                            </span>
                            <ul aria-labelledby="sidebar-guru-wali-section" class="flex flex-col gap-1">
                                <li>
                                    <a
                                        href="{{ route('guru.wali-kelas.survey') }}"
                                        @if (request()->routeIs('guru.wali-kelas.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18" /><path d="M7 16v-4" /><path d="M12 16V8" /><path d="M17 16v-6" /></svg>
                                        <span class="truncate">Survey Siswa</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    @endif

                    @if ($bisaPortalSiswa)
                        <span aria-hidden="true" class="my-2 block h-px w-full bg-white/20"></span>

                        <div>
                            <span id="sidebar-siswa-akademik-section" class="block px-2.5 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-blue-200">
                                Portal Siswa
                            </span>
                            <ul aria-labelledby="sidebar-siswa-akademik-section" class="flex flex-col gap-1">
                                <li>
                                    <a
                                        href="{{ route('siswa.absensi') }}"
                                        @if (request()->routeIs('siswa.absensi*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/><path d="m9 16 2 2 4-4"/></svg>
                                        <span class="truncate">Absensi Saya</span>
                                    </a>
                                </li>
                                <li>
                                    <a
                                        href="{{ route('siswa.absensi.riwayat') }}"
                                        @if (request()->routeIs('siswa.absensi.riwayat')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                                        <span class="truncate">Riwayat Absensi</span>
                                    </a>
                                </li>
                                <li>
                                    <a
                                        href="{{ route('siswa.data.show') }}"
                                        @if (request()->routeIs('siswa.data.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 20a6 6 0 0 0-12 0" /><circle cx="12" cy="10" r="4" /><circle cx="12" cy="12" r="10" /></svg>
                                        <span class="truncate">Data Siswa</span>
                                    </a>
                                </li>
                                <li>
                                    <a
                                        href="{{ route('siswa.berkas.index') }}"
                                        @if (request()->routeIs('siswa.berkas.*')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" /><path d="M14 2v4a2 2 0 0 0 2 2h4" /><path d="M12 18v-6" /><path d="m9 15 3-3 3 3" /></svg>
                                        <span class="truncate">Berkas Siswa</span>
                                    </a>
                                </li>
                                <li>
                                    <a
                                        href="{{ route('siswa.survey.index') }}"
                                        @if (request()->routeIs('siswa.survey.index', 'siswa.survey.start')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="8" height="4" x="8" y="2" rx="1" ry="1" /><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" /><path d="M12 11h4" /><path d="M12 16h4" /><path d="M8 11h.01" /><path d="M8 16h.01" /></svg>
                                        <span class="truncate">Mulai Survey</span>
                                    </a>
                                </li>
                                <li>
                                    <a
                                        href="{{ route('siswa.survey.riwayat') }}"
                                        @if (request()->routeIs('siswa.survey.riwayat')) aria-current="page" @endif
                                        class="flex h-10 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-blue-100 transition-colors duration-150 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white aria-[current=page]:bg-white aria-[current=page]:text-blue-800 aria-[current=page]:shadow-xs lg:h-9"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="M12 6v6l4 2" /></svg>
                                        <span class="truncate">Riwayat Survey</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    @endif
                </nav>
            </aside>

            <!-- Mobile Scrim -->
            <div
                x-show="sidebarOpen"
                x-cloak
                @click="sidebarOpen = false"
                x-transition:enter="transition-opacity duration-300 ease-out"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition-opacity duration-200 ease-in"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-md lg:hidden"
            ></div>

            <!-- Main Column -->
            <div class="flex min-w-0 flex-1 flex-col bg-slate-50">
                <header class="sticky top-0 z-30 flex h-14 shrink-0 items-center gap-2 border-b border-slate-200 bg-white/95 px-3 shadow-xs backdrop-blur-md sm:px-4 lg:px-5">
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        aria-label="Menu"
                        :aria-expanded="sidebarOpen.toString()"
                        aria-controls="tu-sidebar"
                        class="-ml-1 inline-flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-lg text-blue-800 transition-colors duration-150 hover:bg-blue-50 hover:text-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-800 lg:hidden"
                    >
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16" /><path d="M4 12h16" /><path d="M4 19h16" /></svg>
                    </button>

                    <nav aria-label="Breadcrumb" class="min-w-0">
                        <ol class="flex items-center gap-1.5 text-sm">
                            <li class="hidden items-center gap-1.5 sm:flex">
                                <a href="{{ route(Auth::user()->dashboardRouteName()) }}" class="rounded-sm whitespace-nowrap text-slate-500 transition-colors duration-150 hover:text-blue-800">
                                    TU SMPN 3 Cipatat
                                </a>
                                <svg class="size-3.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                            </li>
                            <li class="min-w-0">
                                <span aria-current="page" class="block truncate font-medium text-blue-800">
                                    {{ $breadcrumb ?? 'Dashboard' }}
                                </span>
                            </li>
                        </ol>
                    </nav>

                    <div class="ml-auto flex items-center gap-3">
                        @if (Auth::user()->hasRole('siswa'))
                            <a
                                href="{{ route(Auth::user()->dashboardRouteName()) }}"
                                aria-label="Buka dashboard"
                                title="Dashboard"
                                class="inline-flex size-9 cursor-pointer items-center justify-center rounded-lg text-blue-800 transition-all duration-150 hover:scale-105 hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-800"
                            >
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 10 9-7 9 7v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V10Z"/><path d="M9 22V12h6v10"/></svg>
                            </a>
                            <a
                                href="{{ route('siswa.data.show') }}"
                                aria-label="Buka profil siswa"
                                title="Profil Siswa"
                                class="inline-flex size-9 cursor-pointer items-center justify-center rounded-lg text-blue-800 transition-all duration-150 hover:scale-105 hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-800"
                            >
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 0 0-16 0"/></svg>
                            </a>
                        @endif

                        <button
                            type="button"
                            @click="bukaPalette()"
                            aria-label="Cari menu"
                            class="inline-flex size-9 cursor-pointer items-center justify-center rounded-lg text-blue-800 transition-colors duration-150 hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-800 md:hidden"
                        >
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34" /><circle cx="11" cy="11" r="8" /></svg>
                        </button>

                        <button
                            type="button"
                            @click="bukaPalette()"
                            aria-label="Cari menu"
                            class="hidden h-9 w-56 cursor-pointer items-center gap-2 rounded-lg bg-slate-50 px-3 text-sm text-slate-500 ring-1 ring-inset ring-slate-200 transition-colors duration-150 hover:bg-white hover:ring-blue-300 md:inline-flex"
                        >
                            <svg class="size-4 text-blue-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34" /><circle cx="11" cy="11" r="8" /></svg>
                            <span class="grow text-left">Cari menu...</span>
                            <kbd aria-hidden="true" class="rounded-sm border border-slate-200 bg-white px-1 font-mono text-[11px] font-medium text-blue-800">Ctrl K</kbd>
                        </button>

                        <!-- Topbar User Dropdown (Hanya Foto Profil & Username) -->
                        <div class="relative" @click.outside="accountOpen = false">
                            <button
                                type="button"
                                id="topbar-user-menu-button"
                                @click="accountOpen = !accountOpen"
                                :aria-expanded="accountOpen.toString()"
                                aria-controls="topbar-user-menu"
                                class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm font-medium text-slate-800 transition-colors duration-150 hover:bg-blue-50 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-800"
                            >
                                @if (Auth::user()->avatarUrl())
                                    <img
                                        src="{{ Auth::user()->avatarThumbUrl() }}"
                                        alt="{{ Auth::user()->name }}"
                                        width="32"
                                        height="32"
                                        decoding="async"
                                        class="size-8 shrink-0 rounded-full object-cover ring-2 ring-blue-100"
                                    />
                                @else
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-blue-800 text-xs font-semibold text-white ring-2 ring-blue-100">
                                        {{ Auth::user()->initials() }}
                                    </span>
                                @endif
                                <span class="hidden max-w-36 truncate sm:block">{{ Auth::user()->name }}</span>
                                <svg class="size-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                            </button>

                            <div
                                id="topbar-user-menu"
                                x-show="accountOpen"
                                x-cloak
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 scale-95"
                                x-transition:enter-end="opacity-100 scale-100"
                                x-transition:leave="transition ease-in duration-100"
                                x-transition:leave-start="opacity-100 scale-100"
                                x-transition:leave-end="opacity-0 scale-95"
                                class="absolute right-0 z-30 mt-2 w-48 origin-top-right rounded-xl bg-white p-1.5 text-slate-800 shadow-lg ring-1 ring-slate-200"
                            >
                                <a href="{{ route('profile.edit') }}" class="flex h-9 items-center gap-2 rounded-lg px-2.5 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-blue-50 hover:text-blue-800">
                                    <svg class="size-4 text-blue-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="5" /><path d="M20 21a8 8 0 0 0-16 0" /></svg>
                                    <span>Profile</span>
                                </a>

                                <a href="{{ route('profile.edit') }}#settings-password" class="flex h-9 items-center gap-2 rounded-lg px-2.5 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-blue-50 hover:text-blue-800">
                                    <svg class="size-4 text-blue-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.671 4.136a2.34 2.34 0 0 1 4.659 0 2.34 2.34 0 0 0 3.319 1.915 2.34 2.34 0 0 1 2.33 4.033 2.34 2.34 0 0 0 0 3.831 2.34 2.34 0 0 1-2.33 4.033 2.34 2.34 0 0 0-3.319 1.915 2.34 2.34 0 0 1-4.659 0 2.34 2.34 0 0 0-3.32-1.915 2.34 2.34 0 0 1-2.33-4.033 2.34 2.34 0 0 0 0-3.831A2.34 2.34 0 0 1 6.35 6.051a2.34 2.34 0 0 0 3.319-1.915" /><circle cx="12" cy="12" r="3" /></svg>
                                    <span>Setting</span>
                                </a>

                                <div class="my-1 h-px bg-slate-200"></div>

                                <form id="topbar-logout-form" method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="flex h-9 w-full cursor-pointer items-center gap-2 rounded-lg px-2.5 text-sm font-medium text-red-600 transition-colors duration-150 hover:bg-red-50">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m16 17 5-5-5-5" /><path d="M21 12H9" /><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" /></svg>
                                        <span>Logout</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </header>

                <main class="w-full flex-1 px-3 py-4 sm:px-4 lg:px-5 lg:py-5">
                    @isset($header)
                        <div class="mb-4">
                            {{ $header }}
                        </div>
                    @endisset

                    <div class="tu-masuk">
                        {{ $slot }}
                    </div>
                </main>
            </div>

            <!-- Command Palette -->
            <div
                x-show="palette"
                x-cloak
                @click.self="tutupPalette()"
                @keydown.tab="trapFokus($event)"
                x-transition:enter="transition-opacity duration-150 ease-out"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition-opacity duration-100 ease-in"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 z-[120] flex items-center justify-center overflow-y-auto bg-slate-950/65 p-4 backdrop-blur-xl sm:p-6"
                role="dialog"
                aria-modal="true"
                aria-label="Pencarian menu dan navigasi cepat"
            >
                <div
                    x-ref="palettePanel"
                    class="flex max-h-[min(82vh,40rem)] w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-200/80"
                >
                    <div class="shrink-0 border-b border-slate-200 bg-slate-50/60 px-3 py-3 sm:px-4">
                        <div class="flex items-center gap-2.5 rounded-xl bg-white px-3.5 ring-1 ring-inset ring-slate-200 transition duration-150 focus-within:ring-2 focus-within:ring-blue-800">
                            <svg class="size-4 shrink-0 text-blue-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34"/><circle cx="11" cy="11" r="8"/></svg>
                            <input
                                x-ref="cariMenu"
                                id="palette-input"
                                x-model="cariMenu"
                                @input="cariMenu = $event.target.value; perbaruiHasil($event.target.value)"
                                @keydown.arrow-down.prevent="pindahPilihan(1)"
                                @keydown.arrow-up.prevent="pindahPilihan(-1)"
                                @keydown.enter.prevent="pilihMenu(hasil[indeks])"
                                type="text"
                                role="combobox"
                                aria-label="Cari menu"
                                aria-controls="palette-hasil"
                                aria-expanded="true"
                                aria-autocomplete="list"
                                :aria-activedescendant="hasil[indeks] ? 'palette-opsi-' + indeks : false"
                                autocomplete="off"
                                autocapitalize="off"
                                spellcheck="false"
                                maxlength="100"
                                placeholder="Cari menu, halaman, atau fitur..."
                                class="h-12 w-full appearance-none border-0 bg-transparent p-0 text-sm text-slate-900 outline-none placeholder:text-slate-400 focus:outline-none focus:ring-0"
                            />
                            <button type="button" @click="tutupPalette()" class="inline-flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-slate-400 transition-colors duration-150 hover:bg-slate-100 hover:text-slate-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-800" aria-label="Tutup pencarian">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain p-2.5 sm:p-3">
                        <div x-show="! adaPencarian && aksesCepat.length > 0" class="mb-2.5">
                            <p class="px-1 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Akses Cepat</p>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="item in aksesCepat" :key="'cepat-' + item.href">
                                    <button
                                        type="button"
                                        @click="pilihMenu(item)"
                                        class="group inline-flex h-8 max-w-full cursor-pointer items-center gap-1.5 rounded-full bg-slate-50 px-2.5 text-xs font-medium text-slate-700 ring-1 ring-inset ring-slate-200/80 transition-colors duration-150 hover:bg-blue-50 hover:text-blue-800 hover:ring-blue-800/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                                    >
                                        <svg class="size-3.5 shrink-0 text-blue-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
                                        <span class="truncate" x-text="item.label"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div x-show="hasil.length > 0">
                            <div class="flex items-center justify-between px-1 pb-1.5">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400" x-text="adaPencarian ? 'Hasil Pencarian' : 'Semua Menu'"></p>
                                <span class="text-[11px] tabular-nums text-slate-400" x-text="(totalHasil > hasil.length ? 'Menampilkan ' + hasil.length + ' dari ' + totalHasil : totalHasil + ' menu')"></span>
                            </div>
                            <div id="palette-hasil" role="listbox" aria-label="Daftar menu" class="space-y-0.5">
                                <template x-for="(item, i) in hasil" :key="item.href">
                                    <button
                                        type="button"
                                        :id="'palette-opsi-' + i"
                                        tabindex="-1"
                                        role="option"
                                        :aria-selected="i === indeks ? 'true' : 'false'"
                                        @click="pilihMenu(item)"
                                        @mouseenter="indeks = i"
                                        :class="i === indeks ? 'bg-blue-50 text-blue-800 ring-blue-800/15' : 'text-slate-700 hover:bg-slate-50 ring-transparent'"
                                        class="flex min-h-10 w-full cursor-pointer items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-left text-sm font-medium ring-1 ring-inset transition-colors duration-150"
                                    >
                                        <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-white ring-1 ring-inset ring-slate-200/80 transition-colors duration-150" :class="i === indeks ? 'text-blue-800 ring-blue-800/15' : 'text-slate-500'">
                                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                                        </span>
                                        <span class="min-w-0 flex-1 truncate" x-text="item.label"></span>
                                        <span class="hidden shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500 sm:inline-flex" x-text="item.kategori"></span>
                                        <svg x-show="i === indeks" class="size-3.5 shrink-0 text-blue-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div x-show="adaPencarian && hasil.length === 0" class="px-4 py-10 text-center">
                            <div class="mx-auto flex size-11 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34"/><circle cx="11" cy="11" r="8"/><path d="M8 11h6"/></svg>
                            </div>
                            <p class="mt-3 text-sm font-medium text-slate-700">Menu tidak ditemukan</p>
                            <p class="mt-1 text-xs text-slate-500">Coba kata kunci lain atau periksa ejaan pencarian.</p>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50 px-4 py-2.5 text-[11px] text-slate-500 sm:px-5">
                        <span class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span class="inline-flex items-center gap-1">
                                <kbd class="rounded border border-slate-200 bg-white px-1 font-mono">↑</kbd>
                                <kbd class="rounded border border-slate-200 bg-white px-1 font-mono">↓</kbd>
                                navigasi
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <kbd class="rounded border border-slate-200 bg-white px-1 font-mono">Enter</kbd>
                                buka
                            </span>
                            <span class="hidden items-center gap-1 sm:inline-flex">
                                <kbd class="rounded border border-slate-200 bg-white px-1 font-mono">Esc</kbd>
                                tutup
                            </span>
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <kbd class="rounded border border-slate-200 bg-white px-1 font-mono">Ctrl</kbd>
                            <span>+</span>
                            <kbd class="rounded border border-slate-200 bg-white px-1 font-mono">K</kbd>
                        </span>
                    </div>
                </div>
            </div>

        </div>

        <x-toast-alerts />

        <script>
            document.getElementById('topbar-logout-form')?.addEventListener('submit', function (event) {
                const form = this;

                if (typeof window.Swal !== 'function') {
                    return;
                }

                event.preventDefault();

                window.Swal.fire({
                    title: 'Konfirmasi Logout',
                    text: 'Apakah Anda yakin ingin keluar dari sistem?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#1e40af',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, Logout',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                }).then(function (result) {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        </script>
    </body>
</html>
