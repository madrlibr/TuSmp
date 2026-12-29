<x-app-layout>
    <x-slot name="breadcrumb">Kelas</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Kelola Kelas</h1>
                <p class="mt-1 text-sm text-slate-600">Daftar rombongan belajar, kode tingkat, dan jumlah siswa pada sistem TU SMPN 3 Cipatat.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if (($totalAllKelas ?? $kelasList->total()) > 0)
                    <form
                        id="delete-all-kelas-form"
                        method="POST"
                        action="{{ route('admin.kelas.destroy-all') }}"
                        data-total-kelas="{{ $totalAllKelas ?? $kelasList->total() }}"
                        class="inline"
                    >
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            id="delete-all-kelas-btn"
                            class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-3.5 text-sm font-medium text-red-700 shadow-xs transition-colors duration-150 hover:bg-red-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600"
                        >
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18" /><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" /><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" /><line x1="10" x2="10" y1="11" y2="17" /><line x1="14" x2="14" y1="11" y2="17" /></svg>
                            <span>Hapus Semua</span>
                        </button>
                    </form>
                @endif

                <a
                    href="{{ route('admin.kelas.create') }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14" /><path d="M12 5v14" /></svg>
                    <span>Tambah Kelas</span>
                </a>
            </div>
        </div>
    </x-slot>

    @if ($errors->hasAny(['kelas_ids', 'kelas_ids.*', 'tingkat_id']))
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $errors->first('kelas_ids') ?: ($errors->first('kelas_ids.*') ?: $errors->first('tingkat_id')) }}
        </div>
    @endif

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
        <!-- Search & Filter Toolbar -->
        <form method="GET" action="{{ route('admin.kelas.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative flex-1 sm:max-w-xs">
                    <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34" /><circle cx="11" cy="11" r="8" /></svg>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari nama kelas atau kode tingkat..."
                        aria-label="Cari nama kelas atau kode tingkat"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    />
                </div>

                <div class="sm:w-48">
                    <select
                        name="tingkat_id"
                        aria-label="Filter tingkat"
                        onchange="this.form.submit()"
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

                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900"
                    >
                        Cari
                    </button>

                    @if ($search !== '' || $selectedTingkatId !== '')
                        <a
                            href="{{ route('admin.kelas.index') }}"
                            class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            <p class="text-xs text-slate-500 tabular-nums">
                Total: <span class="font-semibold text-slate-800">{{ $kelasList->total() }}</span> kelas
            </p>
        </form>

        <!-- Bulk Action Bar (shown when rows are checked) -->
        <div
            id="kelas-bulk-bar"
            class="hidden flex-col gap-3 border-b border-blue-200 bg-blue-50/70 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex items-center gap-2.5">
                <span
                    id="selected-kelas-count"
                    class="inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-blue-800 px-2 text-xs font-semibold text-white tabular-nums"
                >
                    0
                </span>
                <span class="text-sm font-medium text-slate-800">kelas dipilih</span>
                <button
                    type="button"
                    id="clear-kelas-selection-btn"
                    class="ml-1 cursor-pointer text-xs font-medium text-blue-800 underline-offset-2 hover:underline"
                >
                    Batalkan pilihan
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form
                    id="bulk-tingkat-form"
                    method="POST"
                    action="{{ route('admin.kelas.bulk-tingkat') }}"
                    class="flex flex-wrap items-center gap-2"
                >
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="filter_search" value="{{ $search }}">
                    <input type="hidden" name="filter_tingkat_id" value="{{ $selectedTingkatId }}">
                    <input type="hidden" name="filter_page" value="{{ $kelasList->currentPage() }}">
                    <div id="bulk-tingkat-inputs"></div>

                    <select
                        id="bulk-tingkat-select"
                        name="tingkat_id"
                        aria-label="Pilih tingkat untuk kelas terpilih"
                        required
                        class="block h-9 w-full rounded-lg border-0 bg-white px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-inset focus:ring-blue-800 sm:w-52"
                    >
                        <option value="">-- Pilih Tingkat --</option>
                        @foreach ($tingkats as $tingkatOption)
                            <option value="{{ $tingkatOption->id }}">
                                {{ $tingkatOption->kode_tingkat }} — {{ $tingkatOption->nama_tingkat }}
                            </option>
                        @endforeach
                        <option value="none">Kosongkan Tingkat (-)</option>
                    </select>

                    <button
                        type="submit"
                        id="bulk-tingkat-submit-btn"
                        class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2 2 7l10 5 10-5-10-5Z" /><path d="m2 17 10 5 10-5" /><path d="m2 12 10 5 10-5" /></svg>
                        <span>Atur Tingkat</span>
                    </button>
                </form>

                <form
                    id="bulk-delete-kelas-form"
                    method="POST"
                    action="{{ route('admin.kelas.bulk-destroy') }}"
                    class="inline"
                >
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="filter_search" value="{{ $search }}">
                    <input type="hidden" name="filter_tingkat_id" value="{{ $selectedTingkatId }}">
                    <input type="hidden" name="filter_page" value="{{ $kelasList->currentPage() }}">
                    <div id="bulk-delete-inputs"></div>

                    <button
                        type="submit"
                        id="bulk-delete-kelas-btn"
                        class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border border-red-200 bg-white px-3 text-sm font-medium text-red-600 shadow-xs transition-colors duration-150 hover:bg-red-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18" /><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" /><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" /></svg>
                        <span>Hapus Terpilih</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                    <tr>
                        <th scope="col" class="w-10 py-3 pr-2 pl-4 sm:pl-5">
                            <input
                                type="checkbox"
                                id="select-all-kelas"
                                aria-label="Pilih semua kelas di halaman ini"
                                @disabled($kelasList->isEmpty())
                                class="size-4 cursor-pointer rounded border-slate-300 text-blue-800 focus:ring-blue-800 disabled:cursor-not-allowed disabled:opacity-50"
                            />
                        </th>
                        <th scope="col" class="py-3 pr-4 pl-2">#</th>
                        <th scope="col" class="px-4 py-3">Nama Kelas</th>
                        <th scope="col" class="px-4 py-3">Kode Tingkat</th>
                        <th scope="col" class="px-4 py-3">Jumlah Siswa</th>
                        <th scope="col" class="py-3 pr-4 pl-4 text-right sm:pr-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($kelasList as $kelas)
                        @php
                            $editParams = array_filter([
                                'kelas' => $kelas,
                                'search' => $search !== '' ? $search : null,
                                'tingkat_id' => $selectedTingkatId !== '' ? $selectedTingkatId : null,
                                'page' => $kelasList->currentPage() > 1 ? $kelasList->currentPage() : null,
                            ], fn ($value) => filled($value));
                        @endphp
                        <tr class="kelas-row transition-colors duration-150 hover:bg-blue-50/40">
                            <td class="py-3 pr-2 pl-4 sm:pl-5">
                                <input
                                    type="checkbox"
                                    value="{{ $kelas->id }}"
                                    aria-label="Pilih kelas {{ $kelas->nama_kelas }}"
                                    class="kelas-row-checkbox size-4 cursor-pointer rounded border-slate-300 text-blue-800 focus:ring-blue-800"
                                />
                            </td>
                            <td class="py-3 pr-4 pl-2 text-slate-500 tabular-nums">
                                {{ ($kelasList->currentPage() - 1) * $kelasList->perPage() + $loop->iteration }}
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-900">
                                {{ $kelas->nama_kelas }}
                            </td>
                            <td class="px-4 py-3">
                                @if ($kelas->tingkat)
                                    <span
                                        title="{{ $kelas->tingkat->nama_tingkat }}"
                                        class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20"
                                    >
                                        {{ $kelas->tingkat->kode_tingkat }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-500 ring-1 ring-inset ring-slate-500/20">
                                        -
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600 tabular-nums">
                                <span class="font-medium text-slate-900">{{ $kelas->jumlah_siswa }}</span> siswa
                            </td>
                            <td class="py-3 pr-4 pl-4 text-right sm:pr-5">
                                <div class="inline-flex items-center gap-1.5">
                                    <a
                                        href="{{ route('admin.kelas.qr', $kelas) }}"
                                        class="inline-flex h-8 items-center rounded-md border border-blue-200 bg-blue-50 px-2.5 text-xs font-medium text-blue-800 transition-colors duration-150 hover:bg-blue-100"
                                        title="Lihat dan cetak QR absen guru untuk kelas ini"
                                    >
                                        QR
                                    </a>
                                    <a
                                        href="{{ route('admin.kelas.edit', $editParams) }}"
                                        class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800"
                                    >
                                        Edit
                                    </a>

                                    <form method="POST" action="{{ route('admin.kelas.destroy', $kelas) }}" class="inline delete-kelas-form" data-kelas-name="{{ $kelas->nama_kelas }}">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="filter_search" value="{{ $search }}">
                                        <input type="hidden" name="filter_tingkat_id" value="{{ $selectedTingkatId }}">
                                        <input type="hidden" name="filter_page" value="{{ $kelasList->currentPage() }}">
                                        <button
                                            type="submit"
                                            class="inline-flex h-8 cursor-pointer items-center rounded-md border border-red-200 bg-white px-2.5 text-xs font-medium text-red-600 transition-colors duration-150 hover:bg-red-50"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">
                                Tidak ada data kelas yang sesuai dengan pencarian atau filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if ($kelasList->hasPages() || $kelasList->total() > 0)
            <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <p class="text-xs text-slate-500 tabular-nums">
                    @if ($kelasList->total() > 0)
                        Menampilkan <span class="font-medium text-slate-800">{{ $kelasList->firstItem() }}</span>–<span class="font-medium text-slate-800">{{ $kelasList->lastItem() }}</span> dari <span class="font-medium text-slate-800">{{ $kelasList->total() }}</span> kelas
                    @else
                        0 kelas
                    @endif
                </p>
                <div>
                    {{ $kelasList->links() }}
                </div>
            </div>
        @endif
    </div>

    <script>
        (function () {
            const selectAllCheckbox = document.getElementById('select-all-kelas');
            const rowCheckboxes = Array.from(document.querySelectorAll('.kelas-row-checkbox'));
            const bulkBar = document.getElementById('kelas-bulk-bar');
            const selectedCountEl = document.getElementById('selected-kelas-count');
            const clearSelectionBtn = document.getElementById('clear-kelas-selection-btn');
            const bulkTingkatInputs = document.getElementById('bulk-tingkat-inputs');
            const bulkDeleteInputs = document.getElementById('bulk-delete-inputs');
            const bulkTingkatForm = document.getElementById('bulk-tingkat-form');
            const bulkTingkatSelect = document.getElementById('bulk-tingkat-select');
            const bulkDeleteForm = document.getElementById('bulk-delete-kelas-form');

            function renderHiddenInputs(container, ids) {
                if (!container) {
                    return;
                }
                container.innerHTML = '';
                ids.forEach(function (id) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'kelas_ids[]';
                    input.value = id;
                    container.appendChild(input);
                });
            }

            function getSelectedIds() {
                return rowCheckboxes
                    .filter(function (cb) { return cb.checked; })
                    .map(function (cb) { return cb.value; });
            }

            function syncSelectionState() {
                const selectedIds = getSelectedIds();
                const selectedCount = selectedIds.length;
                const totalRows = rowCheckboxes.length;

                if (selectedCountEl) {
                    selectedCountEl.textContent = String(selectedCount);
                }

                if (bulkBar) {
                    if (selectedCount > 0) {
                        bulkBar.classList.remove('hidden');
                        bulkBar.classList.add('flex');
                    } else {
                        bulkBar.classList.add('hidden');
                        bulkBar.classList.remove('flex');
                    }
                }

                if (selectAllCheckbox) {
                    selectAllCheckbox.checked = totalRows > 0 && selectedCount === totalRows;
                    selectAllCheckbox.indeterminate = selectedCount > 0 && selectedCount < totalRows;
                }

                rowCheckboxes.forEach(function (cb) {
                    const row = cb.closest('.kelas-row');
                    if (row) {
                        row.classList.toggle('bg-blue-50/60', cb.checked);
                    }
                });

                renderHiddenInputs(bulkTingkatInputs, selectedIds);
                renderHiddenInputs(bulkDeleteInputs, selectedIds);
            }

            if (selectAllCheckbox) {
                selectAllCheckbox.addEventListener('change', function () {
                    const checked = selectAllCheckbox.checked;
                    rowCheckboxes.forEach(function (cb) {
                        cb.checked = checked;
                    });
                    syncSelectionState();
                });
            }

            rowCheckboxes.forEach(function (cb) {
                cb.addEventListener('change', syncSelectionState);
            });

            clearSelectionBtn?.addEventListener('click', function () {
                rowCheckboxes.forEach(function (cb) {
                    cb.checked = false;
                });
                syncSelectionState();
            });

            bulkTingkatForm?.addEventListener('submit', function (event) {
                event.preventDefault();
                const selectedIds = getSelectedIds();
                if (selectedIds.length === 0) {
                    if (typeof window.showToast === 'function') {
                        window.showToast('warning', 'Pilih minimal satu kelas terlebih dahulu.');
                    }
                    return;
                }

                if (!bulkTingkatSelect || !bulkTingkatSelect.value) {
                    bulkTingkatSelect?.focus();
                    if (typeof window.showToast === 'function') {
                        window.showToast('warning', 'Pilih tingkat tujuan terlebih dahulu.');
                    }
                    return;
                }

                renderHiddenInputs(bulkTingkatInputs, selectedIds);

                const isKosongkan = bulkTingkatSelect.value === 'none';
                const targetText = bulkTingkatSelect.options[bulkTingkatSelect.selectedIndex]?.text || '';
                const confirmMsg = isKosongkan
                    ? 'Kosongkan tingkat pada ' + selectedIds.length + ' kelas yang dipilih?'
                    : 'Ubah tingkat ' + selectedIds.length + ' kelas terpilih menjadi ' + targetText + '?';

                if (typeof window.Swal !== 'function') {
                    if (window.confirm(confirmMsg)) {
                        bulkTingkatForm.submit();
                    }
                    return;
                }

                window.Swal.fire({
                    title: isKosongkan ? 'Kosongkan tingkat kelas?' : 'Ubah tingkat kelas terpilih?',
                    text: confirmMsg,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: isKosongkan ? '#dc2626' : '#1e40af',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, terapkan',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                }).then(function (result) {
                    if (result.isConfirmed) {
                        bulkTingkatForm.submit();
                    }
                });
            });

            bulkDeleteForm?.addEventListener('submit', function (event) {
                event.preventDefault();
                const selectedIds = getSelectedIds();
                if (selectedIds.length === 0) {
                    return;
                }

                renderHiddenInputs(bulkDeleteInputs, selectedIds);

                if (typeof window.Swal !== 'function') {
                    if (window.confirm('Hapus ' + selectedIds.length + ' kelas yang dipilih?')) {
                        bulkDeleteForm.submit();
                    }
                    return;
                }

                window.Swal.fire({
                    title: 'Hapus ' + selectedIds.length + ' kelas terpilih?',
                    text: 'Data kelas yang dipilih akan dihapus permanen. Data siswa tidak ikut terhapus (kolom kelas siswa akan menjadi kosong).',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, hapus terpilih',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                }).then(function (result) {
                    if (result.isConfirmed) {
                        bulkDeleteForm.submit();
                    }
                });
            });

            syncSelectionState();
        })();

        document.querySelectorAll('.delete-kelas-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                const kelasName = form.getAttribute('data-kelas-name') || 'kelas ini';

                if (typeof window.Swal === 'function') {
                    window.Swal.fire({
                        title: 'Hapus kelas?',
                        text: 'Data kelas ' + kelasName + ' akan dihapus permanen.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc2626',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, hapus',
                        cancelButtonText: 'Batal',
                        reverseButtons: true,
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                } else if (window.confirm('Hapus kelas ' + kelasName + '?')) {
                    form.submit();
                }
            });
        });

        document.getElementById('delete-all-kelas-form')?.addEventListener('submit', function (event) {
            event.preventDefault();
            const form = this;
            const totalKelas = form.getAttribute('data-total-kelas') || '0';

            if (typeof window.Swal !== 'function') {
                if (window.confirm('Hapus seluruh ' + totalKelas + ' data kelas?') &&
                    window.confirm('Konfirmasi terakhir: data tidak dapat dikembalikan. Tetap hapus semua?')) {
                    form.submit();
                }
                return;
            }

            window.Swal.fire({
                title: 'Hapus semua data kelas?',
                text: 'Anda akan menghapus seluruh ' + totalKelas + ' data kelas. Data siswa tidak ikut terhapus, namun kolom kelas pada siswa terkait akan menjadi kosong.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Lanjutkan',
                cancelButtonText: 'Batal',
                reverseButtons: true,
            }).then(function (firstResult) {
                if (!firstResult.isConfirmed) {
                    return;
                }

                window.Swal.fire({
                    title: 'Konfirmasi Terakhir!',
                    text: 'Seluruh data kelas yang sudah dihapus TIDAK DAPAT dikembalikan. Apakah Anda benar-benar yakin ingin menghapus semua data kelas?',
                    icon: 'error',
                    showCancelButton: true,
                    confirmButtonColor: '#b91c1c',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, Hapus Semua Permanen',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                }).then(function (secondResult) {
                    if (secondResult.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });
    </script>
</x-app-layout>
