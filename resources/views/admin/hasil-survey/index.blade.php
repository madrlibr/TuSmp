<x-app-layout>
    <x-slot name="breadcrumb">Hasil Survey</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Hasil Survey</h1>
                <p class="mt-1 text-sm text-slate-600">Rekap partisipasi dan pencapaian nilai survey per kelas.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-800 ring-1 ring-inset ring-blue-800/20">
                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2" /><path d="M16 2v4" /><path d="M8 2v4" /><path d="M3 10h18" /></svg>
                    <span>Periode : {{ $periodeLabel }}</span>
                </span>
                <a
                    href="{{ route('admin.hasil-survey.export-excel', array_filter(['periode' => $periode, 'survey_id' => $selectedSurveyId !== '' ? $selectedSurveyId : null, 'search' => $search !== '' ? $search : null])) }}"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="7 10 12 15 17 10" /><line x1="12" x2="12" y1="15" y2="3" /></svg>
                    <span>Export Excel</span>
                </a>
                <a
                    href="{{ route('admin.hasil-survey.export-pdf', array_filter(['periode' => $periode, 'survey_id' => $selectedSurveyId !== '' ? $selectedSurveyId : null, 'search' => $search !== '' ? $search : null])) }}"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" /><path d="M14 2v4a2 2 0 0 0 2 2h4" /><path d="M12 18v-6" /><path d="m9 15 3 3 3-3" /></svg>
                    <span>Export PDF</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
        <!-- Search & Filter Toolbar -->
        <form method="GET" action="{{ route('admin.hasil-survey.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                <div class="relative flex-1 sm:max-w-xs">
                    <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34" /><circle cx="11" cy="11" r="8" /></svg>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari nama kelas..."
                        aria-label="Cari nama kelas"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    />
                </div>

                <div class="sm:w-44">
                    <label for="hasil-survey-periode" class="sr-only">Periode</label>
                    <input
                        id="hasil-survey-periode"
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
                            href="{{ route('admin.hasil-survey.index', ['periode' => $periode]) }}"
                            class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            <p class="text-xs text-slate-500 tabular-nums">
                Total: <span class="font-semibold text-slate-800">{{ $kelasList->total() }}</span> kelas
            </p>
        </form>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                    <tr>
                        <th scope="col" class="py-3 pr-4 pl-4 sm:pl-5">No</th>
                        <th scope="col" class="px-4 py-3">Nama Kelas</th>
                        <th scope="col" class="px-4 py-3 text-center">Total Siswa</th>
                        <th scope="col" class="px-4 py-3 text-center">Siswa Mengerjakan</th>
                        <th scope="col" class="px-4 py-3 text-center">% Pengerjaan (Keaktifan)</th>
                        <th scope="col" class="px-4 py-3 text-center">Akumulasi Total Nilai</th>
                        <th scope="col" class="px-4 py-3 text-center">% Nilai Tercapai</th>
                        <th scope="col" class="py-3 pr-4 pl-4 text-center sm:pr-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($kelasRows as $row)
                        @php
                            $kelas = $row['kelas'];
                            $persenPengerjaan = $row['persen_pengerjaan'];
                            $persenNilai = $row['persen_nilai'];
                            $detailParams = array_filter([
                                'kelas' => $kelas,
                                'periode' => $periode,
                                'survey_id' => $selectedSurveyId !== '' ? $selectedSurveyId : null,
                            ], fn ($value) => filled($value));
                        @endphp
                        <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                            <td class="py-3 pr-4 pl-4 text-slate-500 tabular-nums sm:pl-5">
                                {{ ($kelasList->currentPage() - 1) * $kelasList->perPage() + $loop->iteration }}
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-900">
                                {{ $kelas->nama_kelas }}
                            </td>
                            <td class="px-4 py-3 text-center text-slate-800 tabular-nums">
                                {{ $row['total_siswa'] }}
                            </td>
                            <td class="px-4 py-3 text-center text-slate-800 tabular-nums">
                                {{ $row['siswa_mengerjakan'] }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums {{ $persenPengerjaan === 0 ? 'bg-red-500 text-white' : ($persenPengerjaan >= 75 ? 'bg-emerald-600 text-white' : 'bg-blue-800 text-white') }}">
                                    {{ $persenPengerjaan }}%
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center font-medium text-slate-800 tabular-nums">
                                {{ $row['total_nilai'] }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums {{ $persenNilai >= 75 ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20' : 'bg-blue-50 text-blue-800 ring-1 ring-inset ring-blue-800/20' }}">
                                    {{ $persenNilai }}%
                                </span>
                            </td>
                            <td class="py-3 pr-4 pl-4 text-center sm:pr-5">
                                <a
                                    href="{{ route('admin.hasil-survey.show', $detailParams) }}"
                                    class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-blue-800 px-3 text-xs font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                                >
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" /><circle cx="12" cy="12" r="3" /></svg>
                                    <span>Detail</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">
                                Belum ada data kelas yang sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 text-sm text-slate-600 sm:flex-row sm:items-center sm:justify-between">
            <p class="tabular-nums">
                @if ($kelasList->total() > 0)
                    Menampilkan <span class="font-medium text-slate-900">{{ $kelasList->firstItem() }}</span>–<span class="font-medium text-slate-900">{{ $kelasList->lastItem() }}</span> dari <span class="font-medium text-slate-900">{{ $kelasList->total() }}</span> kelas
                @else
                    Menampilkan 0 kelas
                @endif
            </p>
            <div>
                {{ $kelasList->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
