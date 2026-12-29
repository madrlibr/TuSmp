<x-app-layout>
    <x-slot name="breadcrumb">Cetak Kartu Siswa</x-slot>

<div class="space-y-4" x-data="{
    selectedKelasIds: @js($selectedKelasIds),
    format: 'front',
    layout: 'grid3x4',
    passwordMode: 'tanggal_lahir',
    outputMode: 'satuan',
    fixedPassword: '',
    selectedSiswaIds: @js($siswas->pluck('id')->values()->all()),
    individualSiswaIds: [],
    allSiswaIds: @js($siswas->pluck('id')->values()->all()),

    searchQuery: '',
    filterTingkat: 'all',
    filterJurusan: 'all',
    searchSiswa: '',
    individualModal: false,
    individualSearch: '',
    semuaSiswa: [],
    semuaKelas: @js($kelasList->map(fn ($k) => [
        'id' => $k->id,
        'tingkat_id' => $k->tingkat_id,
        'kejuruan_id' => $k->kejuruan_id,
        'jurusan_id' => $k->jurusan_id,
        'teks' => strtolower(trim(
            $k->nama_kelas.' '.($k->kejuruan?->nama ?? '').' '.($k->kejuruan?->kode ?? '').' '.($k->wali_kelas ?: ($k->guru?->nama_gelar ?? ''))
        )),
    ])->values()),

    kelasTersaring() {
        return this.semuaKelas.filter(k =>
            (this.filterTingkat === 'all' || this.filterTingkat == k.tingkat_id) &&
            (this.filterJurusan === 'all' || this.filterJurusan == (k.kejuruan_id ?? k.jurusan_id ?? 0)) &&
            (!this.searchQuery || k.teks.includes(this.searchQuery.toLowerCase().trim()))
        );
    },

    semuaKelasTerpilih() {
        const tersaring = this.kelasTersaring().map(k => k.id);
        return tersaring.length > 0 && tersaring.every(id => this.selectedKelasIds.includes(id));
    },

    toggleSemuaKelas() {
        const tersaring = this.kelasTersaring().map(k => k.id);
        this.selectedKelasIds = this.semuaKelasTerpilih()
            ? this.selectedKelasIds.filter(id => !tersaring.includes(id))
            : [...new Set([...this.selectedKelasIds, ...tersaring])];
    },

    semuaIndividualTerpilih() {
        const tersaring = this.semuaSiswa.filter(s =>
            !this.individualSearch ||
            (s.nama + ' ' + s.nisn).toLowerCase().includes(this.individualSearch.toLowerCase())
        ).map(s => s.id);
        return tersaring.length > 0 && tersaring.every(id => this.individualSiswaIds.includes(id));
    },

    pilihSemuaIndividual() {
        const tersaring = this.semuaSiswa.filter(s =>
            !this.individualSearch ||
            (s.nama + ' ' + s.nisn).toLowerCase().includes(this.individualSearch.toLowerCase())
        ).map(s => s.id);
        this.individualSiswaIds = this.semuaIndividualTerpilih()
            ? this.individualSiswaIds.filter(id => !tersaring.includes(id))
            : [...new Set([...this.individualSiswaIds, ...tersaring])];
    },

    toggleKelas(kelasId) {
        if (this.selectedKelasIds.includes(kelasId)) {
            this.selectedKelasIds = this.selectedKelasIds.filter(id => id !== kelasId);
        } else {
            this.selectedKelasIds.push(kelasId);
        }
    },

    selectKelas(kelasId) {
        if (!this.selectedKelasIds.includes(kelasId)) {
            this.selectedKelasIds.push(kelasId);
        }
        this.quickViewModal = false;
        this.applySelection();
    },

    daftarSiswaTerpilih() {
        return [...new Set([...this.selectedSiswaIds, ...this.individualSiswaIds])];
    },

    applySelection() {
        const params = new URLSearchParams();
        this.selectedKelasIds.forEach(id => params.append('kelas_ids[]', id));

        // Centangan tabel berasal dari rombel; bila semua rombel dikosongkan,
        // centangan itu ikut dibersihkan. Siswa individual tetap dipertahankan.
        if (this.selectedKelasIds.length === 0) {
            this.selectedSiswaIds = [];
        }

        this.daftarSiswaTerpilih().forEach(id => params.append('siswa_ids[]', id));
        window.location.href = '{{ route('admin.cetak-kartu-masal.index') }}?' + params.toString();
    },

    async bukaPilihIndividual() {
        this.individualModal = true;
        if (this.semuaSiswa.length === 0) {
            const res = await fetch('{{ route('admin.cetak-kartu-masal.semua-siswa') }}');
            const data = await res.json();
            this.semuaSiswa = data.siswas || [];
        }
    },

    // Quick View Modal
    quickViewModal: false,
    quickViewLoading: false,
    quickViewKelas: null,
    quickViewSiswas: [],

    isAllSelected() {
        return this.allSiswaIds.length > 0 && this.selectedSiswaIds.length === this.allSiswaIds.length;
    },

    toggleSelectAll() {
        if (this.isAllSelected()) {
            this.selectedSiswaIds = [];
        } else {
            this.selectedSiswaIds = [...this.allSiswaIds];
        }
    },

    openQuickView(kelasId, event) {
        if (event) event.stopPropagation();
        this.quickViewLoading = true;
        this.quickViewModal = true;
        this.quickViewKelas = null;
        this.quickViewSiswas = [];

        fetch('{{ url('admin/cetak-kartu-masal/siswa-by-kelas') }}/' + kelasId)
            .then(res => res.json())
            .then(data => {
                this.quickViewKelas = data.kelas;
                this.quickViewSiswas = data.siswas;
                this.quickViewLoading = false;
            })
            .catch(err => {
                console.error(err);
                this.quickViewLoading = false;
                this.quickViewModal = false;
                const pesan = 'Gagal memuat data siswa kelas.';
                if (typeof window.showToast === 'function') {
                    window.showToast('error', pesan);
                } else if (typeof window.Swal === 'function') {
                    window.Swal.fire({ icon: 'error', title: 'Gagal Memuat Data', text: pesan, confirmButtonColor: '#1e40af' });
                } else {
                    window.alert(pesan);
                }
            });
    }
}">

    {{-- BREADCRUMB & HEADER --}}
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between border-b border-slate-100 pb-3">
        <div>
            <nav class="flex items-center gap-1.5 text-xs text-slate-500 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-blue-700 transition">Dashboard</a>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <a href="{{ route('admin.students.index') }}" class="hover:text-blue-700 transition">Data Siswa</a>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span class="font-semibold text-slate-800">Cetak Masal Kartu</span>
            </nav>
            <h1 class="text-base font-bold text-slate-900 tracking-tight flex items-center gap-2">
                <i class="fa-solid fa-id-card text-blue-700"></i>
                <span>Cetak Masal Kartu Tanda Siswa (KTS)</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Pilih rombel untuk mencetak KTS masal dengan tata letak lembar A4 (3 kolom ke kanan &bull; 4 baris ke bawah &bull; 12 kartu per lembar).
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a 
                href="{{ route('admin.kelas.index') }}" 
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition"
            >
                <i class="fa-solid fa-door-open text-xs text-blue-600"></i>
                <span>Kelola Rombel / Kelas</span>
            </a>
            <a 
                href="{{ route('admin.students.index') }}" 
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition"
            >
                <i class="fa-solid fa-graduation-cap text-xs text-slate-600"></i>
                <span>Data Siswa</span>
            </a>
        </div>
    </div>

    {{-- FILTER TINGKAT & PENCARIAN KELAS --}}
    <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm space-y-3">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
            
            {{-- Tabs Filter Tingkat --}}
            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 md:pb-0">
                <span class="text-xs font-bold text-slate-700 mr-1 hidden sm:inline">Tingkat:</span>
                <button 
                    type="button" 
                    @click="filterTingkat = 'all'"
                    :class="filterTingkat === 'all' ? 'bg-blue-700 text-white font-bold shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                    class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
                >
                    Semua ({{ $kelasList->count() }})
                </button>
                @foreach($tingkatList as $tingkat)
                    @php
                        $countInTingkat = $kelasList->where('tingkat_id', $tingkat->id)->count();
                    @endphp
                    <button 
                        type="button" 
                        @click="filterTingkat = '{{ $tingkat->id }}'"
                        :class="filterTingkat === '{{ $tingkat->id }}' ? 'bg-blue-700 text-white font-bold shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                        class="rounded-lg px-3 py-1.5 text-xs font-medium transition whitespace-nowrap"
                    >
                        {{ $tingkat->nama }} ({{ $countInTingkat }})
                    </button>
                @endforeach
            </div>

            {{-- Kolom Cari Kelas --}}
            <div class="w-full md:w-72 relative md:ml-auto">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input 
                    type="text" 
                    x-model="searchQuery" 
                    placeholder="Cari rombel/kejuruan/wali..." 
                    class="w-full rounded-lg border border-slate-300 bg-white pl-8 pr-3 py-1.5 text-xs text-slate-800 placeholder-slate-400 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600"
                />
            </div>

        </div>

        {{-- GRID DAFTAR KELAS SEBAGAI CARD --}}
        <div>
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600 flex items-center gap-1.5">
                    <i class="fa-solid fa-chalkboard-user text-blue-700"></i>
                    <span>Pilih Rombongan Belajar (Kelas)</span>
                </h3>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="toggleSemuaKelas()"
                        class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-[11px] font-semibold shadow-xs transition"
                        :class="semuaKelasTerpilih() ? 'border-blue-300 bg-blue-50 text-blue-800' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'">
                        <i class="fa-solid fa-square-check text-blue-700 text-[10px]"></i>
                        <span x-text="semuaKelasTerpilih() ? 'Kosongkan Rombel' : 'Pilih Semua Rombel'"></span>
                    </button>
                    <button type="button" @click="bukaPilihIndividual()"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 shadow-xs">
                        <i class="fa-solid fa-user-check text-blue-700 text-[10px]"></i>
                        Pilih Siswa Individual
                    </button>
                    <button type="button" @click="applySelection()"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-blue-700 px-3 py-1 text-[11px] font-bold text-white shadow-sm hover:bg-blue-800">
                        <i class="fa-solid fa-check text-[10px]"></i>
                        Terapkan Pilihan
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                @foreach($kelasList as $kelas)
                    @php
                        $tingkatNama = $kelas->tingkat?->nama ?? '-';
                        $kejuruanNama = $kelas->kejuruan?->nama ?? ($kelas->jurusan?->nama ?? 'Umum');
                        $kejuruanKode = $kelas->kejuruan?->kode ?? ($kelas->jurusan?->kode ?? 'UMUM');
                        $waliNama = $kelas->wali_kelas ?: ($kelas->guru?->nama_gelar ?? 'Belum ada');
                        $isSelected = in_array($kelas->id, $selectedKelasIds);
                    @endphp

                    <div 
                        x-show="(filterTingkat === 'all' || filterTingkat === '{{ $kelas->tingkat_id }}') && 
                                (filterJurusan === 'all' || filterJurusan === '{{ $kelas->kejuruan_id ?? $kelas->jurusan_id ?? 0 }}') && 
                                
                                ('{{ strtolower($kelas->nama_kelas . ' ' . $kejuruanNama . ' ' . $kejuruanKode . ' ' . $waliNama) }}'.includes(searchQuery.toLowerCase().trim()))"
                        @click="toggleKelas({{ $kelas->id }})"
                        :class="selectedKelasIds.includes({{ $kelas->id }}) 
                            ? 'ring-2 ring-blue-600 bg-blue-50/50 border-blue-400 shadow-md' 
                            : 'border-slate-200 bg-white hover:border-blue-300 hover:shadow-sm'"
                        class="group cursor-pointer rounded-xl border p-3 transition-all flex flex-col justify-between relative overflow-hidden"
                    >
                        {{-- Top Badges --}}
                        <div class="flex items-center justify-between gap-1 mb-2">
                            <span class="rounded bg-blue-50 px-2 py-0.5 text-[10px] font-bold text-blue-700 border border-blue-200">
                                {{ $tingkatNama }}
                            </span>
                            <span class="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700">
                                {{ $kejuruanKode }}
                            </span>
                            <span class="inline-flex items-center gap-1 text-[11px] font-bold text-slate-700 ml-auto">
                                <i class="fa-solid fa-users text-[10px] text-slate-400"></i>
                                <span>{{ $kelas->total_siswa }} Siswa</span>
                            </span>
                        </div>

                        {{-- Class Title & Kejuruan --}}
                        <div class="min-w-0 flex-1 my-1">
                            <h4 class="text-sm font-extrabold text-slate-900 group-hover:text-blue-700 transition-colors flex items-center gap-1.5">
                                <span>{{ $kelas->nama_kelas }}</span>
                                @if($isSelected)
                                    <span class="inline-flex items-center gap-0.5 rounded-full bg-emerald-50 px-1.5 py-0.2 text-[9px] font-bold text-emerald-700 border border-emerald-200">
                                        <i class="fa-solid fa-check text-[8px]"></i>
                                        <span>Terpilih</span>
                                    </span>
                                @endif
                            </h4>
                            <p class="text-[11px] font-medium text-slate-500 truncate mt-0.5" title="{{ $kejuruanNama }}">
                                {{ $kejuruanNama }}
                            </p>
                            <p class="text-[10px] text-slate-400 truncate mt-1 flex items-center gap-1">
                                <i class="fa-solid fa-user-tie text-[9px]"></i>
                                <span>Wali: {{ $waliNama }}</span>
                            </p>
                        </div>

                        {{-- Card Actions --}}
                        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2">
                            {{-- Tombol Lihat Isi (Quick Modal) --}}
                            <button 
                                type="button" 
                                @click="openQuickView({{ $kelas->id }}, $event)"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-700 transition"
                                title="Lihat isi daftar siswa kelas ini langsung tanpa reload"
                            >
                                <i class="fa-solid fa-eye text-slate-500 text-[10px]"></i>
                                <span>Lihat Isi</span>
                            </button>

                            {{-- Tombol Pilih Kelas --}}
                            <button 
                                type="button" 
                                @click.stop="toggleKelas({{ $kelas->id }})"
                                :class="selectedKelasIds.includes({{ $kelas->id }}) ? 'bg-blue-700 text-white' : 'bg-white text-blue-700 border border-blue-200 hover:bg-blue-50'"
                                class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-[11px] font-bold transition shadow-xs"
                            >
                                <span x-text="selectedKelasIds.includes({{ $kelas->id }}) ? 'Aktif' : 'Pilih Rombel'"></span>
                                <i class="fa-solid fa-arrow-right text-[9px]"></i>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

    </div>

    {{-- KONTEN UTAMA: DAFTAR SISWA KELAS TERPILIH & TOMBOL PREVIEW CETAK --}}
    @if($selectedKelas || $siswas->isNotEmpty())
        <form 
            id="form-cetak-masal" 
            action="{{ route('admin.cetak-kartu-masal.preview') }}" 
            method="POST" 
            target="_blank"
        >
            @csrf

            <input type="hidden" name="format" :value="format" />
            <input type="hidden" name="layout" :value="layout" />
            <template x-for="id in selectedKelasIds" :key="'kelas-'+id">
                <input type="hidden" name="kelas_ids[]" :value="id" />
            </template>
            <template x-for="id in daftarSiswaTerpilih()" :key="'siswa-'+id">
                <input type="hidden" name="siswa_ids[]" :value="id" />
            </template>
            <input type="hidden" name="password_mode" :value="passwordMode" />
            <input type="hidden" name="fixed_password" :value="fixedPassword" />
            <input type="hidden" name="output" :value="outputMode" />

            <div class="rounded-xl border border-slate-200/80 bg-white shadow-sm overflow-hidden space-y-0">
                
                {{-- Panel Pengaturan Cetak (Sisi & Tata Letak) --}}
                <div class="p-3.5 bg-slate-50/70 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                            <span>Daftar Siswa: {{ $selectedKelasList->isNotEmpty() ? $selectedKelasList->pluck('nama_kelas')->join(', ') : 'Pilihan Individual' }}</span>
                            <span class="rounded-md bg-blue-100 px-2 py-0.5 text-[11px] font-bold text-blue-800">
                                {{ $siswas->count() }} Siswa
                            </span>
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            {{ $selectedKelasList->isNotEmpty() ? $selectedKelasList->count().' rombel terpilih' : 'Pilihan individual' }} &bull; {{ $siswas->count() }} siswa
                        </p>
                    </div>

                    {{-- Format Sisi & Tata Letak Controls --}}
                    <div class="flex flex-wrap items-center gap-3">
                        {{-- Format Sisi --}}
                        <div class="flex items-center gap-1 bg-white p-1 rounded-lg border border-slate-200 text-xs font-semibold">
                            <span class="text-slate-400 text-[10px] font-bold px-1.5 uppercase">Sisi:</span>
                            <button 
                                type="button" 
                                @click="format = 'front'"
                                :class="format === 'front' ? 'bg-blue-700 text-white font-bold' : 'text-slate-600 hover:text-slate-900'"
                                class="rounded px-2.5 py-1 text-xs transition"
                            >
                                Hanya Depan
                            </button>
                            <button 
                                type="button" 
                                @click="format = 'both'"
                                :class="format === 'both' ? 'bg-blue-700 text-white font-bold' : 'text-slate-600 hover:text-slate-900'"
                                class="rounded px-2.5 py-1 text-xs transition"
                            >
                                Depan & Belakang
                            </button>
                            <button 
                                type="button" 
                                @click="format = 'back'"
                                :class="format === 'back' ? 'bg-blue-700 text-white font-bold' : 'text-slate-600 hover:text-slate-900'"
                                class="rounded px-2.5 py-1 text-xs transition"
                            >
                                Hanya Belakang
                            </button>
                        </div>

                        {{-- Tata Letak Lembar A4 --}}
                        <div class="flex items-center gap-1 bg-white p-1 rounded-lg border border-slate-200 text-xs font-semibold">
                            <span class="text-slate-400 text-[10px] font-bold px-1.5 uppercase">Tata Letak:</span>
                            <button 
                                type="button" 
                                @click="layout = 'grid2x5'"
                                :class="layout === 'grid2x5' ? 'bg-blue-700 text-white font-bold' : 'text-slate-600 hover:text-slate-900'"
                                class="rounded px-2.5 py-1 text-xs transition"
                                title="Standar KTS ID-1 (85.6x54 mm) - 10 Kartu per Lembar A4 (Ukuran Asli Dompet/Holder)"
                            >
                                Standar KTS (85.6×54 mm &bull; 10/Lembar)
                            </button>
                            <button 
                                type="button" 
                                @click="layout = 'grid3x4'"
                                :class="layout === 'grid3x4' ? 'bg-blue-700 text-white font-bold' : 'text-slate-600 hover:text-slate-900'"
                                class="rounded px-2.5 py-1 text-xs transition"
                                title="Grid 3x4: 3 Kolom ke Kanan & 4 Baris ke Bawah (12 Kartu/Lembar A4)"
                            >
                                3x4 (12 Kartu / Lembar A4)
                            </button>
                            <button 
                                type="button" 
                                @click="layout = 'pair'"
                                :class="layout === 'pair' ? 'bg-blue-700 text-white font-bold' : 'text-slate-600 hover:text-slate-900'"
                                class="rounded px-2.5 py-1 text-xs transition"
                                title="Tata Letak 2 Kolom"
                            >
                                2 Kolom (Besar)
                            </button>
                        </div>

                        {{-- Password & File PDF --}}
                        <div class="flex flex-wrap items-center gap-1 bg-white p-1 rounded-lg border border-slate-200 text-xs font-semibold">
                            <span class="text-slate-400 text-[10px] font-bold px-1.5 uppercase">Password:</span>
                            <select x-model="passwordMode" class="rounded px-2 py-1 text-xs border border-slate-200 bg-white">
                                <option value="tanggal_lahir">Tanggal lahir</option>
                                <option value="acak">Acak per siswa</option>
                                <option value="tetap">Password tetap</option>
                            </select>
                            <input x-show="passwordMode === 'tetap'" type="text" x-model="fixedPassword"
                                placeholder="Isi password tetap"
                                class="rounded px-2 py-1 text-xs border border-slate-200 w-36" />
                            <span x-show="passwordMode !== 'tanggal_lahir'" class="text-[10px] text-rose-600 font-medium px-1">
                                Mode ini mengganti password akun siswa terpilih.
                            </span>
                        </div>
                        <div class="flex items-center gap-1 bg-white p-1 rounded-lg border border-slate-200 text-xs font-semibold">
                            <span class="text-slate-400 text-[10px] font-bold px-1.5 uppercase">File:</span>
                            <select x-model="outputMode" class="rounded px-2 py-1 text-xs border border-slate-200 bg-white">
                                <option value="satuan">1 PDF</option>
                                <option value="pisah">2 PDF (depan &amp; belakang)</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Action Bar Siswa --}}
                <div class="flex flex-col gap-2.5 p-3 sm:flex-row sm:items-center sm:justify-between border-b border-slate-100 bg-white">
                    <div class="flex items-center gap-3">
                        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                            <input 
                                type="checkbox" 
                                @click="toggleSelectAll()" 
                                :checked="isAllSelected()"
                                class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500" 
                            />
                            <span class="text-xs font-bold text-slate-800">Pilih Semua Siswa</span>
                        </label>
                        <span class="text-[11px] text-slate-500 font-medium">
                            (<span class="font-bold text-blue-700" x-text="selectedSiswaIds.length"></span> dari {{ $siswas->count() }} siswa dicentang)
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-[10px]"></i>
                            <input type="text" x-model="searchSiswa" placeholder="Cari nama/NISN siswa..."
                                class="w-44 rounded-lg border border-slate-300 bg-white pl-7 pr-2 py-1.5 text-[11px] focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600">
                        </div>
                        <button 
                            type="submit" 
                            :disabled="selectedSiswaIds.length === 0"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-blue-700 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-blue-800 active:scale-95 disabled:opacity-50 disabled:pointer-events-none transition-all"
                            title="Buka Pratinjau Cetak Kartu Siswa"
                        >
                            <i class="fa-solid fa-eye text-xs"></i>
                            <span>Buka Pratinjau Cetak (<span x-text="selectedSiswaIds.length"></span> Kartu)</span>
                        </button>
                    </div>
                </div>

                {{-- Tabel Siswa --}}
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200/80 bg-slate-50/80 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                                <th class="px-3 py-2.5 w-10 text-center">Pilih</th>
                                <th class="px-3 py-2.5 w-12 text-center">No</th>
                                <th class="px-3.5 py-2.5">Nama Lengkap & Kontak</th>
                                <th class="px-3.5 py-2.5">NISN</th>
                                <th class="px-3.5 py-2.5">NIPD</th>
                                <th class="px-3.5 py-2.5 text-center">L/P</th>
                                <th class="px-3.5 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs text-slate-700">
                            @forelse($siswas as $index => $item)
                                <tr x-show="!searchSiswa || ('{{ strtolower($item->nama) }}').includes(searchSiswa.toLowerCase()) || ('{{ $item->nisn }}').includes(searchSiswa)" class="hover:bg-blue-50/30 transition-colors">
                                    {{-- Checkbox --}}
                                    <td class="px-3 py-2.5 text-center">
                                        <input 
                                            type="checkbox" 
                                            name="siswa_ids[]" 
                                            value="{{ $item->id }}" 
                                            x-model="selectedSiswaIds"
                                            class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer" 
                                        />
                                    </td>

                                    {{-- No --}}
                                    <td class="px-3 py-2.5 text-center font-semibold text-slate-400 text-[11px]">
                                        {{ $index + 1 }}
                                    </td>

                                    {{-- Nama Siswa --}}
                                    <td class="px-3.5 py-2.5 font-bold text-slate-900">
                                        <div class="flex items-center gap-2.5">
                                            <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-50 text-blue-700 font-extrabold text-[11px] shrink-0">
                                                {{ substr($item->nama, 0, 1) }}
                                            </div>
                                            <div class="min-w-0">
                                                <p class="leading-tight text-slate-900 font-bold truncate">{{ $item->nama }}</p>
                                                <p class="text-[10px] text-slate-400 font-normal truncate mt-0.5">
                                                    {{ $item->no_telepon ?: '-' }} &bull; {{ $item->email ?: '-' }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- NISN --}}
                                    <td class="px-3.5 py-2.5 font-mono text-slate-700 font-semibold">
                                        {{ $item->nisn ?: '-' }}
                                    </td>

                                    {{-- NIPD --}}
                                    <td class="px-3.5 py-2.5 font-mono text-blue-700 font-semibold">
                                        {{ $item->nipd ?: '-' }}
                                    </td>

                                    {{-- JK --}}
                                    <td class="px-3.5 py-2.5 text-center">
                                        @if($item->jenis_kelamin === 'L')
                                            <span class="inline-flex items-center rounded-md bg-blue-50 px-1.5 py-0.5 text-[10px] font-bold text-blue-700 ring-1 ring-blue-700/10">L</span>
                                        @elseif($item->jenis_kelamin === 'P')
                                            <span class="inline-flex items-center rounded-md bg-pink-50 px-1.5 py-0.5 text-[10px] font-bold text-pink-700 ring-1 ring-pink-700/10">P</span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>

                                    {{-- Aksi Individual --}}
                                    <td class="px-3.5 py-2.5 text-right">
                                        <a 
                                            href="{{ route('admin.cetak-kartu-masal.index', $item->id) }}" 
                                            target="_blank"
                                            class="inline-flex items-center gap-1 text-[11px] font-semibold text-blue-600 hover:text-blue-800 transition-colors"
                                            title="Buka Kartu Satuan Siswa Ini"
                                        >
                                            <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                                            <span>Lihat Kartu</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-slate-400">
                                        <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-400 mb-2">
                                            <i class="fa-solid fa-user-slash text-base"></i>
                                        </div>
                                        <h4 class="text-xs font-bold text-slate-700">Belum Ada Siswa di Kelas Ini</h4>
                                        <p class="text-[11px] text-slate-500 mt-0.5">Silakan lakukan pembagian rombel terlebih dahulu agar siswa terdaftar di kelas.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Bottom Action Bar --}}
                @if($siswas->isNotEmpty())
                    <div class="flex items-center justify-between p-3 border-t border-slate-100 bg-slate-50">
                        <div class="text-xs text-slate-600">
                            Total <b>{{ $siswas->count() }} siswa</b> &bull; 
                            <span class="font-bold text-blue-700"><span x-text="selectedSiswaIds.length"></span> kartu</span> siap dicetak (Layout 3x4: 12 kartu/lembar)
                        </div>

                        <div class="flex items-center gap-2">
                            <button 
                                type="submit" 
                                :disabled="selectedSiswaIds.length === 0"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-blue-700 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-blue-800 active:scale-95 disabled:opacity-50 disabled:pointer-events-none transition-all"
                            >
                                <i class="fa-solid fa-print text-xs"></i>
                                <span>Buka Pratinjau & Cetak Masal</span>
                            </button>
                        </div>
                    </div>
                @endif

            </div>
        </form>
    @else
        {{-- EMPTY STATE: KELAS BELUM DIPILIH --}}
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center shadow-sm">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-blue-700 mb-3">
                <i class="fa-solid fa-chalkboard-user text-xl"></i>
            </div>
            <h3 class="text-sm font-bold text-slate-800">Silakan Pilih Rombongan Belajar (Kelas) di Atas</h3>
            <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">
                Pilih salah satu kartu kelas di atas untuk memuat daftar siswa dan mencetak Kartu Tanda Siswa (KTS) secara masal dalam susunan 3 ke kanan dan 4 ke bawah.
            </p>
        </div>
    @endif

    {{-- QUICK VIEW MODAL: LIHAT ISI KELAS SECARA INSTAN --}}
    <div 
        x-show="quickViewModal" 
        x-cloak
        class="fixed inset-0 z-[100] overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
        @keydown.escape.window="quickViewModal = false"
    >
        <div 
            @click.away="quickViewModal = false"
            class="w-full max-w-2xl rounded-xl bg-white shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[85vh] animate-in fade-in zoom-in-95 duration-150"
        >
            {{-- Modal Header --}}
            <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                <div class="flex items-center gap-2">
                    <div class="h-8 w-8 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-xs shrink-0">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 leading-tight">
                            <span x-text="quickViewKelas ? 'Isi Kelas: ' + quickViewKelas.nama_kelas : 'Memuat Rombel...'"></span>
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            <span x-text="quickViewKelas ? quickViewKelas.tingkat + ' • ' + quickViewKelas.kejuruan + ' • Wali: ' + quickViewKelas.wali_kelas : ''"></span>
                        </p>
                    </div>
                </div>
                <button 
                    type="button" 
                    @click="quickViewModal = false"
                    class="h-7 w-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200 flex items-center justify-center transition"
                >
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="p-4 overflow-y-auto flex-1 divide-y divide-slate-100">
                {{-- Spinner Loading --}}
                <div x-show="quickViewLoading" class="py-12 text-center text-slate-500">
                    <i class="fa-solid fa-circle-notch fa-spin text-2xl text-blue-700 mb-2 block"></i>
                    <p class="text-xs font-semibold">Memuat data siswa...</p>
                </div>

                {{-- Siswa List --}}
                <div x-show="!quickViewLoading">
                    <div class="flex items-center justify-between mb-3 text-xs text-slate-600">
                        <span class="font-bold">Total Siswa Terdaftar: <span class="text-blue-700" x-text="quickViewSiswas.length"></span> Siswa</span>
                        <span class="text-[11px] text-slate-400">Siap dicetak dalam format kartu 3x4</span>
                    </div>

                    <div class="border border-slate-200 rounded-lg overflow-hidden">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-slate-50 text-[11px] font-bold text-slate-600 uppercase border-b border-slate-200">
                                    <th class="px-3 py-2 w-10 text-center">No</th>
                                    <th class="px-3 py-2">Nama Siswa</th>
                                    <th class="px-3 py-2 font-mono">NISN</th>
                                    <th class="px-3 py-2 font-mono">NIPD</th>
                                    <th class="px-3 py-2 text-center">L/P</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="(s, idx) in quickViewSiswas" :key="s.id">
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-3 py-2 text-center text-slate-400 text-[11px]" x-text="idx + 1"></td>
                                        <td class="px-3 py-2 font-bold text-slate-900" x-text="s.nama"></td>
                                        <td class="px-3 py-2 font-mono text-slate-600" x-text="s.nisn"></td>
                                        <td class="px-3 py-2 font-mono text-blue-700" x-text="s.nipd"></td>
                                        <td class="px-3 py-2 text-center" x-text="s.jenis_kelamin"></td>
                                    </tr>
                                </template>
                                <tr x-show="quickViewSiswas.length === 0">
                                    <td colspan="5" class="px-4 py-6 text-center text-slate-400">
                                        Tidak ada data siswa di kelas ini.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="p-3.5 border-t border-slate-100 bg-slate-50 flex items-center justify-between gap-2">
                <button 
                    type="button" 
                    @click="quickViewModal = false"
                    class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition"
                >
                    Tutup
                </button>

                <div class="flex items-center gap-2">
                    <button 
                        type="button" 
                        x-show="quickViewKelas"
                        @click="selectKelas(quickViewKelas.id)"
                        class="rounded-lg border border-blue-200 bg-blue-50 px-3.5 py-2 text-xs font-bold text-blue-700 hover:bg-blue-100 transition"
                    >
                        <span>Pilih & Buka Kelas Ini</span>
                    </button>

                    <a 
                        x-show="quickViewKelas && quickViewSiswas.length > 0"
                        :href="'{{ route('admin.cetak-kartu-masal.preview') }}?kelas_id=' + (quickViewKelas ? quickViewKelas.id : '') + '&format=front&layout=' + layout"
                        target="_blank"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-blue-700 px-4 py-2 text-xs font-bold text-white hover:bg-blue-800 transition"
                    >
                        <i class="fa-solid fa-print text-xs"></i>
                        <span>Langsung Cetak Masal</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL PILIH SISWA INDIVIDUAL (LINTAS KELAS/JURUSAN) --}}
    <div x-show="individualModal" x-cloak class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/50 px-4 py-6" @click.self="individualModal = false">
        <div class="w-full max-w-2xl rounded-lg border border-slate-200 bg-white shadow-xl flex flex-col max-h-[85vh]">
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Pilih Siswa Individual</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Bisa mencentang siswa dari kelas atau jurusan mana pun.</p>
                </div>
                <button type="button" @click="individualModal = false" class="rounded-md px-2 py-1 text-sm text-slate-500 hover:bg-slate-100">&times;</button>
            </div>
            <div class="px-4 py-3 border-b border-slate-100">
                <input type="text" x-model="individualSearch" placeholder="Cari nama atau NISN..."
                    class="w-full rounded-md border border-slate-300 px-3 py-2 text-xs focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600">
            </div>
            <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-4 py-2">
                <span class="text-[11px] text-slate-500">Klik untuk memilih atau mengosongkan siswa yang tampil.</span>
                <button type="button" @click="pilihSemuaIndividual()"
                    :class="semuaIndividualTerpilih() ? 'border-blue-300 bg-blue-50 text-blue-800' : 'border-blue-200 bg-white text-blue-700 hover:bg-blue-50'"
                    class="rounded-md border px-2.5 py-1 text-[11px] font-bold">
                    <span x-text="semuaIndividualTerpilih() ? 'Kosongkan Pilihan' : 'Pilih Semua (sesuai pencarian)'"></span>
                </button>
            </div>
            <div class="flex-1 overflow-y-auto px-4 py-2">
                <template x-for="s in semuaSiswa.filter(x => !individualSearch || (x.nama + ' ' + x.nisn).toLowerCase().includes(individualSearch.toLowerCase()))" :key="s.id">
                    <label class="flex items-center gap-3 rounded-md border border-slate-100 px-3 py-2 hover:bg-slate-50 cursor-pointer">
                        <input type="checkbox" :value="s.id" x-model="individualSiswaIds" class="h-4 w-4 rounded border-slate-300 text-blue-600">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-xs font-semibold text-slate-800" x-text="s.nama"></span>
                            <span class="block truncate text-[11px] text-slate-500" x-text="s.nisn + ' • ' + s.kelas + ' • ' + s.jurusan"></span>
                        </span>
                    </label>
                </template>
                <p x-show="semuaSiswa.length === 0" class="py-6 text-center text-xs text-slate-500">Memuat data siswa...</p>
            </div>
            <form method="POST" action="{{ route('admin.cetak-kartu-masal.preview') }}" target="_blank"
                class="border-t border-slate-200 px-4 py-3">
                @csrf
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Sisi:</span>
                    <select x-model="format" class="rounded border border-slate-200 px-2 py-1 text-[11px]">
                        <option value="front">Hanya Depan</option>
                        <option value="both">Depan &amp; Belakang</option>
                        <option value="back">Hanya Belakang</option>
                    </select>
                    <span class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Tata letak:</span>
                    <select x-model="layout" class="rounded border border-slate-200 px-2 py-1 text-[11px]">
                        <option value="grid2x5">Standar 10/Lembar</option>
                        <option value="grid3x4">3x4 (12/Lembar)</option>
                        <option value="pair">2 Kolom</option>
                    </select>
                    <span class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Password:</span>
                    <select x-model="passwordMode" class="rounded border border-slate-200 px-2 py-1 text-[11px]">
                        <option value="tanggal_lahir">Tanggal lahir</option>
                        <option value="acak">Acak per siswa</option>
                        <option value="tetap">Password tetap</option>
                    </select>
                    <input x-show="passwordMode === 'tetap'" type="text" x-model="fixedPassword"
                        placeholder="Isi password tetap"
                        class="rounded border border-slate-200 px-2 py-1 text-[11px] w-32">
                    <span class="text-[10px] font-bold uppercase tracking-wide text-slate-400">File:</span>
                    <select x-model="outputMode" class="rounded border border-slate-200 px-2 py-1 text-[11px]">
                        <option value="satuan">1 PDF</option>
                        <option value="pisah">2 PDF</option>
                    </select>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                <template x-for="id in daftarSiswaTerpilih()" :key="'modal-siswa-'+id">
                    <input type="hidden" name="siswa_ids[]" :value="id" />
                </template>
                <input type="hidden" name="format" :value="format" />
                <input type="hidden" name="layout" :value="layout" />
                <input type="hidden" name="password_mode" :value="passwordMode" />
                <input type="hidden" name="fixed_password" :value="fixedPassword" />
                <input type="hidden" name="output" :value="outputMode" />
                <span class="text-[11px] text-slate-600">
                    <span x-text="daftarSiswaTerpilih().length" class="font-bold text-blue-700"></span> siswa dipilih
                </span>
                <div class="flex items-center gap-2">
                    <button type="button" @click="individualModal = false"
                        class="rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Selesai</button>
                    <button type="submit" :disabled="daftarSiswaTerpilih().length === 0"
                        class="inline-flex items-center gap-1.5 rounded-md bg-blue-700 px-3 py-2 text-xs font-bold text-white hover:bg-blue-800 disabled:opacity-50">
                        <i class="fa-solid fa-eye text-[10px]"></i>
                        Buka Pratinjau
                    </button>
                </div>
                </div>
            </form>
        </div>
    </div>

</div>
</x-app-layout>

