<x-app-layout>
    <x-slot name="breadcrumb">Buku Induk / Kurikulum Merdeka</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Buku Induk Register Peserta Didik SMP</h1>
                <p class="mt-1 text-sm text-slate-600">Kurikulum Merdeka Edisi Terbaru · Tampilan buku interaktif, cetak halaman ini atau unduh seluruh buku.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('admin.buku-induk.index') }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                    <span>Kembali</span>
                </a>
                <a
                    href="{{ route('admin.buku-induk.kurikulum-merdeka.pdf', ['scope' => 'all']) }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="7 10 12 15 17 10" /><line x1="12" x2="12" y1="15" y2="3" /></svg>
                    <span>Download PDF Semua + Cover</span>
                </a>
            </div>
        </div>
    </x-slot>

    @php
        $totalPages = 2 + ($payloads->count() * 2);
        $pageMeta = [
            ['type' => 'cover', 'student_id' => 0, 'label' => 'Sampul (Cover)'],
            ['type' => 'register', 'student_id' => 0, 'label' => 'II. Nomor Urut Peserta Didik'],
        ];
        foreach ($payloads as $idx => $p) {
            $lembarKe = str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT);
            $sId = $p['student']->id;
            $sNama = $p['peserta_didik']['nama_lengkap'];
            $pageMeta[] = ['type' => 'lembar', 'student_id' => $sId, 'label' => "Lembar {$lembarKe} — {$sNama}"];
            $pageMeta[] = ['type' => 'nilai', 'student_id' => $sId, 'label' => "Nilai KM {$lembarKe} — {$sNama}"];
        }
    @endphp

    <div
        x-data="{
            page: {{ $initialPage }},
            total: {{ $totalPages }},
            meta: @js($pageMeta),
            pdfBase: @js(route('admin.buku-induk.kurikulum-merdeka.pdf')),
            currentPdfUrl() {
                const m = this.meta[this.page] || this.meta[0];
                return this.pdfBase + '?scope=page&page_type=' + encodeURIComponent(m.type) + '&student_id=' + encodeURIComponent(m.student_id);
            },
            prev() { if (this.page > 0) this.page--; },
            next() { if (this.page < this.total - 1) this.page++; }
        }"
        @keydown.window.arrow-left="prev()"
        @keydown.window.arrow-right="next()"
        class="space-y-4"
    >
        <!-- Book Navigation Toolbar -->
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white p-3 shadow-xs ring-1 ring-slate-200/80">
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    @click="prev()"
                    :disabled="page === 0"
                    class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                    <span>Sebelumnya</span>
                </button>

                <span class="px-2 text-xs font-medium text-slate-600 tabular-nums">
                    Halaman <span class="font-bold text-slate-900" x-text="page + 1"></span> / <span x-text="total"></span>
                </span>

                <button
                    type="button"
                    @click="next()"
                    :disabled="page >= total - 1"
                    class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                >
                    <span>Berikutnya</span>
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <select
                    aria-label="Pilih halaman buku"
                    x-model.number="page"
                    class="h-9 max-w-xs rounded-lg border-0 bg-slate-50 px-3 text-xs font-medium text-slate-800 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                >
                    <template x-for="(item, idx) in meta" :key="idx">
                        <option :value="idx" x-text="(idx + 1) + '. ' + item.label"></option>
                    </template>
                </select>

                <a
                    :href="currentPdfUrl()"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3 text-xs font-semibold text-blue-800 transition-colors hover:bg-blue-100"
                >
                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="7 10 12 15 17 10" /><line x1="12" x2="12" y1="15" y2="3" /></svg>
                    <span>Download PDF Halaman Ini</span>
                </a>
            </div>
        </div>

        <!-- Book Page Canvas -->
        <div class="overflow-x-auto pb-6">
            {{-- PAGE 0: COVER --}}
            @php
                $watermarkSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="320" height="28"><text x="0" y="18" fill="#64748b" fill-opacity="0.18" font-family="Arial, sans-serif" font-size="10" font-weight="bold" letter-spacing="0.5" transform="rotate(-3 160 14)">BUKU INDUK REGISTER PESERTA DIDIK</text></svg>';
                $watermarkBg = 'data:image/svg+xml;base64,'.base64_encode($watermarkSvg);
            @endphp
            <div x-show="page === 0" x-cloak class="mx-auto w-full max-w-[210mm] rounded-sm bg-[#0f4c9a] p-8 shadow-xl ring-1 ring-slate-300 sm:p-12">
                <div
                    class="relative flex min-h-[245mm] flex-col items-center justify-center overflow-hidden bg-[#d8dde3] px-8 py-14 text-center shadow-inner"
                    style="background-image: url('{{ $watermarkBg }}'); background-repeat: repeat;"
                >
                    <div class="mx-auto mb-10 flex size-36 items-center justify-center">
                        @if (! empty($school['logo_data_uri']))
                            <img src="{{ $school['logo_data_uri'] }}" alt="Logo Sekolah" class="max-h-36 w-auto object-contain drop-shadow-xs">
                        @endif
                    </div>

                    <h2 class="font-serif text-3xl font-bold tracking-wide text-[#0f3c7d] uppercase leading-snug sm:text-4xl">
                        BUKU INDUK<br>
                        REGISTER<br>
                        PESERTA DIDIK
                    </h2>

                    <div class="mt-10 font-serif text-4xl font-bold tracking-widest text-[#0f3c7d] uppercase sm:text-5xl">
                        SMP
                    </div>

                    <div class="mt-10 text-2xl font-extrabold tracking-wide text-[#5c3a1b] uppercase leading-snug sm:text-3xl">
                        KURIKULUM MERDEKA<br>
                        EDISI TERBARU
                    </div>
                </div>
            </div>

            {{-- PAGE 1: II. NOMOR URUT PESERTA DIDIK DALAM BUKU INDUK REGISTER --}}
            <div x-show="page === 1" x-cloak class="mx-auto min-h-[270mm] w-full max-w-[210mm] rounded-lg bg-white p-6 shadow-xl ring-1 ring-slate-300 sm:p-10">
                <div class="mb-4 text-center text-sm font-bold tracking-wide text-slate-900 uppercase">
                    II. NOMOR URUT PESERTA DIDIK DALAM BUKU INDUK REGISTER
                </div>

                <table class="w-full border-collapse border border-slate-800 text-xs">
                    <thead>
                        <tr class="bg-slate-100 text-center font-bold text-slate-900">
                            <th class="w-12 border border-slate-800 px-2 py-2">No.<br>Urut</th>
                            <th class="w-28 border border-slate-800 px-2 py-2">Nomor<br>Induk</th>
                            <th class="w-36 border border-slate-800 px-2 py-2">Nomor Induk<br>Siswa Nasional</th>
                            <th class="border border-slate-800 px-2 py-2">Nama Peserta Didik</th>
                            <th class="w-12 border border-slate-800 px-2 py-2">L/P</th>
                            <th class="w-24 border border-slate-800 px-2 py-2">Kelas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payloads as $idx => $p)
                            <tr>
                                <td class="border border-slate-800 px-2 py-1.5 text-center tabular-nums">{{ $idx + 1 }}</td>
                                <td class="border border-slate-800 px-2 py-1.5 text-center tabular-nums">{{ $p['header']['nipd'] }}</td>
                                <td class="border border-slate-800 px-2 py-1.5 text-center tabular-nums">{{ $p['header']['nisn'] }}</td>
                                <td class="border border-slate-800 px-2 py-1.5 font-medium uppercase">{{ $p['peserta_didik']['nama_lengkap'] }}</td>
                                <td class="border border-slate-800 px-2 py-1.5 text-center">{{ $p['student']->jenis_kelamin ?: '-' }}</td>
                                <td class="border border-slate-800 px-2 py-1.5 text-center">{{ $p['pendidikan']['diterima_kelas'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="border border-slate-800 px-4 py-8 text-center text-slate-500">Belum ada data siswa aktif.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- PAGES 2+: PER STUDENT (LEMBAR BUKU INDUK + DATA NILAI KURIKULUM MERDEKA) --}}
            @foreach ($payloads as $idx => $p)
                @php
                    $lembarPage = 2 + ($idx * 2);
                    $nilaiPage = 3 + ($idx * 2);
                    $lembarKe = str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT);
                @endphp

                {{-- LEMBAR BUKU INDUK SISWA --}}
                <div x-show="page === {{ $lembarPage }}" x-cloak class="mx-auto min-h-[270mm] w-full max-w-[210mm] rounded-lg bg-white p-6 text-xs text-slate-900 shadow-xl ring-1 ring-slate-300 sm:p-10">
                    <div class="mb-3 text-center text-sm font-bold uppercase">II. LEMBAR BUKU INDUK SISWA</div>

                    <div class="mb-4 flex flex-wrap items-end justify-between gap-2 border-b border-slate-400 pb-2 text-xs">
                        <div class="space-y-1">
                            <div>Nomor Induk Siswa : <span class="font-bold">{{ $p['header']['nipd'] }}</span></div>
                            <div>Nomor Induk Siswa Nasional : <span class="font-bold">{{ $p['header']['nisn'] }}</span></div>
                        </div>
                        <div>Lembar ke : <span class="font-bold">{{ $lembarKe }}</span></div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                        <div class="space-y-3 md:col-span-9">
                            <div>
                                <div class="font-bold uppercase">A. KETERANGAN TENTANG DIRI SISWA</div>
                                <table class="mt-1 w-full text-[11px]">
                                    <tr><td class="w-6">1.</td><td class="w-44">Nama Siswa</td><td class="w-3">:</td><td class="border-b border-dotted border-slate-500">{{ $p['peserta_didik']['nama_lengkap'] }}</td></tr>
                                    <tr><td></td><td class="pl-3">a. Nama Lengkap</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['peserta_didik']['nama_lengkap'] }}</td></tr>
                                    <tr><td></td><td class="pl-3">b. Nama Panggilan</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['peserta_didik']['nama_panggilan'] }}</td></tr>
                                    <tr><td>2.</td><td>Jenis Kelamin</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['peserta_didik']['jenis_kelamin'] }}</td></tr>
                                    <tr><td>3.</td><td>Tempat dan Tanggal Lahir</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['peserta_didik']['ttl'] }}</td></tr>
                                    <tr><td>4.</td><td>Agama</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['peserta_didik']['agama'] }}</td></tr>
                                    <tr><td>5.</td><td>Kewarganegaraan</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['peserta_didik']['kewarganegaraan'] }}</td></tr>
                                    <tr><td>6.</td><td>Anak Keberapa</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['peserta_didik']['anak_ke'] }}</td></tr>
                                    <tr><td>7.</td><td>Jumlah Saudara Kandung</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['peserta_didik']['jumlah_saudara_kandung'] }}</td></tr>
                                    <tr><td>8.</td><td>Jumlah Saudara Tiri</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['peserta_didik']['jumlah_saudara_tiri'] }}</td></tr>
                                    <tr><td>9.</td><td>Jumlah Saudara Angkat</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['peserta_didik']['jumlah_saudara_angkat'] }}</td></tr>
                                    <tr><td>10.</td><td>Anak Yatim / Yatim Piatu</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['peserta_didik']['status_anak'] }}</td></tr>
                                    <tr><td>11.</td><td>Bahasa Sehari-hari di Rumah</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['peserta_didik']['bahasa_sehari_hari'] }}</td></tr>
                                </table>
                            </div>

                            <div>
                                <div class="font-bold uppercase">B. KETERANGAN TEMPAT TINGGAL</div>
                                <table class="mt-1 w-full text-[11px]">
                                    <tr><td class="w-6">12.</td><td class="w-44">Alamat</td><td class="w-3">:</td><td class="border-b border-dotted border-slate-500">{{ $p['tempat_tinggal']['alamat'] }}</td></tr>
                                    <tr><td>13.</td><td>Nomor Telepon</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['tempat_tinggal']['no_telepon'] }}</td></tr>
                                    <tr><td>14.</td><td>Tinggal Dengan</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['tempat_tinggal']['tinggal_dengan'] }}</td></tr>
                                    <tr><td>15.</td><td>Jarak Tempat Tinggal ke Sekolah</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['tempat_tinggal']['jarak_ke_sekolah'] }}</td></tr>
                                </table>
                            </div>

                            <div>
                                <div class="font-bold uppercase">C. KETERANGAN KESEHATAN</div>
                                <table class="mt-1 w-full text-[11px]">
                                    <tr><td class="w-6">16.</td><td class="w-44">Golongan Darah</td><td class="w-3">:</td><td class="border-b border-dotted border-slate-500">{{ $p['kesehatan']['golongan_darah'] }}</td></tr>
                                    <tr><td>17.</td><td>Penyakit yang Pernah Diderita</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['kesehatan']['penyakit_pernah_diderita'] }}</td></tr>
                                    <tr><td>18.</td><td>Kelainan Jasmani</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['kesehatan']['kelainan_jasmani'] }}</td></tr>
                                    <tr><td>19.</td><td>Tinggi dan Berat Badan</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['kesehatan']['tinggi_badan'] }} cm / {{ $p['kesehatan']['berat_badan'] }} kg</td></tr>
                                </table>
                            </div>

                            <div>
                                <div class="font-bold uppercase">D. KETERANGAN PENDIDIKAN</div>
                                <table class="mt-1 w-full text-[11px]">
                                    <tr><td class="w-6">20.</td><td class="w-44">Pendidikan Sebelumnya (SD/MI)</td><td class="w-3">:</td><td class="border-b border-dotted border-slate-500">{{ $p['pendidikan']['tamatan_dari'] }}</td></tr>
                                    <tr><td></td><td class="pl-3">b. Tanggal dan Nomor STTB</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['pendidikan']['tanggal_dan_nomor_ijazah'] }}</td></tr>
                                    <tr><td></td><td class="pl-3">c. Lama Belajar</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['pendidikan']['lama_belajar'] }}</td></tr>
                                    <tr><td>21.</td><td>Pindahan Dari Sekolah</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['pendidikan']['pindahan_dari_sekolah'] }}</td></tr>
                                    <tr><td>22.</td><td>Diterima di Sekolah Ini (Kelas / Tgl)</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['pendidikan']['diterima_kelas'] }} / {{ $p['pendidikan']['tanggal_diterima'] }}</td></tr>
                                </table>
                            </div>

                            <div>
                                <div class="font-bold uppercase">E. KETERANGAN TENTANG AYAH KANDUNG</div>
                                <table class="mt-1 w-full text-[11px]">
                                    <tr><td class="w-6">23.</td><td class="w-44">Nama</td><td class="w-3">:</td><td class="border-b border-dotted border-slate-500">{{ $p['ayah']['nama'] }}</td></tr>
                                    <tr><td>24.</td><td>Tempat dan Tanggal Lahir</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['ayah']['ttl'] }}</td></tr>
                                    <tr><td>25.</td><td>Agama</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['ayah']['agama'] }}</td></tr>
                                    <tr><td>26.</td><td>Pendidikan / Pekerjaan</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['ayah']['pendidikan'] }} / {{ $p['ayah']['pekerjaan'] }}</td></tr>
                                    <tr><td>27.</td><td>Penghasilan per Bulan</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['ayah']['penghasilan'] }}</td></tr>
                                    <tr><td>28.</td><td>Alamat / No. Telp</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['ayah']['alamat'] }} / {{ $p['ayah']['no_telepon'] }}</td></tr>
                                    <tr><td>29.</td><td>Masih Hidup / Meninggal Dunia</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['ayah']['status_hidup'] }}</td></tr>
                                </table>
                            </div>

                            <div>
                                <div class="font-bold uppercase">F. KETERANGAN TENTANG IBU KANDUNG</div>
                                <table class="mt-1 w-full text-[11px]">
                                    <tr><td class="w-6">30.</td><td class="w-44">Nama</td><td class="w-3">:</td><td class="border-b border-dotted border-slate-500">{{ $p['ibu']['nama'] }}</td></tr>
                                    <tr><td>31.</td><td>Tempat dan Tanggal Lahir</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['ibu']['ttl'] }}</td></tr>
                                    <tr><td>32.</td><td>Agama</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['ibu']['agama'] }}</td></tr>
                                    <tr><td>33.</td><td>Pendidikan / Pekerjaan</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['ibu']['pendidikan'] }} / {{ $p['ibu']['pekerjaan'] }}</td></tr>
                                    <tr><td>34.</td><td>Penghasilan per Bulan</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['ibu']['penghasilan'] }}</td></tr>
                                    <tr><td>35.</td><td>Alamat / No. Telp</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['ibu']['alamat'] }} / {{ $p['ibu']['no_telepon'] }}</td></tr>
                                    <tr><td>36.</td><td>Masih Hidup / Meninggal Dunia</td><td>:</td><td class="border-b border-dotted border-slate-500">{{ $p['ibu']['status_hidup'] }}</td></tr>
                                </table>
                            </div>
                        </div>

                        <div class="flex flex-col items-center gap-4 md:col-span-3">
                            <div class="text-center">
                                <div class="mx-auto flex h-28 w-20 items-center justify-center overflow-hidden border border-slate-700 bg-slate-50">
                                    @if (! empty($p['photo_masuk_data_uri']))
                                        <img src="{{ $p['photo_masuk_data_uri'] }}" alt="Pas Foto" class="h-full w-full object-cover">
                                    @else
                                        <span class="text-[10px] text-slate-500">Pas Photo<br>3 x 4</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-[9px] text-slate-600">Waktu diterima di sekolah</p>
                            </div>

                            @for ($slot = 1; $slot <= 3; $slot++)
                                <div class="text-center">
                                    <div class="mx-auto flex h-28 w-20 items-center justify-center border border-slate-700 bg-slate-50">
                                        <span class="text-[10px] text-slate-500">Pas Photo<br>3 x 4</span>
                                    </div>
                                    <p class="mt-1 text-[9px] text-slate-600">tanda tangan siswa</p>
                                </div>
                            @endfor
                        </div>
                    </div>
                </div>

                {{-- IV. DATA NILAI KURIKULUM MERDEKA --}}
                <div x-show="page === {{ $nilaiPage }}" x-cloak class="mx-auto min-h-[270mm] w-full max-w-[210mm] rounded-lg bg-white p-6 text-xs text-slate-900 shadow-xl ring-1 ring-slate-300 sm:p-10">
                    <div class="mb-3 text-center text-sm font-bold uppercase">
                        IV. DATA NILAI KURIKULUM MERDEKA PESERTA DIDIK SISWA / SISWI SMP
                    </div>

                    <div class="mb-3 grid grid-cols-2 gap-x-6 gap-y-1 text-[11px]">
                        <div>NAMA SISWA : <span class="font-bold uppercase">{{ $p['peserta_didik']['nama_lengkap'] }}</span></div>
                        <div>NISN : <span class="font-bold">{{ $p['header']['nisn'] }}</span></div>
                        <div>NO. INDUK : <span class="font-bold">{{ $p['header']['nipd'] }}</span></div>
                        <div>TAHUN PELAJARAN : <span class="font-bold">{{ $p['pendidikan']['tahun_ajaran'] }}</span></div>
                    </div>

                    <div class="mb-1 text-[11px] font-bold uppercase">A. PROFIL PELAJAR PANCASILA</div>
                    <table class="mb-4 w-full border-collapse border border-slate-800 text-[10px]">
                        <thead>
                            <tr class="bg-slate-100 text-center font-bold">
                                <th class="border border-slate-800 px-2 py-1 text-left">DIMENSI</th>
                                <th class="w-28 border border-slate-800 px-2 py-1">ELEMEN</th>
                                <th class="w-14 border border-slate-800 px-2 py-1">NILAI</th>
                                <th class="w-28 border border-slate-800 px-2 py-1">SUB ELEMEN</th>
                                <th class="w-14 border border-slate-800 px-2 py-1">NILAI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ([
                                '1. Beriman, bertakwa kepada Tuhan Yang Maha Esa dan berakhlak mulia',
                                '2. Berkebinekaan Global',
                                '3. Bergotong Royong',
                                '4. Mandiri',
                                '5. Bernalar Kritis',
                                '6. Kreatif',
                            ] as $dimensi)
                                <tr>
                                    <td class="border border-slate-800 px-2 py-1">{{ $dimensi }}</td>
                                    <td class="border border-slate-800 px-2 py-1 text-center">-</td>
                                    <td class="border border-slate-800 px-2 py-1 text-center">-</td>
                                    <td class="border border-slate-800 px-2 py-1 text-center">-</td>
                                    <td class="border border-slate-800 px-2 py-1 text-center">-</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="mb-1 text-[11px] font-bold uppercase">B. PENGETAHUAN DAN KETERAMPILAN</div>
                    <table class="mb-4 w-full border-collapse border border-slate-800 text-[10px]">
                        <thead>
                            <tr class="bg-slate-100 text-center font-bold">
                                <th rowspan="2" class="w-8 border border-slate-800 px-1 py-1">NO.</th>
                                <th rowspan="2" class="border border-slate-800 px-2 py-1 text-left">MATA PELAJARAN</th>
                                <th colspan="2" class="border border-slate-800 px-2 py-1">KELAS {{ $p['pendidikan']['diterima_kelas'] }} · SEMESTER 1 (GANJIL)</th>
                                <th colspan="2" class="border border-slate-800 px-2 py-1">KELAS {{ $p['pendidikan']['diterima_kelas'] }} · SEMESTER 2 (GENAP)</th>
                            </tr>
                            <tr class="bg-slate-100 text-center font-bold">
                                <th class="w-14 border border-slate-800 px-1 py-1">NILAI AKHIR</th>
                                <th class="border border-slate-800 px-2 py-1">CAPAIAN KOMPETENSI (DESKRIPSI)</th>
                                <th class="w-14 border border-slate-800 px-1 py-1">NILAI AKHIR</th>
                                <th class="border border-slate-800 px-2 py-1">CAPAIAN KOMPETENSI (DESKRIPSI)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($mapelList as $mIdx => $mapelNama)
                                <tr>
                                    <td class="border border-slate-800 px-1 py-1 text-center">{{ $mIdx + 1 }}</td>
                                    <td class="border border-slate-800 px-2 py-1">{{ $mapelNama }}</td>
                                    <td class="border border-slate-800 px-1 py-1 text-center">-</td>
                                    <td class="border border-slate-800 px-2 py-1 text-center">-</td>
                                    <td class="border border-slate-800 px-1 py-1 text-center">-</td>
                                    <td class="border border-slate-800 px-2 py-1 text-center">-</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <table class="w-full border-collapse border border-slate-800 text-[10px]">
                            <thead>
                                <tr class="bg-slate-100 font-bold">
                                    <th class="w-8 border border-slate-800 px-1 py-1">NO.</th>
                                    <th class="border border-slate-800 px-2 py-1 text-left">EXTRA KURIKULER</th>
                                    <th class="w-14 border border-slate-800 px-1 py-1">NILAI</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td class="border border-slate-800 px-1 py-1 text-center">1</td><td class="border border-slate-800 px-2 py-1">Praja Muda Karana (Pramuka)</td><td class="border border-slate-800 px-1 py-1 text-center">-</td></tr>
                                <tr><td class="border border-slate-800 px-1 py-1 text-center">2</td><td class="border border-slate-800 px-2 py-1">Usaha Kesehatan Sekolah (UKS)</td><td class="border border-slate-800 px-1 py-1 text-center">-</td></tr>
                                <tr><td class="border border-slate-800 px-1 py-1 text-center">3</td><td class="border border-slate-800 px-2 py-1">-</td><td class="border border-slate-800 px-1 py-1 text-center">-</td></tr>
                            </tbody>
                        </table>

                        <table class="w-full border-collapse border border-slate-800 text-[10px]">
                            <thead>
                                <tr class="bg-slate-100 font-bold">
                                    <th class="w-8 border border-slate-800 px-1 py-1">NO.</th>
                                    <th class="border border-slate-800 px-2 py-1 text-left">PRESTASI YANG PERNAH DIRAIH</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td class="border border-slate-800 px-1 py-1 text-center">1</td><td class="border border-slate-800 px-2 py-1">{{ $p['kegemaran']['prestasi_1'] }}</td></tr>
                                <tr><td class="border border-slate-800 px-1 py-1 text-center">2</td><td class="border border-slate-800 px-2 py-1">{{ $p['kegemaran']['prestasi_2'] }}</td></tr>
                                <tr><td class="border border-slate-800 px-1 py-1 text-center">3</td><td class="border border-slate-800 px-2 py-1">{{ $p['kegemaran']['prestasi_3'] }}</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 grid grid-cols-3 gap-4 border-t border-slate-300 pt-3 text-[10px]">
                        <div>
                            <div class="font-bold">KETIDAKHADIRAN</div>
                            <div>1. Sakit : - hari</div>
                            <div>2. Izin : - hari</div>
                            <div>3. Tanpa Keterangan : - hari</div>
                        </div>
                        <div class="text-center">
                            <div>Mengetahui,</div>
                            <div class="font-bold">Wali Kelas</div>
                            <div class="mt-10 border-t border-slate-700 pt-1">NIP. -</div>
                        </div>
                        <div class="text-center">
                            <div>Mengetahui,</div>
                            <div class="font-bold">Kepala Sekolah</div>
                            <div class="mt-10 font-semibold">{{ $kepalaSekolah }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
