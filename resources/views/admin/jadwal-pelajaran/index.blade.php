<x-app-layout>
    <x-slot name="breadcrumb">Jadwal Pelajaran</x-slot>

    @php
        $totalClassCols = max(1, collect($tingkatGroups)->sum(fn ($g) => count($g['classes'])));
        $dinasRegion = strtoupper((string) config('school.dinas_region', 'KABUPATEN BANDUNG BARAT'));
        $schoolName = strtoupper((string) config('school.name', 'SMPN 3 CIPATAT'));
        $schoolAddress = $schoolProfile?->displayAddress() ?: (string) config('school.address', '-');
        $schoolLogoUrl = $schoolProfile?->logo_url;
        $schoolContacts = array_filter([
            filled($schoolProfile?->phone) ? 'Telp: '.$schoolProfile->phone : null,
            filled($schoolProfile?->email) ? 'Email: '.$schoolProfile->email : null,
        ]);
        $tahunNama = trim((string) ($tahunAjaranAktif?->nama ?? ''));
        $tahunSemester = trim((string) ($tahunAjaranAktif?->semester ?? ''));
        $tahunLabel = $tahunNama !== ''
            ? $tahunNama.(($tahunSemester !== '' && ! str_contains(strtolower($tahunNama), strtolower($tahunSemester))) ? ' - '.ucfirst($tahunSemester) : '')
            : now()->year.' / '.(now()->year + 1);
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Jadwal Pelajaran</h1>
                <p class="mt-0.5 text-sm text-slate-500">Matriks jadwal proses belajar mengajar interaktif dengan deteksi bentrok guru otomatis.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('admin.guru-pengajar.index') }}"
                    class="inline-flex h-9 items-center gap-1.5 rounded-md border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                >
                    <span>Guru Pengajar</span>
                </a>
                <a
                    href="{{ route('admin.jam-pelajaran.index') }}"
                    class="inline-flex h-9 items-center gap-1.5 rounded-md border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                >
                    <span>Jam Pelajaran</span>
                </a>
                <a
                    href="{{ route('admin.jadwal-pelajaran.export.excel', array_filter(['semua' => $hariFilter === '' ? 1 : null, 'hari' => $hariFilter !== '' ? $hariFilter : null, 'tingkat_id' => $selectedTingkatId !== '' ? $selectedTingkatId : null], fn ($v) => filled($v))) }}"
                    class="inline-flex h-9 items-center gap-1.5 rounded-md border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                >
                    <span>Export Excel</span>
                </a>
                <a
                    href="{{ route('admin.jadwal-pelajaran.export.pdf', array_filter(['semua' => $hariFilter === '' ? 1 : null, 'hari' => $hariFilter !== '' ? $hariFilter : null, 'tingkat_id' => $selectedTingkatId !== '' ? $selectedTingkatId : null], fn ($v) => filled($v))) }}"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex h-9 items-center gap-1.5 rounded-md bg-blue-800 px-3.5 text-xs font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" /><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6" /><rect x="6" y="14" width="12" height="8" rx="1" /></svg>
                    <span>Cetak PDF</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div id="jadwal-matrix-app" class="space-y-3">
        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('admin.jadwal-pelajaran.index') }}" class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-slate-200 bg-white px-3.5 py-2.5">
            <div class="flex flex-wrap items-center gap-2">
                <label for="filter-hari" class="text-xs font-medium text-slate-600">Hari</label>
                <select
                    id="filter-hari"
                    name="hari"
                    onchange="this.form.submit()"
                    class="h-8 rounded border-0 bg-slate-50 px-2.5 text-xs font-medium text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                >
                    <option value="">Semua Hari</option>
                    @foreach ($hariOptions as $dayKey => $dayLabel)
                        <option value="{{ $dayKey }}" @selected($hariFilter === $dayKey)>{{ $dayLabel }}</option>
                    @endforeach
                </select>

                <label for="filter-tingkat" class="ml-2 text-xs font-medium text-slate-600">Tingkat</label>
                <select
                    id="filter-tingkat"
                    name="tingkat_id"
                    onchange="this.form.submit()"
                    class="h-8 rounded border-0 bg-slate-50 px-2.5 text-xs font-medium text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                >
                    <option value="">Semua Tingkat</option>
                    @foreach ($tingkats as $tingkat)
                        <option value="{{ $tingkat->id }}" @selected((string) $selectedTingkatId === (string) $tingkat->id)>
                            {{ $tingkat->kode_tingkat }} - {{ $tingkat->nama_tingkat }}
                        </option>
                    @endforeach
                </select>

                @if ($hariFilter !== '' || $selectedTingkatId !== '')
                    <a href="{{ route('admin.jadwal-pelajaran.index') }}" class="inline-flex h-8 items-center rounded border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-600 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </div>

            <div class="flex items-center gap-2 text-xs">
                <span id="conflict-badge" class="{{ $conflictCount > 0 ? 'inline-flex' : 'hidden' }} items-center gap-1.5 rounded bg-red-600 px-2.5 py-1 text-[11px] font-semibold text-white tabular-nums">
                    <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
                    <span id="conflict-badge-text">{{ $conflictCount }} sel bentrok (guru dobel di jam sama)</span>
                </span>
            </div>
        </form>

        {{-- Kop Jadwal Solid & Berwarna (Data dari Profil Sekolah) --}}
        <div class="overflow-hidden rounded-md border border-slate-400">
            <div class="bg-blue-800 px-5 py-3.5 text-white">
                <div class="flex flex-col items-center justify-center gap-3 text-center sm:flex-row">
                    @if ($schoolLogoUrl)
                        <img src="{{ $schoolLogoUrl }}" alt="Logo {{ $schoolName }}" class="h-14 w-14 shrink-0 rounded border border-white/30 bg-white object-contain p-1">
                    @endif
                    <div class="min-w-0 flex-1 text-center">
                        <p class="text-[11px] font-semibold uppercase tracking-widest text-blue-100">PEMERINTAH {{ $dinasRegion }}</p>
                        <h2 class="mt-0.5 text-lg font-bold uppercase tracking-tight text-white">{{ $schoolName }}</h2>
                        <p class="text-xs text-blue-100">{{ $schoolAddress }}</p>
                        @if (! empty($schoolContacts))
                            <p class="mt-0.5 text-[11px] text-blue-200">{{ implode('  ·  ', $schoolContacts) }}</p>
                        @endif
                    </div>
                    @if ($schoolLogoUrl)
                        <div class="hidden h-14 w-14 shrink-0 sm:block" aria-hidden="true"></div>
                    @endif
                </div>
            </div>
            <div class="bg-slate-700 px-4 py-2 text-center text-white">
                <p class="text-xs font-bold uppercase tracking-wider">JADWAL PROSES BELAJAR MENGAJAR</p>
                <p class="mt-0.5 text-[11px] font-medium text-slate-200">TAHUN PELAJARAN {{ $tahunLabel }}</p>
            </div>
        </div>

        {{-- Petunjuk Admin Solid --}}
        <div class="flex flex-wrap items-center gap-2 rounded-md bg-sky-600 px-3.5 py-2 text-xs text-white">
            <span class="font-bold">Petunjuk:</span>
            <span>Klik <strong>+</strong> pada sel kosong untuk memilih mapel/guru, klik <strong>Kode Guru</strong> untuk ubah, atau tekan <strong>×</strong> saat hover untuk menghapus.</span>
            <span>Bentrok jam sama otomatis berwarna <span class="inline-block rounded bg-red-600 px-1.5 py-0.5 text-[10px] font-bold text-white ring-1 ring-white/50">MERAH</span>.</span>
        </div>

        @if ($kelasList->isEmpty())
            <div class="rounded-md border border-slate-200 bg-white px-4 py-12 text-center text-sm text-slate-500">
                Belum ada data kelas untuk ditampilkan.
                <a href="{{ route('admin.kelas.index') }}" class="font-medium text-blue-800 hover:underline">Kelola Kelas</a>
            </div>
        @elseif (empty($matrixDays))
            <div class="rounded-md border border-slate-200 bg-white px-4 py-12 text-center text-sm text-slate-500">
                Belum ada jam pelajaran aktif untuk ditampilkan.
                <a href="{{ route('admin.jam-pelajaran.index') }}" class="font-medium text-blue-800 hover:underline">Kelola Jam Pelajaran</a>
            </div>
        @else
            {{-- Main Split Layout: Left Teacher Code Table (No Jam Column) + Right Day Schedule Matrix --}}
            <div class="flex flex-col items-start gap-3 xl:flex-row">
                {{-- LEFT: Legend Kode & Nama Guru (tanpa kolom Jam) --}}
                <aside class="w-full shrink-0 xl:sticky xl:top-20 xl:w-64">
                    <div class="overflow-hidden rounded-md border border-slate-400 bg-white">
                        <table class="w-full border-collapse text-[11px]">
                            <thead>
                                <tr class="bg-slate-800 text-white">
                                    <th scope="col" class="w-14 border-b border-r border-slate-600 px-2 py-2 text-center font-semibold">Kode</th>
                                    <th scope="col" class="border-b border-slate-600 px-2.5 py-2 text-left font-semibold">Nama Guru</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-300">
                                @forelse ($guruPengajarList as $gp)
                                    <tr class="{{ $loop->even ? 'bg-slate-100' : 'bg-white' }} hover:bg-blue-50" title="{{ $gp->mataPelajaran?->kode_pelajaran }} - {{ $gp->mataPelajaran?->nama_mata_pelajaran }}">
                                        <td class="border-r border-slate-300 px-2 py-1.5 text-center font-bold text-red-700 tabular-nums">
                                            {{ $gp->kode_guru }}
                                        </td>
                                        <td class="px-2.5 py-1.5 text-slate-900">
                                            <span class="block truncate font-semibold">{{ $gp->guru?->nama_gelar ?? '-' }}</span>
                                            <span class="block truncate text-[10px] text-slate-600">{{ $gp->mataPelajaran?->kode_pelajaran }} - {{ $gp->mataPelajaran?->nama_mata_pelajaran }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="bg-slate-50 px-3 py-5 text-center text-slate-600">
                                            Belum ada data guru pengajar.
                                            <a href="{{ route('admin.guru-pengajar.create') }}" class="font-semibold text-blue-800 hover:underline">Tambah</a>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </aside>

                {{-- RIGHT: Stacked Day Schedule Matrix --}}
                <div class="min-w-0 flex-1 space-y-4 overflow-x-auto">
                    @foreach ($matrixDays as $day)
                        @php
                            $rowCount = count($day['rows']);
                            $jpCounter = 0;
                        @endphp
                        <div class="overflow-x-auto rounded-md border border-slate-400 bg-white">
                            <table class="w-full min-w-[680px] border-collapse text-center text-[11px]" data-day-table="{{ $day['hari'] }}">
                                <thead>
                                    <tr>
                                        <th scope="col" rowspan="2" class="w-16 border-b border-r border-slate-600 bg-slate-800 px-2 py-1.5 font-semibold uppercase text-white">
                                            HARI
                                        </th>
                                        <th scope="col" rowspan="2" class="w-24 border-b border-r border-slate-600 bg-slate-800 px-2 py-1.5 font-semibold uppercase text-white">
                                            WAKTU
                                        </th>
                                        <th scope="col" rowspan="2" class="w-10 border-b border-r border-slate-600 bg-slate-800 px-1 py-1.5 font-semibold uppercase text-white">
                                            JAM
                                        </th>
                                        @foreach ($tingkatGroups as $group)
                                            <th
                                                scope="colgroup"
                                                colspan="{{ count($group['classes']) }}"
                                                class="border-b border-r border-slate-400 px-2 py-1.5 font-bold uppercase last:border-r-0 {{ $group['theme']['header_bg'] }} {{ $group['theme']['header_text'] }}"
                                            >
                                                {{ $group['label'] }}
                                            </th>
                                        @endforeach
                                    </tr>
                                    <tr>
                                        @foreach ($tingkatGroups as $group)
                                            @foreach ($group['classes'] as $cls)
                                                <th
                                                    scope="col"
                                                    title="{{ $cls['nama_kelas'] }}"
                                                    class="min-w-[44px] border-b border-r border-slate-400 px-1 py-1 font-bold last:border-r-0 {{ $group['theme']['header_bg'] }} {{ $group['theme']['header_text'] }}"
                                                >
                                                    {{ $cls['short_label'] }}
                                                </th>
                                            @endforeach
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($day['rows'] as $rowIndex => $row)
                                        @php
                                            $jam = $row['jam'];
                                            $isBreak = $row['type'] === 'istirahat';
                                            if (! $isBreak) {
                                                $jpCounter++;
                                            }
                                        @endphp
                                        <tr data-row-key="{{ $day['hari'] }}|{{ $jam->id }}">
                                            @if ($rowIndex === 0)
                                                <td
                                                    rowspan="{{ $rowCount }}"
                                                    class="border-r border-slate-400 bg-slate-200 px-2 py-2 align-middle font-bold uppercase tracking-wider text-red-700"
                                                >
                                                    {{ $day['label'] }}
                                                </td>
                                            @endif

                                            <td class="border-b border-r border-slate-300 {{ $isBreak ? 'bg-slate-200 text-slate-700' : 'bg-slate-50 text-red-700' }} px-1.5 py-1.5 font-semibold tabular-nums whitespace-nowrap">
                                                {{ $jam->jam_mulai }} - {{ $jam->jam_selesai }}
                                            </td>
                                            <td class="border-b border-r border-slate-300 {{ $isBreak ? 'bg-slate-200 text-slate-700' : 'bg-slate-50 text-slate-900' }} px-1 py-1.5 font-bold tabular-nums">
                                                {{ $isBreak ? '0' : $jpCounter }}
                                            </td>

                                            @if ($isBreak)
                                                <td
                                                    colspan="{{ $totalClassCols }}"
                                                    class="border-b border-slate-300 bg-slate-200 px-2 py-1.5 text-[10px] font-bold uppercase tracking-wide text-slate-700"
                                                >
                                                    {{ $jam->nama_kegiatan }}
                                                </td>
                                            @else
                                                @foreach ($tingkatGroups as $group)
                                                    @foreach ($group['classes'] as $cls)
                                                        @php
                                                            $cellKey = $day['hari'].'|'.$jam->id.'|'.$cls['id'];
                                                            $cell = $row['cells'][$cls['id']] ?? null;
                                                            $isConflict = isset($conflictKeys[$cellKey]);
                                                        @endphp
                                                        <td
                                                            data-jadwal-cell
                                                            data-cell-key="{{ $cellKey }}"
                                                            data-hari="{{ $day['hari'] }}"
                                                            data-hari-label="{{ $day['label'] }}"
                                                            data-jam-id="{{ $jam->id }}"
                                                            data-jam-label="Jam {{ $jpCounter }} ({{ $jam->jam_mulai }} - {{ $jam->jam_selesai }})"
                                                            data-kelas-id="{{ $cls['id'] }}"
                                                            data-kelas-label="{{ $cls['nama_kelas'] }}"
                                                            data-base-bg="{{ $group['theme']['cell_bg'] }}"
                                                            data-teacher-key="{{ $cell['teacher_key'] ?? '' }}"
                                                            class="group relative h-9 border-b border-r border-slate-300 p-0 align-middle transition-colors last:border-r-0 {{ $isConflict ? 'bg-red-600 text-white' : $group['theme']['cell_bg'].' text-slate-900' }}"
                                                        >
                                                            <button
                                                                type="button"
                                                                data-cell-open
                                                                title="{{ $cell ? ($cell['display_code'].' - '.$cell['nama_guru'].' ('.$cell['nama_mapel'].')') : 'Klik untuk isi jadwal '.$cls['nama_kelas'] }}"
                                                                class="flex h-full w-full cursor-pointer items-center justify-center px-1 text-[11px] font-bold transition hover:bg-black/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-800"
                                                            >
                                                                @if ($cell)
                                                                    <span data-cell-label class="truncate">{{ $cell['display_code'] }}</span>
                                                                @else
                                                                    <span data-cell-label class="text-slate-500 group-hover:text-blue-800">+</span>
                                                                @endif
                                                            </button>

                                                            <button
                                                                type="button"
                                                                data-cell-clear
                                                                aria-label="Hapus slot jadwal"
                                                                title="Hapus slot ini"
                                                                class="{{ $cell ? 'flex' : 'hidden' }} absolute top-0.5 right-0.5 h-3.5 w-3.5 cursor-pointer items-center justify-center rounded bg-red-600 text-[9px] font-bold leading-none text-white opacity-0 transition hover:bg-red-700 group-hover:opacity-100"
                                                            >
                                                                ×
                                                            </button>
                                                        </td>
                                                    @endforeach
                                                @endforeach
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- Modal Picker Mata Pelajaran / Guru Pengajar --}}
    <div
        id="jadwal-picker-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="jadwal-picker-title"
    >
        <div class="w-full max-w-md overflow-hidden rounded-md border border-slate-200 bg-white shadow-lg">
            <div class="flex items-start justify-between border-b border-slate-200 px-4 py-3">
                <div>
                    <h3 id="jadwal-picker-title" class="text-sm font-bold text-slate-900">Pilih Mata Pelajaran / Guru</h3>
                    <p id="jadwal-picker-subtitle" class="mt-0.5 text-xs text-slate-500"></p>
                </div>
                <button
                    type="button"
                    id="jadwal-picker-close"
                    class="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                    aria-label="Tutup modal"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>

            <div class="p-4">
                <input
                    type="search"
                    id="jadwal-picker-search"
                    placeholder="Cari kode guru, nama guru, atau mata pelajaran..."
                    class="mb-3 block h-9 w-full rounded border-0 bg-slate-50 px-3 text-xs text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                />

                <div id="jadwal-picker-list" class="max-h-72 divide-y divide-slate-100 overflow-y-auto rounded border border-slate-200"></div>

                <div class="mt-3 flex items-center justify-between gap-2 border-t border-slate-200 pt-3">
                    <button
                        type="button"
                        id="jadwal-picker-clear"
                        class="hidden h-8 cursor-pointer items-center rounded border border-red-200 bg-red-50 px-3 text-xs font-medium text-red-600 hover:bg-red-100"
                    >
                        Kosongkan Sel
                    </button>
                    <button
                        type="button"
                        id="jadwal-picker-cancel"
                        class="ml-auto inline-flex h-8 cursor-pointer items-center rounded border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script id="jadwal-picker-data" type="application/json">@json($pickerItems)</script>

    <script>
        (function () {
            const updateUrl = @json(route('admin.jadwal-pelajaran.cell.update'));
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const pickerItems = JSON.parse(document.getElementById('jadwal-picker-data')?.textContent || '[]');

            const modal = document.getElementById('jadwal-picker-modal');
            const subtitleEl = document.getElementById('jadwal-picker-subtitle');
            const searchInput = document.getElementById('jadwal-picker-search');
            const listEl = document.getElementById('jadwal-picker-list');
            const clearBtn = document.getElementById('jadwal-picker-clear');
            const closeBtn = document.getElementById('jadwal-picker-close');
            const cancelBtn = document.getElementById('jadwal-picker-cancel');
            const conflictBadge = document.getElementById('conflict-badge');
            const conflictBadgeText = document.getElementById('conflict-badge-text');

            let activeCell = null;

            function recomputeConflicts() {
                let totalConflicts = 0;
                const rows = document.querySelectorAll('tr[data-row-key]');

                rows.forEach((row) => {
                    const cells = Array.from(row.querySelectorAll('td[data-jadwal-cell]'));
                    const counts = {};

                    cells.forEach((cell) => {
                        const tk = (cell.dataset.teacherKey || '').trim();
                        if (tk !== '') {
                            counts[tk] = (counts[tk] || 0) + 1;
                        }
                    });

                    cells.forEach((cell) => {
                        const tk = (cell.dataset.teacherKey || '').trim();
                        const baseBg = cell.dataset.baseBg || 'bg-white';
                        const isConflict = tk !== '' && counts[tk] > 1;

                        if (isConflict) {
                            totalConflicts++;
                            cell.classList.remove(baseBg, 'bg-white', 'bg-slate-100', 'bg-amber-100', 'bg-sky-100', 'bg-emerald-100', 'bg-violet-100', 'bg-rose-100', 'text-slate-900');
                            cell.classList.add('bg-red-600', 'text-white');
                        } else {
                            cell.classList.remove('bg-red-600', 'text-white');
                            cell.classList.add(baseBg, 'text-slate-900');
                        }
                    });
                });

                if (conflictBadge && conflictBadgeText) {
                    if (totalConflicts > 0) {
                        conflictBadge.classList.remove('hidden');
                        conflictBadge.classList.add('inline-flex');
                        conflictBadgeText.textContent = `${totalConflicts} sel bentrok (guru dobel di jam sama)`;
                    } else {
                        conflictBadge.classList.add('hidden');
                        conflictBadge.classList.remove('inline-flex');
                    }
                }
            }

            function renderPickerList(query = '') {
                const q = query.trim().toLowerCase();
                const filtered = pickerItems.filter((item) => {
                    if (!q) return true;
                    return [item.display_code, item.kode_guru, item.nama_guru, item.kode_mapel, item.nama_mapel]
                        .some((v) => String(v || '').toLowerCase().includes(q));
                });

                if (filtered.length === 0) {
                    listEl.innerHTML = '<div class="px-3 py-6 text-center text-xs text-slate-500">Tidak ada data guru / mata pelajaran yang cocok.</div>';
                    return;
                }

                listEl.innerHTML = '';
                filtered.forEach((item) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'flex w-full cursor-pointer items-center justify-between gap-2 px-3 py-2 text-left text-xs transition hover:bg-blue-50';
                    btn.innerHTML = `
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span class="inline-flex min-w-10 shrink-0 items-center justify-center rounded bg-red-50 px-1.5 py-0.5 font-mono text-[11px] font-bold text-red-600 ring-1 ring-inset ring-red-200">
                                ${escapeHtml(item.display_code)}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-slate-900">${escapeHtml(item.nama_guru || item.nama_mapel)}</p>
                                <p class="truncate text-[11px] text-slate-500">${escapeHtml(item.kode_mapel)} - ${escapeHtml(item.nama_mapel)}</p>
                            </div>
                        </div>
                        <span class="shrink-0 text-[10px] font-medium text-blue-800">Pilih</span>
                    `;
                    btn.addEventListener('click', () => saveCell(item));
                    listEl.appendChild(btn);
                });
            }

            function escapeHtml(str) {
                return String(str || '').replace(/[&<>"']/g, (m) => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
                })[m]);
            }

            function openModal(cell) {
                activeCell = cell;
                subtitleEl.textContent = `${cell.dataset.hariLabel} • ${cell.dataset.jamLabel} • Kelas ${cell.dataset.kelasLabel}`;
                searchInput.value = '';
                const hasValue = (cell.dataset.teacherKey || '') !== '' || (cell.querySelector('[data-cell-label]')?.textContent?.trim() !== '+');
                if (hasValue) {
                    clearBtn.classList.remove('hidden');
                    clearBtn.classList.add('inline-flex');
                } else {
                    clearBtn.classList.add('hidden');
                    clearBtn.classList.remove('inline-flex');
                }
                renderPickerList('');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                setTimeout(() => searchInput.focus(), 50);
            }

            function closeModal() {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                activeCell = null;
            }

            async function saveCell(item, targetCell = activeCell) {
                if (!targetCell) return;

                const payload = {
                    hari: targetCell.dataset.hari,
                    kelas_id: Number(targetCell.dataset.kelasId),
                    jam_pelajaran_id: Number(targetCell.dataset.jamId),
                    guru_pengajar_id: item ? item.guru_pengajar_id : null,
                    mata_pelajaran_id: item ? item.mata_pelajaran_id : null,
                };

                try {
                    const res = await fetch(updateUrl, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify(payload),
                    });

                    const data = await res.json().catch(() => null);
                    if (!res.ok) {
                        if (typeof window.showToast === 'function') {
                            window.showToast('error', data?.message || 'Gagal menyimpan jadwal.');
                        }
                        return;
                    }

                    const labelEl = targetCell.querySelector('[data-cell-label]');
                    const openBtn = targetCell.querySelector('[data-cell-open]');
                    const cellClearBtn = targetCell.querySelector('[data-cell-clear]');

                    if (data && data.cell) {
                        targetCell.dataset.teacherKey = data.cell.teacher_key || '';
                        if (labelEl) {
                            labelEl.textContent = data.cell.display_code;
                            labelEl.classList.remove('text-slate-400', 'group-hover:text-blue-700');
                        }
                        if (openBtn) {
                            openBtn.title = `${data.cell.display_code} - ${data.cell.nama_guru} (${data.cell.nama_mapel})`;
                        }
                        if (cellClearBtn) {
                            cellClearBtn.classList.remove('hidden');
                            cellClearBtn.classList.add('flex');
                        }
                    } else {
                        targetCell.dataset.teacherKey = '';
                        if (labelEl) {
                            labelEl.textContent = '+';
                            labelEl.classList.add('text-slate-400', 'group-hover:text-blue-700');
                        }
                        if (openBtn) {
                            openBtn.title = `Klik untuk isi jadwal ${targetCell.dataset.kelasLabel}`;
                        }
                        if (cellClearBtn) {
                            cellClearBtn.classList.add('hidden');
                            cellClearBtn.classList.remove('flex');
                        }
                    }

                    recomputeConflicts();
                    if (targetCell === activeCell) {
                        closeModal();
                    }
                } catch (err) {
                    if (typeof window.showToast === 'function') {
                        window.showToast('error', 'Koneksi terputus saat menyimpan jadwal.');
                    }
                }
            }

            document.querySelectorAll('td[data-jadwal-cell]').forEach((cell) => {
                const openBtn = cell.querySelector('[data-cell-open]');
                const cellClearBtn = cell.querySelector('[data-cell-clear]');

                openBtn?.addEventListener('click', () => openModal(cell));
                cellClearBtn?.addEventListener('click', (e) => {
                    e.stopPropagation();
                    saveCell(null, cell);
                });
            });

            searchInput?.addEventListener('input', (e) => renderPickerList(e.target.value));
            clearBtn?.addEventListener('click', () => saveCell(null, activeCell));
            closeBtn?.addEventListener('click', closeModal);
            cancelBtn?.addEventListener('click', closeModal);
            modal?.addEventListener('click', (e) => {
                if (e.target === modal) closeModal();
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                    closeModal();
                }
            });
        })();
    </script>
</x-app-layout>
