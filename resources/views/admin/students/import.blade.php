<x-app-layout>
    <x-slot name="breadcrumb">Import Data Siswa</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Import Data Siswa</h1>
                <p class="mt-1 text-sm text-slate-600">Unggah file Excel (.xlsx) atau CSV (.csv) untuk menambahkan data siswa secara real-time dengan validasi wajib dan deteksi duplikat NISN/NIK.</p>
            </div>
            <a
                href="{{ route('admin.students.index') }}"
                class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                <span>Kembali</span>
            </a>
        </div>
    </x-slot>

    <div class="space-y-6">
        <section class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
            <div class="flex flex-col gap-4 border-b border-slate-200 pb-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">1. Unduh Template Import (Format Daftar Peserta Didik)</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Template &amp; export menggunakan format <strong>Daftar Peserta Didik</strong> 66 kolom (termasuk header bertingkat <code>Data Ayah</code>, <code>Data Ibu</code>, <code>Data Wali</code>, serta <code>Rombel Saat Ini</code>). Baris wajib mengisi <strong>NISN</strong>, <strong>Nama</strong>, dan <strong>NIK</strong>. Akun login siswa (<code>{nisn}@smpn3cipatat.sch.id</code>) dibuat otomatis dengan password tanggal lahir (<code>DDMMYYYY</code>) atau <code>Password123</code> jika tanggal lahir kosong/tidak valid.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route('admin.students.import-template', ['format' => 'xlsx']) }}"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3.5 text-xs font-semibold text-blue-800 transition-colors hover:bg-blue-100"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="7 10 12 15 17 10" /><line x1="12" x2="12" y1="15" y2="3" /></svg>
                        <span>Template Excel (.xlsx)</span>
                    </a>
                    <a
                        href="{{ route('admin.students.import-template', ['format' => 'csv']) }}"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50"
                    >
                        <span>Template CSV (.csv)</span>
                    </a>
                </div>
            </div>

            <form
                id="student-import-form"
                method="POST"
                action="{{ route('admin.students.import.store') }}"
                data-prepare-url="{{ route('admin.students.import.prepare') }}"
                data-process-url="{{ route('admin.students.import.process') }}"
                data-report-url="{{ route('admin.students.import.report') }}"
                enctype="multipart/form-data"
                class="mt-5 space-y-4"
            >
                @csrf

                <div>
                    <label for="student-import-file" class="mb-1.5 block text-sm font-medium text-slate-800">
                        2. Pilih File Excel (.xlsx) atau CSV (.csv) <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="student-import-file"
                        name="file"
                        type="file"
                        accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv"
                        required
                        class="block w-full cursor-pointer rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-600 file:mr-3 file:cursor-pointer file:border-0 file:bg-blue-800 file:px-4 file:py-2.5 file:text-xs file:font-medium file:text-white hover:file:bg-blue-900"
                    />
                    <p class="mt-1.5 text-xs text-slate-500">
                        Ukuran maksimal 5 MB. Kolom wajib: <strong>NISN</strong> (<code>nisn</code>), <strong>Nama Lengkap</strong> (<code>nama</code>), dan <strong>NIK</strong> (<code>nik</code>). Jika <strong>Tanggal Lahir</strong> kosong atau formatnya tidak valid, password awal otomatis menjadi <code>Password123</code>. Pengecekan duplikat NISN/NIK berjalan otomatis.
                    </p>
                    <p id="import-client-error" class="mt-1.5 hidden text-xs font-medium text-red-600" role="alert"></p>
                    @error('file')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Real-Time Progress & Result Banner -->
                <div
                    id="import-loading-banner"
                    role="status"
                    aria-live="polite"
                    class="hidden rounded-xl border border-blue-200 bg-blue-50/90 p-4 text-blue-900"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <svg id="import-banner-spinner" class="size-5 shrink-0 animate-spin text-blue-800" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4z"></path>
                            </svg>
                            <svg id="import-banner-check" class="hidden size-5 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                                <path d="m9 11 3 3L22 4" />
                            </svg>
                            <svg id="import-banner-warning" class="hidden size-5 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
                                <path d="M12 9v4" />
                                <path d="M12 17h.01" />
                            </svg>
                            <div class="min-w-0">
                                <p id="import-status-title" class="text-sm font-semibold text-blue-950">Menyiapkan file import...</p>
                                <p id="import-status-subtitle" class="mt-0.5 text-xs text-blue-800">Mohon tunggu, proses berjalan otomatis tanpa refresh halaman.</p>
                            </div>
                        </div>
                        <span id="import-progress-percent" class="shrink-0 text-sm font-bold text-blue-900 tabular-nums">0%</span>
                    </div>

                    <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-blue-200/80">
                        <div
                            id="import-progress-bar"
                            class="h-full rounded-full bg-blue-800 transition-all duration-200"
                            style="width: 0%"
                        ></div>
                    </div>

                    <div class="mt-3 grid grid-cols-2 gap-2 text-xs sm:grid-cols-4">
                        <div class="rounded-lg bg-white/80 px-3 py-2 ring-1 ring-slate-200/70">
                            <span class="block text-[11px] text-slate-500">Diproses</span>
                            <span id="import-stat-processed" class="font-semibold text-slate-900 tabular-nums">0 / 0</span>
                        </div>
                        <div class="rounded-lg bg-white/80 px-3 py-2 ring-1 ring-slate-200/70">
                            <span class="block text-[11px] text-slate-500">Berhasil Masuk</span>
                            <span id="import-stat-created" class="font-semibold text-emerald-700 tabular-nums">0</span>
                        </div>
                        <div class="rounded-lg bg-white/80 px-3 py-2 ring-1 ring-slate-200/70">
                            <span class="block text-[11px] text-slate-500">Dilewati (Duplikat)</span>
                            <span id="import-stat-skipped" class="font-semibold text-amber-700 tabular-nums">0</span>
                        </div>
                        <div class="rounded-lg bg-white/80 px-3 py-2 ring-1 ring-slate-200/70">
                            <span class="block text-[11px] text-slate-500">Data Eror</span>
                            <span id="import-stat-error" class="font-semibold text-red-700 tabular-nums">0</span>
                        </div>
                    </div>

                    <div id="import-complete-actions" class="mt-3 hidden flex-wrap items-center justify-end gap-2 border-t border-slate-200/70 pt-3">
                        <a
                            href="{{ route('admin.students.index') }}"
                            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-emerald-700 px-3.5 text-xs font-semibold text-white transition-colors hover:bg-emerald-800"
                        >
                            <span>Lihat Data Siswa</span>
                        </a>
                    </div>
                </div>

                <!-- Cancelled Success List Panel -->
                <div
                    id="import-success-panel"
                    class="hidden overflow-hidden rounded-xl border border-emerald-200 bg-white shadow-xs"
                >
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-emerald-100 bg-emerald-50/70 px-4 py-3">
                        <div>
                            <h3 id="import-success-panel-title" class="text-sm font-semibold text-emerald-950">Data yang Sudah Berhasil Masuk</h3>
                            <p id="import-success-panel-subtitle" class="mt-0.5 text-xs text-emerald-800">Import dibatalkan, namun data di bawah ini sudah berhasil tersimpan ke sistem.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                id="download-success-excel-btn"
                                class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg bg-emerald-700 px-3 text-xs font-semibold text-white transition-colors hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="7 10 12 15 17 10" /><line x1="12" x2="12" y1="15" y2="3" /></svg>
                                <span>Download Excel (.xlsx)</span>
                            </button>
                            <button
                                type="button"
                                id="close-success-panel-btn"
                                class="inline-flex h-8 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50"
                            >
                                Tutup
                            </button>
                        </div>
                    </div>
                    <div id="import-success-empty" class="hidden px-4 py-6 text-center text-xs text-slate-500">
                        Belum ada data siswa yang berhasil masuk sebelum proses import dibatalkan.
                    </div>
                    <div id="import-success-table-wrap" class="max-h-72 overflow-auto">
                        <table class="w-full text-left text-xs whitespace-nowrap">
                            <thead class="sticky top-0 border-b border-slate-200 bg-slate-50 font-semibold text-slate-600">
                                <tr>
                                    <th class="px-3 py-2">#</th>
                                    <th class="px-3 py-2">Baris</th>
                                    <th class="px-3 py-2">NISN</th>
                                    <th class="px-3 py-2">NIK</th>
                                    <th class="px-3 py-2">Nama Lengkap</th>
                                    <th class="px-3 py-2">Tanggal Lahir</th>
                                    <th class="px-3 py-2">Kelas</th>
                                </tr>
                            </thead>
                            <tbody id="import-success-tbody" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </div>

                <!-- Validation / Processing Error List Panel -->
                <div
                    id="import-error-panel"
                    class="hidden overflow-hidden rounded-xl border border-red-200 bg-white shadow-xs"
                >
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-red-100 bg-red-50/70 px-4 py-3">
                        <div>
                            <h3 id="import-error-panel-title" class="text-sm font-semibold text-red-950">List Data yang Eror</h3>
                            <p class="mt-0.5 text-xs text-red-800">Baris berikut gagal validasi (NISN, Nama, atau NIK tidak lengkap/tidak valid) dan tidak dimasukkan ke sistem.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                id="copy-error-list-btn"
                                class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg border border-red-200 bg-white px-3 text-xs font-semibold text-red-800 transition-colors hover:bg-red-50"
                            >
                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2" ry="2" /><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2" /></svg>
                                <span id="copy-error-list-label">Copy List Error</span>
                            </button>
                            <button
                                type="button"
                                id="download-error-excel-btn"
                                class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg bg-red-700 px-3 text-xs font-semibold text-white transition-colors hover:bg-red-800 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="7 10 12 15 17 10" /><line x1="12" x2="12" y1="15" y2="3" /></svg>
                                <span>Download Excel (.xlsx)</span>
                            </button>
                        </div>
                    </div>
                    <div class="max-h-72 overflow-auto">
                        <table class="w-full text-left text-xs whitespace-nowrap">
                            <thead class="sticky top-0 border-b border-slate-200 bg-slate-50 font-semibold text-slate-600">
                                <tr>
                                    <th class="px-3 py-2">Baris</th>
                                    <th class="px-3 py-2">NISN</th>
                                    <th class="px-3 py-2">NIK</th>
                                    <th class="px-3 py-2">Nama Lengkap</th>
                                    <th class="px-3 py-2">Tanggal Lahir</th>
                                    <th class="px-3 py-2">Keterangan Error</th>
                                </tr>
                            </thead>
                            <tbody id="import-error-tbody" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                    <a
                        id="import-cancel-btn"
                        href="{{ route('admin.students.index') }}"
                        class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        id="import-submit-btn"
                        class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-lg bg-blue-800 px-5 text-sm font-medium text-white shadow-xs transition-colors hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800 disabled:cursor-not-allowed disabled:opacity-65"
                    >
                        <svg id="import-submit-icon" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="17 8 12 3 7 8" /><line x1="12" x2="12" y1="3" y2="15" /></svg>
                        <svg id="import-submit-spinner" class="hidden size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4z"></path>
                        </svg>
                        <span id="import-submit-label">Proses Import</span>
                    </button>
                </div>
            </form>
        </section>

        <!-- Collapsible Supported Columns -->
        <section x-data="{ openColumns: false }" class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <button
                type="button"
                id="toggle-supported-columns-btn"
                @click="openColumns = !openColumns"
                :aria-expanded="openColumns.toString()"
                aria-controls="supported-columns-panel"
                class="flex w-full cursor-pointer items-center justify-between gap-3 px-5 py-4 text-left transition-colors hover:bg-slate-50 sm:px-6"
            >
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Daftar Kolom yang Didukung ({{ count($columns) }} kolom)</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Klik untuk melihat seluruh nama label dan key teknis kolom. Kolom <strong>NISN</strong>, <strong>NIK</strong>, dan <strong>Nama Lengkap</strong> bersifat wajib.</p>
                </div>
                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700">
                    <span x-text="openColumns ? 'Tutup' : 'Lihat Kolom'">Lihat Kolom</span>
                    <svg
                        class="size-4 text-slate-500 transition-transform duration-200"
                        :class="{ 'rotate-180': openColumns }"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="m6 9 6 6 6-6" />
                    </svg>
                </span>
            </button>

            <div
                id="supported-columns-panel"
                x-show="openColumns"
                x-cloak
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 -translate-y-1"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 -translate-y-1"
                class="border-t border-slate-200 p-5 sm:p-6"
            >
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($columns as $key => $label)
                        @php
                            $isRequiredCol = in_array($key, ['nisn', 'nik', 'nama'], true);
                        @endphp
                        <div class="flex items-center justify-between gap-2 rounded-lg border {{ $isRequiredCol ? 'border-blue-200 bg-blue-50/50' : 'border-slate-100 bg-slate-50' }} px-3 py-1.5 text-xs">
                            <span class="truncate font-medium text-slate-700">
                                {{ $label }}
                                @if ($isRequiredCol)
                                    <span class="text-red-600">*</span>
                                @endif
                            </span>
                            <code class="shrink-0 rounded bg-white px-1.5 py-0.5 text-[11px] text-blue-800 ring-1 ring-slate-200">{{ $key }}</code>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>

    <!-- Duplicate NISN / NIK Conflict Pop-up Modal -->
    <div
        id="duplicate-conflict-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="duplicate-modal-title"
        class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
    >
        <div class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-200">
            <div class="flex items-start gap-3 border-b border-amber-100 bg-amber-50/80 px-5 py-4">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
                        <path d="M12 9v4" />
                        <path d="M12 17h.01" />
                    </svg>
                </span>
                <div>
                    <h3 id="duplicate-modal-title" class="text-base font-semibold text-slate-900">Data Duplikat Ditemukan</h3>
                    <p id="duplicate-modal-subtitle" class="mt-0.5 text-xs text-slate-600">Proses import dijeda sementara menunggu keputusan Anda.</p>
                </div>
            </div>

            <div class="space-y-4 px-5 py-4">
                <p id="duplicate-modal-message" class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-sm font-medium text-amber-950"></p>

                <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-3.5 text-xs">
                    <div class="font-semibold text-slate-800">Data pada File Import (<span id="duplicate-row-label">Baris -</span>)</div>
                    <dl class="mt-2 grid grid-cols-2 gap-x-4 gap-y-1.5">
                        <div>
                            <dt class="text-slate-500">Nama</dt>
                            <dd id="duplicate-incoming-nama" class="font-medium text-slate-900">-</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Tanggal Lahir</dt>
                            <dd id="duplicate-incoming-dob" class="font-medium text-slate-900 tabular-nums">-</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">NISN</dt>
                            <dd id="duplicate-incoming-nisn" class="font-medium text-slate-900 tabular-nums">-</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">NIK</dt>
                            <dd id="duplicate-incoming-nik" class="font-medium text-slate-900 tabular-nums">-</dd>
                        </div>
                    </dl>
                </div>

                <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-slate-200 px-3.5 py-2.5 text-xs hover:bg-slate-50">
                    <input
                        id="duplicate-apply-all-checkbox"
                        type="checkbox"
                        class="mt-0.5 size-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800"
                    />
                    <span>
                        <span class="block font-semibold text-slate-800">Lakukan ke semua</span>
                        <span class="text-slate-500">Jika dicentang lalu tekan <strong>Skip</strong>, seluruh data duplikat berikutnya akan otomatis dilewati tanpa pop-up lagi.</span>
                    </span>
                </label>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3.5">
                <button
                    type="button"
                    id="duplicate-cancel-btn"
                    class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg border border-red-200 bg-white px-4 text-xs font-semibold text-red-700 transition-colors hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    Batal
                </button>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        id="duplicate-retry-btn"
                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg border border-blue-200 bg-blue-50 px-4 text-xs font-semibold text-blue-800 transition-colors hover:bg-blue-100 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        Coba Lagi
                    </button>
                    <button
                        type="button"
                        id="duplicate-skip-btn"
                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg bg-amber-600 px-4 text-xs font-semibold text-white transition-colors hover:bg-amber-700 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        Skip
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const form = document.getElementById('student-import-form');
            const fileInput = document.getElementById('student-import-file');
            const clientError = document.getElementById('import-client-error');
            const submitBtn = document.getElementById('import-submit-btn');
            const cancelBtn = document.getElementById('import-cancel-btn');
            const icon = document.getElementById('import-submit-icon');
            const spinner = document.getElementById('import-submit-spinner');
            const label = document.getElementById('import-submit-label');

            const banner = document.getElementById('import-loading-banner');
            const bannerSpinner = document.getElementById('import-banner-spinner');
            const bannerCheck = document.getElementById('import-banner-check');
            const bannerWarning = document.getElementById('import-banner-warning');
            const statusTitle = document.getElementById('import-status-title');
            const statusSubtitle = document.getElementById('import-status-subtitle');
            const progressPercent = document.getElementById('import-progress-percent');
            const progressBar = document.getElementById('import-progress-bar');

            const statProcessed = document.getElementById('import-stat-processed');
            const statCreated = document.getElementById('import-stat-created');
            const statSkipped = document.getElementById('import-stat-skipped');
            const statError = document.getElementById('import-stat-error');
            const completeActions = document.getElementById('import-complete-actions');

            const errorPanel = document.getElementById('import-error-panel');
            const errorPanelTitle = document.getElementById('import-error-panel-title');
            const errorTbody = document.getElementById('import-error-tbody');
            const copyErrorBtn = document.getElementById('copy-error-list-btn');
            const copyErrorLabel = document.getElementById('copy-error-list-label');
            const downloadErrorBtn = document.getElementById('download-error-excel-btn');

            const successPanel = document.getElementById('import-success-panel');
            const successPanelTitle = document.getElementById('import-success-panel-title');
            const successPanelSubtitle = document.getElementById('import-success-panel-subtitle');
            const successEmpty = document.getElementById('import-success-empty');
            const successTableWrap = document.getElementById('import-success-table-wrap');
            const successTbody = document.getElementById('import-success-tbody');
            const downloadSuccessBtn = document.getElementById('download-success-excel-btn');
            const closeSuccessBtn = document.getElementById('close-success-panel-btn');

            const duplicateModal = document.getElementById('duplicate-conflict-modal');
            const duplicateMessage = document.getElementById('duplicate-modal-message');
            const duplicateRowLabel = document.getElementById('duplicate-row-label');
            const duplicateIncomingNama = document.getElementById('duplicate-incoming-nama');
            const duplicateIncomingDob = document.getElementById('duplicate-incoming-dob');
            const duplicateIncomingNisn = document.getElementById('duplicate-incoming-nisn');
            const duplicateIncomingNik = document.getElementById('duplicate-incoming-nik');
            const duplicateApplyAll = document.getElementById('duplicate-apply-all-checkbox');
            const duplicateSkipBtn = document.getElementById('duplicate-skip-btn');
            const duplicateRetryBtn = document.getElementById('duplicate-retry-btn');
            const duplicateCancelBtn = document.getElementById('duplicate-cancel-btn');

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const prepareUrl = form?.getAttribute('data-prepare-url') || '';
            const processUrl = form?.getAttribute('data-process-url') || '';
            const reportUrl = form?.getAttribute('data-report-url') || '';

            let isImporting = false;
            let activeToken = '';
            let lastErrorRows = [];
            let lastSuccessRows = [];

            function setButtonBusy(busy) {
                isImporting = busy;
                if (submitBtn) {
                    submitBtn.disabled = busy;
                    submitBtn.setAttribute('aria-busy', busy ? 'true' : 'false');
                }
                if (fileInput) {
                    fileInput.disabled = busy;
                }
                cancelBtn?.classList.toggle('pointer-events-none', busy);
                cancelBtn?.classList.toggle('opacity-50', busy);
                icon?.classList.toggle('hidden', busy);
                spinner?.classList.toggle('hidden', !busy);
                if (label) {
                    label.textContent = busy ? 'Mengimpor Data...' : 'Proses Import';
                }
            }

            function setModalButtonsDisabled(disabled) {
                [duplicateSkipBtn, duplicateRetryBtn, duplicateCancelBtn, duplicateApplyAll].forEach(function (el) {
                    if (el) el.disabled = disabled;
                });
            }

            function showClientError(message) {
                if (clientError) {
                    clientError.textContent = message;
                    clientError.classList.remove('hidden');
                }
                if (typeof window.showToast === 'function') {
                    window.showToast('error', message);
                }
            }

            function clearClientError() {
                if (clientError) {
                    clientError.textContent = '';
                    clientError.classList.add('hidden');
                }
            }

            function createCell(text, extraClass) {
                const td = document.createElement('td');
                td.className = 'px-3 py-2 ' + (extraClass || 'text-slate-700');
                td.textContent = text !== null && text !== undefined && text !== '' ? String(text) : '-';
                return td;
            }

            function renderErrorRows(rows) {
                lastErrorRows = Array.isArray(rows) ? rows : [];
                if (!errorPanel || !errorTbody) return;

                errorTbody.innerHTML = '';
                if (lastErrorRows.length === 0) {
                    errorPanel.classList.add('hidden');
                    return;
                }

                if (errorPanelTitle) {
                    errorPanelTitle.textContent = 'List Data yang Eror (' + lastErrorRows.length + ' baris)';
                }

                lastErrorRows.forEach(function (item) {
                    const tr = document.createElement('tr');
                    tr.className = 'hover:bg-red-50/40';
                    tr.appendChild(createCell(item.row_number, 'font-medium text-slate-900 tabular-nums'));
                    tr.appendChild(createCell(item.nisn, 'tabular-nums text-slate-700'));
                    tr.appendChild(createCell(item.nik, 'tabular-nums text-slate-700'));
                    tr.appendChild(createCell(item.nama, 'font-medium text-slate-900'));
                    tr.appendChild(createCell(item.tanggal_lahir, 'tabular-nums text-slate-700'));
                    tr.appendChild(createCell(item.reason, 'font-medium text-red-700 whitespace-normal min-w-56'));
                    errorTbody.appendChild(tr);
                });

                errorPanel.classList.remove('hidden');
            }

            function renderSuccessRows(rows, isCancelled) {
                lastSuccessRows = Array.isArray(rows) ? rows : [];
                if (!successPanel || !successTbody) return;

                successTbody.innerHTML = '';

                if (successPanelTitle) {
                    successPanelTitle.textContent = 'List Data yang Berhasil Masuk (' + lastSuccessRows.length + ' siswa)';
                }
                if (successPanelSubtitle) {
                    successPanelSubtitle.textContent = isCancelled
                        ? 'Proses import dihentikan, namun data di bawah ini sudah berhasil tersimpan ke sistem.'
                        : 'Berikut daftar data siswa yang berhasil tersimpan ke sistem.';
                }

                if (lastSuccessRows.length === 0) {
                    successEmpty?.classList.remove('hidden');
                    successTableWrap?.classList.add('hidden');
                    if (downloadSuccessBtn) downloadSuccessBtn.classList.add('hidden');
                } else {
                    successEmpty?.classList.add('hidden');
                    successTableWrap?.classList.remove('hidden');
                    if (downloadSuccessBtn) downloadSuccessBtn.classList.remove('hidden');

                    lastSuccessRows.forEach(function (item, idx) {
                        const tr = document.createElement('tr');
                        tr.className = 'hover:bg-emerald-50/40';
                        tr.appendChild(createCell(idx + 1, 'text-slate-500 tabular-nums'));
                        tr.appendChild(createCell(item.row_number, 'tabular-nums text-slate-700'));
                        tr.appendChild(createCell(item.nisn, 'tabular-nums text-slate-700'));
                        tr.appendChild(createCell(item.nik, 'tabular-nums text-slate-700'));
                        tr.appendChild(createCell(item.nama, 'font-medium text-slate-900'));
                        tr.appendChild(createCell(item.tanggal_lahir, 'tabular-nums text-slate-700'));
                        tr.appendChild(createCell(item.kelas, 'text-slate-700'));
                        successTbody.appendChild(tr);
                    });
                }

                successPanel.classList.remove('hidden');
            }

            function resetBannerToRunning() {
                banner?.classList.remove(
                    'hidden',
                    'border-emerald-200',
                    'bg-emerald-50/90',
                    'text-emerald-950',
                    'border-amber-200',
                    'bg-amber-50/90',
                    'text-amber-950'
                );
                banner?.classList.add('border-blue-200', 'bg-blue-50/90', 'text-blue-900');
                bannerSpinner?.classList.remove('hidden');
                bannerCheck?.classList.add('hidden');
                bannerWarning?.classList.add('hidden');
                completeActions?.classList.add('hidden');
                completeActions?.classList.remove('flex');
                errorPanel?.classList.add('hidden');
                successPanel?.classList.add('hidden');
                lastErrorRows = [];
                lastSuccessRows = [];

                if (progressBar) {
                    progressBar.style.width = '0%';
                    progressBar.classList.remove('bg-emerald-600', 'bg-amber-500');
                    progressBar.classList.add('bg-blue-800');
                }
                if (progressPercent) progressPercent.textContent = '0%';
                if (statProcessed) statProcessed.textContent = '0 / 0';
                if (statCreated) statCreated.textContent = '0';
                if (statSkipped) statSkipped.textContent = '0';
                if (statError) statError.textContent = '0';
            }

            function updateStats(offset, totalRows, createdTotal, skippedTotal, errorTotal) {
                const percent = totalRows > 0
                    ? Math.min(100, Math.round((offset / totalRows) * 100))
                    : 100;

                if (progressBar) progressBar.style.width = percent + '%';
                if (progressPercent) progressPercent.textContent = percent + '%';
                if (statProcessed) statProcessed.textContent = offset + ' / ' + totalRows;
                if (statCreated) statCreated.textContent = String(createdTotal);
                if (statSkipped) statSkipped.textContent = String(skippedTotal);
                if (statError) statError.textContent = String(errorTotal);
            }

            function finishImportUI(data) {
                const isCancelled = data.status === 'cancelled';
                const totalRows = Number(data.total_rows || 0);
                const offset = Number(data.offset || 0);
                const createdTotal = Number(data.created_total || 0);
                const skippedTotal = Number(data.skipped_total || 0);
                const errorsCount = Number(data.errors_count || 0);

                updateStats(offset, totalRows, createdTotal, skippedTotal, errorsCount);

                banner?.classList.remove('border-blue-200', 'bg-blue-50/90', 'text-blue-900');
                bannerSpinner?.classList.add('hidden');

                if (isCancelled) {
                    banner?.classList.add('border-amber-200', 'bg-amber-50/90', 'text-amber-950');
                    bannerWarning?.classList.remove('hidden');
                    if (progressBar) {
                        progressBar.classList.remove('bg-blue-800');
                        progressBar.classList.add('bg-amber-500');
                    }
                    if (statusTitle) statusTitle.textContent = 'Import dihentikan oleh pengguna';
                    if (statusSubtitle) {
                        statusSubtitle.textContent = createdTotal + ' siswa sudah tersimpan permanen di sistem, ' + skippedTotal + ' duplikat dilewati.';
                    }
                    renderSuccessRows(data.success_rows || [], true);
                    renderErrorRows(data.error_rows || []);
                    if (typeof window.showToast === 'function') {
                        window.showToast('warning', 'Import dibatalkan. ' + createdTotal + ' data yang sudah masuk tetap tersimpan.');
                    }
                } else {
                    banner?.classList.add('border-emerald-200', 'bg-emerald-50/90', 'text-emerald-950');
                    bannerCheck?.classList.remove('hidden');
                    if (progressBar) {
                        progressBar.style.width = '100%';
                        progressBar.classList.remove('bg-blue-800');
                        progressBar.classList.add('bg-emerald-600');
                    }
                    if (progressPercent) progressPercent.textContent = '100%';
                    if (statusTitle) statusTitle.textContent = 'Import data siswa selesai!';
                    if (statusSubtitle) {
                        statusSubtitle.textContent = createdTotal + ' siswa ditambahkan, ' + skippedTotal + ' duplikat dilewati, ' + errorsCount + ' data eror.';
                    }
                    renderErrorRows(data.error_rows || []);
                    if (typeof window.showToast === 'function') {
                        window.showToast('success', 'Import selesai: ' + createdTotal + ' ditambahkan, ' + errorsCount + ' eror.');
                    }
                }

                completeActions?.classList.remove('hidden');
                completeActions?.classList.add('flex');
                if (fileInput) fileInput.value = '';
                activeToken = '';
                setButtonBusy(false);
            }

            function openDuplicateModal(duplicate) {
                if (!duplicateModal) return;
                if (duplicateMessage) {
                    duplicateMessage.textContent = duplicate.message || 'NISN atau NIK sudah terdaftar di sistem.';
                }
                if (duplicateRowLabel) {
                    duplicateRowLabel.textContent = 'Baris ke-' + (duplicate.row_number || '-');
                }
                if (duplicateIncomingNama) duplicateIncomingNama.textContent = duplicate.incoming_nama || '-';
                if (duplicateIncomingDob) duplicateIncomingDob.textContent = duplicate.incoming_tanggal_lahir || '-';
                if (duplicateIncomingNisn) duplicateIncomingNisn.textContent = duplicate.incoming_nisn || '-';
                if (duplicateIncomingNik) duplicateIncomingNik.textContent = duplicate.incoming_nik || '-';
                if (duplicateApplyAll) duplicateApplyAll.checked = false;

                setModalButtonsDisabled(false);
                duplicateModal.classList.remove('hidden');
                duplicateModal.classList.add('flex');
            }

            function closeDuplicateModal() {
                if (!duplicateModal) return;
                duplicateModal.classList.add('hidden');
                duplicateModal.classList.remove('flex');
            }

            async function sendProcessStep(resolution, applyToAll) {
                if (!activeToken) return;

                if (statusTitle) {
                    statusTitle.textContent = resolution === 'cancel'
                        ? 'Menghentikan proses import...'
                        : 'Memproses data siswa...';
                }
                if (statusSubtitle) {
                    statusSubtitle.textContent = 'Menyimpan dan memeriksa duplikat NISN/NIK secara real-time...';
                }

                const processRes = await fetch(processUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        token: activeToken,
                        resolution: resolution || 'none',
                        apply_to_all: Boolean(applyToAll),
                    }),
                });

                const processData = await processRes.json().catch(function () { return {}; });
                if (!processRes.ok) {
                    throw new Error(processData?.message || 'Gagal memproses batch import.');
                }

                updateStats(
                    Number(processData.offset || 0),
                    Number(processData.total_rows || 0),
                    Number(processData.created_total || 0),
                    Number(processData.skipped_total || 0),
                    Number(processData.errors_count || 0)
                );

                if (processData.status === 'duplicate') {
                    openDuplicateModal(processData.duplicate || {});
                    return;
                }

                if (processData.done || processData.status === 'done' || processData.status === 'cancelled') {
                    finishImportUI(processData);
                    return;
                }

                await sendProcessStep('none', false);
            }

            async function handleModalResolution(resolution) {
                if (!activeToken) return;

                const applyAll = Boolean(duplicateApplyAll?.checked);
                setModalButtonsDisabled(true);

                try {
                    closeDuplicateModal();
                    await sendProcessStep(resolution, applyAll);
                } catch (error) {
                    banner?.classList.add('hidden');
                    showClientError(error?.message || 'Terjadi kesalahan saat memproses pilihan duplikat.');
                    setButtonBusy(false);
                }
            }

            duplicateSkipBtn?.addEventListener('click', function () {
                handleModalResolution('skip');
            });

            duplicateRetryBtn?.addEventListener('click', function () {
                handleModalResolution('retry');
            });

            duplicateCancelBtn?.addEventListener('click', function () {
                handleModalResolution('cancel');
            });

            closeSuccessBtn?.addEventListener('click', function () {
                successPanel?.classList.add('hidden');
            });

            copyErrorBtn?.addEventListener('click', async function () {
                if (lastErrorRows.length === 0) return;

                const lines = [
                    ['Baris', 'NISN', 'NIK', 'Nama Lengkap', 'Tanggal Lahir', 'Keterangan Error'].join('\t'),
                ];
                lastErrorRows.forEach(function (item) {
                    lines.push([
                        item.row_number || '',
                        item.nisn || '',
                        item.nik || '',
                        item.nama || '',
                        item.tanggal_lahir || '',
                        item.reason || '',
                    ].join('\t'));
                });
                const text = lines.join('\n');

                try {
                    if (navigator.clipboard && window.isSecureContext) {
                        await navigator.clipboard.writeText(text);
                    } else {
                        const textarea = document.createElement('textarea');
                        textarea.value = text;
                        textarea.style.position = 'fixed';
                        textarea.style.opacity = '0';
                        document.body.appendChild(textarea);
                        textarea.select();
                        document.execCommand('copy');
                        document.body.removeChild(textarea);
                    }

                    if (copyErrorLabel) copyErrorLabel.textContent = 'Tersalin!';
                    setTimeout(function () {
                        if (copyErrorLabel) copyErrorLabel.textContent = 'Copy List Error';
                    }, 1800);

                    if (typeof window.showToast === 'function') {
                        window.showToast('success', 'List data error berhasil disalin ke clipboard.');
                    }
                } catch (_err) {
                    if (typeof window.showToast === 'function') {
                        window.showToast('error', 'Gagal menyalin list data error.');
                    }
                }
            });

            async function downloadReportExcel(type, rows, filename, buttonEl) {
                if (!rows || rows.length === 0) return;
                if (buttonEl) buttonEl.disabled = true;

                try {
                    const response = await fetch(reportUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ type: type, rows: rows }),
                    });

                    if (!response.ok) {
                        throw new Error('Gagal mengunduh file Excel.');
                    }

                    const blob = await response.blob();
                    const blobUrl = URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = blobUrl;
                    link.download = filename;
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                    setTimeout(function () {
                        URL.revokeObjectURL(blobUrl);
                    }, 2000);
                } catch (err) {
                    if (typeof window.showToast === 'function') {
                        window.showToast('error', err?.message || 'Gagal mengunduh Excel.');
                    }
                } finally {
                    if (buttonEl) buttonEl.disabled = false;
                }
            }

            downloadErrorBtn?.addEventListener('click', function () {
                downloadReportExcel('errors', lastErrorRows, 'data-error-import-siswa.xlsx', downloadErrorBtn);
            });

            downloadSuccessBtn?.addEventListener('click', function () {
                downloadReportExcel('success', lastSuccessRows, 'data-berhasil-import-siswa.xlsx', downloadSuccessBtn);
            });

            form?.addEventListener('submit', async function (event) {
                event.preventDefault();

                if (isImporting) {
                    return;
                }

                const file = fileInput?.files?.[0];
                if (!file) {
                    showClientError('Silakan pilih file Excel (.xlsx) atau CSV terlebih dahulu.');
                    return;
                }

                clearClientError();
                resetBannerToRunning();
                setButtonBusy(true);

                if (statusTitle) statusTitle.textContent = 'Membaca dan memvalidasi file...';
                if (statusSubtitle) statusSubtitle.textContent = 'Memeriksa kolom wajib (NISN, Nama, NIK, Tanggal Lahir) pada ' + file.name;

                try {
                    const formData = new FormData();
                    formData.append('file', file);

                    const prepareRes = await fetch(prepareUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: formData,
                    });

                    const prepareData = await prepareRes.json().catch(function () { return {}; });
                    if (!prepareRes.ok) {
                        const errMsg = prepareData?.errors?.file?.[0] || prepareData?.message || 'Gagal menyiapkan file import.';
                        throw new Error(errMsg);
                    }

                    activeToken = prepareData.token || '';
                    const totalRows = Number(prepareData.total_rows || 0);
                    const initialErrors = Array.isArray(prepareData.error_rows) ? prepareData.error_rows : [];

                    updateStats(0, totalRows, 0, 0, initialErrors.length);

                    if (totalRows === 0) {
                        finishImportUI({
                            status: 'done',
                            done: true,
                            offset: 0,
                            total_rows: 0,
                            created_total: 0,
                            skipped_total: 0,
                            errors_count: initialErrors.length,
                            error_rows: initialErrors,
                            success_rows: [],
                        });
                        return;
                    }

                    await sendProcessStep('none', false);
                } catch (error) {
                    banner?.classList.add('hidden');
                    showClientError(error?.message || 'Terjadi kesalahan saat mengimpor data siswa.');
                    activeToken = '';
                    setButtonBusy(false);
                }
            });
        })();
    </script>
</x-app-layout>

