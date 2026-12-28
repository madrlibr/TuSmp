<x-app-layout>
    <x-slot name="breadcrumb">Jadwal Pelajaran</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Jadwal Pelajaran</h1>
                <p class="mt-1 text-sm text-slate-600">Susun jadwal mata pelajaran per hari, kelas, dan jam pelajaran. Hari ini otomatis terpilih saat halaman dibuka.</p>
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
            <p>Klik kotak sel mata pelajaran untuk membuka halaman isi/ubah jadwal. Baris kosong tidak disertakan saat export atau download.</p>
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
        <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <div class="overflow-x-auto">
                <table class="w-full min-w-max border-collapse text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                        <tr>
                            <th scope="col" class="w-20 border-r border-slate-200 px-4 py-3 text-center">Jam</th>
                            <th scope="col" class="w-44 border-r border-slate-200 px-4 py-3">Waktu</th>
                            @foreach ($kelasList as $kelas)
                                <th scope="col" class="min-w-44 border-r border-slate-200 px-3 py-3 text-center last:border-r-0">
                                    <span class="block font-semibold text-slate-800">{{ $kelas->nama_kelas }}</span>
                                    @if ($kelas->tingkat)
                                        <span class="mt-0.5 block text-[11px] font-normal text-slate-500">{{ $kelas->tingkat->kode_tingkat }}</span>
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($jamList as $jam)
                            @if ($jam->tipe === \App\Models\JamPelajaran::TIPE_ISTIRAHAT)
                                <tr class="bg-slate-50/70">
                                    <td class="border-r border-slate-200 px-4 py-3 text-center text-slate-400">-</td>
                                    <td class="border-r border-slate-200 px-4 py-3 text-xs font-medium text-slate-700 tabular-nums whitespace-nowrap">
                                        {{ $jam->jam_mulai }} - {{ $jam->jam_selesai }}
                                    </td>
                                    <td colspan="{{ max(1, $kelasList->count()) }}" class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-slate-600">
                                        {{ $jam->nama_kegiatan }}
                                        @if ($jam->kbm_menit > 0)
                                            <span class="ml-1.5 font-normal text-slate-500">({{ $jam->kbmLabel() }})</span>
                                        @endif
                                    </td>
                                </tr>
                            @else
                                <tr class="align-top transition-colors duration-150 hover:bg-blue-50/20">
                                    <td class="border-r border-slate-200 px-3 py-3 text-center">
                                        <span class="block text-sm font-semibold text-slate-900 tabular-nums">Jam {{ $jam->urutan }}</span>
                                    </td>
                                    <td class="border-r border-slate-200 px-4 py-3 whitespace-nowrap">
                                        <span class="block text-sm font-medium text-slate-800 tabular-nums">{{ $jam->jam_mulai }} - {{ $jam->jam_selesai }}</span>
                                        <span class="mt-0.5 block text-[11px] text-slate-500">KBM {{ $jam->kbmLabel() }}</span>
                                        <form method="POST" action="{{ route('admin.jadwal-pelajaran.row.clear') }}" class="mt-2 inline">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="hari" value="{{ $hari }}">
                                            <input type="hidden" name="jam_pelajaran_id" value="{{ $jam->id }}">
                                            <input type="hidden" name="tingkat_id" value="{{ $selectedTingkatId }}">
                                            <button
                                                type="submit"
                                                class="cursor-pointer text-[11px] font-medium text-red-600 underline-offset-2 hover:underline"
                                            >
                                                Kosongkan baris
                                            </button>
                                        </form>
                                    </td>
                                    @foreach ($kelasList as $kelas)
                                        @php
                                            $mapel = $scheduleMap[$jam->id.'-'.$kelas->id] ?? null;
                                            $editParams = array_filter([
                                                'hari' => $hari,
                                                'kelas_id' => $kelas->id,
                                                'jam_pelajaran_id' => $jam->id,
                                                'tingkat_id' => $selectedTingkatId !== '' ? $selectedTingkatId : null,
                                            ], fn ($value) => filled($value));
                                        @endphp
                                        <td class="border-r border-slate-200 p-1.5 align-top last:border-r-0">
                                            <a
                                                href="{{ route('admin.jadwal-pelajaran.edit', $editParams) }}"
                                                class="block min-h-16 rounded-lg border border-transparent px-2.5 py-2 text-center transition-colors duration-150 hover:border-blue-200 hover:bg-blue-50/60 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800 {{ $mapel ? 'bg-blue-50/40' : 'bg-white' }}"
                                                aria-label="Atur jadwal {{ $kelas->nama_kelas }} jam {{ $jam->urutan }} hari {{ $labelHari }}"
                                            >
                                                @if ($mapel)
                                                    <span class="block text-xs font-semibold text-blue-900">{{ $mapel->kode_pelajaran }}</span>
                                                    <span class="mt-0.5 block truncate text-[11px] text-slate-700" title="{{ $mapel->nama_mata_pelajaran }}">{{ $mapel->nama_mata_pelajaran }}</span>
                                                    @if ($mapel->guru)
                                                        <span class="mt-0.5 block truncate text-[10px] text-slate-500">{{ $mapel->guru->nama_gelar }}</span>
                                                    @endif
                                                @else
                                                    <span class="flex min-h-12 items-center justify-center text-xs text-slate-400">+ Isi mapel</span>
                                                @endif
                                            </a>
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
</x-app-layout>
