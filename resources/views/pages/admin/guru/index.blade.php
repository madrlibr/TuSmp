@extends('layouts.admin')

@section('content')
<div class="space-y-4" x-data="{
    deleteModal: false,
    currentGuru: null,

    {{-- State Import Guru Real-Time --}}
    importModal: false,
    importState: 'idle',
    importBatchId: null,
    importProgress: 0,
    importTotalRows: 0,
    importProcessedRows: 0,
    importImportedCount: 0,
    importUpdatedCount: 0,
    importSkippedCount: 0,
    importAccountsCount: 0,
    importRecentRows: [],
    importErrors: [],
    importShowErrorLog: false,
    importStage: '',
    importFileMeta: '',
    importUpdateExisting: true,
    importResetPassword: false,
    importCancelRequested: false,
    importElapsedSeconds: '0.0',
    importStartedAt: null,
    importClockTimer: null,

    {{-- State Hapus Semua Guru --}}
    modalHapusSemua: false,
    inputKonfirmasiHapusSemua: '',
    hapusSemuaScope: 'all',
    hapusSemuaSubmitting: false,
    hapusSemuaProgress: 0,
    hapusSemuaStage: 'Menyiapkan proses penghapusan data...',
    hapusSemuaTimer: null,

    isImportBusy() {
        return this.importState === 'preparing' || this.importState === 'processing';
    },

    openImportModal() {
        this.resetImportState(true);
        this.importModal = true;
    },

    closeImportModal() {
        if (this.isImportBusy()) return;
        this.stopImportClock();
        this.importModal = false;
    },

    resetImportState(clearFile = false) {
        this.stopImportClock();
        this.importState = 'idle';
        this.importBatchId = null;
        this.importProgress = 0;
        this.importTotalRows = 0;
        this.importProcessedRows = 0;
        this.importImportedCount = 0;
        this.importUpdatedCount = 0;
        this.importSkippedCount = 0;
        this.importAccountsCount = 0;
        this.importRecentRows = [];
        this.importErrors = [];
        this.importShowErrorLog = false;
        this.importStage = '';
        this.importCancelRequested = false;
        this.importElapsedSeconds = '0.0';
        if (clearFile) {
            this.importFileMeta = '';
            if (this.$refs.importFileInput) {
                this.$refs.importFileInput.value = '';
            }
        }
    },

    handleImportFileChange(event) {
        const file = event.target.files?.[0];
        if (!file) {
            this.importFileMeta = '';
            return;
        }
        const sizeKb = file.size / 1024;
        const sizeLabel = sizeKb >= 1024
            ? (sizeKb / 1024).toFixed(2) + ' MB'
            : Math.max(1, Math.round(sizeKb)) + ' KB';
        this.importFileMeta = `${file.name} (${sizeLabel})`;
        if (this.importState === 'failed') {
            this.importState = 'idle';
            this.importErrors = [];
        }
    },

    startImportClock() {
        this.stopImportClock();
        this.importStartedAt = performance.now();
        this.importElapsedSeconds = '0.0';
        this.importClockTimer = setInterval(() => {
            if (this.importStartedAt) {
                this.importElapsedSeconds = ((performance.now() - this.importStartedAt) / 1000).toFixed(1);
            }
        }, 100);
    },

    stopImportClock() {
        if (this.importClockTimer) {
            clearInterval(this.importClockTimer);
            this.importClockTimer = null;
        }
    },

    getCsrfToken() {
        return document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '{{ csrf_token() }}';
    },

    async startRealtimeImport(event) {
        const form = event.target;
        const fileInput = this.$refs.importFileInput || form.querySelector('input[name=file_import]');
        if (!fileInput || !fileInput.files.length) return;

        this.resetImportState(false);
        this.importState = 'preparing';
        this.importStage = 'Membaca berkas & memetakan struktur kolom data guru...';
        this.startImportClock();

        const formData = new FormData(form);
        if (!this.importUpdateExisting) {
            formData.set('update_existing', '0');
        }
        if (!this.importResetPassword) {
            formData.set('reset_password', '0');
        }

        try {
            const prepRes = await fetch('{{ route('admin.guru.import.prepare') }}', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.getCsrfToken()
                },
                body: formData,
                credentials: 'same-origin'
            });

            const prepData = await prepRes.json().catch(() => null);

            if (!prepRes.ok || !prepData || !prepData.status) {
                this.stopImportClock();
                this.importState = 'failed';
                let msg = (prepData && (prepData.message || prepData.error)) || 'Gagal memvalidasi berkas spreadsheet.';
                let errs = [];
                if (prepData && prepData.errors) {
                    errs = Array.isArray(prepData.errors) ? prepData.errors : Object.values(prepData.errors).flat();
                    if (!prepData.message && errs.length > 0) {
                        msg = errs[0];
                    }
                }
                this.importStage = msg;
                this.importErrors = errs;
                return;
            }

            this.importBatchId = prepData.batch_id;
            this.importTotalRows = prepData.total_rows || 0;
            this.importState = 'processing';
            this.importProgress = 2;
            this.importStage = `Memproses 0 dari ${this.importTotalRows} baris data guru...`;

            let completed = false;

            while (!completed && !this.importCancelRequested) {
                const chunkRes = await fetch('{{ route('admin.guru.import.chunk') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.getCsrfToken()
                    },
                    body: JSON.stringify({ batch_id: this.importBatchId }),
                    credentials: 'same-origin'
                });

                const chunkData = await chunkRes.json().catch(() => null);

                if (!chunkRes.ok || !chunkData || !chunkData.status) {
                    this.stopImportClock();
                    this.importState = 'failed';
                    this.importStage = (chunkData && chunkData.message) || 'Terjadi kendala saat memproses potongan data.';
                    if (chunkData && Array.isArray(chunkData.errors)) {
                        this.importErrors = [...this.importErrors, ...chunkData.errors];
                    }
                    return;
                }

                this.importProcessedRows = chunkData.processed || 0;
                this.importProgress = chunkData.percentage || 0;
                this.importImportedCount = chunkData.imported || 0;
                this.importUpdatedCount = chunkData.updated || 0;
                this.importSkippedCount = chunkData.skipped || 0;
                this.importAccountsCount = chunkData.accounts_created || 0;
                this.importStage = chunkData.message || '';

                if (Array.isArray(chunkData.chunk_errors) && chunkData.chunk_errors.length > 0) {
                    this.importErrors = [...this.importErrors, ...chunkData.chunk_errors];
                }

                if (Array.isArray(chunkData.recent_rows) && chunkData.recent_rows.length > 0) {
                    const combined = [...chunkData.recent_rows.slice().reverse(), ...this.importRecentRows];
                    this.importRecentRows = combined.slice(0, 6);
                }

                completed = Boolean(chunkData.completed);
            }

            this.stopImportClock();

            if (this.importCancelRequested && !completed) {
                if (this.importBatchId) {
                    await fetch(`{{ url('admin/guru/import/batch') }}/${this.importBatchId}`, {
                        method: 'DELETE',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.getCsrfToken()
                        },
                        credentials: 'same-origin'
                    }).catch(() => null);
                }
                this.importState = 'cancelled';
                this.importStage = `Dihentikan pada baris ${this.importProcessedRows} dari ${this.importTotalRows}. Data yang sudah diproses tetap tersimpan.`;
                if (this.importImportedCount > 0 || this.importUpdatedCount > 0) {
                    await this.refreshGuruTableLive();
                }
                return;
            }

            this.importProgress = 100;
            this.importState = 'completed';
            await this.refreshGuruTableLive();
        } catch (err) {
            this.stopImportClock();
            this.importState = 'failed';
            this.importStage = 'Koneksi ke server terputus. Periksa jaringan lalu coba lagi.';
        }
    },

    cancelRealtimeImport() {
        if (this.importState !== 'processing') return;
        this.importCancelRequested = true;
    },

    async refreshGuruTableLive() {
        try {
            const res = await fetch(window.location.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            if (!res.ok) return;
            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');

            for (const id of ['guru-header-total', 'guru-stats-section', 'guru-table-section']) {
                const nextEl = doc.getElementById(id);
                const currEl = document.getElementById(id);
                if (nextEl && currEl) {
                    currEl.innerHTML = nextEl.innerHTML;
                }
            }
        } catch (e) {
            // Abaikan bila gagal memuat pembaruan DOM latar belakang
        }
    },

    startHapusSemuaProgress() {
        this.hapusSemuaSubmitting = true;
        this.hapusSemuaProgress = 10;
        this.hapusSemuaStage = 'Memverifikasi konfirmasi & menyiapkan penghapusan...';
        clearInterval(this.hapusSemuaTimer);
        this.hapusSemuaTimer = setInterval(() => {
            if (this.hapusSemuaProgress < 35) {
                this.hapusSemuaProgress += 5;
                this.hapusSemuaStage = 'Melepas penugasan wali kelas & menghapus berkas foto/dokumen...';
            } else if (this.hapusSemuaProgress < 75) {
                this.hapusSemuaProgress += 5;
                this.hapusSemuaStage = 'Menghapus data guru, riwayat kepegawaian, & akun login...';
            } else if (this.hapusSemuaProgress < 95) {
                this.hapusSemuaProgress += 2;
                this.hapusSemuaStage = 'Menyelesaikan transaksi database...';
            }
        }, 250);
    },

    resetHapusSemuaState() {
        clearInterval(this.hapusSemuaTimer);
        this.hapusSemuaSubmitting = false;
        this.hapusSemuaProgress = 0;
        this.hapusSemuaStage = 'Menyiapkan proses penghapusan data...';
    },

    openModalHapusSemua() {
        this.resetHapusSemuaState();
        this.inputKonfirmasiHapusSemua = '';
        this.hapusSemuaScope = 'all';
        this.modalHapusSemua = true;
    },

    openDelete(item) {
        this.currentGuru = item;
        this.deleteModal = true;
    },

    confirmToggleStatus(nama, url) {
        Swal.fire({
            title: 'Ubah Status Guru?',
            text: `Apakah Anda yakin ingin mengubah status keaktifan '${nama}'?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Ubah Status',
            cancelButtonText: 'Batal',
            customClass: {
                popup: 'rounded-lg shadow-xl border border-slate-200',
                title: 'text-base font-semibold text-slate-900',
                htmlContainer: 'text-xs text-slate-600',
                confirmButton: 'rounded-md text-xs font-semibold px-4 py-2 shadow-sm',
                cancelButton: 'rounded-md text-xs font-semibold px-4 py-2'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                this.submitPatch(url);
            }
        });
    },

    confirmResetPassword(nama, tglLahir, url) {
        Swal.fire({
            title: 'Reset Password Akun Guru?',
            html: `Password untuk <b>${nama}</b> akan di-reset menjadi tanggal lahirnya:<br><span class='inline-block mt-2 font-mono text-sm px-3 py-1 bg-amber-50 text-amber-800 rounded-md border border-amber-200 font-bold'>${tglLahir || '1990-01-01'}</span>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d97706',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Reset Password',
            cancelButtonText: 'Batal',
            customClass: {
                popup: 'rounded-lg shadow-xl border border-slate-200',
                title: 'text-base font-semibold text-slate-900',
                htmlContainer: 'text-xs text-slate-600',
                confirmButton: 'rounded-md text-xs font-semibold px-4 py-2 shadow-sm',
                cancelButton: 'rounded-md text-xs font-semibold px-4 py-2'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                this.submitPost(url);
            }
        });
    },

    submitPatch(url) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = url;
        
        const csrfToken = document.querySelector('meta[name=csrf-token]').getAttribute('content');
        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = '_token';
        csrfInput.value = csrfToken;
        form.appendChild(csrfInput);

        const methodInput = document.createElement('input');
        methodInput.type = 'hidden';
        methodInput.name = '_method';
        methodInput.value = 'PATCH';
        form.appendChild(methodInput);

        document.body.appendChild(form);
        form.submit();
    },

    submitPost(url) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = url;
        
        const csrfToken = document.querySelector('meta[name=csrf-token]').getAttribute('content');
        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = '_token';
        csrfInput.value = csrfToken;
        form.appendChild(csrfInput);

        document.body.appendChild(form);
        form.submit();
    }
}">

    {{-- ALERT FLASH MESSAGES --}}
    @if(session('success'))
        <div 
            x-data="{ show: true }" 
            x-show="show" 
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200/90 bg-emerald-50/90 px-4 py-3 text-emerald-800 shadow-sm"
        >
            <div class="flex items-center gap-3 text-xs md:text-sm font-medium">
                <i class="fa-solid fa-circle-check text-emerald-500 text-base shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button @click="show = false" type="button" class="text-emerald-500 hover:text-emerald-800 text-xs">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div 
            x-data="{ show: true }" 
            x-show="show" 
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            class="flex items-start justify-between gap-3 rounded-xl border border-rose-200/90 bg-rose-50/90 px-4 py-3 text-rose-800 shadow-sm"
        >
            <div class="flex items-start gap-3 text-xs md:text-sm">
                <i class="fa-solid fa-circle-exclamation text-rose-500 text-base mt-0.5 shrink-0"></i>
                <p class="font-semibold">{{ session('error') }}</p>
            </div>
            <button @click="show = false" type="button" class="text-rose-500 hover:text-rose-800 text-xs">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    @endif

    @if(session('import_warnings') && count(session('import_warnings')) > 0)
        <div x-data="{ show: true, open: false }" x-show="show" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-amber-900">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold">Catatan Import Data Guru ({{ count(session('import_warnings')) }} catatan):</p>
                <button type="button" @click="open = !open" class="text-[11px] font-medium text-amber-800 underline">
                    <span x-show="!open">Lihat Rincian</span>
                    <span x-show="open">Sembunyikan</span>
                </button>
            </div>
            <ul x-show="open" class="mt-2 max-h-48 list-disc space-y-1 overflow-y-auto pl-4 text-[11px] text-amber-800">
                @foreach(session('import_warnings') as $warning)
                    <li>{{ $warning }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(session('import_errors') && count(session('import_errors')) > 0)
        <div x-data="{ show: true }" x-show="show" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-rose-900">
            <p class="text-xs font-semibold">Rincian Kegagalan Import:</p>
            <ul class="mt-2 max-h-48 list-disc space-y-1 overflow-y-auto pl-4 text-[11px] text-rose-800">
                @foreach(session('import_errors') as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- HEADER PAGE --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-lg font-bold tracking-tight text-slate-900 md:text-xl">
                    Data Guru & Tenaga Kependidikan
                </h1>
                <span id="guru-header-total" class="text-xs font-medium text-slate-400">({{ $totalGuru }})</span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                @click="openImportModal()"
                class="inline-flex min-h-[38px] items-center justify-center rounded-md border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                title="Import data guru dari berkas Excel (.xlsx) atau CSV (.csv)"
            >
                Import Guru
            </button>

            <button
                type="button"
                @click="openModalHapusSemua()"
                class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-md border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-100"
                title="Hapus seluruh data guru"
            >
                <i class="fa-solid fa-trash-can text-xs"></i>
                <span>Hapus Semua</span>
            </button>

            <a
                href="{{ route('admin.guru.create') }}"
                class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-md bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
            >
                <i class="fa-solid fa-user-plus text-xs"></i>
                <span>Tambah Guru / Tendik</span>
            </a>
        </div>
    </div>

    {{-- STATS CARDS --}}
    <div id="guru-stats-section" class="grid grid-cols-2 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        {{-- Card 1: Total Guru & Staf --}}
        <div class="rounded-lg border border-slate-200 bg-white p-3.5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Total Tenaga Pendidik</span>
                <span class="text-xs text-slate-400"><i class="fa-solid fa-users"></i></span>
            </div>
            <div class="mt-1.5 text-xl font-bold tracking-tight text-slate-900">{{ number_format($totalGuru) }}</div>
        </div>

        {{-- Card 2: Guru Pengajar --}}
        <div class="rounded-lg border border-slate-200 bg-white p-3.5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Guru Pengajar</span>
                <span class="text-xs text-slate-400"><i class="fa-solid fa-chalkboard-user"></i></span>
            </div>
            <div class="mt-1.5 text-xl font-bold tracking-tight text-slate-900">{{ number_format($totalPengajar) }}</div>
        </div>

        {{-- Card 3: TU & Petugas --}}
        <div class="rounded-lg border border-slate-200 bg-white p-3.5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">TU & Petugas</span>
                <span class="text-xs text-slate-400"><i class="fa-solid fa-user-gear"></i></span>
            </div>
            <div class="mt-1.5 text-xl font-bold tracking-tight text-slate-900">{{ number_format($totalTU + $totalPetugas) }}</div>
        </div>

        {{-- Card 4: Status Aktif --}}
        <div class="rounded-lg border border-slate-200 bg-white p-3.5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Status Keaktifan</span>
                <span class="text-xs text-slate-400"><i class="fa-solid fa-circle-check"></i></span>
            </div>
            <div class="mt-1.5 flex items-baseline gap-1.5">
                <span class="text-xl font-bold tracking-tight text-slate-900">{{ number_format($totalAktif) }}</span>
                <span class="text-xs text-slate-400">/ {{ number_format($totalNonAktif) }} nonaktif</span>
            </div>
        </div>
    </div>

    {{-- FILTER & SEARCH TOOLBAR --}}
    <div class="rounded-lg border border-slate-200 bg-white p-3 shadow-sm">
        <form method="GET" action="{{ route('admin.guru.index') }}" class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 md:grid-cols-12">
            {{-- Search --}}
            <div class="sm:col-span-2 md:col-span-4">
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari nama, NIK, NIP, NUPTK, email..."
                        class="w-full rounded-md border border-slate-200 bg-slate-50/50 pl-8 pr-3 py-1.5 text-xs text-slate-800 placeholder-slate-400 transition focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500"
                    />
                </div>
            </div>

            {{-- Filter Jabatan --}}
            <div class="sm:col-span-1 md:col-span-3">
                <select
                    name="jabatan"
                    onchange="this.form.submit()"
                    class="w-full rounded-md border border-slate-200 bg-slate-50/50 px-3 py-1.5 text-xs text-slate-800 transition focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500"
                >
                    <option value="">-- Semua Jabatan --</option>
                    <option value="Guru Pengajar" {{ request('jabatan') === 'Guru Pengajar' ? 'selected' : '' }}>Guru Pengajar</option>
                    <option value="Kepala Sekolah" {{ request('jabatan') === 'Kepala Sekolah' ? 'selected' : '' }}>Kepala Sekolah</option>
                    <option value="Wakil Kepala Sekolah" {{ request('jabatan') === 'Wakil Kepala Sekolah' ? 'selected' : '' }}>Wakil Kepala Sekolah</option>
                    <option value="TU" {{ request('jabatan') === 'TU' ? 'selected' : '' }}>Tata Usaha (TU)</option>
                    <option value="Petugas" {{ request('jabatan') === 'Petugas' ? 'selected' : '' }}>Petugas</option>
                </select>
            </div>

            {{-- Filter Status Kepegawaian --}}
            <div class="sm:col-span-1 md:col-span-2">
                <select
                    name="status_kepegawaian"
                    onchange="this.form.submit()"
                    class="w-full rounded-md border border-slate-200 bg-slate-50/50 px-3 py-1.5 text-xs text-slate-800 transition focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500"
                >
                    <option value="">-- Kepegawaian --</option>
                    <option value="Tetap Yayasan" {{ request('status_kepegawaian') === 'Tetap Yayasan' ? 'selected' : '' }}>Tetap Yayasan</option>
                    <option value="Tidak Tetap" {{ request('status_kepegawaian') === 'Tidak Tetap' ? 'selected' : '' }}>Tidak Tetap</option>
                    <option value="Honorer" {{ request('status_kepegawaian') === 'Honorer' ? 'selected' : '' }}>Honorer</option>
                    <option value="Kontrak" {{ request('status_kepegawaian') === 'Kontrak' ? 'selected' : '' }}>Kontrak</option>
                    <option value="PNS DPK" {{ request('status_kepegawaian') === 'PNS DPK' ? 'selected' : '' }}>PNS DPK</option>
                </select>
            </div>

            {{-- Filter Status Aktif --}}
            <div class="sm:col-span-1 md:col-span-2">
                <select
                    name="status_aktif"
                    onchange="this.form.submit()"
                    class="w-full rounded-md border border-slate-200 bg-slate-50/50 px-3 py-1.5 text-xs text-slate-800 transition focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500"
                >
                    <option value="">-- Status Aktif --</option>
                    <option value="1" {{ request('status_aktif') === '1' ? 'selected' : '' }}>Aktif</option>
                    <option value="0" {{ request('status_aktif') === '0' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>

            {{-- Button Reset --}}
            <div class="sm:col-span-1 md:col-span-1 flex items-center">
                @if(request()->anyFilled(['search', 'jabatan', 'status_kepegawaian', 'status_aktif']))
                    <a
                        href="{{ route('admin.guru.index') }}"
                        class="w-full flex items-center justify-center gap-1 rounded-md bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-200 text-center"
                        title="Reset Filter"
                    >
                        <i class="fa-solid fa-rotate-left"></i>
                        <span class="md:hidden">Reset</span>
                    </a>
                @else
                    <button
                        type="submit"
                        class="w-full flex items-center justify-center gap-1 rounded-md bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 text-center"
                    >
                        <i class="fa-solid fa-filter text-[10px]"></i>
                        <span>Filter</span>
                    </button>
                @endif
            </div>
        </form>
    </div>

    {{-- MAIN TABLE --}}
    <div id="guru-table-section" class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-3.5 py-2.5 text-center w-12">No</th>
                        <th class="px-3.5 py-2.5">Guru / Pegawai</th>
                        <th class="px-3.5 py-2.5">Identitas</th>
                        <th class="px-3.5 py-2.5">Jabatan</th>
                        <th class="px-3.5 py-2.5">Kontak</th>
                        <th class="px-3.5 py-2.5 text-center">Status</th>
                        <th class="px-3.5 py-2.5 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($gurus as $index => $guru)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            {{-- 1. No --}}
                            <td class="px-3.5 py-3 text-center font-medium text-slate-400">
                                {{ $gurus->firstItem() + $index }}
                            </td>

                            {{-- 2. Guru / Pegawai: Foto/inisial, nama, jenis kelamin --}}
                            <td class="px-3.5 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="relative h-8 w-8 shrink-0 overflow-hidden rounded-md border border-slate-200 bg-slate-100">
                                        @if($guru->foto_url)
                                            <img src="{{ $guru->foto_url }}" alt="{{ $guru->nama_lengkap }}" class="h-full w-full object-cover">
                                        @else
                                            <div class="flex h-full w-full items-center justify-center font-semibold text-xs text-slate-600 bg-slate-100">
                                                {{ strtoupper(substr($guru->nama_lengkap, 0, 2)) }}
                                            </div>
                                        @endif
                                    </div>

                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <a 
                                                href="{{ route('admin.guru.show', $guru) }}"
                                                class="font-semibold text-slate-900 hover:text-blue-600 transition text-xs text-left"
                                            >
                                                {{ $guru->nama_gelar }}
                                            </a>
                                            <span class="text-[11px] text-slate-400">({{ $guru->jenis_kelamin }})</span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- 3. Identitas: NIP/NUPTK/NIP Yayasan yang tersedia --}}
                            <td class="px-3.5 py-3">
                                @if($guru->nip)
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-[10px] font-medium text-slate-400 uppercase">NIP:</span>
                                        <span class="font-mono text-xs font-semibold text-slate-800">{{ $guru->nip }}</span>
                                    </div>
                                @elseif($guru->nuptk)
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-[10px] font-medium text-slate-400 uppercase">NUPTK:</span>
                                        <span class="font-mono text-xs font-semibold text-slate-800">{{ $guru->nuptk }}</span>
                                    </div>
                                @elseif($guru->nip_yayasan)
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-[10px] font-medium text-slate-400 uppercase">Yayasan:</span>
                                        <span class="font-mono text-xs font-semibold text-slate-800">{{ $guru->nip_yayasan }}</span>
                                    </div>
                                @elseif($guru->nik)
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-[10px] font-medium text-slate-400 uppercase">NIK:</span>
                                        <span class="font-mono text-xs font-semibold text-slate-600">{{ $guru->nik }}</span>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>

                            {{-- 4. Jabatan (Clean plain typography, no rainbow capsules) --}}
                            <td class="px-3.5 py-3">
                                <div>
                                    <span class="font-medium text-slate-800 text-xs">{{ $guru->jabatan }}</span>
                                    @if($guru->status_kepegawaian)
                                        <span class="block text-[11px] text-slate-400">{{ $guru->status_kepegawaian }}</span>
                                    @endif
                                </div>
                            </td>

                            {{-- 5. Kontak --}}
                            <td class="px-3.5 py-3">
                                @if($guru->telepon)
                                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $guru->telepon) }}" target="_blank" class="inline-flex items-center gap-1.5 text-xs text-emerald-700 hover:text-emerald-800 font-medium">
                                        <i class="fa-brands fa-whatsapp text-xs"></i>
                                        <span>{{ $guru->telepon }}</span>
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>

                            {{-- 6. Status: Compact Soft-Badge --}}
                            <td class="px-3.5 py-3 text-center">
                                <button
                                    type="button"
                                    @click="confirmToggleStatus('{{ $guru->nama_lengkap }}', '{{ route('admin.guru.toggle-status', $guru->id) }}')"
                                    class="inline-flex items-center gap-1.5 rounded px-2 py-0.5 text-xs font-medium transition cursor-pointer {{ $guru->status_aktif ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 border border-slate-200' }}"
                                    title="Klik untuk mengubah status"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full {{ $guru->status_aktif ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                    <span>{{ $guru->status_aktif ? 'Aktif' : 'Nonaktif' }}</span>
                                </button>
                            </td>

                            {{-- 7. Aksi: Clean Subtle Action Buttons --}}
                            <td class="px-3.5 py-3 text-center">
                                <div class="flex items-center justify-center gap-1">
                                    {{-- Detail --}}
                                    <a
                                        href="{{ route('admin.guru.show', $guru) }}"
                                        class="flex h-7 w-7 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-500 transition hover:border-blue-300 hover:text-blue-600"
                                        title="Lihat Detail Profil"
                                    >
                                        <i class="fa-solid fa-eye text-xs"></i>
                                    </a>

                                    {{-- Edit --}}
                                    <a
                                        href="{{ route('admin.guru.edit', $guru) }}"
                                        class="flex h-7 w-7 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-500 transition hover:border-amber-300 hover:text-amber-600"
                                        title="Edit Data Guru"
                                    >
                                        <i class="fa-solid fa-pen text-xs"></i>
                                    </a>

                                    {{-- Hapus --}}
                                    <button
                                        type="button"
                                        @click="openDelete({{ json_encode($guru) }})"
                                        class="flex h-7 w-7 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-500 transition hover:border-rose-300 hover:text-rose-600"
                                        title="Hapus Data Guru"
                                    >
                                        <i class="fa-solid fa-trash text-xs"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center">
                                <div class="flex flex-col items-center justify-center">
                                    <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-slate-100 text-slate-400">
                                        <i class="fa-solid fa-users text-xl"></i>
                                    </div>
                                    <h4 class="mt-3 text-sm font-semibold text-slate-800">Belum Ada Data Guru</h4>
                                    <p class="mt-1 max-w-sm text-xs text-slate-400">
                                        Data guru belum ditambahkan atau filter tidak cocok.
                                    </p>
                                    <a
                                        href="{{ route('admin.guru.create') }}"
                                        class="mt-3 inline-flex items-center gap-1.5 rounded-md bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-blue-700"
                                    >
                                        <i class="fa-solid fa-plus text-xs"></i>
                                        <span>Tambah Data Sekarang</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION --}}
        @if($gurus->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 bg-slate-50/50">
                {{ $gurus->links() }}
            </div>
        @endif
    </div>

    {{-- MODAL HAPUS GURU --}}
    <div
        x-show="deleteModal"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50"
        style="display: none;"
    >
        <div
            x-show="deleteModal"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            @click.outside="deleteModal = false"
            class="w-full max-w-md rounded-lg bg-white p-5 shadow-xl border border-slate-200"
        >
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-rose-50 text-rose-600 border border-rose-100">
                    <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                </div>
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Hapus Data Guru?</h3>
                    <p class="text-xs text-slate-500">Tindakan ini tidak dapat dibatalkan.</p>
                </div>
            </div>

            <p class="mt-3 text-xs text-slate-600 leading-relaxed">
                Apakah Anda yakin ingin menghapus data guru <b class="text-slate-900" x-text="currentGuru ? currentGuru.nama_lengkap : ''"></b>? 
                Semua data identitas, riwayat, dan akun login yang terhubung juga akan dihapus.
            </p>

            <form method="POST" :action="'{{ url('admin/guru') }}/' + (currentGuru ? currentGuru.id : '')" class="mt-4 flex items-center justify-end gap-2">
                @csrf
                @method('DELETE')
                <button
                    type="button"
                    @click="deleteModal = false"
                    class="rounded-md border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="rounded-md bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 shadow-sm transition"
                >
                    Ya, Hapus Data
                </button>
            </form>
        </div>
    </div>

    {{-- MODAL IMPORT DATA GURU --}}
    @include('pages.admin.guru._modal_import')

    {{-- MODAL HAPUS SEMUA DATA GURU --}}
    <div
        x-show="modalHapusSemua"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/50 p-4"
        @keydown.escape.window="if (!hapusSemuaSubmitting) modalHapusSemua = false"
    >
        <div
            class="relative w-full max-w-md overflow-hidden rounded-lg border border-rose-200 bg-white shadow-lg"
            @click.outside="if (!hapusSemuaSubmitting) modalHapusSemua = false"
        >
            <div class="flex items-center gap-3 border-b border-rose-100 bg-rose-50 px-5 py-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-rose-100 text-sm text-rose-700">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-rose-900">
                        Konfirmasi Hapus Semua Data Guru
                    </h3>
                    <p class="text-[11px] text-rose-700">
                        Tindakan ini permanen dan tidak dapat dibatalkan.
                    </p>
                </div>
            </div>

            <div x-show="hapusSemuaSubmitting" x-cloak class="space-y-4 p-5">
                <div class="space-y-3 rounded-lg border border-rose-200 bg-rose-50/70 p-4">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-semibold text-slate-900">Sedang Menghapus Data Guru</h4>
                        <span class="font-mono text-xs font-bold text-rose-700" x-text="hapusSemuaProgress + '%'"></span>
                    </div>
                    <p class="truncate text-[11px] text-slate-600" x-text="hapusSemuaStage"></p>
                    <div class="h-2 w-full overflow-hidden rounded border border-rose-200 bg-rose-100">
                        <div
                            class="h-full bg-rose-600 transition-all duration-300 ease-out"
                            :style="`width: ${hapusSemuaProgress}%`"
                        ></div>
                    </div>
                </div>
            </div>

            <form
                action="{{ route('admin.guru.destroy-all') }}"
                method="POST"
                class="space-y-4 p-5"
                x-show="!hapusSemuaSubmitting"
                @submit="startHapusSemuaProgress()"
            >
                @csrf
                @method('DELETE')

                @php
                    $hasActiveFilters = request()->anyFilled(['search', 'jabatan', 'status_kepegawaian', 'status_aktif']);
                @endphp

                @if($hasActiveFilters)
                    <div class="space-y-2">
                        <label class="block text-xs font-semibold text-slate-800">
                            Pilih Cakupan Penghapusan:
                        </label>
                        <div class="space-y-2 text-xs">
                            <label
                                class="flex cursor-pointer items-start gap-2.5 rounded-md border border-slate-200 p-2.5 hover:bg-slate-50"
                                :class="hapusSemuaScope === 'filtered' ? 'border-rose-400 bg-rose-50/40' : ''"
                            >
                                <input type="radio" name="scope" value="filtered" x-model="hapusSemuaScope" class="mt-0.5 text-rose-600 focus:ring-rose-500">
                                <div>
                                    <p class="font-semibold text-slate-900">Hanya Guru Terfilter ({{ number_format($gurus->total()) }} data)</p>
                                    <p class="text-[11px] text-slate-500">Hanya menghapus data guru yang cocok dengan filter pencarian aktif.</p>
                                </div>
                            </label>
                            <label
                                class="flex cursor-pointer items-start gap-2.5 rounded-md border border-slate-200 p-2.5 hover:bg-slate-50"
                                :class="hapusSemuaScope === 'all' ? 'border-rose-400 bg-rose-50/40' : ''"
                            >
                                <input type="radio" name="scope" value="all" x-model="hapusSemuaScope" class="mt-0.5 text-rose-600 focus:ring-rose-500">
                                <div>
                                    <p class="font-semibold text-slate-900">Seluruh Data Guru (Semua {{ number_format($totalGuru) }} data)</p>
                                    <p class="text-[11px] text-slate-500">Menghapus seluruh data guru dari database sekolah tanpa terkecuali.</p>
                                </div>
                            </label>
                        </div>

                        @foreach(request()->only(['search', 'jabatan', 'status_kepegawaian', 'status_aktif']) as $filterKey => $filterVal)
                            @if($filterVal !== null && $filterVal !== '')
                                <input type="hidden" name="{{ $filterKey }}" value="{{ $filterVal }}">
                            @endif
                        @endforeach
                    </div>
                @else
                    <input type="hidden" name="scope" value="all">
                    <div class="rounded-md border border-rose-200 bg-rose-50/60 p-3 text-xs text-rose-900">
                        <p class="font-semibold">Jumlah data guru yang akan dihapus:</p>
                        <p class="mt-0.5 text-sm font-bold text-rose-700">{{ number_format($totalGuru) }} Guru Terdaftar</p>
                    </div>
                @endif

                <div class="space-y-1.5 rounded-md border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700">
                    <p class="font-semibold text-slate-900">Tindakan ini akan memproses:</p>
                    <ul class="list-disc space-y-1 pl-4 text-[11.5px] text-slate-600">
                        <li>Menghapus seluruh data guru, riwayat keluarga, pendidikan, dan kepangkatan terkait.</li>
                        <li>Menghapus berkas foto profil serta dokumen arsip digital pegawai dari storage.</li>
                        <li>Melepaskan penugasan wali kelas pada rombel yang diampu.</li>
                        <li>Menghapus akun login guru (<span class="font-mono text-slate-800">role: guru</span>) yang terhubung.</li>
                    </ul>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-800">
                        Ketik kata konfirmasi berikut untuk melanjutkan:
                    </label>
                    <p class="mb-2 text-[11px] text-slate-500">
                        Ketik <span class="rounded border border-rose-200 bg-rose-50 px-1 py-0.5 font-mono font-bold text-rose-600">HAPUS SEMUA</span> di bawah ini:
                    </p>
                    <input
                        type="text"
                        name="konfirmasi"
                        x-model="inputKonfirmasiHapusSemua"
                        placeholder="Ketik HAPUS SEMUA"
                        autocomplete="off"
                        required
                        class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-mono font-bold text-slate-900 focus:border-rose-600 focus:outline-none focus:ring-1 focus:ring-rose-600"
                    />
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                    <button
                        type="button"
                        @click="modalHapusSemua = false; resetHapusSemuaState()"
                        class="inline-flex min-h-[40px] items-center rounded-md border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="inputKonfirmasiHapusSemua.trim().toUpperCase() !== 'HAPUS SEMUA'"
                        class="inline-flex min-h-[40px] items-center gap-1.5 rounded-md bg-rose-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:bg-rose-300"
                    >
                        <i class="fa-solid fa-trash-can text-xs"></i>
                        <span>Ya, Hapus Semua Guru</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
