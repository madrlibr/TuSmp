<x-app-layout>
    <x-slot name="breadcrumb">Rekapitulasi / Pratinjau Ekspor</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Pratinjau Rekap Absensi</h1>
            <p class="mt-1 text-sm text-slate-600">Tentukan periode dan rombel, periksa hasilnya, lalu cetak atau unduh.</p>
        </div>
    </x-slot>

    @include('absensi.admin.rekap_styles')

    <style>
        .no-print { display: block; }
        @media print {
            .no-print { display: none !important; }
            main { padding: 0 !important; }
            #tu-sidebar, header { display: none !important; }
            main > div.mb-4 { display: none !important; }
        }
    </style>

    <div class="no-print space-y-4">
        <form method="GET" action="{{ route('admin.rekap.preview') }}" class="grid gap-3 rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
            <div>
                <label for="pratinjau-periode" class="mb-1.5 block text-sm font-medium text-slate-800">Periode</label>
                <select id="pratinjau-periode" name="periode" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="bulan" @selected(($filters['periode'] ?? 'bulan') === 'bulan')>Per Bulan</option>
                    <option value="semester" @selected(($filters['periode'] ?? '') === 'semester')>Per Semester</option>
                    <option value="tahun" @selected(($filters['periode'] ?? '') === 'tahun')>Per Tahun Ajaran</option>
                </select>
            </div>
            <div data-kolom="bulan">
                <label for="pratinjau-bulan" class="mb-1.5 block text-sm font-medium text-slate-800">Bulan</label>
                <input id="pratinjau-bulan" name="bulan" type="month" value="{{ $filters['bulan'] ?? now('Asia/Jakarta')->format('Y-m') }}" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
            </div>
            <div data-kolom="semester">
                <label for="pratinjau-semester" class="mb-1.5 block text-sm font-medium text-slate-800">Semester</label>
                <select id="pratinjau-semester" name="semester" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="ganjil" @selected(($filters['semester'] ?? 'ganjil') === 'ganjil')>Ganjil</option>
                    <option value="genap" @selected(($filters['semester'] ?? '') === 'genap')>Genap</option>
                </select>
            </div>
            <div>
                <label for="pratinjau-tahun" class="mb-1.5 block text-sm font-medium text-slate-800">Tahun Ajaran</label>
                <select id="pratinjau-tahun" name="tahun_ajaran_id" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Otomatis (aktif)</option>
                    @foreach ($tahunAjarans as $tahun)
                        <option value="{{ $tahun->id }}" @selected((string) ($filters['tahun_ajaran_id'] ?? '') === (string) $tahun->id)>{{ $tahun->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="pratinjau-kelas" class="mb-1.5 block text-sm font-medium text-slate-800">Rombel</label>
                <select id="pratinjau-kelas" name="kelas_id" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Semua rombel</option>
                    @foreach ($kelas as $item)
                        <option value="{{ $item->id }}" @selected((string) ($filters['kelas_id'] ?? '') === (string) $item->id)>{{ $item->nama_kelas }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="inline-flex h-11 w-full cursor-pointer items-center justify-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Pratinjau</button>
            </div>
        </form>

        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80">
            <p class="text-sm text-slate-600">
                Menampilkan <span class="font-semibold text-slate-900">{{ $laporan['periodeLabel'] }}</span>
                @if (! empty($filters['kelas_id']))
                    · {{ $kelas->firstWhere('id', (int) $filters['kelas_id'])?->nama_kelas ?? 'Rombel terpilih' }}
                @endif
            </p>
            <div class="flex flex-wrap gap-2">
                <button type="button" onclick="window.print()" class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
                    Cetak
                </button>
                <a href="{{ route('admin.rekap.export-pdf', array_filter($filters)) }}" class="inline-flex h-11 items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 text-sm font-medium text-red-800 transition-colors duration-150 hover:bg-red-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-800">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>
                    Download PDF
                </a>
                <a href="{{ route('admin.rekap.export-excel', array_filter($filters)) }}" class="inline-flex h-11 items-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
                    Download Excel
                </a>
            </div>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80 print:shadow-none">
        @include('absensi.admin.rekap_laporan')
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const periode = document.getElementById('pratinjau-periode');
            const kolomBulan = document.querySelector('[data-kolom="bulan"]');
            const kolomSemester = document.querySelector('[data-kolom="semester"]');

            function sesuaikan() {
                if (kolomBulan) kolomBulan.hidden = periode.value !== 'bulan';
                if (kolomSemester) kolomSemester.hidden = periode.value !== 'semester';
            }

            periode.addEventListener('change', sesuaikan);
            sesuaikan();
        });
    </script>
</x-app-layout>
