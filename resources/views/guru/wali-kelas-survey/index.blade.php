<x-app-layout>
    <x-slot name="breadcrumb">Survey Siswa Wali Kelas</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">
                    Survey Siswa{{ $selectedKelas ? ' — Kelas '.$selectedKelas->nama_kelas : '' }}
                </h1>
                <p class="mt-1 text-sm text-slate-600">Pantau siswa yang sudah mengisi survey, yang belum mengisi, dan akumulasi poin mereka.</p>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-800 ring-1 ring-inset ring-blue-800/20">
                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2" /><path d="M16 2v4" /><path d="M8 2v4" /><path d="M3 10h18" /></svg>
                <span>Periode : {{ $periodeLabel }}</span>
            </span>
        </div>
    </x-slot>

    @if (! $selectedKelas)
        <div class="rounded-xl bg-white p-8 text-center shadow-xs ring-1 ring-slate-200/80">
            <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M22 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" /></svg>
            </div>
            <h2 class="mt-3 text-base font-semibold text-slate-900">Belum Ditugaskan sebagai Wali Kelas</h2>
            <p class="mt-1 text-sm text-slate-500">Akun guru Anda belum memiliki penugasan kelas aktif sebagai wali kelas.</p>
        </div>
    @else
        <!-- Summary Cards -->
        <div class="mb-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80">
                <p class="text-xs font-medium text-slate-500">Total Siswa</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900 tabular-nums">{{ $summary['total_siswa'] }}</p>
            </div>
            <div class="rounded-xl bg-white p-4 shadow-xs ring-1 ring-emerald-200/80">
                <p class="text-xs font-medium text-emerald-700">Sudah Mengisi</p>
                <p class="mt-1 text-2xl font-semibold text-emerald-700 tabular-nums">{{ $summary['sudah_mengisi'] }}</p>
            </div>
            <div class="rounded-xl bg-white p-4 shadow-xs ring-1 ring-red-200/80">
                <p class="text-xs font-medium text-red-600">Belum Mengisi</p>
                <p class="mt-1 text-2xl font-semibold text-red-600 tabular-nums">{{ $summary['belum_mengisi'] }}</p>
            </div>
            <div class="rounded-xl bg-white p-4 shadow-xs ring-1 ring-blue-200/80">
                <p class="text-xs font-medium text-blue-800">Akumulasi Poin Kelas</p>
                <p class="mt-1 text-2xl font-semibold text-blue-800 tabular-nums">{{ $summary['total_poin'] }}</p>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <!-- Filter Toolbar -->
            <form method="GET" action="{{ route('guru.wali-kelas.survey') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                    @if ($assignedWali->count() > 1)
                        <div class="sm:w-40">
                            <select
                                name="kelas_id"
                                aria-label="Pilih kelas"
                                onchange="this.form.submit()"
                                class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                            >
                                @foreach ($assignedWali as $waliItem)
                                    <option value="{{ $waliItem->kelas_id }}" @selected($selectedKelas->id === $waliItem->kelas_id)>
                                        Kelas {{ $waliItem->kelas->nama_kelas }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="relative flex-1 sm:max-w-xs">
                        <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34" /><circle cx="11" cy="11" r="8" /></svg>
                        <input
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Cari nama siswa..."
                            aria-label="Cari nama siswa"
                            class="block h-9 w-full rounded-lg border-0 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        />
                    </div>

                    <div class="sm:w-44">
                        <input
                            type="month"
                            name="periode"
                            value="{{ $periode }}"
                            aria-label="Pilih periode bulan dan tahun"
                            onchange="this.form.submit()"
                            class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        />
                    </div>

                    <div class="sm:w-48">
                        <select
                            name="survey_id"
                            aria-label="Filter survey"
                            onchange="this.form.submit()"
                            class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        >
                            <option value="">Semua Survey</option>
                            @foreach ($surveys as $surveyOption)
                                <option value="{{ $surveyOption->id }}" @selected((string) $selectedSurveyId === (string) $surveyOption->id)>
                                    {{ $surveyOption->judul }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:w-44">
                        <select
                            name="status"
                            aria-label="Filter status pengisian"
                            onchange="this.form.submit()"
                            class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        >
                            <option value="">Semua Status</option>
                            <option value="sudah" @selected($statusFilter === 'sudah')>Sudah Mengisi</option>
                            <option value="belum" @selected($statusFilter === 'belum')>Belum Mengisi</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="submit"
                            class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900"
                        >
                            Tampilkan
                        </button>

                        @if ($search !== '' || $selectedSurveyId !== '' || $statusFilter !== '')
                            <a
                                href="{{ route('guru.wali-kelas.survey', ['kelas_id' => $selectedKelas->id, 'periode' => $periode]) }}"
                                class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                            >
                                Reset
                            </a>
                        @endif
                    </div>
                </div>
            </form>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm whitespace-nowrap">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                        <tr>
                            <th scope="col" class="py-3 pr-4 pl-4 sm:pl-5">No</th>
                            <th scope="col" class="px-4 py-3">Nama Siswa</th>
                            <th scope="col" class="px-4 py-3 text-center">Status Survey</th>
                            <th scope="col" class="px-4 py-3 text-center">Jumlah Hari Mengisi</th>
                            <th scope="col" class="px-4 py-3 text-center">Akumulasi Poin</th>
                            <th scope="col" class="py-3 pr-4 pl-4 text-center sm:pr-5">Persentase Nilai (%)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($studentRows as $row)
                            @php
                                $sudah = $row['sudah_mengisi'];
                                $poin = $row['total_poin'];
                                $persen = $row['persen_nilai'];
                            @endphp
                            <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                                <td class="py-3 pr-4 pl-4 font-medium tabular-nums sm:pl-5 {{ $sudah ? 'text-slate-600' : 'text-red-600' }}">
                                    {{ $loop->iteration }}
                                </td>
                                <td class="px-4 py-3 font-medium uppercase text-slate-900">
                                    {{ $row['student']->nama }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if ($sudah)
                                        <span class="inline-flex items-center rounded-full bg-emerald-600 px-3 py-0.5 text-xs font-semibold text-white">
                                            Sudah Mengisi
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-red-500 px-3 py-0.5 text-xs font-semibold text-white">
                                            Belum Mengisi
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center text-slate-700 tabular-nums">
                                    {{ $row['jumlah_hari'] }} Hari
                                </td>
                                <td class="px-4 py-3 text-center font-semibold tabular-nums {{ $poin === 0 ? 'text-red-600' : 'text-blue-800' }}">
                                    {{ $poin }} Poin
                                </td>
                                <td class="py-3 pr-4 pl-4 text-center sm:pr-5">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums {{ $persen >= 75 ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20' : 'bg-blue-50 text-blue-800 ring-1 ring-inset ring-blue-800/20' }}">
                                        {{ $persen }}%
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Tidak ada data siswa yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-app-layout>
