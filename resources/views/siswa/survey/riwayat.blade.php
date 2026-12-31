<x-app-layout>
    <x-slot name="breadcrumb">Riwayat Survey</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Riwayat Survey Saya</h1>
                <p class="mt-1 text-sm text-slate-600">Lihat total poin, waktu pengisian, dan jawaban yang pernah Anda pilih.</p>
            </div>
            <a
                href="{{ route('siswa.survey.index') }}"
                class="inline-flex h-9 items-center gap-2 rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14" /><path d="M12 5v14" /></svg>
                <span>Mulai Survey</span>
            </a>
        </div>
    </x-slot>

    <!-- Summary Cards -->
    <div class="mb-4 grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl bg-white p-4 shadow-xs ring-1 ring-blue-200/80">
            <p class="text-xs font-medium text-blue-800">Total Poin Saya</p>
            <p class="mt-1 text-2xl font-semibold text-blue-800 tabular-nums">{{ $summary['total_poin'] }} Poin</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-xs ring-1 ring-emerald-200/80">
            <p class="text-xs font-medium text-emerald-700">Jumlah Hari Mengisi</p>
            <p class="mt-1 text-2xl font-semibold text-emerald-700 tabular-nums">{{ $summary['total_hari'] }} Hari</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80">
            <p class="text-xs font-medium text-slate-500">Total Pertanyaan Dijawab</p>
            <p class="mt-1 text-2xl font-semibold text-slate-900 tabular-nums">{{ $summary['total_jawaban'] }}</p>
        </div>
    </div>

    @if ($sessions->isEmpty())
        <div class="rounded-xl bg-white p-8 text-center shadow-xs ring-1 ring-slate-200/80">
            <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="M12 6v6l4 2" /></svg>
            </div>
            <h2 class="mt-3 text-base font-semibold text-slate-900">Belum Ada Riwayat Survey</h2>
            <p class="mt-1 text-sm text-slate-500">Anda belum mengisi survey. Klik tombol Mulai Survey untuk mulai menjawab.</p>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($sessions as $session)
                @php
                    $durasiText = null;
                    if ($session['durasi_detik'] !== null) {
                        $m = intdiv((int) $session['durasi_detik'], 60);
                        $s = ((int) $session['durasi_detik']) % 60;
                        $durasiText = sprintf('%02d:%02d', $m, $s);
                    }
                @endphp
                <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50/80 px-5 py-3.5">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900">{{ $session['survey_judul'] }}</h2>
                            <p class="mt-0.5 text-xs text-slate-600">
                                Diisi pada: <span class="font-medium text-slate-800">{{ $session['tanggal_label'] }}</span>
                                · Pukul <span class="font-mono">{{ $session['waktu_kirim'] }}</span>
                                @if ($durasiText)
                                    · Durasi <span class="font-mono">{{ $durasiText }}</span>
                                @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center rounded-full bg-blue-800 px-3 py-0.5 text-xs font-semibold text-white tabular-nums">
                                {{ $session['total_poin'] }} Poin
                            </span>
                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20 tabular-nums">
                                {{ $session['persen'] }}%
                            </span>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-slate-200 bg-white text-xs font-medium text-slate-500">
                                <tr>
                                    <th scope="col" class="w-12 py-2.5 pr-3 pl-5">No</th>
                                    <th scope="col" class="px-3 py-2.5">Kategori</th>
                                    <th scope="col" class="px-3 py-2.5">Pertanyaan</th>
                                    <th scope="col" class="py-2.5 pr-5 pl-3 text-right">Jawaban Anda</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($session['items'] as $response)
                                    @php
                                        $skala = $response->kategori ? $response->kategori->skalaOptions() : \App\Models\KategoriSurvey::DEFAULT_SKALA;
                                        $chosen = $skala[$response->nilai] ?? ['emoji' => '', 'label' => ''];
                                    @endphp
                                    <tr>
                                        <td class="py-3 pr-3 pl-5 text-slate-500 tabular-nums">{{ $loop->iteration }}</td>
                                        <td class="px-3 py-3 text-slate-600">{{ $response->kategori?->nama_kategori ?? '-' }}</td>
                                        <td class="px-3 py-3 text-slate-900">{{ $response->pertanyaan?->pertanyaan ?? '-' }}</td>
                                        <td class="py-3 pr-5 pl-3 text-right whitespace-nowrap">
                                            <span class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-800 ring-1 ring-inset ring-slate-200/80 tabular-nums">
                                                @if ($chosen['emoji'])
                                                    <span aria-hidden="true">{{ $chosen['emoji'] }}</span>
                                                @endif
                                                <span>{{ $response->nilai }}: {{ $chosen['label'] }}</span>
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-app-layout>
