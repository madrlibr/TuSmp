@extends('layouts.admin')

@section('content')
<div class="space-y-4" x-data="{
    {{-- State Import Tendik Real-Time --}}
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

    {{-- State Hapus Semua Tendik --}}
    modalHapusSemua: false,
    inputKonfirmasiHapusSemua: '',
    hapusSemuaScope: 'all',
    hapusSemuaSubmitting: false,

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
        this.importStage = 'Membaca berkas & memetakan struktur kolom data tendik...';
        this.startImportClock();

        const formData = new FormData(form);
        if (!this.importUpdateExisting) {
            formData.set('update_existing', '0');
        }
        if (!this.importResetPassword) {
            formData.set('reset_password', '0');
        }

        try {
            const prepRes = await fetch('{{ route('admin.tendik.import.prepare') }}', {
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
            this.importStage = `Memproses 0 dari ${this.importTotalRows} baris data tendik...`;

            let completed = false;

            while (!completed && !this.importCancelRequested) {
                const chunkRes = await fetch('{{ route('admin.tendik.import.chunk') }}', {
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
                    await fetch(`{{ url('admin/tendik/import/batch') }}/${this.importBatchId}`, {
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
                    await this.refreshTendikTableLive();
                }
                return;
            }

            this.importProgress = 100;
            this.importState = 'completed';
            await this.refreshTendikTableLive();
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

    async refreshTendikTableLive() {
        try {
            const res = await fetch(window.location.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            if (!res.ok) return;
            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');

            for (const id of ['tendik-header-total', 'tendik-stats-section', 'tendik-table-section']) {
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

    openModalHapusSemua() {
        this.hapusSemuaSubmitting = false;
        this.inputKonfirmasiHapusSemua = '';
        this.hapusSemuaScope = 'all';
        this.modalHapusSemua = true;
    },

    openDelete(nama, url) {
        const pesan = `Data tendik ${nama} beserta akun login yang terhubung akan dihapus permanen.`;

        if (typeof window.Swal === 'function') {
            window.Swal.fire({
                title: 'Hapus Data Tendik?',
                text: pesan,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Hapus Data',
                cancelButtonText: 'Batal',
                reverseButtons: true,
            }).then((result) => {
                if (result.isConfirmed) {
                    this.submitAction(url, 'DELETE');
                }
            });
        } else if (window.confirm(`Hapus data tendik ${nama}?`)) {
            this.submitAction(url, 'DELETE');
        }
    },

    confirmToggleStatus(nama, url) {
        if (typeof window.Swal === 'function') {
            window.Swal.fire({
                title: 'Ubah Status Tendik?',
                text: `Apakah Anda yakin ingin mengubah status keaktifan '${nama}'?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#1e40af',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Ubah Status',
                cancelButtonText: 'Batal',
            }).then((result) => {
                if (result.isConfirmed) {
                    this.submitAction(url, 'PATCH');
                }
            });
        } else if (window.confirm(`Ubah status keaktifan ${nama}?`)) {
            this.submitAction(url, 'PATCH');
        }
    },

    confirmResetPassword(nama, tglLahir, url) {
        if (typeof window.Swal === 'function') {
            window.Swal.fire({
                title: 'Reset Password Akun Tendik?',
                html: `Password untuk <b>${nama}</b> akan di-reset menjadi tanggal lahirnya:<br><span class='inline-block mt-2 font-mono text-sm px-3 py-1 bg-amber-50 text-amber-800 rounded-md border border-amber-200 font-bold'>${tglLahir || '1990-01-01'}</span>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d97706',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Reset Password',
                cancelButtonText: 'Batal',
            }).then((result) => {
                if (result.isConfirmed) {
                    this.submitAction(url, 'POST');
                }
            });
        } else if (window.confirm(`Reset password untuk ${nama}?`)) {
            this.submitAction(url, 'POST');
        }
    },

    submitAction(url, method) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = url;

        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = '_token';
        csrfInput.value = this.getCsrfToken();
        form.appendChild(csrfInput);

        if (method !== 'POST') {
            const methodInput = document.createElement('input');
            methodInput.type = 'hidden';
            methodInput.name = '_method';
            methodInput.value = method;
            form.appendChild(methodInput);
        }

        document.body.appendChild(form);
        form.submit();
    }
}">

    @if(session('import_warnings') && count(session('import_warnings')) > 0)
        <div x-data="{ open: false }" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-amber-900">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold">Catatan Import Data Tendik ({{ count(session('import_warnings')) }} catatan):</p>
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
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-rose-900">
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
                    Data Tenaga Kependidikan (Tendik)
                </h1>
                <span id="tendik-header-total" class="text-xs font-medium text-slate-400">({{ $totalTendik }})</span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                @click="openImportModal()"
                class="inline-flex min-h-[38px] items-center justify-center rounded-md border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                title="Import data tendik dari berkas Excel (.xlsx) atau CSV (.csv)"
            >
                Import Tendik
            </button>

            <button
                type="button"
                @click="openModalHapusSemua()"
                class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-md border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-100"
                title="Hapus seluruh data tendik"
            >
                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                <span>Hapus Semua</span>
            </button>

            <a
                href="{{ route('admin.tendik.create') }}"
                class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-md bg-blue-800 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-900"
            >
                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/></svg>
                <span>Tambah Tendik</span>
            </a>
        </div>
    </div>

    {{-- STATS CARDS --}}
    <div id="tendik-stats-section" class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-lg border border-slate-200 bg-white p-3.5 shadow-sm">
            <span class="text-xs font-medium text-slate-500">Total Tendik</span>
            <p class="mt-1 text-2xl font-bold tabular-nums text-slate-900">{{ number_format($totalTendik) }}</p>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-3.5 shadow-sm">
            <span class="text-xs font-medium text-slate-500">Status Aktif</span>
            <p class="mt-1 text-2xl font-bold tabular-nums text-emerald-700">{{ number_format($totalAktif) }}</p>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-3.5 shadow-sm">
            <span class="text-xs font-medium text-slate-500">Non-Aktif</span>
            <p class="mt-1 text-2xl font-bold tabular-nums text-slate-600">{{ number_format($totalNonAktif) }}</p>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-3.5 shadow-sm">
            <span class="text-xs font-medium text-slate-500">Akun Login Terhubung</span>
            <p class="mt-1 text-2xl font-bold tabular-nums text-blue-800">{{ number_format($totalBerAkun) }}</p>
        </div>
    </div>

    {{-- FILTER BAR --}}
    <form method="GET" action="{{ route('admin.tendik.index') }}" class="flex flex-col gap-2.5 rounded-lg border border-slate-200 bg-white p-3 shadow-sm sm:flex-row sm:items-center">
        <div class="relative flex-1">
            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari nama, NUPTK, NIP, NIK, email, atau jenis PTK..."
                class="block h-9 w-full rounded-md border border-slate-300 bg-slate-50 px-3 text-xs text-slate-900 placeholder:text-slate-400 focus:border-blue-800 focus:bg-white focus:outline-none"
            />
        </div>

        <select name="jenis_ptk" onchange="this.form.submit()" class="h-9 rounded-md border border-slate-300 bg-slate-50 px-2.5 text-xs text-slate-700 focus:border-blue-800 focus:bg-white focus:outline-none">
            <option value="">Semua Jenis PTK</option>
            @foreach($jenisPtkOptions as $opsi)
                <option value="{{ $opsi }}" @selected(request('jenis_ptk') === $opsi)>{{ $opsi }}</option>
            @endforeach
        </select>

        <select name="status_kepegawaian" onchange="this.form.submit()" class="h-9 rounded-md border border-slate-300 bg-slate-50 px-2.5 text-xs text-slate-700 focus:border-blue-800 focus:bg-white focus:outline-none">
            <option value="">Semua Kepegawaian</option>
            @foreach($statusKepegawaianOptions as $opsi)
                <option value="{{ $opsi }}" @selected(request('status_kepegawaian') === $opsi)>{{ $opsi }}</option>
            @endforeach
        </select>

        <select name="status_aktif" onchange="this.form.submit()" class="h-9 rounded-md border border-slate-300 bg-slate-50 px-2.5 text-xs text-slate-700 focus:border-blue-800 focus:bg-white focus:outline-none">
            <option value="">Semua Status</option>
            <option value="1" @selected(request('status_aktif') === '1')>Aktif</option>
            <option value="0" @selected(request('status_aktif') === '0')>Non-Aktif</option>
        </select>

        <div class="flex items-center gap-2">
            <button type="submit" class="inline-flex h-9 items-center rounded-md bg-blue-800 px-3 text-xs font-semibold text-white hover:bg-blue-900">
                Cari
            </button>
            @if(request()->anyFilled(['search', 'jenis_ptk', 'status_kepegawaian', 'status_aktif']))
                <a href="{{ route('admin.tendik.index') }}" class="inline-flex h-9 items-center rounded-md border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 hover:bg-slate-50">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- TABEL DATA --}}
    <div id="tendik-table-section" class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wide text-slate-600">
                    <tr>
                        <th scope="col" class="px-4 py-3">Nama Tendik</th>
                        <th scope="col" class="px-4 py-3">NUPTK / NIP</th>
                        <th scope="col" class="px-4 py-3">Jenis PTK & Kepegawaian</th>
                        <th scope="col" class="px-4 py-3">Kontak</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tendiks as $tendik)
                        <tr class="hover:bg-blue-50/40">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2.5">
                                    @if($tendik->foto_url)
                                        <img src="{{ $tendik->foto_url }}" alt="{{ $tendik->nama_lengkap }}" class="h-8 w-8 rounded-full object-cover ring-1 ring-slate-200" />
                                    @else
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-50 text-[11px] font-bold text-blue-800 ring-1 ring-blue-800/20">
                                            {{ $tendik->initials }}
                                        </span>
                                    @endif
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.tendik.show', $tendik) }}" class="font-semibold text-slate-900 hover:text-blue-800">
                                            {{ $tendik->nama_lengkap }}
                                        </a>
                                        <p class="text-[11px] text-slate-500">
                                            {{ $tendik->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki' }}
                                            @if($tendik->tugas_tambahan)
                                                &middot; {{ $tendik->tugas_tambahan }}
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px]">
                                <div>NUPTK: <span class="text-slate-900">{{ $tendik->nuptk ?: '-' }}</span></div>
                                <div class="text-slate-500">NIP: {{ $tendik->nip ?: '-' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-800">{{ $tendik->jenis_ptk ?: '-' }}</div>
                                <div class="text-[11px] text-slate-500">{{ $tendik->status_kepegawaian ?: '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-[11px]">
                                <div class="text-slate-800">{{ $tendik->hp ?: ($tendik->telepon ?: '-') }}</div>
                                <div class="truncate text-slate-500">{{ $tendik->email ?: '-' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <button
                                    type="button"
                                    @click="confirmToggleStatus(@js($tendik->nama_lengkap), @js(route('admin.tendik.toggle-status', $tendik)))"
                                    class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset transition {{ $tendik->status_aktif ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 ring-slate-500/20 hover:bg-slate-200' }}"
                                >
                                    {{ $tendik->status_aktif ? 'Aktif' : 'Non-Aktif' }}
                                </button>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.tendik.show', $tendik) }}" class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-2.5 text-[11px] font-medium text-slate-700 hover:bg-slate-50">
                                        Detail
                                    </a>
                                    <a href="{{ route('admin.tendik.edit', $tendik) }}" class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-2.5 text-[11px] font-medium text-blue-800 hover:bg-blue-50">
                                        Edit
                                    </a>
                                    <button
                                        type="button"
                                        @click="confirmResetPassword(@js($tendik->nama_lengkap), @js($tendik->tanggal_lahir?->format('Y-m-d')), @js(route('admin.tendik.reset-password', $tendik)))"
                                        class="inline-flex h-8 items-center rounded-md border border-amber-200 bg-amber-50 px-2.5 text-[11px] font-medium text-amber-800 hover:bg-amber-100"
                                    >
                                        Reset
                                    </button>
                                    <button
                                        type="button"
                                        @click="openDelete(@js($tendik->nama_lengkap), @js(route('admin.tendik.destroy', $tendik)))"
                                        class="inline-flex h-8 items-center rounded-md border border-rose-200 bg-rose-50 px-2.5 text-[11px] font-medium text-rose-700 hover:bg-rose-100"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                                <p class="font-semibold text-slate-700">Belum ada data tendik.</p>
                                <p class="mt-1 text-[11px]">Tambahkan data secara manual atau gunakan fitur Import Tendik (Excel/CSV).</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tendiks->hasPages())
            <div class="border-t border-slate-200 bg-slate-50/50 px-4 py-3">
                {{ $tendiks->links() }}
            </div>
        @endif
    </div>

    {{-- MODAL IMPORT DATA TENDIK --}}
    @include('pages.admin.tendik._modal_import')

    {{-- MODAL HAPUS SEMUA DATA TENDIK --}}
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
            <div class="border-b border-rose-100 bg-rose-50 px-5 py-4">
                <h3 class="text-sm font-bold text-rose-900">Konfirmasi Hapus Semua Data Tendik</h3>
                <p class="text-[11px] text-rose-700">Tindakan ini permanen dan tidak dapat dibatalkan.</p>
            </div>

            <form
                action="{{ route('admin.tendik.destroy-all') }}"
                method="POST"
                class="space-y-4 p-5"
                @submit="hapusSemuaSubmitting = true"
            >
                @csrf
                @method('DELETE')

                @php
                    $hasActiveFilters = request()->anyFilled(['search', 'jenis_ptk', 'status_kepegawaian', 'status_aktif']);
                @endphp

                @if($hasActiveFilters)
                    <div class="space-y-2 text-xs">
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-md border border-slate-200 p-2.5 hover:bg-slate-50">
                            <input type="radio" name="scope" value="filtered" x-model="hapusSemuaScope" class="mt-0.5 text-rose-600 focus:ring-rose-500">
                            <div>
                                <p class="font-semibold text-slate-900">Hanya Tendik Terfilter ({{ number_format($tendiks->total()) }} data)</p>
                                <p class="text-[11px] text-slate-500">Hanya menghapus data yang cocok dengan filter aktif.</p>
                            </div>
                        </label>
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-md border border-slate-200 p-2.5 hover:bg-slate-50">
                            <input type="radio" name="scope" value="all" x-model="hapusSemuaScope" class="mt-0.5 text-rose-600 focus:ring-rose-500">
                            <div>
                                <p class="font-semibold text-slate-900">Seluruh Data Tendik ({{ number_format($totalTendik) }} data)</p>
                                <p class="text-[11px] text-slate-500">Menghapus seluruh data tendik tanpa terkecuali.</p>
                            </div>
                        </label>
                        @foreach(request()->only(['search', 'jenis_ptk', 'status_kepegawaian', 'status_aktif']) as $filterKey => $filterVal)
                            @if($filterVal !== null && $filterVal !== '')
                                <input type="hidden" name="{{ $filterKey }}" value="{{ $filterVal }}">
                            @endif
                        @endforeach
                    </div>
                @else
                    <input type="hidden" name="scope" value="all">
                    <div class="rounded-md border border-rose-200 bg-rose-50/60 p-3 text-xs text-rose-900">
                        <p class="font-semibold">Jumlah data tendik yang akan dihapus:</p>
                        <p class="mt-0.5 text-sm font-bold text-rose-700">{{ number_format($totalTendik) }} Tendik Terdaftar</p>
                    </div>
                @endif

                <div>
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
                        class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 font-mono text-xs font-bold text-slate-900 focus:border-rose-600 focus:outline-none focus:ring-1 focus:ring-rose-600"
                    />
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                    <button type="button" @click="modalHapusSemua = false" class="inline-flex min-h-[40px] items-center rounded-md border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="inputKonfirmasiHapusSemua.trim().toUpperCase() !== 'HAPUS SEMUA' || hapusSemuaSubmitting"
                        class="inline-flex min-h-[40px] items-center rounded-md bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700 disabled:cursor-not-allowed disabled:bg-rose-300"
                    >
                        Ya, Hapus Semua Tendik
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
