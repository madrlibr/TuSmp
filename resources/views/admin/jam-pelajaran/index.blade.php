<x-app-layout>
    <x-slot name="breadcrumb">Jam Pelajaran</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Jam Pelajaran</h1>
                <p class="mt-1 text-sm text-slate-600">Atur urutan waktu kegiatan belajar, istirahat, durasi KBM, hari berlaku, dan statusnya.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('admin.jadwal-pelajaran.index') }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2" /><path d="M16 2v4" /><path d="M8 2v4" /><path d="M3 10h18" /></svg>
                    <span>Jadwal Pelajaran</span>
                </a>
                <a
                    href="{{ route('admin.jam-pelajaran.create') }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14" /><path d="M12 5v14" /></svg>
                    <span>Tambah Jam Pelajaran</span>
                </a>
            </div>
        </div>
    </x-slot>

    @php
        $sortIndicator = function (string $column) use ($sort, $direction): string {
            if ($sort !== $column) {
                return '';
            }
            return $direction === 'asc' ? '▲' : '▼';
        };
        $hasActiveFilter = $search !== '' || $selectedTipe !== '' || $selectedHari !== '' || $selectedStatus !== '' || $sort !== 'urutan' || $direction !== 'asc';
    @endphp

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
        <!-- Search & Filter Toolbar -->
        <form id="jam-pelajaran-filter-form" method="GET" action="{{ route('admin.jam-pelajaran.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                <div class="relative flex-1 sm:min-w-56 sm:max-w-xs">
                    <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34" /><circle cx="11" cy="11" r="8" /></svg>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari kegiatan, hari, atau jam..."
                        aria-label="Cari kegiatan, hari, atau jam"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    />
                </div>

                <div class="sm:w-40">
                    <select
                        name="tipe"
                        aria-label="Filter tipe kegiatan"
                        onchange="this.form.requestSubmit()"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">Semua Tipe</option>
                        @foreach ($tipeOptions as $value => $label)
                            <option value="{{ $value }}" @selected($selectedTipe === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:w-40">
                    <select
                        name="hari"
                        aria-label="Filter hari berlaku"
                        onchange="this.form.requestSubmit()"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">Semua Hari</option>
                        @foreach ($hariOptions as $value => $label)
                            <option value="{{ $value }}" @selected($selectedHari === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:w-40">
                    <select
                        name="status"
                        aria-label="Filter status"
                        onchange="this.form.requestSubmit()"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">Semua Status</option>
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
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

                    <button
                        type="button"
                        id="jam-pelajaran-reset"
                        @if (! $hasActiveFilter) hidden @endif
                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                    >
                        Reset
                    </button>
                </div>
            </div>

            <p class="text-xs text-slate-500 tabular-nums">
                Total: <span id="jam-pelajaran-total" class="font-semibold text-slate-800">{{ $jamPelajaranList->total() }}</span> dari <span id="jam-pelajaran-total-all">{{ $totalAll }}</span> jam pelajaran
            </p>
        </form>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table id="jam-pelajaran-table" class="w-full text-left text-sm whitespace-nowrap">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                    <tr>
                        <th scope="col" class="py-3 pr-4 pl-4 sm:pl-5">#</th>
                        <th scope="col" class="px-4 py-3">
                            <button type="button" data-sort-link="urutan" class="inline-flex cursor-pointer items-center gap-1 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                                Urutan <span aria-hidden="true" data-sort-indicator="urutan">{{ $sortIndicator('urutan') }}</span>
                            </button>
                        </th>
                        <th scope="col" class="px-4 py-3">
                            <button type="button" data-sort-link="nama_kegiatan" class="inline-flex cursor-pointer items-center gap-1 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                                Nama Kegiatan <span aria-hidden="true" data-sort-indicator="nama_kegiatan">{{ $sortIndicator('nama_kegiatan') }}</span>
                            </button>
                        </th>
                        <th scope="col" class="px-4 py-3">
                            <button type="button" data-sort-link="tipe" class="inline-flex cursor-pointer items-center gap-1 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                                Tipe <span aria-hidden="true" data-sort-indicator="tipe">{{ $sortIndicator('tipe') }}</span>
                            </button>
                        </th>
                        <th scope="col" class="px-4 py-3">
                            <button type="button" data-sort-link="jam_mulai" class="inline-flex cursor-pointer items-center gap-1 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                                Waktu Kegiatan <span aria-hidden="true" data-sort-indicator="jam_mulai">{{ $sortIndicator('jam_mulai') }}</span>
                            </button>
                        </th>
                        <th scope="col" class="px-4 py-3">KBM</th>
                        <th scope="col" class="px-4 py-3">Hari Berlaku</th>
                        <th scope="col" class="px-4 py-3">
                            <button type="button" data-sort-link="status" class="inline-flex cursor-pointer items-center gap-1 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                                Status <span aria-hidden="true" data-sort-indicator="status">{{ $sortIndicator('status') }}</span>
                            </button>
                        </th>
                        <th scope="col" class="py-3 pr-4 pl-4 text-right sm:pr-5">Aksi</th>
                    </tr>
                </thead>
                <tbody id="jam-pelajaran-tbody" class="divide-y divide-slate-200">
                    @include('admin.jam-pelajaran._rows')
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div id="jam-pelajaran-pagination">
            @include('admin.jam-pelajaran._pagination')
        </div>
    </div>

    <script>
        (function () {
            const form = document.getElementById('jam-pelajaran-filter-form');
            const tbody = document.getElementById('jam-pelajaran-tbody');
            const pagination = document.getElementById('jam-pelajaran-pagination');
            const resetButton = document.getElementById('jam-pelajaran-reset');
            const totalEl = document.getElementById('jam-pelajaran-total');
            const totalAllEl = document.getElementById('jam-pelajaran-total-all');
            if (!form || !tbody || !pagination) {
                return;
            }

            const dataUrl = @json(route('admin.jam-pelajaran.data'));
            let sort = @json($sort);
            let direction = @json($direction);
            let currentPage = @json($jamPelajaranList->currentPage());
            let requestToken = 0;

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

            function buildQuery(page, querySort, queryDirection) {
                const params = new URLSearchParams();
                const formData = new FormData(form);

                ['search', 'tipe', 'hari', 'status'].forEach(function (name) {
                    const value = (formData.get(name) || '').toString().trim();
                    if (value !== '') {
                        params.set(name, value);
                    }
                });

                params.set('sort', querySort || sort);
                params.set('direction', queryDirection || direction);

                if (page > 1) {
                    params.set('page', String(page));
                }

                return params;
            }

            function updateSortIndicators() {
                document.querySelectorAll('[data-sort-indicator]').forEach(function (indicator) {
                    const column = indicator.getAttribute('data-sort-indicator');
                    indicator.textContent = column === sort ? (direction === 'asc' ? '▲' : '▼') : '';
                });
            }

            function updateResetVisibility() {
                if (!resetButton) {
                    return;
                }

                const formData = new FormData(form);
                const hasFilter = ['search', 'tipe', 'hari', 'status'].some(function (name) {
                    return (formData.get(name) || '').toString().trim() !== '';
                });

                resetButton.hidden = !(hasFilter || sort !== 'urutan' || direction !== 'asc');
            }

            function applyListData(data) {
                if (typeof data.sort === 'string') {
                    sort = data.sort;
                }
                if (typeof data.direction === 'string') {
                    direction = data.direction;
                }
                if (typeof data.page === 'number' && data.page > 0) {
                    currentPage = data.page;
                }

                tbody.innerHTML = data.tbody_html || '';
                pagination.innerHTML = data.pagination_html || '';
                if (totalEl && typeof data.total === 'number') {
                    totalEl.textContent = String(data.total);
                }
                if (totalAllEl && typeof data.total_all === 'number') {
                    totalAllEl.textContent = String(data.total_all);
                }
                updateSortIndicators();
                updateResetVisibility();
            }

            async function loadList(page, overrides) {
                const querySort = overrides && overrides.sort ? overrides.sort : sort;
                const queryDirection = overrides && overrides.direction ? overrides.direction : direction;
                const token = ++requestToken;
                const params = buildQuery(page, querySort, queryDirection);

                try {
                    const response = await fetch(dataUrl + '?' + params.toString(), {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    const data = await response.json().catch(function () {
                        return null;
                    });

                    if (!response.ok || !data || !data.success) {
                        throw new Error((data && data.message) || 'Data jam pelajaran gagal dimuat.');
                    }
                    if (token !== requestToken) {
                        return;
                    }

                    applyListData(data);
                } catch (error) {
                    if (token !== requestToken) {
                        return;
                    }
                    notify('error', error instanceof Error ? error.message : 'Data jam pelajaran gagal dimuat.');
                }
            }

            async function moveRow(button) {
                const url = button.getAttribute('data-url');
                const arah = button.getAttribute('data-arah');
                if (!url || button.disabled) {
                    return;
                }

                button.disabled = true;
                button.setAttribute('aria-busy', 'true');

                try {
                    const params = buildQuery(currentPage, sort, direction);
                    const response = await fetch(url + '?' + params.toString(), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({ arah: arah }),
                    });
                    const data = await response.json().catch(function () {
                        return null;
                    });

                    if (!response.ok || !data || !data.success) {
                        throw new Error((data && data.message) || 'Urutan jam pelajaran gagal diperbarui.');
                    }

                    applyListData(data);
                    notify('success', data.message || 'Urutan jam pelajaran berhasil diperbarui.');
                } catch (error) {
                    button.disabled = false;
                    button.removeAttribute('aria-busy');
                    notify('error', error instanceof Error ? error.message : 'Urutan jam pelajaran gagal diperbarui.');
                }
            }

            form.addEventListener('submit', function (event) {
                event.preventDefault();
                loadList(1);
            });

            if (resetButton) {
                resetButton.addEventListener('click', function () {
                    ['search', 'tipe', 'hari', 'status'].forEach(function (name) {
                        const field = form.elements.namedItem(name);
                        if (field) {
                            field.value = '';
                        }
                    });
                    loadList(1, { sort: 'urutan', direction: 'asc' });
                });
            }

            document.querySelectorAll('[data-sort-link]').forEach(function (link) {
                link.addEventListener('click', function (event) {
                    event.preventDefault();
                    const column = link.getAttribute('data-sort-link');
                    const nextDirection = sort === column && direction === 'asc' ? 'desc' : 'asc';
                    loadList(1, { sort: column, direction: nextDirection });
                });
            });

            pagination.addEventListener('click', function (event) {
                const link = event.target.closest('a[href]');
                if (!link) {
                    return;
                }
                event.preventDefault();
                const url = new URL(link.href, window.location.origin);
                const page = parseInt(url.searchParams.get('page') || '1', 10);
                loadList(Number.isFinite(page) && page > 0 ? page : 1);
            });

            tbody.addEventListener('click', function (event) {
                const button = event.target.closest('[data-jam-move]');
                if (!button) {
                    return;
                }
                event.preventDefault();
                moveRow(button);
            });

            tbody.addEventListener('submit', function (event) {
                const deleteForm = event.target.closest('.delete-jam-pelajaran-form');
                if (!deleteForm) {
                    return;
                }
                event.preventDefault();
                const nama = deleteForm.getAttribute('data-nama') || 'jam pelajaran ini';

                if (typeof window.Swal === 'function') {
                    window.Swal.fire({
                        title: 'Hapus jam pelajaran?',
                        text: 'Jam pelajaran ' + nama + ' akan dihapus permanen. Jadwal pelajaran yang memakai slot ini juga ikut terhapus.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#1e40af',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, hapus',
                        cancelButtonText: 'Batal',
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            deleteForm.submit();
                        }
                    });
                } else if (window.confirm('Hapus jam pelajaran ' + nama + '?')) {
                    deleteForm.submit();
                }
            });
        })();
    </script>
</x-app-layout>
