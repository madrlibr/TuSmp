{{-- TAB CONTENT 4: RIWAYAT JABATAN & KEPANGKATAN --}}
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h3 class="text-sm font-bold text-slate-900">Riwayat Mutasi Jabatan & Kenaikan Pangkat</h3>
            <p class="text-xs text-slate-500 mt-0.5">Catatan SK promosi, kenaikan golongan, dan penugasan struktural/fungsional kedinasan.</p>
        </div>
        <button
            type="button"
            @click="jabatanModal = true"
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700 transition"
        >
            <i class="fa-solid fa-plus text-xs"></i>
            <span>Tambah Riwayat Jabatan/Pangkat</span>
        </button>
    </div>

    <div class="rounded-lg border border-slate-200 bg-white overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th class="py-3 px-3 w-10 text-center">No</th>
                        <th class="py-3 px-3">Jenis</th>
                        <th class="py-3 px-4">Nama Jabatan / Pangkat</th>
                        <th class="py-3 px-3">Golongan Ruang</th>
                        <th class="py-3 px-3 text-center">TMT</th>
                        <th class="py-3 px-3">No. & Tanggal SK</th>
                        <th class="py-3 px-3">Pejabat Penetap</th>
                        <th class="py-3 px-3 text-center w-20">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($guru->riwayatJabatans as $idx => $jab)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-3 text-center font-bold text-slate-700">{{ $idx + 1 }}</td>
                            <td class="py-3 px-3">
                                <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold {{ $jab->jenis === 'pangkat' ? 'bg-indigo-50 text-indigo-700' : 'bg-blue-50 text-blue-700' }}">
                                    {{ strtoupper($jab->jenis) }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-bold text-slate-900">{{ $jab->nama_jabatan_pangkat }}</td>
                            <td class="py-3 px-3 font-semibold text-blue-800">{{ $jab->golongan_ruang ?: '-' }}</td>
                            <td class="py-3 px-3 text-center font-mono text-slate-700">{{ $jab->tmt ? $jab->tmt->format('d/m/Y') : '-' }}</td>
                            <td class="py-3 px-3">
                                <span class="font-mono">{{ $jab->no_sk ?: '-' }}</span>
                                @if($jab->tanggal_sk)
                                    <div class="text-[10px] text-slate-400 mt-0.5">Tgl: {{ $jab->tanggal_sk->format('d/m/Y') }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-3">{{ $jab->pejabat_penetap ?: '-' }}</td>
                            <td class="py-3 px-3 text-center">
                                <form method="POST" action="{{ route('admin.guru.jabatan.destroy', [$guru, $jab]) }}" class="delete-jabatan-guru-form" data-nama="{{ $jab->nama_jabatan_pangkat }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="cursor-pointer p-1 text-slate-400 hover:text-rose-600 transition" title="Hapus Riwayat" aria-label="Hapus riwayat jabatan {{ $jab->nama_jabatan_pangkat }}">
                                        <i class="fa-solid fa-trash text-xs"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400 text-xs">
                                Belum ada data riwayat jabatan & kepangkatan tersimpan. Klik tombol di atas untuk menambah.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- MODAL FORM: TAMBAH RIWAYAT JABATAN / PANGKAT --}}
<div
    x-show="jabatanModal"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60"
    style="display: none;"
>
    <div
        x-show="jabatanModal"
        @click.outside="jabatanModal = false"
        class="w-full max-w-lg rounded-lg bg-white p-5 shadow-xl border border-slate-200 max-h-[90vh] overflow-y-auto"
    >
        <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
            <h3 class="text-sm font-bold text-slate-900">Tambah Riwayat Jabatan / Pangkat</h3>
            <button type="button" @click="jabatanModal = false" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('admin.guru.jabatan.store', $guru) }}" class="space-y-3.5">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Riwayat *</label>
                    <select name="jenis" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500" required>
                        <option value="jabatan">Jabatan Struktural / Fungsional</option>
                        <option value="pangkat">Pangkat & Golongan Ruang</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Golongan Ruang</label>
                    <input type="text" name="golongan_ruang" placeholder="Contoh: III/a, IV/b" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 font-mono">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Jabatan / Pangkat *</label>
                    <input type="text" name="nama_jabatan_pangkat" placeholder="Contoh: Guru Ahli Pertama / Penata Muda" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500" required>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">TMT (Terhitung Mulai Tanggal)</label>
                    <input type="date" name="tmt" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal SK</label>
                    <input type="date" name="tanggal_sk" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor SK</label>
                    <input type="text" name="no_sk" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 font-mono">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pejabat Penetap</label>
                    <input type="text" name="pejabat_penetap" placeholder="Contoh: Kepala Dinas, Yayasan" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" @click="jabatanModal = false" class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-xs font-semibold text-white hover:bg-blue-700 transition">
                    Simpan Riwayat
                </button>
            </div>
        </form>
    </div>
</div>
