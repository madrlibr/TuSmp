{{-- Modal Import Data Guru Real-Time --}}
<div
    x-show="importModal"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/50 p-4"
    @keydown.escape.window="if (!isImportBusy()) closeImportModal()"
>
    <div
        @click.outside="if (!isImportBusy()) closeImportModal()"
        class="w-full max-w-xl rounded-lg border border-slate-200 bg-white p-5 shadow-lg"
    >
        {{-- Header Modal --}}
        <div class="flex items-start justify-between border-b border-slate-200 pb-3">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">Import Data Guru</h3>
                <p class="mt-0.5 text-xs text-slate-500">
                    Unggah berkas spreadsheet (.xlsx, .xls, atau .csv) untuk memproses data guru secara real-time.
                </p>
            </div>
            <button
                type="button"
                @click="closeImportModal()"
                :disabled="isImportBusy()"
                class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 disabled:cursor-not-allowed disabled:opacity-40"
                aria-label="Tutup modal import"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Tahap Konfigurasi & Pilih Berkas (Saat Idle / Gagal Validasi Awal) --}}
        <div x-show="importState === 'idle' || importState === 'failed'" class="mt-3.5 space-y-3">
            <div class="space-y-1 rounded-md border border-blue-200 bg-[#EEF3FF]/70 p-3 text-xs text-slate-800">
                <p class="font-semibold text-slate-900">Ketentuan Sinkronisasi Otomatis:</p>
                <ul class="list-disc space-y-0.5 pl-4 text-[11px] text-slate-700">
                    <li><b>Akun Login Guru:</b> Dibuat otomatis dari kolom <b>Email</b> (atau dibuatkan email unik bila kosong) dengan kata sandi awal tanggal lahir (<span class="font-mono text-blue-800">YYYY-MM-DD</span>).</li>
                    <li><b>Format Fleksibel:</b> Mendukung template resmi sekolah maupun ekspor tabel daftar Guru / PTK Dapodik.</li>
                </ul>
            </div>

            {{-- Unduh Template Import Guru --}}
            <div class="flex flex-col gap-2 rounded-md border border-slate-200 bg-[#F7F9FC] p-3 text-xs sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="font-medium text-slate-800">Template Import Data Guru</p>
                    <p class="text-[11px] text-slate-500">Dilengkapi contoh pengisian kolom identitas, kepegawaian, dan pendidikan.</p>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <a
                        href="{{ route('admin.guru.import-template', ['format' => 'xlsx']) }}"
                        class="inline-flex min-h-[38px] items-center gap-1.5 rounded-md border border-emerald-300 bg-emerald-50 px-2.5 py-2 text-[11px] font-medium text-emerald-800 hover:bg-emerald-100"
                        download
                    >
                        Unduh Excel (.xlsx)
                    </a>
                    <a
                        href="{{ route('admin.guru.import-template', ['format' => 'csv']) }}"
                        class="inline-flex min-h-[38px] items-center gap-1.5 rounded-md border border-slate-300 bg-white px-2.5 py-2 text-[11px] font-medium text-slate-700 hover:bg-slate-50"
                        download
                    >
                        Unduh CSV (.csv)
                    </a>
                </div>
            </div>

            {{-- Pesan Gagal Validasi / Pembacaan File --}}
            <template x-if="importState === 'failed'">
                <div class="rounded-md border border-rose-200 bg-rose-50 p-3 text-xs text-rose-900">
                    <p class="font-semibold" x-text="importStage || 'Gagal memvalidasi berkas import.'"></p>
                    <template x-if="importErrors.length > 0">
                        <ul class="mt-1.5 max-h-32 list-disc space-y-0.5 overflow-y-auto pl-4 text-[11px] text-rose-800">
                            <template x-for="(err, idx) in importErrors" :key="idx">
                                <li x-text="err"></li>
                            </template>
                        </ul>
                    </template>
                </div>
            </template>
        </div>

        {{-- Panel Progres Real-Time --}}
        <div
            x-show="importState === 'preparing' || importState === 'processing' || importState === 'completed' || importState === 'cancelled'"
            x-cloak
            aria-live="polite"
            class="mt-3.5 space-y-3"
        >
            <div
                class="space-y-2.5 rounded-md border p-3.5"
                :class="{
                    'border-blue-200 bg-[#EEF3FF]/60': importState === 'preparing' || importState === 'processing',
                    'border-emerald-200 bg-[#E9F9F0]/70': importState === 'completed',
                    'border-amber-200 bg-[#FFF5DF]/80': importState === 'cancelled'
                }"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <svg
                                x-show="importState === 'preparing' || importState === 'processing'"
                                class="h-4 w-4 shrink-0 animate-spin text-blue-700"
                                fill="none"
                                viewBox="0 0 24 24"
                            >
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-80" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <h4 class="text-xs font-semibold text-slate-900" x-text="
                                importState === 'preparing' ? 'Memvalidasi & Menyiapkan Data...' :
                                importState === 'processing' ? 'Memproses Import Secara Real-Time' :
                                importState === 'completed' ? 'Import Data Guru Selesai' :
                                'Proses Import Dihentikan'
                            "></h4>
                        </div>
                        <p class="mt-0.5 text-[11px] text-slate-600" x-text="importStage"></p>
                    </div>
                    <div class="shrink-0 text-right">
                        <span
                            class="font-mono text-sm font-bold"
                            :class="importState === 'completed' ? 'text-emerald-700' : (importState === 'cancelled' ? 'text-amber-700' : 'text-blue-700')"
                            x-text="importProgress + '%'"
                        ></span>
                        <p class="font-mono text-[10px] text-slate-500" x-text="importElapsedSeconds + ' dtk'"></p>
                    </div>
                </div>

                <div class="h-2 w-full overflow-hidden rounded bg-slate-200">
                    <div
                        class="h-full transition-all duration-200 ease-out"
                        :class="{
                            'bg-blue-700': importState === 'preparing' || importState === 'processing',
                            'bg-emerald-600': importState === 'completed',
                            'bg-amber-600': importState === 'cancelled'
                        }"
                        :style="`width: ${importProgress}%`"
                    ></div>
                </div>

                <div class="flex items-center justify-between text-[11px] text-slate-600">
                    <span>
                        Baris diproses:
                        <strong class="font-mono text-slate-900" x-text="importProcessedRows"></strong>
                        dari
                        <strong class="font-mono text-slate-900" x-text="importTotalRows"></strong>
                    </span>
                    <span x-show="importAccountsCount > 0">
                        Akun login sinkron: <strong class="font-mono text-slate-900" x-text="importAccountsCount"></strong>
                    </span>
                </div>
            </div>

            {{-- Metrik Real-Time --}}
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                <div class="rounded-md border border-slate-200 bg-white px-3 py-2">
                    <p class="text-[10px] text-slate-500">Total Baris</p>
                    <p class="mt-0.5 font-mono text-sm font-semibold text-slate-900" x-text="importTotalRows"></p>
                </div>
                <div class="rounded-md border border-slate-200 bg-white px-3 py-2">
                    <p class="text-[10px] text-slate-500">Data Baru</p>
                    <p class="mt-0.5 font-mono text-sm font-semibold text-emerald-700" x-text="importImportedCount"></p>
                </div>
                <div class="rounded-md border border-slate-200 bg-white px-3 py-2">
                    <p class="text-[10px] text-slate-500">Diperbarui</p>
                    <p class="mt-0.5 font-mono text-sm font-semibold text-blue-700" x-text="importUpdatedCount"></p>
                </div>
                <div class="rounded-md border border-slate-200 bg-white px-3 py-2">
                    <p class="text-[10px] text-slate-500">Dilewati</p>
                    <p class="mt-0.5 font-mono text-sm font-semibold" :class="importSkippedCount > 0 ? 'text-amber-700' : 'text-slate-600'" x-text="importSkippedCount"></p>
                </div>
            </div>

            {{-- Aktivitas Guru Terakhir yang Diproses --}}
            <template x-if="importRecentRows.length > 0">
                <div class="rounded-md border border-slate-200 bg-white">
                    <div class="border-b border-slate-100 bg-[#F7F9FC] px-3 py-1.5 text-[10px] font-semibold text-slate-600">
                        Aktivitas Pemrosesan Terakhir
                    </div>
                    <div class="max-h-32 divide-y divide-slate-100 overflow-y-auto text-[11px]">
                        <template x-for="rowItem in importRecentRows" :key="rowItem.row + '-' + rowItem.nama">
                            <div class="flex items-center justify-between gap-2 px-3 py-1.5">
                                <div class="min-w-0 truncate">
                                    <span class="font-mono text-[10px] text-slate-400" x-text="'#' + rowItem.row"></span>
                                    <span class="ml-1 font-medium text-slate-800" x-text="rowItem.nama"></span>
                                    <span class="ml-1 font-mono text-[10px] text-slate-500" x-text="'(' + rowItem.identitas + ')'"></span>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <span class="text-[10px] text-slate-500" x-text="rowItem.jabatan"></span>
                                    <span
                                        class="rounded px-1.5 py-0.5 text-[10px] font-medium"
                                        :class="rowItem.action === 'imported' ? 'bg-emerald-50 text-emerald-700' : 'bg-blue-50 text-blue-700'"
                                        x-text="rowItem.action === 'imported' ? 'Baru' : 'Perbarui'"
                                    ></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            {{-- Daftar Peringatan / Baris Dilewati --}}
            <template x-if="importErrors.length > 0">
                <div class="rounded-md border border-amber-200 bg-[#FFF5DF]/70 p-3 text-xs text-amber-900">
                    <div class="flex items-center justify-between">
                        <p class="font-semibold">
                            Catatan Pemrosesan (<span x-text="importErrors.length"></span> catatan)
                        </p>
                        <button
                            type="button"
                            @click="importShowErrorLog = !importShowErrorLog"
                            class="text-[11px] font-medium text-amber-800 underline"
                        >
                            <span x-text="importShowErrorLog ? 'Sembunyikan' : 'Lihat Rincian'"></span>
                        </button>
                    </div>
                    <ul x-show="importShowErrorLog" class="mt-2 max-h-36 list-disc space-y-1 overflow-y-auto pl-4 text-[11px] text-amber-900">
                        <template x-for="(err, i) in importErrors" :key="i">
                            <li x-text="err"></li>
                        </template>
                    </ul>
                </div>
            </template>
        </div>

        {{-- Form Pengajuan Import --}}
        <form
            method="POST"
            action="{{ route('admin.guru.import') }}"
            enctype="multipart/form-data"
            @submit.prevent="startRealtimeImport($event)"
            class="mt-3.5 space-y-3"
        >
            @csrf

            <div x-show="importState === 'idle' || importState === 'failed'" class="space-y-3">
                <div>
                    <label for="file_import_guru" class="block text-xs font-medium text-slate-700">
                        Pilih Berkas Excel / CSV <span class="text-rose-600">*</span>
                    </label>
                    <input
                        type="file"
                        id="file_import_guru"
                        name="file_import"
                        x-ref="importFileInput"
                        required
                        accept=".xlsx,.xls,.csv,text/csv"
                        @change="handleImportFileChange($event)"
                        class="mt-1 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 file:mr-3 file:rounded file:border-0 file:bg-slate-100 file:px-2.5 file:py-1.5 file:text-xs file:font-medium file:text-slate-700 hover:file:bg-slate-200 focus:border-blue-700 focus:outline-none"
                    />
                    <div class="mt-1 flex items-center justify-between text-[11px] text-slate-500">
                        <span>Mendukung .xlsx, .xls, dan .csv (maksimal 10MB).</span>
                        <span x-show="importFileMeta" class="font-medium text-slate-700" x-text="importFileMeta"></span>
                    </div>
                </div>

                <div class="space-y-2 pt-0.5">
                    <label class="flex cursor-pointer items-center gap-2">
                        <input
                            type="checkbox"
                            name="update_existing"
                            value="1"
                            x-model="importUpdateExisting"
                            class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-700"
                        />
                        <span class="text-xs text-slate-700">Perbarui data jika NUPTK, NIP, NIK, atau Email guru sudah terdaftar</span>
                    </label>

                    <label x-show="importUpdateExisting" class="flex cursor-pointer items-center gap-2 pl-6">
                        <input
                            type="checkbox"
                            name="reset_password"
                            value="1"
                            x-model="importResetPassword"
                            class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-700"
                        />
                        <span class="text-[11px] text-slate-600">Reset ulang kata sandi akun guru lama ke tanggal lahir (YYYY-MM-DD)</span>
                    </label>
                </div>
            </div>

            {{-- Footer Aksi Modal --}}
            <div class="mt-4 flex items-center justify-end gap-2 border-t border-slate-200 pt-3">
                <template x-if="importState === 'idle' || importState === 'failed'">
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="closeImportModal()"
                            class="inline-flex min-h-[40px] items-center rounded-md border border-slate-300 bg-white px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="inline-flex min-h-[40px] items-center rounded-md bg-blue-700 px-4 py-2 text-xs font-medium text-white hover:bg-blue-800"
                        >
                            Mulai Import
                        </button>
                    </div>
                </template>

                <template x-if="importState === 'preparing' || importState === 'processing'">
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="cancelRealtimeImport()"
                            :disabled="importCancelRequested || importState === 'preparing'"
                            class="inline-flex min-h-[40px] items-center rounded-md border border-rose-300 bg-white px-3.5 py-2 text-xs font-medium text-rose-700 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <span x-text="importCancelRequested ? 'Menghentikan...' : 'Hentikan Proses'"></span>
                        </button>
                    </div>
                </template>

                <template x-if="importState === 'completed' || importState === 'cancelled'">
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="resetImportState(true)"
                            class="inline-flex min-h-[40px] items-center rounded-md border border-slate-300 bg-white px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
                        >
                            Import Berkas Lain
                        </button>
                        <button
                            type="button"
                            @click="closeImportModal()"
                            class="inline-flex min-h-[40px] items-center rounded-md bg-blue-700 px-4 py-2 text-xs font-medium text-white hover:bg-blue-800"
                        >
                            Selesai
                        </button>
                    </div>
                </template>
            </div>
        </form>
    </div>
</div>
