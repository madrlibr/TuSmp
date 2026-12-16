<x-app-layout>
    <x-slot name="breadcrumb">Rekap Absensi</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Rekap Absensi</h1>
                <p class="mt-1 text-sm text-slate-600">Ringkasan kehadiran harian dan bulanan per kelas dan per sekolah.</p>
            </div>
            <a
                href="{{ route('admin.rekap.preview', array_filter($filters)) }}"
                class="inline-flex h-11 items-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path d="M12 3v3"/><path d="M12 18v3"/></svg>
                <span>Lihat Pratinjau Ekspor</span>
            </a>
            <a
                href="{{ route('admin.rekap.guru.preview') }}"
                class="inline-flex h-11 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                <span>Rekap Guru</span>
            </a>
        </div>
    </x-slot>

    <div class="space-y-4">
        <form method="GET" action="{{ route('admin.rekap.index') }}" class="grid gap-3 rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="rekap-tahun" class="mb-1.5 block text-sm font-medium text-slate-800">Tahun Ajaran</label>
                <select id="rekap-tahun" name="tahun_ajaran_id" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Semua tahun ajaran</option>
                    @foreach ($tahunAjarans as $tahun)
                        <option value="{{ $tahun->id }}" @selected((string) ($filters['tahun_ajaran_id'] ?? '') === (string) $tahun->id)>{{ $tahun->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="rekap-semester" class="mb-1.5 block text-sm font-medium text-slate-800">Semester</label>
                <select id="rekap-semester" name="semester" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Semua semester</option>
                    <option value="ganjil" @selected(($filters['semester'] ?? '') === 'ganjil')>Ganjil</option>
                    <option value="genap" @selected(($filters['semester'] ?? '') === 'genap')>Genap</option>
                </select>
            </div>
            <div>
                <label for="rekap-tingkat" class="mb-1.5 block text-sm font-medium text-slate-800">Tingkat</label>
                <select id="rekap-tingkat" name="tingkat_id" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Semua tingkat</option>
                    @foreach ($tingkats as $tingkat)
                        <option value="{{ $tingkat->id }}" @selected((string) ($filters['tingkat_id'] ?? '') === (string) $tingkat->id)>{{ $tingkat->kode_tingkat }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="rekap-kelas" class="mb-1.5 block text-sm font-medium text-slate-800">Rombel</label>
                <select id="rekap-kelas" name="kelas_id" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Semua rombel</option>
                    @foreach ($kelas as $item)
                        <option value="{{ $item->id }}" @selected((string) ($filters['kelas_id'] ?? '') === (string) $item->id)>{{ $item->nama_kelas }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="rekap-mulai" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal Mulai</label>
                <input id="rekap-mulai" name="tanggal_mulai" type="date" value="{{ $filters['tanggal_mulai'] ?? '' }}" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800" />
            </div>
            <div>
                <label for="rekap-selesai" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal Selesai</label>
                <input id="rekap-selesai" name="tanggal_selesai" type="date" value="{{ $filters['tanggal_selesai'] ?? '' }}" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800" />
            </div>
            <div>
                <label for="rekap-bulan" class="mb-1.5 block text-sm font-medium text-slate-800">Bulan (ekspor)</label>
                <input id="rekap-bulan" name="bulan" type="month" value="{{ $filters['bulan'] ?? '' }}" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
            </div>
            <div>
                <label for="rekap-status" class="mb-1.5 block text-sm font-medium text-slate-800">Status</label>
                <select id="rekap-status" name="status" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Semua status</option>
                    @foreach (['hadir' => 'Hadir (H)', 'terlambat' => 'Terlambat (T)', 'sakit' => 'Sakit (S)', 'izin' => 'Izin (I)', 'alpa' => 'Alpa (A)'] as $nilai => $label)
                        <option value="{{ $nilai }}" @selected(($filters['status'] ?? '') === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="inline-flex h-11 w-full cursor-pointer items-center justify-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Tampilkan</button>
            </div>
        </form>

        <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80">
            <p class="text-sm font-semibold text-slate-900">Ringkasan Sekolah</p>
            <div class="mt-3 flex flex-wrap items-center gap-4">
                @foreach ($rekap['statuses'] as $status)
                    <div class="rounded-lg bg-slate-50 px-3 py-2 text-sm">
                        <span class="text-slate-500">{{ strtoupper(substr($status, 0, 1)) }}</span>
                        <span class="ml-2 font-semibold text-slate-900 tabular-nums">{{ $rekap['sekolah']['counts'][$status] }}</span>
                    </div>
                @endforeach
                <div class="rounded-lg bg-blue-50 px-3 py-2 text-sm text-blue-800">
                    Total <span class="font-semibold tabular-nums">{{ $rekap['sekolah']['total'] }}</span>
                </div>
                <div class="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800">
                    Kehadiran <span class="font-semibold tabular-nums">{{ $rekap['sekolah']['persentase'] }}%</span>
                </div>
            </div>
            @if ($rekap['baris']->isNotEmpty())
                @php
                    $urut = $rekap['baris']->sortBy('tanggal');
                @endphp
                <p class="mt-3 text-xs text-slate-500">
                    Rentang data: {{ $urut->first()->tanggal->translatedFormat('d F Y') }} s.d. {{ $urut->last()->tanggal->translatedFormat('d F Y') }}
                </p>
            @endif
        </div>

        <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80" data-pagination="kelas">
            <div class="border-b border-slate-200 px-4 py-3">
                <p class="text-sm font-semibold text-slate-900">Ringkasan per Rombel</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm whitespace-nowrap">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-3">Rombel</th>
                            @foreach ($rekap['statuses'] as $status)
                                <th scope="col" class="px-4 py-3">{{ strtoupper(substr($status, 0, 1)) }}</th>
                            @endforeach
                            <th scope="col" class="px-4 py-3">Total</th>
                            <th scope="col" class="px-4 py-3">Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($rekap['perKelas'] as $item)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $item['nama'] }}</td>
                                @foreach ($rekap['statuses'] as $status)
                                    <td class="px-4 py-3 text-slate-600 tabular-nums">{{ $item['counts'][$status] }}</td>
                                @endforeach
                                <td class="px-4 py-3 text-slate-600 tabular-nums">{{ $item['total'] }}</td>
                                <td class="px-4 py-3 text-slate-600 tabular-nums">{{ $item['persentase'] }}%</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-sm text-slate-500">Tidak ada data absensi yang sesuai filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($rekap['perKelas']->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 sm:px-5">
                    {{ $rekap['perKelas']->onEachSide(1)->links() }}
                </div>
            @endif
        </div>

        <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80" data-pagination="siswa">
            <div class="border-b border-slate-200 px-4 py-3">
                <p class="text-sm font-semibold text-slate-900">Rekap per Siswa</p>
                <p class="mt-0.5 text-xs text-slate-500">Rekapitulasi mengikuti filter yang aktif.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm whitespace-nowrap">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-3 sm:pl-5">NISN</th>
                            <th scope="col" class="px-4 py-3">Nama</th>
                            <th scope="col" class="px-4 py-3">Rombel</th>
                            <th scope="col" class="px-4 py-3">H</th>
                            <th scope="col" class="px-4 py-3">T</th>
                            <th scope="col" class="px-4 py-3">S</th>
                            <th scope="col" class="px-4 py-3">I</th>
                            <th scope="col" class="px-4 py-3">A</th>
                            <th scope="col" class="px-4 py-3">Total</th>
                            <th scope="col" class="px-4 py-3">% Hadir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($perSiswa as $siswa)
                            @php
                                $total = (int) ($siswa->total ?? 0);
                                $hadir = (int) ($siswa->hadir ?? 0) + (int) ($siswa->terlambat ?? 0);
                            @endphp
                            <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                                <td class="px-4 py-3 font-mono text-xs text-slate-600 sm:pl-5">{{ $siswa->nisn }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $siswa->nama }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $siswa->kelas?->nama_kelas ?? '-' }}</td>
                                <td class="px-4 py-3 tabular-nums text-blue-800">{{ $siswa->hadir ?? 0 }}</td>
                                <td class="px-4 py-3 tabular-nums text-amber-800">{{ $siswa->terlambat ?? 0 }}</td>
                                <td class="px-4 py-3 tabular-nums text-emerald-800">{{ $siswa->sakit ?? 0 }}</td>
                                <td class="px-4 py-3 tabular-nums text-emerald-800">{{ $siswa->izin ?? 0 }}</td>
                                <td class="px-4 py-3 tabular-nums text-red-800">{{ $siswa->alpa ?? 0 }}</td>
                                <td class="px-4 py-3 tabular-nums text-slate-700">{{ $total }}</td>
                                <td class="px-4 py-3 tabular-nums text-slate-700">{{ $total > 0 ? round($hadir / $total * 100, 1) : 0 }}%</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada siswa yang sesuai filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($perSiswa->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 sm:px-5">
                    {{ $perSiswa->links() }}
                </div>
            @endif
        </div>

        <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm font-semibold text-slate-900">Statistik per Rombel</p>
                <div class="flex flex-wrap gap-3 text-xs text-slate-600">
                    @foreach (['hadir' => 'bg-emerald-500', 'terlambat' => 'bg-amber-500', 'sakit' => 'bg-sky-500', 'izin' => 'bg-blue-500', 'alpa' => 'bg-red-500'] as $status => $warna)
                        <span class="inline-flex items-center gap-1.5">
                            <span class="size-2.5 rounded-xs {{ $warna }}" aria-hidden="true"></span>
                            {{ strtoupper(substr($status, 0, 1)) }}
                        </span>
                    @endforeach
                </div>
            </div>
            <p class="mt-1 text-xs text-slate-500">Persentase kehadiran dihitung dari status hadir dan terlambat.</p>

            <div class="mt-4 space-y-4">
                @forelse ($rekap['perKelas'] as $item)
                    <div>
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="font-medium text-slate-800">{{ $item['nama'] }}</span>
                            <span class="text-slate-600 tabular-nums">{{ $item['persentase'] }}% · {{ $item['total'] }} catatan</span>
                        </div>
                        <div class="mt-1.5 flex h-3 w-full overflow-hidden rounded-xs bg-slate-100" role="img" aria-label="Komposisi status {{ $item['nama'] }}">
                            @foreach (['hadir' => 'bg-emerald-500', 'terlambat' => 'bg-amber-500', 'sakit' => 'bg-sky-500', 'izin' => 'bg-blue-500', 'alpa' => 'bg-red-500'] as $status => $warna)
                                @php
                                    $lebar = $item['total'] > 0 ? round($item['counts'][$status] / $item['total'] * 100, 1) : 0;
                                @endphp
                                @if ($lebar > 0)
                                    <span class="{{ $warna }}" style="width: {{ $lebar }}%" title="{{ ucfirst($status) }}: {{ $item['counts'][$status] }}"></span>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada data untuk ditampilkan.</p>
                @endforelse
            </div>

            <div class="mt-5 border-t border-slate-200 pt-4">
                <div class="flex items-center justify-between gap-3 text-sm">
                    <span class="font-semibold text-slate-900">Sekolah</span>
                    <span class="text-slate-600 tabular-nums">{{ $rekap['sekolah']['persentase'] }}% · {{ $rekap['sekolah']['total'] }} catatan</span>
                </div>
                <div class="mt-1.5 flex h-3 w-full overflow-hidden rounded-xs bg-slate-100" role="img" aria-label="Komposisi status seluruh sekolah">
                    @foreach (['hadir' => 'bg-emerald-500', 'terlambat' => 'bg-amber-500', 'sakit' => 'bg-sky-500', 'izin' => 'bg-blue-500', 'alpa' => 'bg-red-500'] as $status => $warna)
                        @php
                            $lebar = $rekap['sekolah']['total'] > 0 ? round($rekap['sekolah']['counts'][$status] / $rekap['sekolah']['total'] * 100, 1) : 0;
                        @endphp
                        @if ($lebar > 0)
                            <span class="{{ $warna }}" style="width: {{ $lebar }}%" title="{{ ucfirst($status) }}: {{ $rekap['sekolah']['counts'][$status] }}"></span>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>

        <section aria-labelledby="statistik-kehadiran" x-data="grafikKehadiran()" x-init="inisialisasi()" class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 id="statistik-kehadiran" class="text-sm font-semibold text-slate-900">Statistik Kehadiran</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Komposisi status dan tren 14 hari terakhir yang sesuai filter.</p>
                </div>
                <div class="flex flex-wrap gap-3 text-xs text-slate-600">
                    @foreach (['hadir' => 'bg-emerald-500', 'terlambat' => 'bg-amber-500', 'sakit' => 'bg-sky-500', 'izin' => 'bg-blue-500', 'alpa' => 'bg-red-500'] as $status => $warna)
                        <span class="inline-flex items-center gap-1.5">
                            <span class="size-2.5 rounded-xs {{ $warna }}" aria-hidden="true"></span>
                            {{ strtoupper(substr($status, 0, 1)) }}
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="mt-5 grid gap-6 lg:grid-cols-[14rem_minmax(0,1fr)]">
                <div class="flex items-center gap-4">
                    <div
                        class="relative size-32 shrink-0 rounded-full opacity-0 transition-opacity duration-700 ease-out"
                        x-ref="donut"
                        role="img"
                        aria-label="Komposisi status kehadiran"
                    >
                        <div class="absolute inset-[18%] flex flex-col items-center justify-center rounded-full bg-white">
                            <span class="text-2xl font-semibold tabular-nums text-slate-900">{{ $rekap['sekolah']['persentase'] }}%</span>
                            <span class="text-[11px] text-slate-500">Kehadiran</span>
                        </div>
                    </div>
                    <div class="space-y-1.5 text-xs text-slate-600">
                        @foreach (['hadir', 'terlambat', 'sakit', 'izin', 'alpa'] as $status)
                            <div class="flex items-center justify-between gap-4">
                                <span class="capitalize">{{ $status }}</span>
                                <span class="font-semibold tabular-nums text-slate-900">{{ $rekap['sekolah']['counts'][$status] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div>
                    @php
                        $maksGrafik = max(1, (int) $grafikHarian->max(fn ($hari) => $hari['hadir'] + $hari['terlambat'] + $hari['sakit'] + $hari['izin'] + $hari['alpa']));
                    @endphp
                    <div class="flex h-40 items-end gap-1.5" role="img" aria-label="Tren kehadiran harian">
                        @forelse ($grafikHarian as $hari)
                            @php
                                $totalHari = $hari['hadir'] + $hari['terlambat'] + $hari['sakit'] + $hari['izin'] + $hari['alpa'];
                                $tinggi = (int) round($totalHari / $maksGrafik * 100);
                            @endphp
                            <div class="flex h-full min-w-0 flex-1 flex-col justify-end" title="{{ $hari['label'] }}: {{ $totalHari }} catatan">
                                <div class="flex h-full flex-col justify-end overflow-hidden rounded-t-xs bg-slate-100">
                                    <div
                                        class="bar-grafik flex w-full flex-col justify-end transition-[height] duration-700 ease-out"
                                        data-tinggi="{{ $tinggi }}"
                                        style="height: 0%"
                                    >
                                        <span class="w-full bg-red-500" style="height: {{ $totalHari ? ($hari['alpa'] / $totalHari * 100) : 0 }}%"></span>
                                        <span class="w-full bg-blue-500" style="height: {{ $totalHari ? ($hari['izin'] / $totalHari * 100) : 0 }}%"></span>
                                        <span class="w-full bg-sky-500" style="height: {{ $totalHari ? ($hari['sakit'] / $totalHari * 100) : 0 }}%"></span>
                                        <span class="w-full bg-amber-500" style="height: {{ $totalHari ? ($hari['terlambat'] / $totalHari * 100) : 0 }}%"></span>
                                        <span class="w-full bg-emerald-500" style="height: {{ $totalHari ? ($hari['hadir'] / $totalHari * 100) : 0 }}%"></span>
                                    </div>
                                </div>
                                <span class="mt-1 truncate text-center text-[10px] text-slate-500">{{ $hari['label'] }}</span>
                            </div>
                        @empty
                            <p class="w-full self-center text-center text-sm text-slate-500">Belum ada data harian pada periode ini.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>
    </div>

    <script>
        function grafikKehadiran() {
            return {
                inisialisasi() {
                    const donut = this.$refs.donut;
                    const total = @js(array_sum($rekap['sekolah']['counts']));
                    const bobot = @js([
                        $rekap['sekolah']['counts']['hadir'],
                        $rekap['sekolah']['counts']['terlambat'],
                        $rekap['sekolah']['counts']['sakit'],
                        $rekap['sekolah']['counts']['izin'],
                        $rekap['sekolah']['counts']['alpa'],
                    ]);
                    const warna = ['#10b981', '#f59e0b', '#0ea5e9', '#3b82f6', '#ef4444'];

                    if (total > 0 && donut) {
                        let awal = 0;
                        const bagian = bobot.map(function (nilai, index) {
                            const akhir = awal + (nilai / total) * 100;
                            const segmen = warna[index] + ' ' + awal.toFixed(2) + '% ' + akhir.toFixed(2) + '%';
                            awal = akhir;

                            return segmen;
                        });
                        donut.style.background = 'conic-gradient(' + bagian.join(', ') + ')';
                        window.requestAnimationFrame(function () {
                            donut.style.opacity = '1';
                        });
                    }

                    this.$nextTick(function () {
                        document.querySelectorAll('.bar-grafik').forEach(function (bar, index) {
                            window.setTimeout(function () {
                                bar.style.height = bar.dataset.tinggi + '%';
                            }, 60 * index);
                        });
                    });
                },
            };
        }

        document.addEventListener('alpine:init', function () {
            window.Alpine.data('grafikKehadiran', grafikKehadiran);
        });
    </script>
</x-app-layout>
