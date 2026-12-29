<x-app-layout>
    <x-slot name="breadcrumb">Document Siswa</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Kelola Document Siswa</h1>
                <p class="mt-1 text-sm text-slate-600">Atur daftar berkas wajib maupun opsional siswa, batas ukuran file (MB), dan pantau progres pengiriman.</p>
            </div>
            <a
                href="{{ route('admin.documents.create') }}"
                class="inline-flex h-9 items-center gap-2 rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14" /><path d="M12 5v14" /></svg>
                <span>Tambah Document</span>
            </a>
        </div>
    </x-slot>

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
        <!-- Search & Filter Toolbar -->
        <form method="GET" action="{{ route('admin.documents.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative flex-1 sm:max-w-xs">
                    <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34" /><circle cx="11" cy="11" r="8" /></svg>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari nama atau keterangan berkas..."
                        aria-label="Cari nama atau keterangan berkas"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    />
                </div>

                <div class="sm:w-44">
                    <select
                        name="required"
                        aria-label="Filter sifat berkas"
                        onchange="this.form.submit()"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">Semua Berkas</option>
                        <option value="wajib" @selected($selectedRequired === 'wajib')>Wajib</option>
                        <option value="optional" @selected($selectedRequired === 'optional')>Opsional</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900"
                    >
                        Cari
                    </button>

                    @if ($search !== '' || $selectedRequired !== '')
                        <a
                            href="{{ route('admin.documents.index') }}"
                            class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            <p class="text-xs text-slate-500 tabular-nums">
                Total: <span class="font-semibold text-slate-800">{{ $documents->total() }}</span> berkas
            </p>
        </form>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                    <tr>
                        <th scope="col" class="py-3 pr-4 pl-4 sm:pl-5">#</th>
                        <th scope="col" class="px-4 py-3">Nama Document</th>
                        <th scope="col" class="px-4 py-3">Sifat Berkas</th>
                        <th scope="col" class="px-4 py-3">Batas Ukuran</th>
                        <th scope="col" class="px-4 py-3">Siswa Mengirim</th>
                        <th scope="col" class="py-3 pr-4 pl-4 text-right sm:pr-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($documents as $document)
                        @php
                            $submittedCount = (int) $document->submissions_count;
                            $progressPercent = $totalStudents > 0 ? min(100, (int) round(($submittedCount / $totalStudents) * 100)) : 0;
                            $editParams = array_filter([
                                'document' => $document,
                                'search' => $search !== '' ? $search : null,
                                'required' => $selectedRequired !== '' ? $selectedRequired : null,
                                'page' => $documents->currentPage() > 1 ? $documents->currentPage() : null,
                            ], fn ($value) => filled($value));
                        @endphp
                        <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                            <td class="py-3 pr-4 pl-4 text-slate-500 tabular-nums sm:pl-5">
                                {{ ($documents->currentPage() - 1) * $documents->perPage() + $loop->iteration }}
                            </td>
                            <td class="px-4 py-3 whitespace-normal">
                                <div class="font-medium text-slate-900">{{ $document->name }}</div>
                                @if ($document->description)
                                    <p class="mt-0.5 max-w-md truncate text-xs text-slate-500" title="{{ $document->description }}">
                                        {{ $document->description }}
                                    </p>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($document->is_required)
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20">
                                        Wajib
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700 ring-1 ring-inset ring-slate-600/20">
                                        Opsional
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-700 tabular-nums">
                                <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-800">
                                    Maks. {{ $document->formattedMaxSize() }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="text-xs text-slate-600 tabular-nums">
                                        <span class="font-semibold text-slate-900">{{ $submittedCount }}</span>
                                        @if ($totalStudents > 0)
                                            / {{ $totalStudents }} siswa
                                        @else
                                            siswa
                                        @endif
                                    </span>
                                    @if ($totalStudents > 0)
                                        <div class="hidden h-1.5 w-16 overflow-hidden rounded-full bg-slate-200 sm:block" aria-hidden="true">
                                            <div
                                                class="h-full rounded-full bg-blue-800 transition-all"
                                                style="width: {{ $progressPercent }}%"
                                            ></div>
                                        </div>
                                        <span class="text-[11px] font-medium text-slate-500 tabular-nums">({{ $progressPercent }}%)</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3 pr-4 pl-4 text-right sm:pr-5">
                                <div class="inline-flex items-center gap-1.5">
                                    <a
                                        href="{{ route('admin.documents.edit', $editParams) }}"
                                        class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.documents.destroy', $document) }}"
                                        class="inline delete-document-form"
                                        data-document-name="{{ $document->name }}"
                                        data-submissions-count="{{ $submittedCount }}"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="filter_search" value="{{ $search }}">
                                        <input type="hidden" name="filter_required" value="{{ $selectedRequired }}">
                                        <input type="hidden" name="filter_page" value="{{ $documents->currentPage() }}">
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
                                Tidak ada data berkas yang sesuai dengan pencarian atau filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if ($documents->hasPages() || $documents->total() > 0)
            <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <p class="text-xs text-slate-500 tabular-nums">
                    @if ($documents->total() > 0)
                        Menampilkan <span class="font-medium text-slate-800">{{ $documents->firstItem() }}</span>–<span class="font-medium text-slate-800">{{ $documents->lastItem() }}</span> dari <span class="font-medium text-slate-800">{{ $documents->total() }}</span> berkas
                    @else
                        0 berkas
                    @endif
                </p>
                <div>
                    {{ $documents->links() }}
                </div>
            </div>
        @endif
    </div>

    <script>
        document.querySelectorAll('.delete-document-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                const docName = form.getAttribute('data-document-name') || 'dokumen ini';
                const submissionsCount = parseInt(form.getAttribute('data-submissions-count') || '0', 10);
                const warningNote = submissionsCount > 0
                    ? ' (' + submissionsCount + ' data kiriman siswa terkait juga akan terhapus)'
                    : '';

                if (typeof window.Swal === 'function') {
                    window.Swal.fire({
                        title: 'Hapus dokumen?',
                        text: 'Data ' + docName + ' akan dihapus permanen' + warningNote + '.',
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
                } else if (window.confirm('Hapus dokumen ' + docName + warningNote + '?')) {
                    form.submit();
                }
            });
        });
    </script>
</x-app-layout>
