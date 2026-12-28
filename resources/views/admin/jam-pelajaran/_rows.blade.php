@forelse ($jamPelajaranList as $jam)
    @php
        $editParams = array_filter([
            'jamPelajaran' => $jam,
            'search' => $search !== '' ? $search : null,
            'tipe' => $selectedTipe !== '' ? $selectedTipe : null,
            'hari' => $selectedHari !== '' ? $selectedHari : null,
            'status' => $selectedStatus !== '' ? $selectedStatus : null,
            'sort' => $sort !== 'urutan' ? $sort : null,
            'direction' => $direction !== 'asc' ? $direction : null,
            'page' => $jamPelajaranList->currentPage() > 1 ? $jamPelajaranList->currentPage() : null,
        ], fn ($value) => filled($value));
    @endphp
    <tr class="transition-colors duration-150 hover:bg-blue-50/40">
        <td class="py-3 pr-4 pl-4 text-slate-500 tabular-nums sm:pl-5">
            {{ ($jamPelajaranList->currentPage() - 1) * $jamPelajaranList->perPage() + $loop->iteration }}
        </td>
        <td class="px-4 py-3">
            <div class="flex items-center gap-2">
                <span class="font-semibold text-slate-900 tabular-nums">{{ $jam->urutan }}</span>
                <div class="inline-flex items-center gap-1">
                    <button
                        type="button"
                        data-jam-move
                        data-arah="naik"
                        data-url="{{ route('admin.jam-pelajaran.move', $jam) }}"
                        @disabled($jam->id === $idUrutanPertama)
                        aria-label="Naikkan urutan {{ $jam->nama_kegiatan }}"
                        title="Naikkan urutan"
                        class="inline-flex size-7 cursor-pointer items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:border-slate-200 disabled:hover:bg-white disabled:hover:text-slate-600"
                    >
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6" /></svg>
                    </button>
                    <button
                        type="button"
                        data-jam-move
                        data-arah="turun"
                        data-url="{{ route('admin.jam-pelajaran.move', $jam) }}"
                        @disabled($jam->id === $idUrutanTerakhir)
                        aria-label="Turunkan urutan {{ $jam->nama_kegiatan }}"
                        title="Turunkan urutan"
                        class="inline-flex size-7 cursor-pointer items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:border-slate-200 disabled:hover:bg-white disabled:hover:text-slate-600"
                    >
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                    </button>
                </div>
            </div>
        </td>
        <td class="px-4 py-3 font-medium text-slate-900">{{ $jam->nama_kegiatan }}</td>
        <td class="px-4 py-3">
            @if ($jam->tipe === \App\Models\JamPelajaran::TIPE_ISTIRAHAT)
                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-500/20">
                    {{ $jam->tipeLabel() }}
                </span>
            @else
                <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20">
                    {{ $jam->tipeLabel() }}
                </span>
            @endif
        </td>
        <td class="px-4 py-3 text-slate-600 tabular-nums">
            <span class="font-medium text-slate-900">{{ $jam->jam_mulai }} - {{ $jam->jam_selesai }}</span>
            <span class="block text-xs text-slate-500">{{ $jam->durasiSlotLabel() }}</span>
        </td>
        <td class="px-4 py-3">
            <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20 tabular-nums">
                {{ $jam->kbmLabel() }}
            </span>
        </td>
        <td class="px-4 py-3">
            <div class="flex max-w-xs flex-wrap gap-1">
                @foreach ($jam->hariList() as $hari)
                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                        {{ \App\Models\JamPelajaran::HARI_OPTIONS[$hari] ?? $hari }}
                    </span>
                @endforeach
            </div>
        </td>
        <td class="px-4 py-3">
            @if ($jam->status === \App\Models\JamPelajaran::STATUS_AKTIF)
                <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                    {{ $jam->statusLabel() }}
                </span>
            @else
                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-500/20">
                    {{ $jam->statusLabel() }}
                </span>
            @endif
        </td>
        <td class="py-3 pr-4 pl-4 text-right sm:pr-5">
            <div class="inline-flex items-center gap-1.5">
                <a
                    href="{{ route('admin.jam-pelajaran.edit', $editParams) }}"
                    class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800"
                >
                    Edit
                </a>

                <form method="POST" action="{{ route('admin.jam-pelajaran.destroy', $jam) }}" class="inline delete-jam-pelajaran-form" data-nama="{{ $jam->nama_kegiatan }}">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="filter_search" value="{{ $search }}">
                    <input type="hidden" name="filter_tipe" value="{{ $selectedTipe }}">
                    <input type="hidden" name="filter_hari" value="{{ $selectedHari }}">
                    <input type="hidden" name="filter_status" value="{{ $selectedStatus }}">
                    <input type="hidden" name="filter_sort" value="{{ $sort }}">
                    <input type="hidden" name="filter_direction" value="{{ $direction }}">
                    <input type="hidden" name="filter_page" value="{{ $jamPelajaranList->currentPage() }}">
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
        <td colspan="9" class="px-4 py-10 text-center text-sm text-slate-500">
            Belum ada data jam pelajaran yang sesuai dengan pencarian atau filter.
        </td>
    </tr>
@endforelse
