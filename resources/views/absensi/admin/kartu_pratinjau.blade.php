<x-app-layout>
    <x-slot name="breadcrumb">Cetak Kartu Siswa / Pratinjau</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Pratinjau Kartu Siswa</h1>
                <p class="mt-1 text-sm text-slate-600">Depan portrait 50 &times; 80 mm, belakang landscape 80 &times; 50 mm.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" onclick="window.print()" class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Cetak</button>
                <a href="{{ route('admin.cetak-kartu.pdf', array_merge(request()->query(), ['sisi' => 'depan'])) }}" class="inline-flex h-11 items-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Unduh PDF Depan</a>
                <a href="{{ route('admin.cetak-kartu.pdf', array_merge(request()->query(), ['sisi' => 'belakang'])) }}" class="inline-flex h-11 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Unduh PDF Belakang</a>
            </div>
        </div>
    </x-slot>

    @include('absensi.admin.kartu_styles')

    <div class="no-print mb-4 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
        {{ count($cards) }} kartu disiapkan. Gunakan tombol Cetak untuk mencetak pratinjau ini, atau unduh PDF per sisi untuk hasil siap cetak.
    </div>

    <div class="space-y-4">
        <div>
            <h2 class="no-print mb-2 text-sm font-semibold text-slate-800">Sisi Depan</h2>
            @include('absensi.admin.kartu_depan')
        </div>
        <div>
            <h2 class="no-print mb-2 text-sm font-semibold text-slate-800">Sisi Belakang</h2>
            @include('absensi.admin.kartu_belakang')
        </div>
    </div>

    <style>
        @media print {
            .no-print { display: none !important; }
            #tu-sidebar, header { display: none !important; }
            main { padding: 0 !important; }
            main > div.mb-4 { display: none !important; }
        }
    </style>
</x-app-layout>
