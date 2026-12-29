{{-- TAB CONTENT 2: SUSUNAN ANGGOTA KELUARGA --}}
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h3 class="text-sm font-bold text-slate-900">Susunan Anggota Keluarga Pegawai</h3>
            <p class="text-xs text-slate-500 mt-0.5">Daftar suami/istri, anak, dan tanggungan yang tercatat pada Buku Induk Pegawai.</p>
        </div>
        <button
            type="button"
            @click="keluargaModal = true"
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700 transition"
        >
            <i class="fa-solid fa-plus text-xs"></i>
            <span>Tambah Anggota Keluarga</span>
        </button>
    </div>

    <div class="rounded-lg border border-slate-200 bg-white overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th class="py-3 px-3 w-10 text-center">No</th>
                        <th class="py-3 px-4">Nama Lengkap</th>
                        <th class="py-3 px-3">Hubungan</th>
                        <th class="py-3 px-3">NIK</th>
                        <th class="py-3 px-3">Tempat, Tgl Lahir</th>
                        <th class="py-3 px-3">Pekerjaan</th>
                        <th class="py-3 px-3 text-center">Tunjangan</th>
                        <th class="py-3 px-3 text-center w-20">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($guru->keluargas as $idx => $kel)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-3 text-center font-bold text-slate-700">{{ $idx + 1 }}</td>
                            <td class="py-3 px-4 font-bold text-slate-900">
                                {{ $kel->nama }}
                                @if($kel->jenis_kelamin)
                                    <span class="text-[10px] text-slate-400 font-normal">({{ $kel->jenis_kelamin === 'L' ? 'L' : 'P' }})</span>
                                @endif
                            </td>
                            <td class="py-3 px-3">
                                <span class="inline-block px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-800">
                                    {{ ucwords(str_replace('_', ' ', $kel->hubungan)) }}
                                </span>
                            </td>
                            <td class="py-3 px-3 font-mono text-slate-700">{{ $kel->nik ?: '-' }}</td>
                            <td class="py-3 px-3">
                                {{ $kel->tempat_lahir ?: '-' }}, {{ $kel->tanggal_lahir ? $kel->tanggal_lahir->translatedFormat('d/m/Y') : '-' }}
                                @if($kel->usia)
                                    <span class="text-slate-400">({{ $kel->usia }} thn)</span>
                                @endif
                            </td>
                            <td class="py-3 px-3">{{ $kel->pekerjaan ?: '-' }}</td>
                            <td class="py-3 px-3 text-center">
                                @if($kel->dapat_tunjangan)
                                    <span class="inline-block px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Dapat Tunjangan
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-center">
                                <form method="POST" action="{{ route('admin.guru.keluarga.destroy', [$guru, $kel]) }}" class="delete-keluarga-guru-form" data-nama="{{ $kel->nama }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="cursor-pointer p-1 text-slate-400 hover:text-rose-600 transition" title="Hapus Anggota" aria-label="Hapus anggota keluarga {{ $kel->nama }}">
                                        <i class="fa-solid fa-trash text-xs"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400 text-xs">
                                Belum ada data susunan keluarga yang ditambahkan. Klik tombol "Tambah Anggota Keluarga" di atas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- MODAL FORM: TAMBAH ANGGOTA KELUARGA --}}
<div
    x-show="keluargaModal"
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
        x-show="keluargaModal"
        @click.outside="keluargaModal = false"
        class="w-full max-w-lg rounded-lg bg-white p-5 shadow-xl border border-slate-200 max-h-[90vh] overflow-y-auto"
    >
        <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
            <h3 class="text-sm font-bold text-slate-900">Tambah Anggota Keluarga Pegawai</h3>
            <button type="button" @click="keluargaModal = false" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('admin.guru.keluarga.store', $guru) }}" class="space-y-3.5">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap Anggota Keluarga *</label>
                    <input type="text" name="nama" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500" required>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Hubungan Keluarga *</label>
                    <select name="hubungan" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500" required>
                        <option value="suami">Suami</option>
                        <option value="istri">Istri</option>
                        <option value="anak">Anak Kandung / Angkat</option>
                        <option value="orang_tua">Orang Tua / Mertua</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">NIK (KTP)</label>
                    <input type="text" name="nik" maxlength="16" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 font-mono">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tempat Lahir</label>
                    <input type="text" name="tempat_lahir" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Lahir</label>
                    <input type="date" name="tanggal_lahir" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Kelamin</label>
                    <select name="jenis_kelamin" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500">
                        <option value="">Pilih...</option>
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pekerjaan</label>
                    <input type="text" name="pekerjaan" placeholder="PNS, Swasta, Pelajar, dll" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status Perkawinan</label>
                    <select name="status_perkawinan" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500">
                        <option value="">Pilih...</option>
                        <option value="Kawin">Kawin</option>
                        <option value="Belum Kawin">Belum Kawin</option>
                        <option value="Cerai Hidup">Cerai Hidup</option>
                        <option value="Cerai Mati">Cerai Mati</option>
                    </select>
                </div>

                <div class="sm:col-span-2 flex items-center gap-2 pt-1">
                    <input type="checkbox" id="dapat_tunjangan" name="dapat_tunjangan" value="1" class="h-4 w-4 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                    <label for="dapat_tunjangan" class="text-xs font-semibold text-slate-700 cursor-pointer">
                        Mendapatkan Tunjangan Keluarga dari Sekolah / Yayasan
                    </label>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan Tambahan</label>
                    <input type="text" name="keterangan" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" @click="keluargaModal = false" class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-xs font-semibold text-white hover:bg-blue-700 transition">
                    Simpan Anggota
                </button>
            </div>
        </form>
    </div>
</div>
