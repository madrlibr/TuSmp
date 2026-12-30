<x-app-layout>
    <x-slot name="breadcrumb">Rekapitulasi / Rekap Guru</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Rekap Absensi Guru</h1>
                <p class="mt-1 text-sm text-slate-600">Lihat data kehadiran guru, lalu cetak atau ekspor bila diperlukan.</p>
            </div>
            <a href="{{ route('admin.rekap.guru.preview', array_filter($filters)) }}" class="inline-flex h-11 items-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                Lihat Pratinjau Ekspor
            </a>
        </div>
    </x-slot>

    @php
        $rekap = $laporan['summaryGroups'][0]['rekapitulasi'] ?? ['H' => 0, 'T' => 0, 'S' => 0, 'I' => 0, 'A' => 0];
        $totalCatatan = array_sum($rekap);
        $hadir = $rekap['H'] + $rekap['T'];
    @endphp

    <div class="space-y-4">
        <form method="GET" action="{{ route('admin.rekap.guru.index') }}" class="grid gap-3 rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="rg-periode" class="mb-1.5 block text-sm font-medium text-slate-800">Periode</label>
                <select id="rg-periode" name="periode" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="bulan" @selected(($filters['periode'] ?? 'bulan') === 'bulan')>Per Bulan</option>
                    <option value="semester" @selected(($filters['periode'] ?? '') === 'semester')>Per Semester</option>
                    <option value="tahun" @selected(($filters['periode'] ?? '') === 'tahun')>Per Tahun Ajaran</option>
                </select>
            </div>
            <div>
                <label for="rg-bulan" class="mb-1.5 block text-sm font-medium text-slate-800">Bulan</label>
                <input id="rg-bulan" name="bulan" type="month" value="{{ $filters['bulan'] ?? now('Asia/Jakarta')->format('Y-m') }}" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
            </div>
            <div>
                <label for="rg-semester" class="mb-1.5 block text-sm font-medium text-slate-800">Semester</label>
                <select id="rg-semester" name="semester" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="ganjil" @selected(($filters['semester'] ?? 'ganjil') === 'ganjil')>Ganjil</option>
                    <option value="genap" @selected(($filters['semester'] ?? '') === 'genap')>Genap</option>
                </select>
            </div>
            <div>
                <label for="rg-tahun" class="mb-1.5 block text-sm font-medium text-slate-800">Tahun Ajaran</label>
                <select id="rg-tahun" name="tahun_ajaran_id" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Otomatis (aktif)</option>
                    @foreach ($tahunAjarans as $tahun)
                        <option value="{{ $tahun->id }}" @selected((string) ($filters['tahun_ajaran_id'] ?? '') === (string) $tahun->id)>{{ $tahun->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end lg:col-span-4">
                <button type="submit" class="inline-flex h-11 w-full cursor-pointer items-center justify-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Tampilkan</button>
            </div>
        </form>

        <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80">
            <p class="text-sm font-semibold text-slate-900">Ringkasan {{ $laporan['periodeLabel'] }}</p>
            <div class="mt-3 flex flex-wrap items-center gap-4">
                @foreach (['hadir' => 'Hadir', 'terlambat' => 'Terlambat', 'sakit' => 'Sakit', 'izin' => 'Izin', 'alpa' => 'Alpa'] as $kunci => $label)
                    <div class="rounded-lg bg-slate-50 px-3 py-2 text-sm">
                        <span class="text-slate-500">{{ $label }}</span>
                        <span class="ml-2 font-semibold tabular-nums text-slate-900">{{ $rekap[strtoupper(substr($kunci, 0, 1))] }}</span>
                    </div>
                @endforeach
                <div class="rounded-lg bg-blue-50 px-3 py-2 text-sm text-blue-800">Total <span class="font-semibold tabular-nums">{{ $totalCatatan }}</span></div>
                <div class="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800">Kehadiran <span class="font-semibold tabular-nums">{{ $totalCatatan > 0 ? round($hadir / $totalCatatan * 100, 1) : 0 }}%</span></div>
                @php $slotRekap = collect($laporan['reports'][0]['rows'] ?? [])->sum(fn ($row) => $row['slotCounts']['hadir'] ?? 0); @endphp
                <div class="rounded-lg bg-indigo-50 px-3 py-2 text-sm text-indigo-800">Slot Hadir Lengkap <span class="font-semibold tabular-nums">{{ $slotRekap }}</span></div>
            </div>
        </div>

        @if($slotBelumSelesai->isNotEmpty())
            <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                <div class="border-b border-slate-200 px-4 py-3">
                    <p class="text-sm font-semibold text-slate-900">Slot Guru Belum Selesai (7 Hari Terakhir)</p>
                    <p class="mt-0.5 text-xs text-slate-500">Guru sudah scan masuk namun belum scan selesai; Admin dapat menutup slot dengan alasan yang tercatat di audit.</p>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach($slotBelumSelesai as $slot)
                        <form method="POST" action="{{ route('admin.guru.slots.koreksi', $slot) }}" class="flex flex-wrap items-center gap-3 px-4 py-3">
                            @csrf
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-slate-900">{{ $slot->user?->name ?? '-' }}</p>
                                <p class="text-xs text-slate-500">{{ $slot->tanggal?->translatedFormat('d F Y') }} · Jam {{ $slot->jamPelajaran?->urutan ?? '-' }} · {{ $slot->kelas?->nama_kelas ?? '-' }} · {{ $slot->mataPelajaran?->nama_mata_pelajaran ?? '-' }} · masuk {{ $slot->waktu_masuk?->format('H:i') }}</p>
                            </div>
                            <div>
                                <label for="selesai-{{ $slot->id }}" class="sr-only">Waktu selesai</label>
                                <input id="selesai-{{ $slot->id }}" name="waktu_selesai" type="datetime-local" value="{{ now('Asia/Jakarta')->format('Y-m-d\TH:i') }}" required class="block h-9 rounded-lg border-0 bg-slate-50 px-2.5 text-xs text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <label for="alasan-{{ $slot->id }}" class="sr-only">Alasan penutupan slot</label>
                                <input id="alasan-{{ $slot->id }}" name="alasan" type="text" maxlength="500" placeholder="Alasan penutupan slot" required class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-2.5 text-xs text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                            </div>
                            <button type="submit" class="inline-flex h-9 shrink-0 cursor-pointer items-center rounded-lg bg-blue-800 px-3 text-xs font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Tutup Slot</button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <div class="border-b border-slate-200 px-4 py-3">
                <p class="text-sm font-semibold text-slate-900">Rekap per Guru</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm whitespace-nowrap">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-3 sm:pl-5">No</th>
                            <th scope="col" class="px-4 py-3">Nama Guru</th>
                            <th scope="col" class="px-4 py-3">H</th>
                            <th scope="col" class="px-4 py-3">T</th>
                            <th scope="col" class="px-4 py-3">S</th>
                            <th scope="col" class="px-4 py-3">I</th>
                            <th scope="col" class="px-4 py-3">A</th>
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
                                <td class="px-4 py-3 tabular-nums text-blue-800">{{ $row['counts']['H'] }}</td>
                                <td class="px-4 py-3 tabular-nums text-amber-800">{{ $row['counts']['T'] }}</td>
                                <td class="px-4 py-3 tabular-nums text-emerald-800">{{ $row['counts']['S'] }}</td>
                                <td class="px-4 py-3 tabular-nums text-emerald-800">{{ $row['counts']['I'] }}</td>
                                <td class="px-4 py-3 tabular-nums text-red-800">{{ $row['counts']['A'] }}</td>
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
                                    @php
                                        $periodeSekarang = $filters['periode'] ?? 'bulan';
                                        $detailParams = array_filter([
                                            'user' => (int) $row['kode'],
                                            'rentang' => in_array($periodeSekarang, ['semester', 'tahun'], true) ? $periodeSekarang : 'bulan',
                                            'bulan' => $filters['bulan'] ?? null,
                                            'semester' => $filters['semester'] ?? null,
                                            'tahun_ajaran_id' => $filters['tahun_ajaran_id'] ?? null,
                                        ]);
                                    @endphp
                                    <a
                                        href="{{ route('admin.rekap.guru.detail', $detailParams) }}"
                                        class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-blue-800 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50"
                                    >
                                        Lihat Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada guru aktif.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const periode = document.getElementById('rg-periode');
            const bulan = document.getElementById('rg-bulan');
            const semester = document.getElementById('rg-semester');

            function sesuaikan() {
                bulan.hidden = periode.value !== 'bulan';
                semester.hidden = periode.value !== 'semester';
            }

            periode.addEventListener('change', sesuaikan);
            sesuaikan();
        });
    </script>
</x-app-layout>
