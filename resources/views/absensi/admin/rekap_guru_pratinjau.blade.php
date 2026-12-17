<x-app-layout>
    <x-slot name="breadcrumb">Rekapitulasi / Pratinjau Absensi Guru</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Pratinjau Rekap Absensi Guru</h1>
            <p class="mt-1 text-sm text-slate-600">Pilih periode, periksa hasilnya, lalu cetak atau unduh rekap guru.</p>
        </div>
    </x-slot>

    @include('absensi.admin.rekap_styles')
    <style>
        @media print {
            .no-print { display: none !important; }
            #tu-sidebar, header { display: none !important; }
            main { padding: 0 !important; }
            main > div.mb-4 { display: none !important; }
        }
    </style>

    <div class="no-print space-y-4">
        <form method="GET" action="{{ route('admin.rekap.guru.preview') }}" class="grid gap-3 rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="guru-periode" class="mb-1.5 block text-sm font-medium text-slate-800">Periode</label>
                <select id="guru-periode" name="periode" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="bulan" @selected(($filters['periode'] ?? 'bulan') === 'bulan')>Per Bulan</option>
                    <option value="semester" @selected(($filters['periode'] ?? '') === 'semester')>Per Semester</option>
                    <option value="tahun" @selected(($filters['periode'] ?? '') === 'tahun')>Per Tahun Ajaran</option>
                </select>
            </div>
            <div data-kolom="bulan">
                <label for="guru-bulan" class="mb-1.5 block text-sm font-medium text-slate-800">Bulan</label>
                <input id="guru-bulan" name="bulan" type="month" value="{{ $filters['bulan'] ?? now('Asia/Jakarta')->format('Y-m') }}" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
            </div>
            <div data-kolom="semester">
                <label for="guru-semester" class="mb-1.5 block text-sm font-medium text-slate-800">Semester</label>
                <select id="guru-semester" name="semester" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="ganjil" @selected(($filters['semester'] ?? 'ganjil') === 'ganjil')>Ganjil</option>
                    <option value="genap" @selected(($filters['semester'] ?? '') === 'genap')>Genap</option>
                </select>
            </div>
            <div>
                <label for="guru-tahun" class="mb-1.5 block text-sm font-medium text-slate-800">Tahun Ajaran</label>
                <select id="guru-tahun" name="tahun_ajaran_id" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Otomatis (aktif)</option>
                    @foreach ($tahunAjarans as $tahun)
                        <option value="{{ $tahun->id }}" @selected((string) ($filters['tahun_ajaran_id'] ?? '') === (string) $tahun->id)>{{ $tahun->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end lg:col-span-4">
                <button type="submit" class="inline-flex h-11 w-full cursor-pointer items-center justify-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Pratinjau</button>
            </div>
        </form>

        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80">
            <p class="text-sm text-slate-600">Menampilkan <span class="font-semibold text-slate-900">{{ $laporan['periodeLabel'] }}</span></p>
            <div class="flex flex-wrap gap-2">
                <button type="button" onclick="window.print()" class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Cetak</button>
                <a href="{{ route('admin.rekap.guru.export-pdf', array_filter($filters)) }}" class="inline-flex h-11 items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 text-sm font-medium text-red-800 transition-colors duration-150 hover:bg-red-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-800">Download PDF</a>
                <a href="{{ route('admin.rekap.guru.export-excel', array_filter($filters)) }}" class="inline-flex h-11 items-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Download Excel</a>
            </div>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
        @include('absensi.admin.rekap_guru_laporan')
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const periode = document.getElementById('guru-periode');
            const bulan = document.querySelector('[data-kolom="bulan"]');
            const semester = document.querySelector('[data-kolom="semester"]');

            function sesuaikan() {
                bulan.hidden = periode.value !== 'bulan';
                semester.hidden = periode.value !== 'semester';
            }

            periode.addEventListener('change', sesuaikan);
            sesuaikan();
        });
    </script>
</x-app-layout>
