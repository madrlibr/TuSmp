<x-app-layout>
    <x-slot name="breadcrumb">Rekapitulasi / Rekap Tendik</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Rekap Absensi Tendik</h1>
                <p class="mt-1 text-sm text-slate-600">Pantau tempat &amp; jam scan QR ruangan serta persentase kehadiran tendik.</p>
            </div>
        </div>
    </x-slot>

    @php
        $rekap = $laporan['summaryGroups'][0]['rekapitulasi'] ?? ['H' => 0, 'S' => 0, 'I' => 0];
        $totalCatatan = array_sum($rekap);
    @endphp

    <div class="space-y-4">
        <form method="GET" action="{{ route('admin.rekap.tendik.index') }}" class="grid gap-3 rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="rt-periode" class="mb-1.5 block text-sm font-medium text-slate-800">Periode</label>
                <select id="rt-periode" name="periode" class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="bulan" @selected(($filters['periode'] ?? 'bulan') === 'bulan')>Per Bulan</option>
                    <option value="semester" @selected(($filters['periode'] ?? '') === 'semester')>Per Semester</option>
                    <option value="tahun" @selected(($filters['periode'] ?? '') === 'tahun')>Per Tahun Ajaran</option>
                </select>
            </div>
            <div>
                <label for="rt-bulan" class="mb-1.5 block text-sm font-medium text-slate-800">Bulan</label>
                <input id="rt-bulan" name="bulan" type="month" value="{{ $filters['bulan'] ?? now('Asia/Jakarta')->format('Y-m') }}" class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
            </div>
            <div>
                <label for="rt-semester" class="mb-1.5 block text-sm font-medium text-slate-800">Semester</label>
                <select id="rt-semester" name="semester" class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="ganjil" @selected(($filters['semester'] ?? 'ganjil') === 'ganjil')>Ganjil</option>
                    <option value="genap" @selected(($filters['semester'] ?? '') === 'genap')>Genap</option>
                </select>
            </div>
            <div>
                <label for="rt-tahun" class="mb-1.5 block text-sm font-medium text-slate-800">Tahun Ajaran</label>
                <select id="rt-tahun" name="tahun_ajaran_id" class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Otomatis (aktif)</option>
                    @foreach ($tahunAjarans as $tahun)
                        <option value="{{ $tahun->id }}" @selected((string) ($filters['tahun_ajaran_id'] ?? '') === (string) $tahun->id)>{{ $tahun->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end lg:col-span-4">
                <button type="submit" class="inline-flex h-10 w-full cursor-pointer items-center justify-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Tampilkan</button>
            </div>
        </form>

        <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80">
            <p class="text-sm font-semibold text-slate-900">Ringkasan {{ $laporan['periodeLabel'] }}</p>
            <div class="mt-3 flex flex-wrap items-center gap-3">
                @foreach (['H' => 'Hadir', 'S' => 'Sakit', 'I' => 'Izin'] as $kode => $label)
                    <div class="rounded-lg bg-slate-50 px-3 py-2 text-sm">
                        <span class="text-slate-500">{{ $label }}</span>
                        <span class="ml-2 font-semibold tabular-nums text-slate-900">{{ $rekap[$kode] ?? 0 }}</span>
                    </div>
                @endforeach
                <div class="rounded-lg bg-blue-50 px-3 py-2 text-sm text-blue-800">Total <span class="font-semibold tabular-nums">{{ $totalCatatan }}</span></div>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <div class="border-b border-slate-200 px-4 py-3">
                <p class="text-sm font-semibold text-slate-900">Rekap per Tendik</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm whitespace-nowrap">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-3 sm:pl-5">No</th>
                            <th scope="col" class="px-4 py-3">Nama Tendik</th>
                            <th scope="col" class="px-4 py-3">Tempat Scan Terakhir</th>
                            <th scope="col" class="px-4 py-3">Jam Scan</th>
                            <th scope="col" class="px-4 py-3">H</th>
                            <th scope="col" class="px-4 py-3">S</th>
                            <th scope="col" class="px-4 py-3">I</th>
                            <th scope="col" class="px-4 py-3">Jml</th>
                            <th scope="col" class="px-4 py-3 text-right">% Hadir</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($laporan['reports'][0]['rows'] ?? [] as $row)
                            <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                                <td class="px-4 py-3 text-slate-600 sm:pl-5">{{ $row['no'] }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $row['nama'] }}</td>
                                <td class="px-4 py-3 text-slate-700">
                                    {{ $row['ruangan_terakhir'] }}
                                    @if($row['kode_ruangan_terakhir'] !== '-')
                                        <span class="ml-1 font-mono text-[11px] text-slate-500">({{ $row['kode_ruangan_terakhir'] }})</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 tabular-nums text-slate-600">
                                    {{ $row['waktu_scan_terakhir'] }}
                                    @if($row['tanggal_scan_terakhir'] !== '-')
                                        <span class="ml-1 text-[11px] text-slate-500">{{ \Carbon\Carbon::parse($row['tanggal_scan_terakhir'])->translatedFormat('d/m/Y') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 tabular-nums text-blue-800">{{ $row['counts']['H'] }}</td>
                                <td class="px-4 py-3 tabular-nums text-emerald-800">{{ $row['counts']['S'] }}</td>
                                <td class="px-4 py-3 tabular-nums text-emerald-800">{{ $row['counts']['I'] }}</td>
                                <td class="px-4 py-3 tabular-nums text-slate-700">{{ $row['total'] }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-2.5">
                                        <div
                                            class="h-1.5 w-20 overflow-hidden rounded-full bg-slate-100"
                                            role="progressbar"
                                            aria-label="Persentase kehadiran {{ $row['nama'] }}"
                                            aria-valuenow="{{ $row['persen'] }}"
                                            aria-valuemin="0"
                                            aria-valuemax="100"
                                        >
                                            <div class="h-full rounded-full bg-blue-800" style="width: {{ min(100, max(0, (float) $row['persen'])) }}%"></div>
                                        </div>
                                        <span class="w-11 text-right tabular-nums text-slate-700">{{ $row['persen'] }}%</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a
                                        href="{{ route('admin.rekap.tendik.detail', array_merge(['user' => (int) $row['kode']], array_filter($filters))) }}"
                                        class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-blue-800 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50"
                                    >
                                        Lihat Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada tendik aktif.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const periode = document.getElementById('rt-periode');
            const bulan = document.getElementById('rt-bulan');
            const semester = document.getElementById('rt-semester');

            function sesuaikan() {
                bulan.disabled = periode.value !== 'bulan';
                semester.disabled = periode.value !== 'semester';
            }

            periode.addEventListener('change', sesuaikan);
            sesuaikan();
        });
    </script>
</x-app-layout>
