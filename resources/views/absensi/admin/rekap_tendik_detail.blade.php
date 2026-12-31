<x-app-layout>
    <x-slot name="breadcrumb">Rekapitulasi / Rekap Tendik / Detail {{ $detail['tendik']->name }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Detail Absensi Tendik — {{ $detail['tendik']->name }}</h1>
                <p class="mt-1 text-sm text-slate-600">Rincian tempat &amp; jam scan per hari · {{ $detail['periodeLabel'] }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.rekap.tendik.index') }}" class="inline-flex h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    Kembali ke Rekap Tendik
                </a>
                <a href="{{ route('admin.rekap.tendik.detail.export-pdf', array_merge(['user' => $detail['tendik']->id], $filters)) }}" class="inline-flex h-10 items-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    Cetak PDF
                </a>
                <a href="{{ route('admin.rekap.tendik.detail.export-excel', array_merge(['user' => $detail['tendik']->id], $filters)) }}" class="inline-flex h-10 items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 text-sm font-medium text-emerald-800 transition-colors duration-150 hover:bg-emerald-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    Export Excel
                </a>
            </div>
        </div>
    </x-slot>

    @php
        $rentangSekarang = $filters['rentang'] ?? $detail['rentang'];
    @endphp

    <div class="space-y-4" x-data="{ rentang: '{{ $rentangSekarang }}' }">
        <form method="GET" action="{{ route('admin.rekap.tendik.detail', $detail['tendik']) }}" class="grid gap-3 rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label for="rtd-rentang" class="mb-1.5 block text-sm font-medium text-slate-800">Rentang Waktu</label>
                <select id="rtd-rentang" name="rentang" x-model="rentang" class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="minggu">Per Minggu</option>
                    <option value="bulan">Per Bulan</option>
                    <option value="semester">Per Semester</option>
                    <option value="tahun">Per Tahun</option>
                    <option value="total">Total (Seluruh Data)</option>
                </select>
            </div>
            <div x-show="rentang === 'minggu'" x-cloak>
                <label for="rtd-tanggal" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal (Minggu)</label>
                <input id="rtd-tanggal" name="tanggal" type="date" :required="rentang === 'minggu'" value="{{ $filters['tanggal'] ?? now('Asia/Jakarta')->toDateString() }}" class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
            </div>
            <div x-show="rentang === 'bulan'" x-cloak>
                <label for="rtd-bulan" class="mb-1.5 block text-sm font-medium text-slate-800">Bulan</label>
                <input id="rtd-bulan" name="bulan" type="month" :required="rentang === 'bulan'" value="{{ $filters['bulan'] ?? now('Asia/Jakarta')->format('Y-m') }}" class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
            </div>
            <div x-show="rentang === 'semester'" x-cloak>
                <label for="rtd-semester" class="mb-1.5 block text-sm font-medium text-slate-800">Semester</label>
                <select id="rtd-semester" name="semester" class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="ganjil" @selected(($filters['semester'] ?? 'ganjil') === 'ganjil')>Ganjil</option>
                    <option value="genap" @selected(($filters['semester'] ?? '') === 'genap')>Genap</option>
                </select>
            </div>
            <div x-show="rentang === 'semester' || rentang === 'tahun'" x-cloak>
                <label for="rtd-tahun-ajaran" class="mb-1.5 block text-sm font-medium text-slate-800">Tahun Ajaran</label>
                <select id="rtd-tahun-ajaran" name="tahun_ajaran_id" class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Otomatis (aktif)</option>
                    @foreach ($tahunAjarans as $tahun)
                        <option value="{{ $tahun->id }}" @selected((string) ($filters['tahun_ajaran_id'] ?? '') === (string) $tahun->id)>{{ $tahun->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="inline-flex h-10 flex-1 cursor-pointer items-center justify-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Tampilkan</button>
                <a href="{{ route('admin.rekap.tendik.detail', $detail['tendik']) }}" class="inline-flex h-10 items-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50">Reset</a>
            </div>
        </form>

        <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80">
            <p class="text-sm font-semibold text-slate-900">Ringkasan {{ $detail['periodeLabel'] }}</p>
            <div class="mt-3 flex flex-wrap items-center gap-3">
                @foreach (['H' => 'Hadir', 'S' => 'Sakit', 'I' => 'Izin'] as $kode => $label)
                    <div class="rounded-lg bg-slate-50 px-3 py-2 text-sm">
                        <span class="text-slate-500">{{ $label }}</span>
                        <span class="ml-2 font-semibold tabular-nums text-slate-900">{{ $detail['counts'][$kode] }}</span>
                    </div>
                @endforeach
                <div class="flex items-center gap-2 rounded-lg bg-blue-50 px-3 py-2 text-sm text-blue-800">
                    <span>% Hadir</span>
                    <span class="inline-flex h-1.5 w-20 overflow-hidden rounded-full bg-blue-100" role="progressbar" aria-label="Persentase kehadiran {{ $detail['tendik']->name }}" aria-valuenow="{{ $detail['persen'] }}" aria-valuemin="0" aria-valuemax="100">
                        <span class="block h-full rounded-full bg-blue-800" style="width: {{ min(100, max(0, (float) $detail['persen'])) }}%"></span>
                    </span>
                    <span class="font-semibold tabular-nums">{{ $detail['persen'] }}%</span>
                </div>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <div class="border-b border-slate-200 px-4 py-3">
                <p class="text-sm font-semibold text-slate-900">Rincian Absensi ({{ $entriPage->total() }} catatan)</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-3 sm:pl-5">Tanggal</th>
                            <th scope="col" class="px-4 py-3">Tempat Scan</th>
                            <th scope="col" class="px-4 py-3">Jam Scan</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Sumber</th>
                            <th scope="col" class="px-4 py-3">Alasan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($entriPage->items() as $item)
                            <tr class="hover:bg-blue-50/40">
                                <td class="px-4 py-3 text-slate-700 tabular-nums sm:pl-5">{{ \Carbon\Carbon::parse($item['tanggal'])->translatedFormat('d F Y') }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $item['ruangan'] }}</td>
                                <td class="px-4 py-3 tabular-nums text-slate-600">{{ $item['waktu'] }}</td>
                                <td class="px-4 py-3"><x-status-badge :status="$item['status']" /></td>
                                <td class="px-4 py-3 text-slate-500">{{ ucfirst($item['sumber']) }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $item['alasan'] ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada data absensi pada rentang ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($entriPage->hasPages())
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-xs text-slate-600">
                    <span>Menampilkan {{ $entriPage->firstItem() }}–{{ $entriPage->lastItem() }} dari {{ $entriPage->total() }} catatan</span>
                    {{ $entriPage->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
