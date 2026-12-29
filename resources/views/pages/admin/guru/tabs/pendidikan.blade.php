{{-- TAB CONTENT 3: RIWAYAT PENDIDIKAN FORMAL --}}
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h3 class="text-sm font-bold text-slate-900">Riwayat Pendidikan Formal Pegawai</h3>
            <p class="text-xs text-slate-500 mt-0.5">Catatan seluruh jenjang pendidikan dari sekolah dasar hingga perguruan tinggi dan ijazah.</p>
        </div>
        <button
            type="button"
            @click="pendidikanModal = true"
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700 transition"
        >
            <i class="fa-solid fa-plus text-xs"></i>
            <span>Tambah Riwayat Pendidikan</span>
        </button>
    </div>

    <div class="rounded-lg border border-slate-200 bg-white overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th class="py-3 px-3 w-10 text-center">No</th>
                        <th class="py-3 px-3">Jenjang</th>
                        <th class="py-3 px-4">Nama Institusi / Kampus</th>
                        <th class="py-3 px-3">Jurusan / Program Studi</th>
                        <th class="py-3 px-3 text-center">Tahun Kelulusan</th>
                        <th class="py-3 px-3">Nomor Ijazah</th>
                        <th class="py-3 px-3 text-center w-20">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($guru->riwayatPendidikans as $idx => $pend)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-3 text-center font-bold text-slate-700">{{ $idx + 1 }}</td>
                            <td class="py-3 px-3">
                                <span class="inline-block px-2 py-0.5 rounded text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                    {{ $pend->jenjang }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-bold text-slate-900">{{ $pend->nama_institusi }}</td>
                            <td class="py-3 px-3">{{ $pend->jurusan_prodi ?: '-' }} {{ $pend->gelar ? '('.$pend->gelar.')' : '' }}</td>
                            <td class="py-3 px-3 text-center font-mono">
                                {{ $pend->tahun_masuk ? $pend->tahun_masuk.' - ' : '' }}{{ $pend->tahun_lulus ?: '-' }}
                            </td>
                            <td class="py-3 px-3 font-mono text-slate-700">{{ $pend->nomor_ijazah ?: '-' }}</td>
                            <td class="py-3 px-3 text-center">
                                <form method="POST" action="{{ route('admin.guru.pendidikan.destroy', [$guru, $pend]) }}" class="delete-pendidikan-guru-form" data-nama="{{ $pend->jenjang }} - {{ $pend->nama_institusi }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="cursor-pointer p-1 text-slate-400 hover:text-rose-600 transition" title="Hapus Riwayat" aria-label="Hapus riwayat pendidikan {{ $pend->nama_institusi }}">
                                        <i class="fa-solid fa-trash text-xs"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400 text-xs">
                                Belum ada data riwayat pendidikan formal tersimpan. Klik tombol "Tambah Riwayat Pendidikan" di atas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- MODAL FORM: TAMBAH RIWAYAT PENDIDIKAN --}}
<div
    x-show="pendidikanModal"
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
        x-show="pendidikanModal"
        @click.outside="pendidikanModal = false"
        class="w-full max-w-lg rounded-lg bg-white p-5 shadow-xl border border-slate-200 max-h-[90vh] overflow-y-auto"
    >
        <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
            <h3 class="text-sm font-bold text-slate-900">Tambah Riwayat Pendidikan</h3>
            <button type="button" @click="pendidikanModal = false" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('admin.guru.pendidikan.store', $guru) }}" class="space-y-3.5">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jenjang Pendidikan *</label>
                    <select name="jenjang" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500" required>
                        <option value="SD">SD / Sederajat</option>
                        <option value="SMP">SMP / MTs</option>
                        <option value="SMA/SMK">SMA / SMK / MA</option>
                        <option value="D1/D2/D3">Diploma (D1/D2/D3)</option>
                        <option value="D4/S1" selected>Sarjana (S1 / D4)</option>
                        <option value="S2">Magister (S2)</option>
                        <option value="S3">Doktor (S3)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Gelar Akademik</label>
                    <input type="text" name="gelar" placeholder="Contoh: S.Pd, M.Kom" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Institusi / Kampus / Sekolah *</label>
                    <input type="text" name="nama_institusi" placeholder="Contoh: Universitas Negeri..." class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500" required>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jurusan / Program Studi</label>
                    <input type="text" name="jurusan_prodi" placeholder="Contoh: Pendidikan Matematika" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tahun Masuk</label>
                    <input type="text" name="tahun_masuk" maxlength="4" placeholder="2016" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 font-mono">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tahun Lulus</label>
                    <input type="text" name="tahun_lulus" maxlength="4" placeholder="2020" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 font-mono">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Ijazah</label>
                    <input type="text" name="nomor_ijazah" placeholder="Nomor resmi pada lembar ijazah" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 font-mono">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" @click="pendidikanModal = false" class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-xs font-semibold text-white hover:bg-blue-700 transition">
                    Simpan Riwayat
                </button>
            </div>
        </form>
    </div>
</div>
