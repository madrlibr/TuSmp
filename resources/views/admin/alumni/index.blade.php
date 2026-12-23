<x-app-layout>
    <x-slot name="breadcrumb">Alumni</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Data Alumni</h1>
                <p class="mt-1 text-sm text-slate-600">Arsip siswa yang telah lulus dari kelas IX beserta data terakhirnya.</p>
            </div>
            <a
                href="{{ route('admin.naik-kelas.index') }}"
                class="inline-flex h-11 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5" /><path d="m5 12 7-7 7 7" /></svg>
                <span>Naik Kelas</span>
            </a>
        </div>
    </x-slot>

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
        <form method="GET" action="{{ route('admin.alumni.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative flex-1 sm:max-w-xs">
                    <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34"/><circle cx="11" cy="11" r="8"/></svg>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari nama, NISN, NIK, kelas..."
                        aria-label="Cari alumni"
                        class="block h-11 w-full rounded-lg border-0 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    />
                </div>
                <div class="flex items-center gap-2">
                    <select
                        name="tahun_lulus"
                        aria-label="Filter tahun lulus"
                        class="block h-11 rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">Semua Tahun Lulus</option>
                        @foreach ($tahunList as $tahun)
                            <option value="{{ $tahun }}" @selected((string) $tahun === $selectedTahun)>Lulus {{ $tahun }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="inline-flex h-11 cursor-pointer items-center justify-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Cari</button>
                    @if ($search !== '' || $selectedTahun !== '')
                        <a href="{{ route('admin.alumni.index') }}" class="inline-flex h-11 items-center justify-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50">Reset</a>
                    @endif
                </div>
            </div>
            <p class="text-xs text-slate-500 tabular-nums">
                Total alumni: <span class="font-semibold text-slate-800">{{ $totalAlumni }}</span>
            </p>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                    <tr>
                        <th scope="col" class="py-3 pr-4 pl-4 sm:pl-5">#</th>
                        <th scope="col" class="px-4 py-3">Nama Alumni</th>
                        <th scope="col" class="px-4 py-3">NISN / NIK / NIPD</th>
                        <th scope="col" class="px-4 py-3">Kelas Terakhir</th>
                        <th scope="col" class="px-4 py-3">L/P &amp; TTL</th>
                        <th scope="col" class="px-4 py-3">Tahun Lulus</th>
                        <th scope="col" class="py-3 pr-4 pl-4 text-right sm:pr-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($alumnis as $alumni)
                        <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                            <td class="py-3 pr-4 pl-4 text-slate-500 tabular-nums sm:pl-5">{{ $alumnis->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-amber-800">{{ $alumni->initials() }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-slate-900">{{ $alumni->nama }}</p>
                                        <p class="truncate text-xs text-slate-500">{{ $alumni->email ?: '-' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                <p>NISN: <span class="font-medium text-slate-800">{{ $alumni->nisn ?: '-' }}</span></p>
                                <p>NIK: {{ $alumni->nik ?: '-' }}</p>
                                <p>NIPD: {{ $alumni->nipd ?: '-' }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700 ring-1 ring-inset ring-slate-300">{{ $alumni->kelas_terakhir ?: '-' }}</span>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                <p class="font-medium text-slate-800">{{ $alumni->jenisKelaminLabel() }}</p>
                                <p>{{ $alumni->ttlLabel() }}</p>
                            </td>
                            <td class="px-4 py-3 text-slate-600 tabular-nums">{{ $alumni->tahun_lulus }}</td>
                            <td class="py-3 pr-4 pl-4 text-right sm:pr-5">
                                <a
                                    href="{{ route('admin.alumni.show', $alumni) }}"
                                    class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800"
                                >
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">
                                Belum ada data alumni. Alumni terbentuk saat siswa kelas IX diproses melalui menu Naik Kelas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($alumnis->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 sm:px-5">
                {{ $alumnis->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
