<x-app-layout>
    <x-slot name="breadcrumb">Jadwal Harian</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Kelola Jadwal Harian</h1>
            <p class="mt-1 text-sm text-slate-600">Jam masuk, toleransi, jam pulang, dan status libur per hari untuk satu tahun ajaran.</p>
        </div>
    </x-slot>

    <div
        x-cloak
        x-data="{
            open: false,
            editing: null,
            fields: {
                tahun_ajaran_id: {{ (int) $tahunAjaranId }},
                hari: 'senin',
                jam_masuk: '07:00',
                toleransi_terlambat: 15,
                jam_auto_alpa: '07:45',
                jam_mulai_pulang: '15:00',
                durasi_pulang: 30,
                is_libur: false,
            },
            kosong() {
                return {
                    tahun_ajaran_id: {{ (int) $tahunAjaranId }},
                    hari: 'senin',
                    jam_masuk: '07:00',
                    toleransi_terlambat: 15,
                    jam_auto_alpa: '07:45',
                    jam_mulai_pulang: '15:00',
                    durasi_pulang: 30,
                    is_libur: false,
                };
            },
            bukaTambah() {
                this.editing = null;
                this.fields = this.kosong();
                this.open = true;
                this.$nextTick(() => this.$refs.hari?.focus());
            },
            bukaEdit(data) {
                this.editing = data.id;
                this.fields = {
                    tahun_ajaran_id: data.tahun_ajaran_id,
                    hari: data.hari,
                    jam_masuk: data.jam_masuk,
                    toleransi_terlambat: data.toleransi_terlambat,
                    jam_auto_alpa: data.jam_auto_alpa,
                    jam_mulai_pulang: data.jam_mulai_pulang,
                    durasi_pulang: data.durasi_pulang,
                    is_libur: data.is_libur,
                };
                this.open = true;
                this.$nextTick(() => this.$refs.hari?.focus());
            },
            tutup() { this.open = false; },
        }"
        @keydown.escape.window="tutup()"
        class="space-y-4"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('admin.jadwal-harian.index') }}" class="flex flex-wrap items-center gap-2">
                <label for="filter-tahun" class="text-sm font-medium text-slate-700">Tahun ajaran</label>
                <select id="filter-tahun" name="tahun_ajaran_id" class="block h-11 rounded-lg border-0 bg-white px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    @foreach ($tahunAjarans as $tahun)
                        <option value="{{ $tahun->id }}" @selected((int) $tahun->id === $tahunAjaranId)>{{ $tahun->nama }}</option>
                    @endforeach
                </select>
                <button type="submit" class="inline-flex h-11 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Tampilkan</button>
            </form>

            <button
                type="button"
                @click="bukaTambah()"
                class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                <span>Tambah Jadwal</span>
            </button>
        </div>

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

        <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm whitespace-nowrap">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                        <tr>
                            <th scope="col" class="py-3 pr-4 pl-4 sm:pl-5">Hari</th>
                            <th scope="col" class="px-4 py-3">Jam Masuk</th>
                            <th scope="col" class="px-4 py-3">Toleransi</th>
                            <th scope="col" class="px-4 py-3">Auto Alpa</th>
                            <th scope="col" class="px-4 py-3">Mulai Pulang</th>
                            <th scope="col" class="px-4 py-3">Durasi Pulang</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="py-3 pr-4 pl-4 text-right sm:pr-5">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($jadwalHarians as $item)
                            <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                                <td class="py-3 pr-4 pl-4 font-medium text-slate-900 sm:pl-5">{{ ucfirst($item->hari) }}</td>
                                <td class="px-4 py-3 text-slate-600 tabular-nums">{{ $item->jam_masuk }}</td>
                                <td class="px-4 py-3 text-slate-600 tabular-nums">{{ $item->toleransi_terlambat }} menit</td>
                                <td class="px-4 py-3 text-slate-600 tabular-nums">{{ $item->jam_auto_alpa }}</td>
                                <td class="px-4 py-3 text-slate-600 tabular-nums">{{ $item->jam_mulai_pulang }}</td>
                                <td class="px-4 py-3 text-slate-600 tabular-nums">{{ $item->durasi_pulang }} menit</td>
                                <td class="px-4 py-3">
                                    @if ($item->is_libur)
                                        <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-800/20">Libur</span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-800 ring-1 ring-inset ring-emerald-800/20">Sekolah</span>
                                    @endif
                                </td>
                                <td class="py-3 pr-4 pl-4 text-right sm:pr-5">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            @click="bukaEdit(@js([
                                                'id' => $item->id,
                                                'tahun_ajaran_id' => $item->tahun_ajaran_id,
                                                'hari' => $item->hari,
                                                'jam_masuk' => $item->jam_masuk,
                                                'toleransi_terlambat' => $item->toleransi_terlambat,
                                                'jam_auto_alpa' => $item->jam_auto_alpa,
                                                'jam_mulai_pulang' => $item->jam_mulai_pulang,
                                                'durasi_pulang' => $item->durasi_pulang,
                                                'is_libur' => $item->is_libur,
                                            ]))"
                                            class="inline-flex h-11 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                                        >
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('admin.jadwal-harian.destroy', $item) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="tahun_ajaran_id" value="{{ $tahunAjaranId }}">
                                            <button type="submit" class="inline-flex h-11 cursor-pointer items-center rounded-lg border border-red-200 bg-white px-3 text-xs font-medium text-red-600 transition-colors duration-150 hover:bg-red-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Belum ada jadwal pada tahun ajaran ini. Gunakan tombol Tambah Jadwal untuk membuat jadwal harian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div
            x-show="open"
            x-cloak
            x-transition.opacity.duration.150ms
            @click.self="tutup()"
            class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/40 p-4 sm:items-center"
        >
            <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-xl bg-white p-5 shadow-lg ring-1 ring-slate-200" role="dialog" aria-modal="true" aria-label="Form Jadwal Harian">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold text-slate-900" x-text="editing ? 'Ubah Jadwal Harian' : 'Tambah Jadwal Harian'"></h2>
                    <button type="button" @click="tutup()" aria-label="Tutup form" class="inline-flex size-11 cursor-pointer items-center justify-center rounded-lg text-slate-500 transition-colors duration-150 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>

                <form method="POST" :action="editing ? '{{ route('admin.jadwal-harian.index') }}/' + editing : '{{ route('admin.jadwal-harian.store') }}'" class="mt-4 space-y-4">
                    @csrf
                    <input type="hidden" name="_method" :value="editing ? 'PUT' : 'POST'">

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="jh-tahun" class="mb-1.5 block text-sm font-medium text-slate-800">Tahun Ajaran</label>
                            <select id="jh-tahun" name="tahun_ajaran_id" x-model="fields.tahun_ajaran_id" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                                @foreach ($tahunAjarans as $tahun)
                                    <option value="{{ $tahun->id }}">{{ $tahun->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="jh-hari" class="mb-1.5 block text-sm font-medium text-slate-800">Hari</label>
                            <select id="jh-hari" name="hari" x-ref="hari" x-model="fields.hari" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                                @foreach (['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'] as $hari)
                                    <option value="{{ $hari }}">{{ ucfirst($hari) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="jh-masuk" class="mb-1.5 block text-sm font-medium text-slate-800">Jam Masuk</label>
                            <input id="jh-masuk" name="jam_masuk" type="time" required x-model="fields.jam_masuk" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                        </div>
                        <div>
                            <label for="jh-toleransi" class="mb-1.5 block text-sm font-medium text-slate-800">Toleransi (menit)</label>
                            <input id="jh-toleransi" name="toleransi_terlambat" type="number" min="0" required x-model.number="fields.toleransi_terlambat" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="jh-alpa" class="mb-1.5 block text-sm font-medium text-slate-800">Jam Auto Alpa</label>
                            <input id="jh-alpa" name="jam_auto_alpa" type="time" required x-model="fields.jam_auto_alpa" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                        </div>
                        <div>
                            <label for="jh-pulang" class="mb-1.5 block text-sm font-medium text-slate-800">Jam Mulai Pulang</label>
                            <input id="jh-pulang" name="jam_mulai_pulang" type="time" required x-model="fields.jam_mulai_pulang" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="jh-durasi" class="mb-1.5 block text-sm font-medium text-slate-800">Durasi Pulang (menit)</label>
                            <input id="jh-durasi" name="durasi_pulang" type="number" min="0" required x-model.number="fields.durasi_pulang" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                        </div>
                        <label class="flex min-h-11 cursor-pointer items-end gap-3 rounded-lg border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-800">
                            <input type="hidden" name="is_libur" value="0">
                            <input type="checkbox" name="is_libur" value="1" x-model="fields.is_libur" class="mb-3 size-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800" />
                            <span class="mb-2.5">Tandai sebagai libur</span>
                        </label>
                    </div>

                    <p class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs text-slate-600">Jam auto alpa harus lebih besar atau sama dengan jam masuk ditambah toleransi.</p>

                    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                        <button type="button" @click="tutup()" class="inline-flex h-11 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Batal</button>
                        <button type="submit" class="inline-flex h-11 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                            <span x-text="editing ? 'Simpan Perubahan' : 'Simpan Jadwal'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
