<x-app-layout>
    <x-slot name="breadcrumb">Manajemen Profil</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Statistik / Data Sekolah</h1>
                <p class="mt-1 text-sm text-slate-600">Angka yang tampil pada strip statistik halaman utama.</p>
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

<form id="modul-statistik" method="POST" action="{{ route('admin.profile_sekolah.statistik.update') }}" class="scroll-mt-24 overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                @csrf
                @method('PUT')
                <div class="flex w-full items-center justify-between gap-3 border-b border-slate-200 p-5 text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <span class="min-w-0"><span class="block text-base font-semibold text-slate-900">Statistik / Data Sekolah</span><span class="mt-0.5 block text-sm text-slate-600">Angka yang tampil pada strip statistik halaman utama.</span></span>
                    
                </div>
                <div id="panel-statistik" class="space-y-4 p-5">
                    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                        @foreach ([['Siswa', $stats['siswa']], ['Rombel / Kelas', $stats['rombel']], ['Tingkat', $stats['tingkat']], ['Prestasi Tampil', $stats['prestasi_tampil']]] as [$label, $value])
                            <div class="rounded-xl bg-slate-50 px-4 py-3 ring-1 ring-slate-200">
                                <p class="text-xl font-semibold tabular-nums text-slate-900">{{ number_format((int) $value) }}</p>
                                <p class="mt-0.5 text-xs font-medium text-slate-500">{{ $label }}</p>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-xs text-slate-500">Jumlah siswa, rombel, dan tingkat dihitung otomatis dari data sekolah. Saat ini tercatat {{ number_format((int) $stats['prestasi_tercatat']) }} siswa berprestasi.</p>
                    <div>
                        <label for="school-achievement-count" class="mb-1.5 block text-sm font-medium text-slate-800">Jumlah Prestasi yang Ditampilkan <span class="font-normal text-slate-500">(opsional)</span></label>
                        <input id="school-achievement-count" name="achievement_count" type="number" min="0" value="{{ old('achievement_count', $profile->achievement_count) }}" placeholder="Otomatis dari data siswa bila kosong" class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                        <p class="mt-1.5 text-xs text-slate-500">Isi manual bila ingin menampilkan total prestasi sekolah. Kosongkan untuk memakai hitungan otomatis.</p>
                        @error('achievement_count')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                        <button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Simpan Statistik</button>
                    </div>
                </div>
            </form>
    </div>

</x-app-layout>
