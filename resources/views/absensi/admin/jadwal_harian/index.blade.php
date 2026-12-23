<x-app-layout>
    <x-slot name="breadcrumb">Pengaturan Absensi / Jadwal Harian</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Kelola Jadwal Harian</h1>
            <p class="mt-1 text-sm text-slate-600">Atur jam masuk, toleransi, jam pulang, dan status libur untuk tujuh hari dalam satu tahun ajaran.</p>
        </div>
    </x-slot>

    <div class="space-y-4">
        <x-absensi.settings-tabs active="jadwal" />

        <form method="GET" action="{{ route('admin.jadwal-harian.index') }}" class="flex flex-wrap items-end gap-2">
            <div>
                <label for="filter-tahun" class="mb-1.5 block text-sm font-medium text-slate-700">Tahun ajaran</label>
                <select id="filter-tahun" name="tahun_ajaran_id" class="block h-11 rounded-lg border-0 bg-white px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    @foreach ($tahunAjarans as $tahun)
                        <option value="{{ $tahun->id }}" @selected((int) $tahun->id === $tahunAjaranId)>{{ $tahun->nama }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="inline-flex h-11 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Tampilkan</button>
        </form>

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <p class="font-medium">Data belum tersimpan. Periksa kembali isian berikut:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $statusLibur = [];
            foreach ($jadwalHarians as $itemLibur) {
                $statusLibur[$itemLibur->id] = (bool) $itemLibur->is_libur;
            }
        @endphp

        <form
            method="POST"
            action="{{ route('admin.jadwal-harian.update-all') }}"
            x-data="{ libur: @js($statusLibur) }"
            class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80"
        >
            @csrf
            @method('PUT')
            <input type="hidden" name="tahun_ajaran_id" value="{{ $tahunAjaranId }}">

            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="py-3.5 pl-5 pr-4">Hari</th>
                            <th scope="col" class="px-4 py-3.5">Jam Masuk</th>
                            <th scope="col" class="px-4 py-3.5">Toleransi (mnt)</th>
                            <th scope="col" class="px-4 py-3.5">Jam Auto-Alpa</th>
                            <th scope="col" class="px-4 py-3.5">Jam Pulang</th>
                            <th scope="col" class="px-4 py-3.5">Durasi (mnt)</th>
                            <th scope="col" class="px-4 py-3.5">Libur</th>
                            <th scope="col" class="px-4 py-3.5">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($jadwalHarians as $index => $item)
                            @php
                                $awal = 'jadwal['.$index.']';
                                $kunciOld = 'jadwal.'.$index;
                            @endphp
                            <tr class="transition-colors duration-150 hover:bg-blue-50/30">
                                <td class="py-3.5 pl-5 pr-4 font-semibold text-slate-800">
                                    {{ ucfirst($item->hari) }}
                                    <input type="hidden" name="{{ $awal }}[id]" value="{{ $item->id }}">
                                </td>
                                <td class="px-4 py-3.5">
                                    <input name="{{ $awal }}[jam_masuk]" type="time" :required="! libur[{{ $item->id }}]" value="{{ old("{$kunciOld}.jam_masuk", $item->jam_masuk) }}" class="block h-10 w-32 rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                                </td>
                                <td class="px-4 py-3.5">
                                    <input name="{{ $awal }}[toleransi_terlambat]" type="number" min="0" :required="! libur[{{ $item->id }}]" value="{{ old("{$kunciOld}.toleransi_terlambat", $item->toleransi_terlambat) }}" class="block h-10 w-24 rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                                </td>
                                <td class="px-4 py-3.5">
                                    <input name="{{ $awal }}[jam_auto_alpa]" type="time" :required="! libur[{{ $item->id }}]" value="{{ old("{$kunciOld}.jam_auto_alpa", $item->jam_auto_alpa) }}" class="block h-10 w-32 rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                                </td>
                                <td class="px-4 py-3.5">
                                    <input name="{{ $awal }}[jam_mulai_pulang]" type="time" :required="! libur[{{ $item->id }}]" value="{{ old("{$kunciOld}.jam_mulai_pulang", $item->jam_mulai_pulang) }}" class="block h-10 w-32 rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                                </td>
                                <td class="px-4 py-3.5">
                                    <input name="{{ $awal }}[durasi_pulang]" type="number" min="0" :required="! libur[{{ $item->id }}]" value="{{ old("{$kunciOld}.durasi_pulang", $item->durasi_pulang) }}" class="block h-10 w-24 rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                                </td>
                                <td class="px-4 py-3.5">
                                    <input type="hidden" name="{{ $awal }}[is_libur]" value="0">
                                    <input type="checkbox" name="{{ $awal }}[is_libur]" value="1" x-model="libur[{{ $item->id }}]" class="size-4 cursor-pointer rounded border-slate-300 text-blue-800 focus:ring-blue-800" aria-label="Libur {{ ucfirst($item->hari) }}">
                                </td>
                                <td class="px-4 py-3.5">
                                    <input name="{{ $awal }}[catatan]" type="text" maxlength="255" value="{{ old("{$kunciOld}.catatan", $item->catatan) }}" placeholder="Opsional" class="block h-10 w-44 rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">Belum ada tahun ajaran. Buat tahun ajaran terlebih dahulu.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-5 py-3.5">
                <p class="text-xs text-slate-500">Kosongkan jam pada hari libur. Perubahan berlaku mulai hari berjalan.</p>
                <button type="submit" class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-semibold text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/></svg>
                    Simpan Jadwal
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
