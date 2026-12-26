<x-app-layout>
    <x-slot name="breadcrumb">Manajemen Profil</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Agenda / Kalender Akademik</h1>
                <p class="mt-1 text-sm text-slate-600">Agenda mendatang untuk seluruh sekolah yang tampil di halaman utama.</p>
            </div>
            <a
                href="{{ url('/') }}"
                target="_blank"
                rel="noopener"
                class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
            >
                <span>Lihat halaman</span>
            </a>
        </div>
    </x-slot>

    <div class="space-y-4">

<div id="modul-agenda" class="scroll-mt-24 overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                <div class="flex w-full items-center justify-between gap-3 border-b border-slate-200 p-5 text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <span class="min-w-0"><span class="block text-base font-semibold text-slate-900">Agenda / Kalender Akademik</span><span class="mt-0.5 block text-sm text-slate-600">Agenda mendatang untuk seluruh sekolah yang tampil di halaman utama.</span></span>
                    
                </div>
                <div id="panel-agenda" class="space-y-4 p-5">
                    <p class="text-xs text-slate-500">Agenda dikelola melalui menu <span class="font-medium text-slate-700">Jadwal &amp; Agenda → Kalender Libur</span>. Entri bertipe acara/libur dengan cakupan “seluruh sekolah” akan tampil di sini dan di halaman utama.</p>
                    @forelse ($agendas as $agenda)
                        <div class="flex items-center gap-4 rounded-xl border border-slate-200 px-4 py-3">
                            <div class="flex size-12 shrink-0 flex-col items-center justify-center rounded-lg bg-blue-800 text-white" aria-hidden="true">
                                <span class="text-base font-semibold leading-none tabular-nums">{{ $agenda->tanggal_mulai->format('d') }}</span>
                                <span class="mt-0.5 text-[9px] font-semibold uppercase tracking-widest text-blue-200">{{ $agenda->tanggal_mulai->translatedFormat('M Y') }}</span>
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-900">{{ $agenda->keterangan ?: ($agenda->tipe === 'acara' ? 'Acara Sekolah' : 'Hari Libur') }}</p>
                                <p class="text-xs text-slate-500">{{ $agenda->tanggal_mulai->translatedFormat('l, d F Y') }}@if ($agenda->tanggal_selesai->ne($agenda->tanggal_mulai)) — {{ $agenda->tanggal_selesai->translatedFormat('d F Y') }}@endif</p>
                            </div>
                        </div>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-8 text-center text-sm text-slate-500">Belum ada agenda mendatang untuk seluruh sekolah.</p>
                    @endforelse
                    <div class="flex justify-end border-t border-slate-200 pt-4">
                        <a href="{{ route('admin.kalender-libur.index') }}" class="inline-flex h-9 items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Kelola Kalender Libur</a>
                    </div>
                </div>
            </div>
    </div>

</x-app-layout>
