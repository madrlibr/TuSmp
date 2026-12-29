<x-app-layout>
    <x-slot name="breadcrumb">Buku Induk</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Buku Induk Peserta Didik</h1>
                <p class="mt-1 text-sm text-slate-600">Kelola dan unduh PDF Buku Induk per siswa atau buka Buku Induk Register Kurikulum Merdeka.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('admin.buku-induk.kurikulum-merdeka') }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H19a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H6.5a1 1 0 0 1 0-5H20" /><path d="M8 7h6" /><path d="M8 11h8" /></svg>
                    <span>Buku Induk Kurikulum Merdeka</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
        <!-- Search & Filter Toolbar -->
        <form method="GET" action="{{ route('admin.buku-induk.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4">
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative min-w-[210px] flex-1 sm:max-w-xs">
                    <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34" /><circle cx="11" cy="11" r="8" /></svg>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari nama, NISN, NIPD, kelas..."
                        aria-label="Cari siswa"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    />
                </div>

                <div class="w-full sm:w-44">
                    <select
                        name="tingkat_id"
                        aria-label="Filter tingkat"
                        onchange="const k = this.form.querySelector('[name=kelas_id]'); if (k) k.value = ''; this.form.submit();"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">Semua Tingkat</option>
                        @foreach ($tingkats as $tingkatOption)
                            <option value="{{ $tingkatOption->id }}" @selected((string) $selectedTingkatId === (string) $tingkatOption->id)>
                                {{ $tingkatOption->kode_tingkat }} — {{ $tingkatOption->nama_tingkat }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-44">
                    <select
                        name="kelas_id"
                        aria-label="Filter kelas"
                        onchange="this.form.submit()"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">Semua Kelas</option>
                        @foreach ($kelasList as $kelasOption)
                            <option value="{{ $kelasOption->id }}" @selected((string) $selectedKelasId === (string) $kelasOption->id)>
                                {{ $kelasOption->nama_kelas }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-36">
                    <select
                        name="jenis_kelamin"
                        aria-label="Filter jenis kelamin"
                        onchange="this.form.submit()"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">Semua L/P</option>
                        <option value="L" @selected($selectedJenisKelamin === 'L')>Laki-laki</option>
                        <option value="P" @selected($selectedJenisKelamin === 'P')>Perempuan</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900"
                    >
                        Cari
                    </button>

                    @if ($search !== '' || $selectedTingkatId !== '' || $selectedKelasId !== '' || $selectedJenisKelamin !== '')
                        <a
                            href="{{ route('admin.buku-induk.index') }}"
                            class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                    <tr>
                        <th scope="col" class="py-3 pr-4 pl-4 sm:pl-5">No. Urut</th>
                        <th scope="col" class="px-4 py-3">Nomor Induk (NIPD)</th>
                        <th scope="col" class="px-4 py-3">NISN</th>
                        <th scope="col" class="px-4 py-3">Nama Peserta Didik</th>
                        <th scope="col" class="px-4 py-3">L/P</th>
                        <th scope="col" class="px-4 py-3">Kelas</th>
                        <th scope="col" class="py-3 pr-4 pl-4 text-right sm:pr-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($students as $student)
                        @php
                            $noUrut = ($students->currentPage() - 1) * $students->perPage() + $loop->iteration;
                        @endphp
                        <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                            <td class="py-3 pr-4 pl-4 font-medium text-slate-600 tabular-nums sm:pl-5">
                                {{ str_pad((string) $noUrut, 3, '0', STR_PAD_LEFT) }}
                            </td>
                            <td class="px-4 py-3 text-xs font-medium text-slate-800 tabular-nums">
                                {{ $student->nipd ?: '-' }}
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600 tabular-nums">
                                {{ $student->nisn ?: '-' }}
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-900">
                                {{ $student->nama }}
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-700">
                                {{ $student->jenis_kelamin ?: '-' }}
                            </td>
                            <td class="px-4 py-3">
                                @if ($student->kelas)
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20">
                                        {{ $student->kelas->nama_kelas }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3 pr-4 pl-4 text-right sm:pr-5">
                                <div class="inline-flex items-center gap-1.5">
                                    <a
                                        href="{{ route('admin.buku-induk.kurikulum-merdeka', ['student_id' => $student->id]) }}"
                                        class="inline-flex h-8 items-center gap-1 rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800"
                                    >
                                        <svg class="size-3.5 text-blue-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" /><circle cx="12" cy="12" r="3" /></svg>
                                        <span>Lihat di Buku</span>
                                    </a>
                                    <a
                                        href="{{ route('admin.students.buku-induk', $student) }}"
                                        class="inline-flex h-8 items-center gap-1 rounded-md border border-blue-200 bg-blue-50 px-2.5 text-xs font-medium text-blue-800 transition-colors duration-150 hover:bg-blue-100"
                                    >
                                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="7 10 12 15 17 10" /><line x1="12" x2="12" y1="15" y2="3" /></svg>
                                        <span>Download PDF</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">
                                Tidak ada data siswa yang sesuai dengan pencarian atau filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($students->hasPages() || $students->total() > 0)
            <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <p class="text-xs text-slate-500 tabular-nums">
                    @if ($students->total() > 0)
                        Menampilkan <span class="font-medium text-slate-800">{{ $students->firstItem() }}</span>–<span class="font-medium text-slate-800">{{ $students->lastItem() }}</span> dari <span class="font-medium text-slate-800">{{ $students->total() }}</span> siswa
                    @else
                        0 siswa
                    @endif
                </p>
                <div>
                    {{ $students->links() }}
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
