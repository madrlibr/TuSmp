{{-- TAB CONTENT 5: LEMARI BERKAS DIGITAL & ARSIP FISIK --}}
<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h3 class="text-sm font-bold text-slate-900">Lemari Berkas Digital & Arsip Fisik Perorangan</h3>
            <p class="text-xs text-slate-500 mt-0.5">Pengelolaan dokumen penting: SK, Karpeg, Taspen, BPJS, Serdik, Ijazah, KTP/KK.</p>
        </div>
        <button
            type="button"
            @click="dokumenModal = true"
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700 transition"
        >
            <i class="fa-solid fa-cloud-arrow-up text-xs"></i>
            <span>Unggah Berkas Baru</span>
        </button>
    </div>

    {{-- Widget Penataan Arsip Fisik Pegawai --}}
    <div class="p-4 rounded-lg border border-slate-200 bg-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700">
                <i class="fa-solid fa-box-archive text-base"></i>
            </div>
            <div>
                <span class="text-xs font-bold text-slate-900 block">Lokasi Penyimpanan Berkas Fisik (Lemari / Rak / Bantex)</span>
                <span class="text-[11px] text-slate-500 block">
                    Saat ini disimpan pada: <b class="text-blue-700 font-mono">{{ $guru->lokasi_arsip_fisik ?: 'Belum diatur' }}</b>
                </span>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.guru.arsip.lokasi', $guru) }}" class="flex items-center gap-2">
            @csrf
            <input
                type="text"
                name="lokasi_arsip_fisik"
                value="{{ $guru->lokasi_arsip_fisik }}"
                placeholder="Contoh: Bantex 02 / Lemari A"
                class="py-1.5 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 font-mono w-48 sm:w-60"
            >
            <button
                type="submit"
                class="px-3 py-1.5 text-xs font-medium rounded-lg bg-slate-900 text-white hover:bg-slate-800 transition"
            >
                Simpan
            </button>
        </form>
    </div>

    {{-- Grid / Tabel Dokumen Digital --}}
    <div class="rounded-lg border border-slate-200 bg-white overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th class="py-3 px-3 w-10 text-center">No</th>
                        <th class="py-3 px-3">Kategori</th>
                        <th class="py-3 px-4">Nama Dokumen & File Asli</th>
                        <th class="py-3 px-3">No. Dokumen</th>
                        <th class="py-3 px-3 text-center">Tgl Terbit</th>
                        <th class="py-3 px-3 text-center">Ukuran File</th>
                        <th class="py-3 px-3 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($guru->dokumens as $idx => $dok)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-3 text-center font-bold text-slate-700">{{ $idx + 1 }}</td>
                            <td class="py-3 px-3">
                                <span class="inline-block px-2 py-0.5 rounded text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                    {{ $dok->kategori_label }}
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-bold text-slate-900 block">{{ $dok->nama_dokumen }}</span>
                                <span class="text-[11px] text-slate-400 font-mono block mt-0.5 truncate max-w-xs">
                                    {{ $dok->file_nama_asli ?: basename($dok->file_path) }}
                                </span>
                            </td>
                            <td class="py-3 px-3 font-mono text-slate-700">{{ $dok->nomor_dokumen ?: '-' }}</td>
                            <td class="py-3 px-3 text-center font-mono text-slate-700">{{ $dok->tanggal_terbit ? $dok->tanggal_terbit->format('d/m/Y') : '-' }}</td>
                            <td class="py-3 px-3 text-center font-mono text-slate-500">{{ $dok->formatted_file_size }}</td>
                            <td class="py-3 px-3 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <a
                                        href="{{ route('admin.guru.dokumen.download', [$guru, $dok]) }}"
                                        class="p-1.5 rounded text-blue-600 hover:bg-blue-50 transition"
                                        title="Unduh File"
                                    >
                                        <i class="fa-solid fa-download text-xs"></i>
                                    </a>

                                    @if($dok->file_url)
                                        <a
                                            href="{{ $dok->file_url }}"
                                            target="_blank"
                                            class="p-1.5 rounded text-slate-600 hover:bg-slate-100 transition"
                                            title="Lihat Pratinjau"
                                        >
                                            <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
                                        </a>
                                    @endif

                                    <form method="POST" action="{{ route('admin.guru.dokumen.destroy', [$guru, $dok]) }}" class="delete-dokumen-guru-form" data-nama="{{ $dok->nama_dokumen }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="cursor-pointer p-1.5 rounded text-slate-400 hover:text-rose-600 transition" title="Hapus Berkas" aria-label="Hapus berkas {{ $dok->nama_dokumen }}">
                                            <i class="fa-solid fa-trash text-xs"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400 text-xs">
                                Belum ada berkas digital yang diunggah ke lemari pegawai ini. Klik tombol "Unggah Berkas Baru" di atas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- MODAL FORM: UNGGAH DOKUMEN / BERKAS DIGITAL --}}
<div
    x-show="dokumenModal"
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
        x-show="dokumenModal"
        @click.outside="dokumenModal = false"
        class="w-full max-w-lg rounded-lg bg-white p-5 shadow-xl border border-slate-200 max-h-[90vh] overflow-y-auto"
    >
        <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
            <h3 class="text-sm font-bold text-slate-900">Unggah Berkas Digital (File Perorangan)</h3>
            <button type="button" @click="dokumenModal = false" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('admin.guru.dokumen.store', $guru) }}" enctype="multipart/form-data" class="space-y-3.5">
            @csrf
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori Dokumen *</label>
                    <select name="kategori_dokumen" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500" required>
                        @php
                            $masterBerkas = \App\Models\BerkasGuru::where('status', true)->orderBy('urutan')->get();
                        @endphp
                        @if($masterBerkas->isNotEmpty())
                            @foreach($masterBerkas as $b)
                                <option value="{{ $b->kode }}">{{ $b->nama_berkas }} {{ $b->wajib ? '(Wajib)' : '' }}</option>
                            @endforeach
                        @else
                            @foreach(\App\Models\PegawaiDokumen::KATEGORI_OPTIONS as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Judul Dokumen *</label>
                    <input type="text" name="nama_dokumen" placeholder="Contoh: SK Pengangkatan Guru Tetap 2024" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500" required>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Dokumen / SK</label>
                        <input type="text" name="nomor_dokumen" placeholder="Contoh: 821/045/SK/2024" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Terbit Dokumen</label>
                        <input type="date" name="tanggal_terbit" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih File Berkas (PDF, JPG, PNG - Max 10MB) *</label>
                    <input
                        type="file"
                        name="file"
                        accept=".pdf,.jpg,.jpeg,.png,.webp"
                        class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer"
                        required
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Lokasi Fisik Spesifik (Opsional)</label>
                    <input type="text" name="lokasi_fisik" placeholder="Contoh: Map Merah / Bantex 02" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 font-mono">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" @click="dokumenModal = false" class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-xs font-semibold text-white hover:bg-blue-700 transition">
                    Unggah Dokumen
                </button>
            </div>
        </form>
    </div>
</div>
