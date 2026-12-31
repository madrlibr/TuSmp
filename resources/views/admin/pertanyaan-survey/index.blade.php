<x-app-layout>
    <x-slot name="breadcrumb">Pertanyaan Survey</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Pertanyaan Survey</h1>
                <p class="mt-1 text-sm text-slate-600">Kelola daftar pertanyaan survey berdasarkan kategori yang dipilih.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @php
                    $exportParams = array_filter([
                        'search' => $search !== '' ? $search : null,
                        'kategori_survey_id' => $selectedKategoriId !== '' ? $selectedKategoriId : null,
                        'status' => $selectedStatus !== '' ? $selectedStatus : null,
                    ], fn ($value) => filled($value));
                @endphp
                <a
                    href="{{ route('admin.pertanyaan-survey.import-template', ['format' => 'xlsx']) }}"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12" /><path d="m7 10 5 5 5-5" /><path d="M5 21h14" /></svg>
                    <span>Download Format</span>
                </a>
                <a
                    href="{{ route('admin.pertanyaan-survey.export', ['format' => 'xlsx', ...$exportParams]) }}"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="7 10 12 15 17 10" /><line x1="12" x2="12" y1="15" y2="3" /></svg>
                    <span>Export Excel</span>
                </a>
                <a
                    href="{{ route('admin.pertanyaan-survey.import') }}"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="17 8 12 3 7 8" /><line x1="12" x2="12" y1="3" y2="15" /></svg>
                    <span>Import</span>
                </a>
                <a
                    href="{{ route('admin.pertanyaan-survey.create') }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14" /><path d="M12 5v14" /></svg>
                    <span>Tambah Pertanyaan</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
        <!-- Search & Filter Toolbar -->
        <form method="GET" action="{{ route('admin.pertanyaan-survey.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative flex-1 sm:max-w-xs">
                    <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34" /><circle cx="11" cy="11" r="8" /></svg>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari pertanyaan, kategori, atau survey..."
                        aria-label="Cari pertanyaan, kategori, atau survey"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    />
                </div>

                <div class="sm:w-56">
                    <select
                        name="kategori_survey_id"
                        aria-label="Filter kategori survey"
                        onchange="this.form.submit()"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">Semua Kategori</option>
                        @foreach ($kategoris as $kategoriOption)
                            <option value="{{ $kategoriOption->id }}" @selected((string) $selectedKategoriId === (string) $kategoriOption->id)>
                                {{ $kategoriOption->nama_kategori }}{{ $kategoriOption->survey ? ' — '.$kategoriOption->survey->judul : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:w-36">
                    <select
                        name="status"
                        aria-label="Filter status"
                        onchange="this.form.submit()"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">Semua Status</option>
                        <option value="aktif" @selected($selectedStatus === 'aktif')>Aktif</option>
                        <option value="nonaktif" @selected($selectedStatus === 'nonaktif')>Nonaktif</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900"
                    >
                        Cari
                    </button>

                    @if ($search !== '' || $selectedKategoriId !== '' || $selectedStatus !== '')
                        <a
                            href="{{ route('admin.pertanyaan-survey.index') }}"
                            class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            <p class="text-xs text-slate-500 tabular-nums">
                Total: <span class="font-semibold text-slate-800">{{ $pertanyaans->total() }}</span> pertanyaan
            </p>
        </form>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                    <tr>
                        <th scope="col" class="py-3 pr-4 pl-4 sm:pl-5">No</th>
                        <th scope="col" class="px-4 py-3">Kategori</th>
                        <th scope="col" class="px-4 py-3">Pertanyaan</th>
                        <th scope="col" class="px-4 py-3">Urutan</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="py-3 pr-4 pl-4 text-right sm:pr-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($pertanyaans as $item)
                        @php
                            $editParams = array_filter([
                                'pertanyaanSurvey' => $item,
                                'search' => $search !== '' ? $search : null,
                                'kategori_survey_id' => $selectedKategoriId !== '' ? $selectedKategoriId : null,
                                'status' => $selectedStatus !== '' ? $selectedStatus : null,
                                'page' => $pertanyaans->currentPage() > 1 ? $pertanyaans->currentPage() : null,
                            ], fn ($value) => filled($value));
                        @endphp
                        <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                            <td class="py-3 pr-4 pl-4 text-slate-500 tabular-nums sm:pl-5">
                                {{ ($pertanyaans->currentPage() - 1) * $pertanyaans->perPage() + $loop->iteration }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $item->kategori?->nama_kategori ?? '-' }}</div>
                                @if ($item->kategori?->survey)
                                    <div class="text-xs text-slate-500">{{ $item->kategori->survey->judul }}</div>
                                @endif
                            </td>
                            <td class="max-w-md px-4 py-3 whitespace-normal text-slate-800">
                                {{ $item->pertanyaan }}
                            </td>
                            <td class="px-4 py-3 text-slate-600 tabular-nums">
                                {{ $item->urutan }}
                            </td>
                            <td class="px-4 py-3">
                                @if ($item->status === \App\Models\PertanyaanSurvey::STATUS_AKTIF)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-500/20">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 pr-4 pl-4 text-right sm:pr-5">
                                <div class="inline-flex items-center gap-1.5">
                                    <a
                                        href="{{ route('admin.pertanyaan-survey.edit', $editParams) }}"
                                        class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.pertanyaan-survey.destroy', $item) }}"
                                        class="inline delete-pertanyaan-survey-form"
                                        data-label="{{ \Illuminate\Support\Str::limit($item->pertanyaan, 60) }}"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="filter_search" value="{{ $search }}">
                                        <input type="hidden" name="filter_kategori_survey_id" value="{{ $selectedKategoriId }}">
                                        <input type="hidden" name="filter_status" value="{{ $selectedStatus }}">
                                        <input type="hidden" name="filter_page" value="{{ $pertanyaans->currentPage() }}">
                                        <button
                                            type="submit"
                                            class="inline-flex h-8 cursor-pointer items-center rounded-lg border border-red-200 bg-white px-2.5 text-xs font-medium text-red-600 transition-colors duration-150 hover:bg-red-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600"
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
                                Belum ada pertanyaan survey yang sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 text-sm text-slate-600 sm:flex-row sm:items-center sm:justify-between">
            <p class="tabular-nums">
                @if ($pertanyaans->total() > 0)
                    Menampilkan <span class="font-medium text-slate-900">{{ $pertanyaans->firstItem() }}</span>–<span class="font-medium text-slate-900">{{ $pertanyaans->lastItem() }}</span> dari <span class="font-medium text-slate-900">{{ $pertanyaans->total() }}</span> data
                @else
                    Menampilkan 0 data
                @endif
            </p>
            <div>
                {{ $pertanyaans->links() }}
            </div>
        </div>
    </div>

    <script>
        (function () {
            document.querySelectorAll('.delete-pertanyaan-survey-form').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    const label = form.getAttribute('data-label') || 'pertanyaan ini';

                    if (window.Swal && typeof window.Swal.fire === 'function') {
                        window.Swal.fire({
                            title: 'Hapus pertanyaan survey?',
                            text: 'Pertanyaan "' + label + '" akan dihapus permanen.',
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
                        return;
                    }

                    if (window.confirm('Hapus pertanyaan survey "' + label + '"?')) {
                        form.submit();
                    }
                });
            });
        })();
    </script>
</x-app-layout>
