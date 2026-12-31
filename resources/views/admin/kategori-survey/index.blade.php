<x-app-layout>
    <x-slot name="breadcrumb">Kategori Survey</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Kategori Survey</h1>
                <p class="mt-1 text-sm text-slate-600">Kelola nama kategori berdasarkan data survey yang tersedia.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('admin.kategori-survey.create') }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14" /><path d="M12 5v14" /></svg>
                    <span>Tambah Kategori</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
        <!-- Search & Filter Toolbar -->
        <form method="GET" action="{{ route('admin.kategori-survey.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative flex-1 sm:max-w-xs">
                    <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34" /><circle cx="11" cy="11" r="8" /></svg>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari nama kategori atau survey..."
                        aria-label="Cari nama kategori atau survey"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    />
                </div>

                <div class="sm:w-56">
                    <select
                        name="survey_id"
                        aria-label="Filter data survey"
                        onchange="this.form.submit()"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">Semua Survey</option>
                        @foreach ($surveys as $surveyOption)
                            <option value="{{ $surveyOption->id }}" @selected((string) $selectedSurveyId === (string) $surveyOption->id)>
                                {{ $surveyOption->judul }}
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

                    @if ($search !== '' || $selectedSurveyId !== '')
                        <a
                            href="{{ route('admin.kategori-survey.index') }}"
                            class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            <p class="text-xs text-slate-500 tabular-nums">
                Total: <span class="font-semibold text-slate-800">{{ $kategoris->total() }}</span> kategori
            </p>
        </form>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                    <tr>
                        <th scope="col" class="py-3 pr-4 pl-4 sm:pl-5">No</th>
                        <th scope="col" class="px-4 py-3">Survey</th>
                        <th scope="col" class="px-4 py-3">Nama Kategori</th>
                        <th scope="col" class="px-4 py-3">Skala Emoji &amp; Nilai (1 - 4)</th>
                        <th scope="col" class="py-3 pr-4 pl-4 text-right sm:pr-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($kategoris as $kategori)
                        @php
                            $editParams = array_filter([
                                'kategoriSurvey' => $kategori,
                                'search' => $search !== '' ? $search : null,
                                'survey_id' => $selectedSurveyId !== '' ? $selectedSurveyId : null,
                                'page' => $kategoris->currentPage() > 1 ? $kategoris->currentPage() : null,
                            ], fn ($value) => filled($value));
                        @endphp
                        <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                            <td class="py-3 pr-4 pl-4 text-slate-500 tabular-nums sm:pl-5">
                                {{ ($kategoris->currentPage() - 1) * $kategoris->perPage() + $loop->iteration }}
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-900">
                                {{ $kategori->survey?->judul ?? '-' }}
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-900">
                                {{ $kategori->nama_kategori }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @foreach ($kategori->skalaOptions() as $nilai => $item)
                                        <span class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700 ring-1 ring-inset ring-slate-200/80 tabular-nums">
                                            <span aria-hidden="true">{{ $item['emoji'] }}</span>
                                            <span>{{ $nilai }}: {{ $item['label'] }}</span>
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-3 pr-4 pl-4 text-right sm:pr-5">
                                <div class="inline-flex items-center gap-1.5">
                                    <a
                                        href="{{ route('admin.kategori-survey.edit', $editParams) }}"
                                        class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.kategori-survey.destroy', $kategori) }}"
                                        class="inline delete-kategori-survey-form"
                                        data-label="{{ $kategori->nama_kategori }}"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="filter_search" value="{{ $search }}">
                                        <input type="hidden" name="filter_survey_id" value="{{ $selectedSurveyId }}">
                                        <input type="hidden" name="filter_page" value="{{ $kategoris->currentPage() }}">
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
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">
                                Belum ada kategori survey yang sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 text-sm text-slate-600 sm:flex-row sm:items-center sm:justify-between">
            <p class="tabular-nums">
                @if ($kategoris->total() > 0)
                    Menampilkan <span class="font-medium text-slate-900">{{ $kategoris->firstItem() }}</span>–<span class="font-medium text-slate-900">{{ $kategoris->lastItem() }}</span> dari <span class="font-medium text-slate-900">{{ $kategoris->total() }}</span> data
                @else
                    Menampilkan 0 data
                @endif
            </p>
            <div>
                {{ $kategoris->links() }}
            </div>
        </div>
    </div>

    <script>
        (function () {
            document.querySelectorAll('.delete-kategori-survey-form').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    const label = form.getAttribute('data-label') || 'kategori ini';

                    if (window.Swal && typeof window.Swal.fire === 'function') {
                        window.Swal.fire({
                            title: 'Hapus kategori survey?',
                            text: 'Kategori "' + label + '" akan dihapus permanen.',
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

                    if (window.confirm('Hapus kategori survey "' + label + '"?')) {
                        form.submit();
                    }
                });
            });
        })();
    </script>
</x-app-layout>
