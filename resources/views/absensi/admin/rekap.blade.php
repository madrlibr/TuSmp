<x-app-layout>
    <x-slot name="breadcrumb">Rekap Absensi</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Rekap Absensi</h1>
                <p class="mt-1 text-sm text-slate-600">Ringkasan kehadiran harian dan bulanan per kelas dan per sekolah.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a
                    href="{{ route('admin.rekap.export-pdf', array_filter($filters)) }}"
                    class="inline-flex h-11 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M9 15h6"/></svg>
                    <span>Ekspor PDF</span>
                </a>
                <a
                    href="{{ route('admin.rekap.export-excel', array_filter($filters)) }}"
                    class="inline-flex h-11 items-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
                    <span>Ekspor Excel</span>
                </a>
            </div>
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
        </div>

        <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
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
        </div>

        <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <div class="border-b border-slate-200 px-4 py-3">
                <p class="text-sm font-semibold text-slate-900">Detail Absensi</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm whitespace-nowrap">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-3">Tanggal</th>
                            <th scope="col" class="px-4 py-3">NISN</th>
                            <th scope="col" class="px-4 py-3">Nama</th>
                            <th scope="col" class="px-4 py-3">Rombel</th>
                            <th scope="col" class="px-4 py-3">Mode</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($rekap['baris'] as $item)
                            <tr>
                                <td class="px-4 py-3 text-slate-600">{{ $item->tanggal->translatedFormat('d F Y') }}</td>
                                <td class="px-4 py-3 text-slate-600 tabular-nums">{{ $item->student?->nisn ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $item->student?->nama ?? $item->guru?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $item->student?->kelas?->nama_kelas ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ ucfirst($item->mode) }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ ucfirst($item->status) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada data absensi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
