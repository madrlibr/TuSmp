<x-app-layout>
    <x-slot name="breadcrumb">Naik Kelas</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Naik Kelas</h1>
                <p class="mt-1 text-sm text-slate-600">Pindahkan siswa ke tingkat berikutnya. Siswa kelas IX saat naik kelas akan dipindahkan ke modul Alumni.</p>
            </div>
            <a
                href="{{ route('admin.students.index') }}"
                class="inline-flex h-11 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                <span>Kembali ke Data Siswa</span>
            </a>
        </div>
    </x-slot>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <p class="font-medium">Naik kelas belum diproses. Periksa kembali pengaturan berikut:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($rows->isEmpty())
        <div class="rounded-xl bg-white p-6 text-sm text-slate-600 shadow-xs ring-1 ring-slate-200/80">
            Belum ada kelas dengan tingkat 7, 8, atau 9 (VII, VIII, IX) yang dapat diproses. Pastikan data tingkat dan kelas sudah sesuai.
        </div>
    @else
        <form method="POST" action="{{ route('admin.naik-kelas.store') }}" class="space-y-4"
            onsubmit="return confirm('Proses naik kelas akan memindahkan siswa sesuai tujuan yang dipilih. Siswa kelas IX akan dipindahkan ke Alumni dan tidak dapat melakukan absensi lagi. Lanjutkan?');">
            @csrf

            <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
                    <p class="text-sm font-medium text-slate-800">Pemetaan Kelas</p>
                    <p class="text-xs text-slate-500 tabular-nums">
                        Total siswa aktif: <span class="font-semibold text-slate-800">{{ $totalSiswaAktif }}</span>
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm whitespace-nowrap">
                        <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                            <tr>
                                <th scope="col" class="py-3 pr-4 pl-4 sm:pl-5">Kelas Asal</th>
                                <th scope="col" class="px-4 py-3">Tingkat</th>
                                <th scope="col" class="px-4 py-3">Jumlah Siswa</th>
                                <th scope="col" class="px-4 py-3">Tujuan Naik Kelas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($rows as $row)
                                @php
                                    $kelas = $row['kelas'];
                                    $tujuanTerpilih = (string) old('tujuan.'.$kelas->id, $row['tujuan_default']);
                                @endphp
                                <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                                    <td class="py-3 pr-4 pl-4 font-medium text-slate-900 sm:pl-5">{{ $kelas->nama_kelas }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $kelas->tingkat?->nama_tingkat ?? '-' }}</td>
                                    <td class="px-4 py-3 text-slate-600 tabular-nums">{{ $row['jumlah'] }} siswa</td>
                                    <td class="px-4 py-3">
                                        @if ($row['is_alumni'])
                                            <input type="hidden" name="tujuan[{{ $kelas->id }}]" value="alumni" />
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-800/20">
                                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 10v6M2 10l10-5 10 5-10 5z" /><path d="M6 12v5c3 3 9 3 12 0v-5" /></svg>
                                                Alumni (Lulus)
                                            </span>
                                        @elseif ($row['opsi']->isEmpty())
                                            <span class="text-xs text-red-600">Belum ada kelas tingkat berikutnya. Buat kelas tujuan terlebih dahulu.</span>
                                            <input type="hidden" name="tujuan[{{ $kelas->id }}]" value="" />
                                        @else
                                            <select
                                                name="tujuan[{{ $kelas->id }}]"
                                                aria-label="Tujuan naik kelas {{ $kelas->nama_kelas }}"
                                                class="block h-10 w-full min-w-48 rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                                            >
                                                @foreach ($row['opsi'] as $opsi)
                                                    <option value="{{ $opsi->id }}" @selected($tujuanTerpilih === (string) $opsi->id)>{{ $opsi->nama_kelas }}</option>
                                                @endforeach
                                            </select>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80 sm:p-5">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="tahun_lulus" class="mb-1.5 block text-sm font-medium text-slate-800">Tahun Lulus Alumni (Kelas IX)</label>
                        <input
                            id="tahun_lulus"
                            name="tahun_lulus"
                            type="number"
                            min="2000"
                            max="2100"
                            value="{{ old('tahun_lulus', $tahunDefault) }}"
                            class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        />
                        @error('tahun_lulus')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="tanggal_lulus" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal Lulus (opsional)</label>
                        <input
                            id="tanggal_lulus"
                            name="tanggal_lulus"
                            type="date"
                            value="{{ old('tanggal_lulus') }}"
                            class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        />
                        @error('tanggal_lulus')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <p class="mt-3 text-xs text-slate-500">
                    Siswa kelas IX yang dipindahkan ke Alumni akan dihapus dari Data Siswa beserta akun loginnya sehingga tidak dapat melakukan absensi lagi.
                </p>

                <div class="mt-4 flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                    <a
                        href="{{ route('admin.students.index') }}"
                        class="inline-flex h-11 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5" /><path d="m5 12 7-7 7 7" /></svg>
                        <span>Proses Naik Kelas</span>
                    </button>
                </div>
            </div>
        </form>
    @endif
</x-app-layout>
