<x-app-layout>
    <x-slot name="breadcrumb">Detail Hasil Survey</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">
                    Detail Hasil Survey — Kelas {{ $kelas->nama_kelas }}
                </h1>
                <div class="mt-1.5 flex flex-wrap items-center gap-2 text-sm text-slate-600">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-800 ring-1 ring-inset ring-blue-800/20">
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2" /><path d="M16 2v4" /><path d="M8 2v4" /><path d="M3 10h18" /></svg>
                        <span>Periode : {{ $periodeLabel }}</span>
                    </span>
                    @if ($selectedSurvey)
                        <span class="text-xs text-slate-500">Survey: <span class="font-medium text-slate-800">{{ $selectedSurvey->judul }}</span></span>
                    @endif
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('admin.hasil-survey.show.export-excel', array_filter(['kelas' => $kelas, 'periode' => $periode, 'survey_id' => $selectedSurveyId !== '' ? $selectedSurveyId : null, 'search' => $search !== '' ? $search : null])) }}"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="7 10 12 15 17 10" /><line x1="12" x2="12" y1="15" y2="3" /></svg>
                    <span>Export Excel</span>
                </a>
                <a
                    href="{{ route('admin.hasil-survey.show.export-pdf', array_filter(['kelas' => $kelas, 'periode' => $periode, 'survey_id' => $selectedSurveyId !== '' ? $selectedSurveyId : null, 'search' => $search !== '' ? $search : null])) }}"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" /><path d="M14 2v4a2 2 0 0 0 2 2h4" /><path d="M12 18v-6" /><path d="m9 15 3 3 3-3" /></svg>
                    <span>Export PDF</span>
                </a>
                <a
                    href="{{ route('admin.hasil-survey.index', array_filter(['periode' => $periode, 'survey_id' => $selectedSurveyId !== '' ? $selectedSurveyId : null])) }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                    <span>Kembali</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
        <!-- Filter Toolbar -->
        <form method="GET" action="{{ route('admin.hasil-survey.show', $kelas) }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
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

                <div class="sm:w-52">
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

                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900"
                    >
                        Tampilkan
                    </button>

                    @if ($search !== '' || $selectedSurveyId !== '')
                        <a
                            href="{{ route('admin.hasil-survey.show', ['kelas' => $kelas, 'periode' => $periode]) }}"
                            class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            <p class="text-xs text-slate-500 tabular-nums">
                Total: <span class="font-semibold text-slate-800">{{ $studentRows->count() }}</span> siswa
            </p>
        </form>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                    <tr>
                        <th scope="col" class="py-3 pr-4 pl-4 sm:pl-5">No</th>
                        <th scope="col" class="px-4 py-3">Nama Siswa</th>
                        <th scope="col" class="px-4 py-3 text-center">Status Pengerjaan</th>
                        <th scope="col" class="px-4 py-3 text-center">Jumlah Hari Mengisi</th>
                        <th scope="col" class="px-4 py-3 text-center">Total Nilai Diperoleh</th>
                        <th scope="col" class="py-3 pr-4 pl-4 text-center sm:pr-5">Persentase Nilai (%)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($studentRows as $row)
                        @php
                            $student = $row['student'];
                            $sudah = $row['sudah_mengerjakan'];
                            $totalNilai = $row['total_nilai'];
                            $persenNilai = $row['persen_nilai'];
                        @endphp
                        <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                            <td class="py-3 pr-4 pl-4 font-medium tabular-nums sm:pl-5 {{ $sudah ? 'text-slate-600' : 'text-red-600' }}">
                                {{ $loop->iteration }}
                            </td>
                            <td class="px-4 py-3 font-medium uppercase text-slate-900">
                                {{ $student->nama }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($sudah)
                                    <span class="inline-flex items-center rounded-full bg-emerald-600 px-3 py-0.5 text-xs font-semibold text-white">
                                        Sudah Mengerjakan
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-red-500 px-3 py-0.5 text-xs font-semibold text-white">
                                        Belum Mengerjakan
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center text-slate-700 tabular-nums">
                                {{ $row['jumlah_hari'] }} Hari
                            </td>
                            <td class="px-4 py-3 text-center font-semibold tabular-nums {{ $totalNilai === 0 ? 'text-red-600' : 'text-slate-900' }}">
                                {{ $totalNilai }}
                            </td>
                            <td class="py-3 pr-4 pl-4 text-center sm:pr-5">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums {{ $persenNilai >= 75 ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20' : 'bg-blue-50 text-blue-800 ring-1 ring-inset ring-blue-800/20' }}">
                                    {{ $persenNilai }}%
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">
                                Belum ada data siswa pada kelas ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
