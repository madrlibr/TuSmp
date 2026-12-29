<x-app-layout>
    <x-slot name="breadcrumb">Jadwal Pelajaran</x-slot>

    @php
        $kelasHeaderPalette = [
            'bg-blue-600',
            'bg-amber-600',
            'bg-rose-600',
            'bg-violet-600',
            'bg-teal-600',
            'bg-orange-600',
            'bg-cyan-600',
            'bg-fuchsia-600',
        ];
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Jadwal Pelajaran</h1>
                <p class="mt-1 text-sm text-slate-600">Susun jadwal mata pelajaran per hari, kelas, dan jam pelajaran. Hari ini otomatis terpilih saat halaman dibuka; jika belum ada jam, hari pertama yang memiliki jam pelajaran ditampilkan.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('admin.jam-pelajaran.index') }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="M12 6v6l4 2" /></svg>
                    <span>Jam Pelajaran</span>
                </a>
                <a
                    href="{{ route('admin.mata-pelajaran.index') }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H19a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H6.5a1 1 0 0 1 0-5H20" /></svg>
                    <span>Mata Pelajaran</span>
                </a>
                <a
                    href="{{ route('admin.jadwal-pelajaran.export', array_filter(['hari' => $hari, 'tingkat_id' => $selectedTingkatId !== '' ? $selectedTingkatId : null], fn ($value) => filled($value))) }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V3" /><path d="m7 10 5 5 5-5" /><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /></svg>
                    <span>Download / Export</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="mb-4 rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Pilih hari jadwal pelajaran">
                @foreach ($hariOptions as $dayKey => $dayLabel)
                    @php
                        $dayParams = array_filter([
                            'hari' => $dayKey,
                            'tingkat_id' => $selectedTingkatId !== '' ? $selectedTingkatId : null,
                        ], fn ($value) => filled($value));
                        $isActiveDay = $hari === $dayKey;
                    @endphp
                    <a
                        href="{{ route('admin.jadwal-pelajaran.index', $dayParams) }}"
                        role="tab"
                        aria-selected="{{ $isActiveDay ? 'true' : 'false' }}"
                        class="inline-flex h-9 items-center rounded-lg px-3.5 text-sm font-semibold uppercase tracking-wide transition-colors duration-150 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800 {{ $isActiveDay ? 'bg-blue-800 text-white shadow-xs' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                    >
                        {{ $dayLabel }}
                        @if ($todayHari === $dayKey)
                            <span class="ml-1.5 rounded-full px-1.5 py-0.5 text-[10px] font-medium normal-case {{ $isActiveDay ? 'bg-white/20 text-white' : 'bg-blue-50 text-blue-800' }}">Hari ini</span>
                        @endif
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('admin.jadwal-pelajaran.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="hari" value="{{ $hari }}">
                <label for="jadwal-tingkat" class="text-xs font-medium text-slate-600">Tingkat:</label>
                <select
                    id="jadwal-tingkat"
                    name="tingkat_id"
                    onchange="this.form.submit()"
                    class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800 sm:w-48"
                >
                    <option value="">Semua Tingkat</option>
                    @foreach ($tingkats as $tingkat)
                        <option value="{{ $tingkat->id }}" @selected((string) $selectedTingkatId === (string) $tingkat->id)>
                            {{ $tingkat->kode_tingkat }} - {{ $tingkat->nama_tingkat }}
                        </option>
                    @endforeach
                </select>
                @if ($selectedTingkatId !== '')
                    <a
                        href="{{ route('admin.jadwal-pelajaran.index', ['hari' => $hari]) }}"
                        class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                    >
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-3 text-xs text-slate-500">
            <p>
                Hari aktif: <span class="font-semibold uppercase text-slate-800">{{ $labelHari }}</span>
                @if ($todayHari !== $hari)
                    <a href="{{ route('admin.jadwal-pelajaran.index', array_filter(['hari' => $todayHari, 'tingkat_id' => $selectedTingkatId !== '' ? $selectedTingkatId : null], fn ($value) => filled($value))) }}" class="ml-2 font-medium text-blue-800 hover:underline">Kembali ke hari ini</a>
                @endif
            </p>
            <p>Klik sel mata pelajaran untuk langsung memilih mapel. Tekan tombol × pada sel untuk menghapus mapel. Baris kosong tidak disertakan saat export atau download.</p>
        </div>
    </div>

    @if ($kelasList->isEmpty())
        <div class="rounded-xl bg-white px-4 py-10 text-center text-sm text-slate-500 shadow-xs ring-1 ring-slate-200/80">
            Belum ada data kelas untuk ditampilkan.
            <a href="{{ route('admin.kelas.index') }}" class="font-medium text-blue-800 hover:underline">Kelola Kelas</a>
        </div>
    @elseif ($jamList->isEmpty())
        <div class="rounded-xl bg-white px-4 py-10 text-center text-sm text-slate-500 shadow-xs ring-1 ring-slate-200/80">
            Belum ada jam pelajaran aktif untuk hari {{ $labelHari }}.
            <a href="{{ route('admin.jam-pelajaran.index') }}" class="font-medium text-blue-800 hover:underline">Kelola Jam Pelajaran</a>
        </div>
    @else
        <div class="overflow-hidden rounded-lg bg-white shadow-xs ring-1 ring-slate-300">
            <div class="overflow-x-auto">
                <table class="w-full table-fixed border-collapse border border-slate-300 text-left text-xs" style="min-width: {{ 176 + max(1, $kelasList->count()) * 128 }}px;">
                    <thead class="text-[11px] font-semibold text-white">
                        <tr>
                            <th scope="col" class="w-12 border border-emerald-900/30 bg-emerald-800 px-2 py-1 text-center">Jam</th>
                            <th scope="col" class="w-32 border border-emerald-900/30 bg-emerald-800 px-2 py-1">Waktu</th>
                            @foreach ($kelasList as $kelas)
                                @php
                                    $headerColor = $kelasHeaderPalette[$loop->index % count($kelasHeaderPalette)];
                                @endphp
                                <th scope="col" class="border border-slate-300/80 px-2 py-1 text-center {{ $headerColor }}" title="{{ $kelas->tingkat?->nama_tingkat }}">
                                    <span class="block truncate text-[11px] font-semibold leading-tight text-white">{{ $kelas->nama_kelas }}</span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($jamList as $jam)
                            @if ($jam->tipe === \App\Models\JamPelajaran::TIPE_ISTIRAHAT)
                                <tr class="bg-emerald-700 text-white">
                                    <td class="border border-emerald-800/40 px-2 py-0.5 text-center text-[10px] text-emerald-100">-</td>
                                    <td class="border border-emerald-800/40 px-2 py-0.5 text-[10px] font-semibold text-white tabular-nums whitespace-nowrap">
                                        {{ $jam->jam_mulai }} - {{ $jam->jam_selesai }}
                                    </td>
                                    <td colspan="{{ max(1, $kelasList->count()) }}" class="border border-emerald-800/40 px-2 py-0.5 text-center text-[10px] font-bold uppercase tracking-wide text-white">
                                        {{ $jam->nama_kegiatan }}
                                        @if ($jam->kbm_menit > 0)
                                            <span class="ml-1.5 font-normal text-emerald-100">({{ $jam->kbmLabel() }})</span>
                                        @endif
                                    </td>
                                </tr>
                            @else
                                <tr class="align-middle">
                                    <td class="border border-slate-300 bg-slate-50 px-1 py-1 text-center align-middle">
                                        <span class="block text-[11px] font-semibold leading-none text-slate-900 tabular-nums">Jam {{ $jam->urutan }}</span>
                                    </td>
                                    <td class="border border-slate-300 bg-slate-50 px-2 py-1 align-middle whitespace-nowrap">
                                        <div class="flex items-center justify-between gap-1.5">
                                            <span class="text-[11px] font-semibold leading-none text-slate-800 tabular-nums">{{ $jam->jam_mulai }} - {{ $jam->jam_selesai }}</span>
                                            <form
                                                method="POST"
                                                action="{{ route('admin.jadwal-pelajaran.row.clear') }}"
                                                class="inline-flex clear-jadwal-row-form"
                                                data-jam-label="Jam {{ $jam->urutan }} ({{ $jam->jam_mulai }} - {{ $jam->jam_selesai }})"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="hari" value="{{ $hari }}">
                                                <input type="hidden" name="jam_pelajaran_id" value="{{ $jam->id }}">
                                                <input type="hidden" name="tingkat_id" value="{{ $selectedTingkatId }}">
                                                <button
                                                    type="submit"
                                                    aria-label="Kosongkan baris Jam {{ $jam->urutan }}"
                                                    class="group relative inline-flex size-4 cursor-pointer items-center justify-center rounded text-red-500/60 transition-colors duration-150 hover:bg-red-50 hover:text-red-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600"
                                                >
                                                    <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18" /><path d="M8 6V4h8v2" /><path d="m19 6-1 14H6L5 6" /><path d="M10 11v6" /><path d="M14 11v6" /></svg>
                                                    <span class="pointer-events-none absolute left-full top-1/2 z-50 ml-1.5 -translate-y-1/2 whitespace-nowrap rounded-md bg-slate-900 px-1.5 py-0.5 text-[10px] font-medium text-white opacity-0 shadow-sm transition-opacity duration-150 group-hover:opacity-100 group-focus-visible:opacity-100">Hapus baris ini</span>
                                                </button>
                                            </form>
                                        </div>
                                        <span class="mt-0.5 block text-[9px] leading-none text-slate-500">KBM {{ $jam->kbmLabel() }}</span>
                                    </td>
                                    @foreach ($kelasList as $kelas)
                                        @php
                                            $mapel = $scheduleMap[$jam->id.'-'.$kelas->id] ?? null;
                                            $panelId = 'jadwal-panel-'.$hari.'-'.$jam->id.'-'.$kelas->id;
                                        @endphp
                                        <td class="border border-slate-300 p-0 align-middle {{ $mapel ? 'bg-emerald-100' : 'bg-white' }}">
                                            <div
                                                class="relative h-full"
                                                data-jadwal-cell
                                                data-hari="{{ $hari }}"
                                                data-kelas-id="{{ $kelas->id }}"
                                                data-jam-id="{{ $jam->id }}"
                                                data-mapel-id="{{ $mapel?->id }}"
                                                data-mapel-kode="{{ $mapel?->kode_pelajaran }}"
                                                data-mapel-nama="{{ $mapel?->nama_mata_pelajaran }}"
                                                data-mapel-guru="{{ $mapel?->guru?->nama_gelar }}"
                                                data-mapel-nuptk="{{ $mapel?->guru?->nuptk }}"
                                                data-mapel-nip="{{ $mapel?->guru?->nip }}"
                                            >
                                                <button
                                                    type="button"
                                                    data-jadwal-toggle
                                                    aria-expanded="false"
                                                    aria-controls="{{ $panelId }}"
                                                    aria-label="Atur jadwal {{ $kelas->nama_kelas }} jam {{ $jam->urutan }} hari {{ $labelHari }}"
                                                    class="group relative flex min-h-8 h-full w-full cursor-pointer flex-col items-center justify-center bg-transparent px-2 py-1 text-center transition-colors duration-150 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-blue-800 {{ $mapel ? 'hover:bg-emerald-200' : 'hover:bg-emerald-50' }}"
                                                >
                                                    <span class="block w-full" data-jadwal-content>
                                                        @if ($mapel)
                                                            <span class="block text-[11px] font-bold leading-none text-emerald-950">{{ $mapel->kode_pelajaran }}</span>
                                                        @else
                                                            <span class="flex items-center justify-center text-sm font-medium leading-none text-slate-300 transition-colors duration-150 group-hover:text-emerald-600">+</span>
                                                            <span class="pointer-events-none absolute left-1/2 top-1/2 z-50 -translate-x-1/2 -translate-y-1/2 whitespace-nowrap rounded-md bg-slate-900 px-1.5 py-0.5 text-[10px] font-medium text-white opacity-0 shadow-sm transition-opacity duration-150 group-hover:opacity-100 group-focus-visible:opacity-100">Pilih mapel</span>
                                                        @endif
                                                    </span>
                                                </button>
                                                <button
                                                    type="button"
                                                    data-jadwal-clear
                                                    aria-label="Hapus mapel dari {{ $kelas->nama_kelas }} jam {{ $jam->urutan }}"
                                                    class="group absolute right-0.5 top-0.5 z-20 size-4 cursor-pointer items-center justify-center rounded text-red-500/70 transition-colors duration-150 hover:bg-red-100 hover:text-red-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 {{ $mapel ? 'inline-flex' : 'hidden' }}"
                                                >
                                                    <svg class="size-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18" /><path d="m6 6 12 12" /></svg>
                                                    <span class="pointer-events-none absolute right-full top-1/2 z-50 mr-1 -translate-y-1/2 whitespace-nowrap rounded-md bg-slate-900 px-1.5 py-0.5 text-[10px] font-medium text-white opacity-0 shadow-sm transition-opacity duration-150 group-hover:opacity-100 group-focus-visible:opacity-100">Hapus mapel</span>
                                                </button>
                                                <div
                                                    id="{{ $panelId }}"
                                                    data-jadwal-panel
                                                    class="fixed z-50 w-80 max-w-[calc(100vw-1rem)] rounded-xl border border-slate-200 bg-white p-2.5 text-left shadow-xl ring-1 ring-slate-900/5"
                                                    style="display: none;"
                                                ></div>
                                            </div>
                                        </td>
                                    @endforeach
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @php
        $tingkatPayload = $selectedTingkatId !== '' ? $selectedTingkatId : null;
    @endphp
    <script type="application/json" id="jadwal-mapel-data">@json($mapelPickerData)</script>
    <script>
        (function () {
            const updateUrl = @json(route('admin.jadwal-pelajaran.cell.update'));
            const createMapelUrl = @json(route('admin.mata-pelajaran.create'));
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const tingkatId = @json($tingkatPayload);
            const mapelDataEl = document.getElementById('jadwal-mapel-data');
            let mapels = [];

            try {
                const parsed = JSON.parse(mapelDataEl ? mapelDataEl.textContent : '[]');
                if (Array.isArray(parsed)) {
                    mapels = parsed;
                }
            } catch (error) {
                mapels = [];
            }

            const cells = Array.from(document.querySelectorAll('[data-jadwal-cell]'));
            if (cells.length === 0) {
                return;
            }

            cells.forEach(function (cell) {
                const panel = cell.querySelector('[data-jadwal-panel]');
                if (panel) {
                    document.body.appendChild(panel);
                    cell._jadwalPanel = panel;
                }
            });

            const hoverCard = makeEl('div', 'pointer-events-none fixed z-[60] w-64 max-w-[calc(100vw-1rem)] rounded-xl border border-slate-200 bg-white p-3 text-left shadow-xl ring-1 ring-slate-900/5');
            hoverCard.style.display = 'none';
            document.body.appendChild(hoverCard);

            function detailRow(labelText, valueText) {
                const row = makeEl('div', 'flex items-center justify-between gap-3 text-[11px]');
                row.appendChild(makeEl('span', 'shrink-0 text-slate-400', labelText));
                row.appendChild(makeEl('span', 'truncate font-medium text-slate-700 tabular-nums', valueText));
                return row;
            }

            function showHoverCard(cell) {
                if (!cell.dataset.mapelId) {
                    return;
                }

                hoverCard.innerHTML = '';

                const titleWrap = makeEl('div', 'flex items-center gap-2');
                titleWrap.appendChild(makeEl('span', 'inline-flex shrink-0 items-center rounded bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-800', cell.dataset.mapelKode || '-'));
                const namaTitle = makeEl('span', 'min-w-0 truncate text-sm font-semibold text-slate-900', cell.dataset.mapelNama || '');
                namaTitle.title = cell.dataset.mapelNama || '';
                titleWrap.appendChild(namaTitle);
                hoverCard.appendChild(titleWrap);

                hoverCard.appendChild(makeEl('div', 'my-2 border-t border-slate-100'));
                hoverCard.appendChild(makeEl('span', 'block text-[10px] font-medium uppercase tracking-wide text-slate-400', 'Guru Pengajar'));

                if (cell.dataset.mapelGuru) {
                    hoverCard.appendChild(makeEl('span', 'mt-0.5 block truncate text-xs font-semibold text-slate-800', cell.dataset.mapelGuru));

                    const detailWrap = makeEl('div', 'mt-1.5 space-y-1');
                    if (cell.dataset.mapelNuptk) {
                        detailWrap.appendChild(detailRow('NUPTK', cell.dataset.mapelNuptk));
                    }
                    if (cell.dataset.mapelNip) {
                        detailWrap.appendChild(detailRow('NIP', cell.dataset.mapelNip));
                    }
                    if (detailWrap.childElementCount > 0) {
                        hoverCard.appendChild(detailWrap);
                    }
                } else {
                    hoverCard.appendChild(makeEl('span', 'mt-0.5 block text-xs italic text-slate-400', 'Belum ada guru pengajar'));
                }

                hoverCard.style.display = 'block';

                const cellRect = cell.getBoundingClientRect();
                const cardRect = hoverCard.getBoundingClientRect();
                const margin = 8;
                const gap = 8;
                let left = cellRect.right + gap;

                if (left + cardRect.width > window.innerWidth - margin) {
                    left = cellRect.left - cardRect.width - gap;
                }

                left = Math.max(margin, Math.min(left, window.innerWidth - cardRect.width - margin));
                let top = cellRect.top + cellRect.height / 2 - cardRect.height / 2;
                top = Math.max(margin, Math.min(top, window.innerHeight - cardRect.height - margin));

                hoverCard.style.left = left + 'px';
                hoverCard.style.top = top + 'px';
            }

            function hideHoverCard() {
                hoverCard.style.display = 'none';
            }

            cells.forEach(function (cell) {
                cell.addEventListener('mouseenter', function () {
                    if (!cell._jadwalPanel || cell._jadwalPanel.style.display !== 'block') {
                        showHoverCard(cell);
                    }
                });
                cell.addEventListener('mouseleave', hideHoverCard);
                cell.addEventListener('focusin', function () {
                    if ((!cell._jadwalPanel || cell._jadwalPanel.style.display !== 'block') && document.activeElement === cell.querySelector('[data-jadwal-toggle]')) {
                        showHoverCard(cell);
                    }
                });
                cell.addEventListener('focusout', hideHoverCard);
            });

            function notify(icon, message) {
                if (typeof window.showToast === 'function') {
                    window.showToast(icon, message);
                } else if (typeof window.Swal === 'function') {
                    window.Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: icon,
                        title: message,
                        showConfirmButton: false,
                        timer: 2600,
                    });
                }
            }

            function makeEl(tag, className, text) {
                const node = document.createElement(tag);
                if (className) {
                    node.className = className;
                }
                if (text !== undefined && text !== null) {
                    node.textContent = text;
                }
                return node;
            }

            function findMapel(id) {
                if (id === null || id === undefined || id === '') {
                    return null;
                }
                return mapels.find(function (mapel) {
                    return String(mapel.id) === String(id);
                }) || null;
            }

            function cellParts(cell) {
                return {
                    content: cell.querySelector('[data-jadwal-content]'),
                    trigger: cell.querySelector('[data-jadwal-toggle]'),
                    clear: cell.querySelector('[data-jadwal-clear]'),
                    panel: cell._jadwalPanel || cell.querySelector('[data-jadwal-panel]'),
                };
            }

            function closePanel(cell) {
                const parts = cellParts(cell);
                if (!parts.panel || !parts.trigger) {
                    return;
                }
                parts.panel.style.display = 'none';
                parts.panel.innerHTML = '';
                parts.trigger.setAttribute('aria-expanded', 'false');
            }

            function closeAll(except) {
                cells.forEach(function (cell) {
                    if (cell !== except) {
                        closePanel(cell);
                    }
                });
                hideHoverCard();
            }

            function renderCellContent(cell, mapel) {
                const parts = cellParts(cell);
                const cellWrapper = cell.closest('td');

                if (parts.content) {
                    parts.content.innerHTML = '';
                    if (mapel) {
                        parts.content.appendChild(makeEl('span', 'block text-[11px] font-bold leading-none text-emerald-950', mapel.kode || '-'));
                    } else {
                        parts.content.appendChild(makeEl('span', 'flex items-center justify-center text-sm font-medium leading-none text-slate-300 transition-colors duration-150 group-hover:text-emerald-600', '+'));
                        parts.content.appendChild(makeEl('span', 'pointer-events-none absolute left-1/2 top-1/2 z-50 -translate-x-1/2 -translate-y-1/2 whitespace-nowrap rounded-md bg-slate-900 px-1.5 py-0.5 text-[10px] font-medium text-white opacity-0 shadow-sm transition-opacity duration-150 group-hover:opacity-100 group-focus-visible:opacity-100', 'Pilih mapel'));
                    }
                }

                if (cellWrapper) {
                    cellWrapper.classList.toggle('bg-emerald-100', Boolean(mapel));
                    cellWrapper.classList.toggle('bg-white', !mapel);
                }

                if (parts.trigger) {
                    parts.trigger.classList.toggle('hover:bg-emerald-200', Boolean(mapel));
                    parts.trigger.classList.toggle('hover:bg-emerald-50', !mapel);
                }

                if (parts.clear) {
                    parts.clear.classList.toggle('hidden', !mapel);
                    parts.clear.classList.toggle('inline-flex', Boolean(mapel));
                }

                if (mapel) {
                    cell.dataset.mapelId = String(mapel.id);
                    cell.dataset.mapelKode = mapel.kode || '';
                    cell.dataset.mapelNama = mapel.nama || '';
                    cell.dataset.mapelGuru = mapel.guru || '';
                    cell.dataset.mapelNuptk = mapel.nuptk || '';
                    cell.dataset.mapelNip = mapel.nip || '';
                } else {
                    delete cell.dataset.mapelId;
                    cell.dataset.mapelKode = '';
                    cell.dataset.mapelNama = '';
                    cell.dataset.mapelGuru = '';
                    cell.dataset.mapelNuptk = '';
                    cell.dataset.mapelNip = '';
                }

                hideHoverCard();
            }

            function buildOptionButton(cell, mapel) {
                const currentId = cell.dataset.mapelId || '';
                const isCurrent = String(mapel.id) === String(currentId);
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'flex w-full cursor-pointer items-center gap-2 rounded-md px-2 py-1.5 text-left transition-colors duration-150 hover:bg-emerald-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-blue-800 ' + (isCurrent ? 'bg-emerald-50 ring-1 ring-inset ring-emerald-600/20' : '');

                button.appendChild(makeEl('span', 'inline-flex w-11 shrink-0 items-center justify-center rounded bg-slate-100 px-1 py-0.5 text-[10px] font-bold text-slate-700', mapel.kode || '-'));

                const textWrap = makeEl('span', 'min-w-0 flex-1');
                const topLine = makeEl('span', 'flex items-center gap-1.5');
                topLine.appendChild(makeEl('span', 'min-w-0 truncate text-[11px] font-medium text-slate-800', mapel.nama || ''));
                if (!mapel.aktif) {
                    topLine.appendChild(makeEl('span', 'shrink-0 rounded bg-slate-100 px-1 py-0.5 text-[9px] font-medium text-slate-500', 'Nonaktif'));
                }
                textWrap.appendChild(topLine);
                if (mapel.guru) {
                    textWrap.appendChild(makeEl('span', 'mt-0.5 block truncate text-[10px] text-slate-400', mapel.guru));
                }
                button.appendChild(textWrap);

                if (isCurrent) {
                    button.appendChild(makeEl('span', 'shrink-0 text-[10px] font-semibold text-emerald-700', 'Dipilih'));
                }

                button.addEventListener('click', function () {
                    saveCell(cell, mapel.id);
                });

                return button;
            }

            function renderOptions(cell, optionsWrap, keyword) {
                optionsWrap.innerHTML = '';
                const query = (keyword || '').trim().toLowerCase();
                const filtered = mapels.filter(function (mapel) {
                    if (!query) {
                        return true;
                    }
                    return [mapel.kode, mapel.nama, mapel.guru].some(function (value) {
                        return String(value || '').toLowerCase().includes(query);
                    });
                });

                if (mapels.length === 0) {
                    const empty = makeEl('p', 'rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-3 text-center text-[11px] leading-5 text-slate-600', 'Belum ada data mata pelajaran.');
                    const link = makeEl('a', 'mt-1 inline-block font-medium text-blue-800 hover:underline', 'Tambah Mata Pelajaran');
                    link.href = createMapelUrl;
                    empty.appendChild(document.createElement('br'));
                    empty.appendChild(link);
                    optionsWrap.appendChild(empty);
                    return;
                }

                if (filtered.length === 0) {
                    optionsWrap.appendChild(makeEl('p', 'px-2.5 py-3 text-center text-[11px] text-slate-500', 'Mata pelajaran tidak ditemukan.'));
                    return;
                }

                filtered.forEach(function (mapel) {
                    optionsWrap.appendChild(buildOptionButton(cell, mapel));
                });
            }

            function buildPanel(cell) {
                const parts = cellParts(cell);
                if (!parts.panel) {
                    return;
                }
                const panel = parts.panel;
                panel.innerHTML = '';

                const header = makeEl('div', 'mb-2 flex items-center justify-between gap-2');
                header.appendChild(makeEl('span', 'text-[11px] font-semibold text-slate-800', 'Pilih Mata Pelajaran'));
                const closeBtn = makeEl('button', 'flex size-6 cursor-pointer items-center justify-center rounded-md text-sm leading-none text-slate-400 transition-colors duration-150 hover:bg-slate-100 hover:text-slate-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800', '\u00d7');
                closeBtn.type = 'button';
                closeBtn.setAttribute('aria-label', 'Tutup pilihan mata pelajaran');
                closeBtn.addEventListener('click', function () {
                    closePanel(cell);
                    if (parts.trigger) {
                        parts.trigger.focus();
                    }
                });
                header.appendChild(closeBtn);
                panel.appendChild(header);

                const search = document.createElement('input');
                search.type = 'search';
                search.placeholder = 'Cari kode, nama, atau guru...';
                search.className = 'block h-8 w-full rounded-lg border-0 bg-slate-50 px-2.5 text-xs text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800';
                search.setAttribute('aria-label', 'Cari mata pelajaran');
                panel.appendChild(search);

                const optionsWrap = makeEl('div', 'mt-1.5 max-h-56 space-y-0.5 overflow-y-auto no-scrollbar');
                panel.appendChild(optionsWrap);

                if (cell.dataset.mapelId) {
                    const clearBtn = makeEl('button', 'mt-2 flex h-8 w-full cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-2.5 text-[11px] font-medium text-red-600 transition-colors duration-150 hover:bg-red-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600', 'Hapus mapel dari sel ini');
                    clearBtn.type = 'button';
                    clearBtn.addEventListener('click', function () {
                        saveCell(cell, null);
                    });
                    panel.appendChild(clearBtn);
                }

                search.addEventListener('input', function () {
                    renderOptions(cell, optionsWrap, search.value);
                });
                renderOptions(cell, optionsWrap, '');
            }

            function positionPanel(cell) {
                const parts = cellParts(cell);
                if (!parts.panel || !parts.trigger) {
                    return;
                }

                const panel = parts.panel;
                const trigger = parts.trigger;
                const margin = 8;
                const gap = 6;
                const triggerRect = trigger.getBoundingClientRect();
                const panelRect = panel.getBoundingClientRect();
                let left = Math.min(Math.max(triggerRect.left, margin), window.innerWidth - panelRect.width - margin);
                left = Math.max(margin, left);
                let top = triggerRect.bottom + gap;

                if (top + panelRect.height > window.innerHeight - margin) {
                    const above = triggerRect.top - panelRect.height - gap;
                    top = above >= margin ? above : Math.max(margin, window.innerHeight - panelRect.height - margin);
                }

                panel.style.left = left + 'px';
                panel.style.top = top + 'px';
            }

            function openPanel(cell) {
                const parts = cellParts(cell);
                if (!parts.panel || !parts.trigger) {
                    return;
                }

                hideHoverCard();

                if (parts.panel.style.display === 'block') {
                    closePanel(cell);
                    return;
                }

                closeAll(cell);
                buildPanel(cell);
                parts.panel.style.display = 'block';
                parts.panel.style.position = 'fixed';
                parts.panel.style.zIndex = '50';
                positionPanel(cell);
                parts.trigger.setAttribute('aria-expanded', 'true');
                const search = parts.panel.querySelector('input[type="search"]');
                if (search) {
                    search.focus();
                }
            }

            async function saveCell(cell, mapelId) {
                if (cell.dataset.saving === '1') {
                    return;
                }

                cell.dataset.saving = '1';
                cell.setAttribute('aria-busy', 'true');
                cell.classList.add('opacity-60');

                try {
                    const response = await fetch(updateUrl, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({
                            hari: cell.dataset.hari,
                            kelas_id: Number(cell.dataset.kelasId),
                            jam_pelajaran_id: Number(cell.dataset.jamId),
                            mata_pelajaran_id: mapelId ? Number(mapelId) : null,
                            tingkat_id: tingkatId,
                        }),
                    });
                    const data = await response.json().catch(function () {
                        return null;
                    });

                    if (!response.ok || !data) {
                        let message = (data && data.message) || 'Jadwal pelajaran gagal disimpan.';
                        if (data && data.errors) {
                            const firstErrors = Object.values(data.errors).flat();
                            if (firstErrors.length > 0) {
                                message = firstErrors[0];
                            }
                        }
                        throw new Error(message);
                    }

                    const savedMapel = data.mata_pelajaran
                        ? (findMapel(data.mata_pelajaran.id) || data.mata_pelajaran)
                        : null;
                    renderCellContent(cell, savedMapel);
                    closePanel(cell);
                    notify('success', data.message || 'Jadwal pelajaran berhasil disimpan.');
                } catch (error) {
                    notify('error', error instanceof Error ? error.message : 'Jadwal pelajaran gagal disimpan.');
                } finally {
                    delete cell.dataset.saving;
                    cell.removeAttribute('aria-busy');
                    cell.classList.remove('opacity-60');
                }
            }

            cells.forEach(function (cell) {
                const parts = cellParts(cell);

                if (parts.trigger) {
                    parts.trigger.addEventListener('click', function (event) {
                        event.preventDefault();
                        event.stopPropagation();
                        openPanel(cell);
                    });
                }

                if (parts.clear) {
                    parts.clear.addEventListener('click', function (event) {
                        event.preventDefault();
                        event.stopPropagation();
                        saveCell(cell, null);
                    });
                }
            });

            document.addEventListener('click', function (event) {
                const target = event.target instanceof Element ? event.target : null;
                if (!target || (!target.closest('[data-jadwal-cell]') && !target.closest('[data-jadwal-panel]'))) {
                    closeAll(null);
                }
            });

            window.addEventListener('scroll', function (event) {
                const target = event.target instanceof Element ? event.target : null;
                if (target && target.closest('[data-jadwal-panel]')) {
                    return;
                }
                closeAll(null);
            }, true);

            window.addEventListener('resize', function () {
                closeAll(null);
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    cells.forEach(function (cell) {
                        const parts = cellParts(cell);
                        if (parts.panel && parts.panel.style.display === 'block') {
                            closePanel(cell);
                            if (parts.trigger) {
                                parts.trigger.focus();
                            }
                        }
                    });
                }
            });
            document.querySelectorAll('.clear-jadwal-row-form').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    const jamLabel = form.getAttribute('data-jam-label') || 'baris jam ini';

                    if (typeof window.Swal === 'function') {
                        window.Swal.fire({
                            title: 'Kosongkan baris jadwal?',
                            text: 'Seluruh mata pelajaran pada ' + jamLabel + ' di hari aktif akan dihapus.',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#dc2626',
                            cancelButtonColor: '#64748b',
                            confirmButtonText: 'Ya, kosongkan',
                            cancelButtonText: 'Batal',
                            reverseButtons: true,
                        }).then(function (result) {
                            if (result.isConfirmed) {
                                form.submit();
                            }
                        });
                    } else if (window.confirm('Kosongkan seluruh mata pelajaran pada ' + jamLabel + '?')) {
                        form.submit();
                    }
                });
            });
        })();
    </script>
</x-app-layout>
