<x-app-layout>
    <x-slot name="breadcrumb">Absensi Saya</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Absensi Saya</h1>
            <p class="mt-1 text-sm text-slate-600">Lihat kehadiran dan jadwal Anda. Data resmi dikelola oleh admin TU.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-3xl space-y-4">
        <nav class="flex flex-wrap gap-2" aria-label="Navigasi portal siswa">
            <a href="{{ route('siswa.absensi') }}" aria-current="page" class="inline-flex h-11 items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white">Absensi</a>
            <a href="{{ route('siswa.absensi.riwayat') }}" class="inline-flex h-11 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Riwayat Koreksi</a>
            <a href="{{ route('siswa.data.edit') }}" class="inline-flex h-11 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Data Diri</a>
        </nav>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80">
                <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Jadwal hari ini</p>
                @if ($jadwal->is_libur)
                    <p class="mt-2 text-lg font-semibold text-slate-900">Libur</p>
                    <p class="mt-1 text-sm text-slate-600">Tidak ada jadwal absensi hari ini.</p>
                @else
                    <p class="mt-2 text-lg font-semibold text-slate-900 tabular-nums">{{ $jadwal->jam_masuk }}</p>
                    <p class="mt-1 text-sm text-slate-600">Jam masuk. Batas terlambat {{ $jadwal->toleransi_terlambat }} menit.</p>
                    <p class="mt-1 text-sm text-slate-600">Mulai pulang {{ $jadwal->jam_mulai_pulang }}.</p>
                @endif
            </div>

            <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80">
                <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Status hari ini</p>
                @forelse ($absensiHariIni as $item)
                    <div class="mt-2 flex items-center justify-between gap-3 text-sm">
                        <span class="text-slate-600">{{ ucfirst($item->mode) }}</span>
                        <span class="font-semibold text-slate-900">{{ ucfirst($item->status) }} <span class="font-normal tabular-nums">{{ $item->waktu?->format('H:i') }}</span></span>
                    </div>
                @empty
                    <p class="mt-2 text-sm text-slate-600">Belum ada catatan kehadiran hari ini.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80">
            <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Ringkasan {{ $bulan }}</p>
            <dl class="mt-3 grid grid-cols-5 gap-2 text-center">
                @foreach (['hadir' => 'H', 'terlambat' => 'T', 'sakit' => 'S', 'izin' => 'I', 'alpa' => 'A'] as $status => $singkatan)
                    <div class="rounded-lg bg-slate-50 px-2 py-3">
                        <dt class="text-xs text-slate-500">{{ $singkatan }}</dt>
                        <dd class="mt-1 text-lg font-semibold text-slate-900 tabular-nums">{{ $ringkasan[$status] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <div class="border-b border-slate-200 px-4 py-3">
                <p class="text-sm font-semibold text-slate-900">Rekap 7 hari terakhir</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm whitespace-nowrap">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-3">Tanggal</th>
                            <th scope="col" class="px-4 py-3">Mode</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Waktu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($harian as $item)
                            <tr>
                                <td class="px-4 py-3 text-slate-600">{{ $item->tanggal->translatedFormat('d F Y') }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ ucfirst($item->mode) }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ ucfirst($item->status) }}</td>
                                <td class="px-4 py-3 text-slate-600 tabular-nums">{{ $item->waktu?->format('H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada catatan kehadiran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <p class="text-xs text-slate-500">Perubahan data sensitif seperti NISN/NIS hanya dapat diajukan melalui admin TU.</p>
    </div>
</x-app-layout>
