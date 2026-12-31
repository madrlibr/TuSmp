<x-app-layout>
    <x-slot name="breadcrumb">Mulai Survey</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Mulai Survey</h1>
                <p class="mt-1 text-sm text-slate-600">Pilih survey aktif untuk langsung mulai mengisi pertanyaan.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-800 ring-1 ring-inset ring-blue-800/20 tabular-nums">
                    Total Poin Saya: {{ $totalPoin }} Poin
                </span>
                <a
                    href="{{ route('siswa.survey.riwayat') }}"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="M12 6v6l4 2" /></svg>
                    <span>Riwayat Survey</span>
                </a>
            </div>
        </div>
    </x-slot>

    @if ($surveys->isEmpty())
        <div class="rounded-xl bg-white p-8 text-center shadow-xs ring-1 ring-slate-200/80">
            <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="8" height="4" x="8" y="2" rx="1" ry="1" /><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" /></svg>
            </div>
            <h2 class="mt-3 text-base font-semibold text-slate-900">Belum Ada Survey Tersedia</h2>
            <p class="mt-1 text-sm text-slate-500">Saat ini belum ada survey aktif yang memiliki pertanyaan untuk diisi.</p>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($surveys as $survey)
                @php
                    $sudahHariIni = in_array($survey->id, $filledTodayIds, true);
                @endphp
                <div class="flex flex-col justify-between rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="text-base font-semibold text-slate-900">{{ $survey->judul }}</h2>
                            @if ($sudahHariIni)
                                <span class="inline-flex shrink-0 items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                    Sudah Diisi
                                </span>
                            @else
                                <span class="inline-flex shrink-0 items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-[11px] font-semibold text-blue-800 ring-1 ring-inset ring-blue-800/20">
                                    Aktif
                                </span>
                            @endif
                        </div>
                        @if ($survey->deskripsi)
                            <p class="mt-2 text-sm text-slate-600">{{ $survey->deskripsi }}</p>
                        @endif
                        <p class="mt-3 text-xs text-slate-500 tabular-nums">
                            {{ $survey->kategoris->count() }} kategori · {{ $survey->total_pertanyaan }} pertanyaan
                        </p>
                    </div>

                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <a
                            href="{{ route('siswa.survey.start', $survey) }}"
                            class="inline-flex h-9 w-full items-center justify-center gap-2 rounded-lg {{ $sudahHariIni ? 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' : 'bg-blue-800 text-white hover:bg-blue-900' }} px-4 text-sm font-medium shadow-xs transition-colors duration-150 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                        >
                            <span>{{ $sudahHariIni ? 'Isi Ulang Hari Ini' : 'Mulai Survey' }}</span>
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14" /><path d="m12 5 7 7-7 7" /></svg>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-app-layout>
