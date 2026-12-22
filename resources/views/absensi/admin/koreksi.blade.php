<x-app-layout>
    <x-slot name="breadcrumb">Koreksi Absensi</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Koreksi Absensi</h1>
            <p class="mt-1 text-sm text-slate-600">Perbaiki status dan waktu absensi. Setiap perubahan tercatat di log koreksi.</p>
        </div>
    </x-slot>

    <div
        x-cloak
        x-data="{
            open: false,
            editing: null,
            fields: { status: 'hadir', waktu: '', keterangan: '', alasan: '' },
            bukaEdit(data) {
                this.editing = data.id;
                this.fields = {
                    status: data.status,
                    waktu: data.waktu,
                    keterangan: data.keterangan ?? '',
                    alasan: '',
                };
                this.open = true;
                this.$nextTick(() => this.$refs.alasan?.focus());
            },
            tutup() { this.open = false; },
        }"
        @keydown.escape.window="tutup()"
        class="space-y-4"
    >
        <form method="GET" action="{{ route('absensi.koreksi.index') }}" class="grid gap-3 rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
            <div>
                <label for="koreksi-tanggal" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal</label>
                <input id="koreksi-tanggal" name="tanggal" type="date" value="{{ $tanggal }}" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
            </div>
            <div>
                <label for="koreksi-q" class="mb-1.5 block text-sm font-medium text-slate-800">Nama / NISN</label>
                <input id="koreksi-q" name="q" type="text" value="{{ $q }}" placeholder="Cari siswa atau guru" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
            </div>
            <div>
                <label for="koreksi-tingkat" class="mb-1.5 block text-sm font-medium text-slate-800">Tingkat</label>
                <select id="koreksi-tingkat" name="tingkat_id" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Semua tingkat</option>
                    @foreach ($tingkats as $tingkat)
                        <option value="{{ $tingkat->id }}" @selected($tingkatId === (string) $tingkat->id)>{{ $tingkat->nama_tingkat }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="koreksi-kelas" class="mb-1.5 block text-sm font-medium text-slate-800">Rombel</label>
                <select id="koreksi-kelas" name="kelas_id" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Semua rombel</option>
                    @foreach ($kelases as $kelas)
                        <option value="{{ $kelas->id }}" @selected($kelasId === (string) $kelas->id)>{{ $kelas->nama_kelas }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="koreksi-status" class="mb-1.5 block text-sm font-medium text-slate-800">Status</label>
                <select id="koreksi-status" name="status" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Semua status</option>
                    @foreach (['hadir' => 'Hadir (H)', 'terlambat' => 'Terlambat (T)', 'sakit' => 'Sakit (S)', 'izin' => 'Izin (I)', 'alpa' => 'Alpa (A)'] as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($status === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="koreksi-mode" class="mb-1.5 block text-sm font-medium text-slate-800">Mode</label>
                <select id="koreksi-mode" name="mode" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Semua mode</option>
                    <option value="masuk" @selected($mode === 'masuk')>Masuk</option>
                    <option value="pulang" @selected($mode === 'pulang')>Pulang</option>
                </select>
            </div>
            <div class="flex items-end gap-2 xl:col-span-6">
                <button type="submit" class="inline-flex h-11 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Tampilkan</button>
                <a href="{{ route('absensi.koreksi.index') }}" class="inline-flex h-11 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Reset</a>
            </div>
        </form>

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm whitespace-nowrap">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                        <tr>
                            <th scope="col" class="py-3 pr-4 pl-4 sm:pl-5">Tanggal</th>
                            <th scope="col" class="px-4 py-3">Nama</th>
                            <th scope="col" class="px-4 py-3">Mode</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Waktu</th>
                            <th scope="col" class="px-4 py-3">Sumber</th>
                            <th scope="col" class="py-3 pr-4 pl-4 text-right sm:pr-5">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($absensis as $item)
                            <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                                <td class="py-3 pr-4 pl-4 text-slate-600 sm:pl-5">{{ $item->tanggal->translatedFormat('d F Y') }}</td>
                                <td class="px-4 py-3">
                                    <span class="block font-medium text-slate-900">{{ $item->student?->nama ?? $item->guru?->name ?? '-' }}</span>
                                    @if ($item->student)
                                        <span class="mt-0.5 block font-mono text-xs text-slate-500">{{ $item->student->nisn }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ ucfirst($item->mode) }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20">{{ ucfirst($item->status) }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-600 tabular-nums">{{ $item->waktu->format('H:i') }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ ucfirst($item->sumber) }}</td>
                                <td class="py-3 pr-4 pl-4 text-right sm:pr-5">
                                    <button
                                        type="button"
                                        @click="bukaEdit(@js([
                                            'id' => $item->id,
                                            'status' => $item->status,
                                            'waktu' => $item->waktu->format('Y-m-d H:i'),
                                            'keterangan' => $item->keterangan,
                                        ]))"
                                        class="inline-flex h-11 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                                    >
                                        Koreksi
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Tidak ada data absensi yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($absensis->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 sm:px-5">
                    {{ $absensis->links() }}
                </div>
            @endif
        </div>

        <div
            x-show="open"
            x-cloak
            x-transition.opacity.duration.150ms
            @click.self="tutup()"
            class="fixed inset-0 z-[100] flex items-end justify-center bg-slate-900/40 p-4 sm:items-center"
        >
            <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-xl bg-white p-5 shadow-lg ring-1 ring-slate-200" role="dialog" aria-modal="true" aria-label="Form Koreksi Absensi">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold text-slate-900">Koreksi Absensi</h2>
                    <button type="button" @click="tutup()" aria-label="Tutup form" class="inline-flex size-11 cursor-pointer items-center justify-center rounded-lg text-slate-500 transition-colors duration-150 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>

                <form method="POST" :action="editing ? '{{ route('absensi.koreksi.index') }}/' + editing : '#'" class="mt-4 space-y-4">
                    @csrf
                    <input type="hidden" name="_method" value="PUT">

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="koreksi-edit-status" class="mb-1.5 block text-sm font-medium text-slate-800">Status</label>
                            <select id="koreksi-edit-status" name="status" x-model="fields.status" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                                <option value="hadir">Hadir (H)</option>
                                <option value="terlambat">Terlambat (T)</option>
                                <option value="sakit">Sakit (S)</option>
                                <option value="izin">Izin (I)</option>
                                <option value="alpa">Alpa (A)</option>
                            </select>
                        </div>
                        <div>
                            <label for="koreksi-edit-waktu" class="mb-1.5 block text-sm font-medium text-slate-800">Waktu</label>
                            <input id="koreksi-edit-waktu" name="waktu" type="datetime-local" required x-model="fields.waktu" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                        </div>
                    </div>

                    <div>
                        <label for="koreksi-edit-keterangan" class="mb-1.5 block text-sm font-medium text-slate-800">Keterangan (opsional)</label>
                        <input id="koreksi-edit-keterangan" name="keterangan" type="text" maxlength="500" x-model="fields.keterangan" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                    </div>

                    <div>
                        <label for="koreksi-edit-alasan" class="mb-1.5 block text-sm font-medium text-slate-800">Alasan koreksi</label>
                        <textarea id="koreksi-edit-alasan" name="alasan" rows="2" maxlength="500" required x-ref="alasan" x-model="fields.alasan" placeholder="Contoh: bukti scan menunjukkan hadir" class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                        <button type="button" @click="tutup()" class="inline-flex h-11 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Batal</button>
                        <button type="submit" class="inline-flex h-11 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Simpan Koreksi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

