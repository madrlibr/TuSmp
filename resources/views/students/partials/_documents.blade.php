@php
    $docMetadata = $documentTypes->mapWithKeys(function ($doc) use ($submissionsByDocId) {
        return [
            $doc->id => [
                'id' => $doc->id,
                'name' => $doc->name,
                'description' => $doc->description ?: 'Unggah file berformat PDF, JPG, JPEG, PNG, atau WebP yang terbaca jelas.',
                'max_size_mb' => (float) $doc->max_size_mb,
                'formatted_max' => $doc->formattedMaxSize(),
                'is_required' => (bool) $doc->is_required,
                'uploaded' => $submissionsByDocId->has($doc->id),
            ],
        ];
    });
@endphp

<div class="space-y-6">
    <!-- Ringkasan Progres Berkas -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80">
            <p class="text-xs font-medium text-slate-500">Berkas Wajib Terkirim</p>
            <p class="mt-1 text-2xl font-semibold text-slate-900 tabular-nums">
                {{ $requiredUploadedCount }} <span class="text-sm font-normal text-slate-500">/ {{ $requiredTotal }}</span>
            </p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80">
            <p class="text-xs font-medium text-slate-500">Total Berkas Diunggah</p>
            <p class="mt-1 text-2xl font-semibold text-slate-900 tabular-nums">
                {{ $totalUploadedCount }} <span class="text-sm font-normal text-slate-500">/ {{ $documentTypes->count() }}</span>
            </p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80">
            <p class="text-xs font-medium text-slate-500">Status Kelengkapan Wajib</p>
            <p class="mt-1.5">
                @if ($requiredTotal > 0 && $requiredUploadedCount >= $requiredTotal)
                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                        Lengkap
                    </span>
                @elseif ($requiredTotal === 0)
                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700 ring-1 ring-inset ring-slate-600/20">
                        Belum ada syarat wajib
                    </span>
                @else
                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20">
                        Belum Lengkap ({{ $requiredTotal - $requiredUploadedCount }} kurang)
                    </span>
                @endif
            </p>
        </div>
    </div>

    <!-- Form Upload Berkas + Live Preview -->
    <section class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
        <div class="mb-5 border-b border-slate-200 pb-3.5">
            <h2 class="text-base font-semibold text-slate-900">Upload Berkas Siswa</h2>
            <p class="mt-0.5 text-xs text-slate-500">Pilih jenis berkas (seperti KK, KTP Ayah/Ibu, Pas Foto, Akta) lalu pilih file untuk melihat preview sebelum dikirim.</p>
        </div>

        @if ($documentTypes->isEmpty())
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                Belum ada jenis dokumen yang dikonfigurasi oleh admin pada menu <strong>Document Siswa</strong>.
            </div>
        @else
            <form method="POST" action="{{ $uploadAction }}" enctype="multipart/form-data" class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                @csrf
                @foreach ($hiddenFilterInputs ?? [] as $filterKey => $filterValue)
                    <input type="hidden" name="{{ $filterKey }}" value="{{ $filterValue }}">
                @endforeach

                <div class="space-y-4 lg:col-span-6">
                    <div>
                        <label for="upload-document-type" class="mb-1.5 block text-sm font-medium text-slate-800">
                            Pilih Jenis Berkas <span class="text-red-600">*</span>
                        </label>
                        <select
                            id="upload-document-type"
                            name="student_document_id"
                            required
                            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        >
                            <option value="">-- Pilih jenis berkas (KK, KTP, Pas Foto, dll) --</option>
                            @foreach ($documentTypes as $docType)
                                @php
                                    $alreadyUploaded = $submissionsByDocId->has($docType->id);
                                @endphp
                                <option
                                    value="{{ $docType->id }}"
                                    @selected((string) old('student_document_id') === (string) $docType->id)
                                >
                                    {{ $docType->name }} ({{ $docType->is_required ? 'Wajib' : 'Opsional' }} · Maks. {{ $docType->formattedMaxSize() }}){{ $alreadyUploaded ? ' ✓ Sudah ada' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('student_document_id')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div id="selected-doc-info" class="hidden rounded-lg border border-blue-100 bg-blue-50/70 p-3 text-xs text-slate-700">
                        <div class="flex flex-wrap items-center gap-2">
                            <span id="selected-doc-badge" class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold"></span>
                            <span id="selected-doc-limit" class="font-medium text-slate-800"></span>
                            <span id="selected-doc-status" class="text-emerald-700 font-medium hidden">· Mengunggah ulang akan menggantikan file lama</span>
                        </div>
                        <p id="selected-doc-desc" class="mt-1.5 text-slate-600"></p>
                    </div>

                    <div>
                        <label for="upload-document-file" class="mb-1.5 block text-sm font-medium text-slate-800">
                            File Berkas <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="upload-document-file"
                            name="file"
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp"
                            required
                            class="block w-full cursor-pointer rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-600 file:mr-3 file:cursor-pointer file:border-0 file:bg-blue-800 file:px-3.5 file:py-2.5 file:text-xs file:font-medium file:text-white hover:file:bg-blue-900"
                        />
                        <p class="mt-1.5 text-xs text-slate-500">Format yang didukung: PDF, JPG, JPEG, PNG, atau WebP.</p>
                        <p id="upload-client-size-error" class="mt-1.5 hidden text-xs font-medium text-red-600" role="alert"></p>
                        @error('file')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="submit"
                            id="upload-submit-btn"
                            class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-lg bg-blue-800 px-5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="17 8 12 3 7 8" /><line x1="12" x2="12" y1="3" y2="15" /></svg>
                            <span>Upload Berkas</span>
                        </button>
                    </div>
                </div>

                <!-- Live Preview Box -->
                <div class="lg:col-span-6">
                    <div class="flex h-full flex-col rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4">
                        <div class="mb-2.5 flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-600">Preview Berkas</span>
                            <span id="live-preview-meta" class="text-[11px] font-medium text-slate-500 tabular-nums">Belum ada file dipilih</span>
                        </div>

                        <div id="live-preview-empty" class="flex min-h-56 flex-1 flex-col items-center justify-center rounded-lg bg-white p-6 text-center ring-1 ring-slate-200/80">
                            <svg class="size-10 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" /><path d="M14 2v4a2 2 0 0 0 2 2h4" /><circle cx="10" cy="13" r="2" /><path d="m20 17-1.1-1.1a2 2 0 0 0-2.81.01L10 22" /></svg>
                            <p class="mt-2 text-xs font-medium text-slate-600">Pilih file gambar atau PDF untuk melihat preview di sini</p>
                            <p class="mt-0.5 text-[11px] text-slate-400">Preview tampil otomatis sebelum berkas diunggah.</p>
                        </div>

                        <div id="live-preview-image-wrap" class="hidden min-h-56 flex-1 items-center justify-center overflow-hidden rounded-lg bg-white p-2 ring-1 ring-slate-200">
                            <img id="live-preview-image" src="" alt="Preview berkas" class="max-h-72 w-full rounded object-contain" />
                        </div>

                        <div id="live-preview-pdf-wrap" class="hidden min-h-64 flex-1 overflow-hidden rounded-lg bg-white ring-1 ring-slate-200">
                            <iframe id="live-preview-pdf" src="" title="Preview PDF berkas" class="h-72 w-full border-0"></iframe>
                        </div>
                    </div>
                </div>
            </form>
        @endif
    </section>

    <!-- Daftar & Status Seluruh Berkas -->
    <section class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-semibold text-slate-900">Daftar Berkas Siswa</h2>
            <p class="mt-0.5 text-xs text-slate-500">Status kelengkapan berkas wajib maupun opsional beserta pratinjau file yang sudah dikirim.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                    <tr>
                        <th scope="col" class="py-3 pr-4 pl-5">#</th>
                        <th scope="col" class="px-4 py-3">Jenis Berkas</th>
                        <th scope="col" class="px-4 py-3">Sifat</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3">File Terunggah</th>
                        <th scope="col" class="py-3 pr-5 pl-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($documentTypes as $docType)
                        @php
                            $submission = $submissionsByDocId->get($docType->id);
                            $hasStoredFile = $submission && $submission->file_path;
                            $fileUrl = $submission ? route($fileRouteName, array_merge($fileRouteParams ?? [], ['submission' => $submission])) : null;
                        @endphp
                        <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                            <td class="py-3 pr-4 pl-5 text-slate-500 tabular-nums">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3 whitespace-normal">
                                <div class="font-medium text-slate-900">{{ $docType->name }}</div>
                                <div class="text-xs text-slate-500">Maks. {{ $docType->formattedMaxSize() }}</div>
                            </td>
                            <td class="px-4 py-3">
                                @if ($docType->is_required)
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20">Wajib</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700 ring-1 ring-inset ring-slate-600/20">Opsional</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($submission)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                        Sudah Diunggah
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                        Belum Diunggah
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-normal">
                                @if ($submission)
                                    <div class="text-xs font-medium text-slate-800">
                                        {{ $submission->original_name ?: 'File tersimpan' }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 tabular-nums">
                                        {{ $submission->formattedSize() }} · {{ $submission->submitted_at?->format('d M Y H:i') ?? '-' }}
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3 pr-5 pl-4 text-right">
                                @if ($submission)
                                    <div class="inline-flex items-center gap-1.5">
                                        @if ($hasStoredFile)
                                            <button
                                                type="button"
                                                class="stored-preview-btn inline-flex h-8 cursor-pointer items-center rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800"
                                                data-file-url="{{ $fileUrl }}"
                                                data-file-name="{{ $docType->name }}"
                                                data-file-mime="{{ $submission->mime_type ?? '' }}"
                                            >
                                                Preview
                                            </button>
                                            <a
                                                href="{{ $fileUrl }}?download=1"
                                                class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50"
                                            >
                                                Unduh
                                            </a>
                                        @endif

                                        <form
                                            method="POST"
                                            action="{{ route($deleteRouteName, array_merge($fileRouteParams ?? [], ['submission' => $submission])) }}"
                                            class="inline delete-submission-form"
                                            data-doc-name="{{ $docType->name }}"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            @foreach ($hiddenFilterInputs ?? [] as $filterKey => $filterValue)
                                                <input type="hidden" name="{{ $filterKey }}" value="{{ $filterValue }}">
                                            @endforeach
                                            <button
                                                type="submit"
                                                class="inline-flex h-8 cursor-pointer items-center rounded-md border border-red-200 bg-white px-2.5 text-xs font-medium text-red-600 transition-colors hover:bg-red-50"
                                            >
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <button
                                        type="button"
                                        data-select-doc-id="{{ $docType->id }}"
                                        class="quick-select-doc-btn inline-flex h-8 cursor-pointer items-center rounded-md border border-blue-200 bg-blue-50 px-2.5 text-xs font-medium text-blue-800 transition-colors hover:bg-blue-100"
                                    >
                                        Pilih &amp; Upload
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">
                                Belum ada jenis berkas siswa yang terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<!-- Modal Preview File Terunggah -->
<div
    id="stored-doc-preview-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="stored-doc-preview-title"
    class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-900/70 p-4 backdrop-blur-xs"
>
    <div id="stored-doc-preview-dialog" class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-slate-200">
        <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-3.5">
            <h3 id="stored-doc-preview-title" class="truncate text-base font-semibold text-slate-900">Preview Berkas</h3>
            <button
                type="button"
                id="stored-doc-preview-close"
                aria-label="Tutup preview"
                class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18" /><path d="m6 6 12 12" /></svg>
            </button>
        </div>
        <div class="flex-1 overflow-auto bg-slate-100 p-4">
            <img id="stored-doc-preview-img" src="" alt="Preview berkas" class="mx-auto hidden max-h-[70vh] rounded-lg object-contain shadow-xs" />
            <iframe id="stored-doc-preview-pdf" src="" title="Preview PDF" class="hidden h-[70vh] w-full rounded-lg border-0 bg-white"></iframe>
        </div>
    </div>
</div>

<script>
    (function () {
        const docMetadata = @js($docMetadata);
        const typeSelect = document.getElementById('upload-document-type');
        const fileInput = document.getElementById('upload-document-file');
        const infoBox = document.getElementById('selected-doc-info');
        const badgeEl = document.getElementById('selected-doc-badge');
        const limitEl = document.getElementById('selected-doc-limit');
        const statusEl = document.getElementById('selected-doc-status');
        const descEl = document.getElementById('selected-doc-desc');
        const sizeErrorEl = document.getElementById('upload-client-size-error');
        const submitBtn = document.getElementById('upload-submit-btn');

        const previewMeta = document.getElementById('live-preview-meta');
        const previewEmpty = document.getElementById('live-preview-empty');
        const previewImgWrap = document.getElementById('live-preview-image-wrap');
        const previewImg = document.getElementById('live-preview-image');
        const previewPdfWrap = document.getElementById('live-preview-pdf-wrap');
        const previewPdf = document.getElementById('live-preview-pdf');

        let currentObjectUrl = null;

        function clearObjectUrl() {
            if (currentObjectUrl) {
                URL.revokeObjectURL(currentObjectUrl);
                currentObjectUrl = null;
            }
        }

        function formatFileSize(bytes) {
            if (bytes >= 1024 * 1024) {
                return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
            }
            return Math.max(1, Math.round(bytes / 1024)) + ' KB';
        }

        function validateSelectedFileSize() {
            const file = fileInput?.files?.[0];
            const selectedId = typeSelect?.value;
            const meta = selectedId ? docMetadata[selectedId] : null;

            if (!sizeErrorEl || !submitBtn) {
                return;
            }

            if (file && meta && file.size > meta.max_size_mb * 1024 * 1024) {
                sizeErrorEl.textContent = 'Ukuran file (' + formatFileSize(file.size) + ') melebihi batas maksimal ' + meta.formatted_max + ' untuk ' + meta.name + '.';
                sizeErrorEl.classList.remove('hidden');
                submitBtn.disabled = true;
            } else {
                sizeErrorEl.textContent = '';
                sizeErrorEl.classList.add('hidden');
                submitBtn.disabled = false;
            }
        }

        function updateSelectedDocInfo() {
            const selectedId = typeSelect?.value;
            const meta = selectedId ? docMetadata[selectedId] : null;

            if (!infoBox || !meta) {
                infoBox?.classList.add('hidden');
                validateSelectedFileSize();
                return;
            }

            infoBox.classList.remove('hidden');
            if (badgeEl) {
                badgeEl.textContent = meta.is_required ? 'Wajib' : 'Opsional';
                badgeEl.className = meta.is_required
                    ? 'inline-flex items-center rounded-full bg-blue-800 px-2 py-0.5 text-[11px] font-semibold text-white'
                    : 'inline-flex items-center rounded-full bg-slate-200 px-2 py-0.5 text-[11px] font-semibold text-slate-700';
            }
            if (limitEl) {
                limitEl.textContent = 'Batas maksimal: ' + meta.formatted_max;
            }
            if (statusEl) {
                statusEl.classList.toggle('hidden', !meta.uploaded);
            }
            if (descEl) {
                descEl.textContent = meta.description;
            }

            validateSelectedFileSize();
        }

        function renderLivePreview() {
            const file = fileInput?.files?.[0];
            clearObjectUrl();

            previewImgWrap?.classList.add('hidden');
            previewImgWrap?.classList.remove('flex');
            previewPdfWrap?.classList.add('hidden');

            if (!file) {
                previewEmpty?.classList.remove('hidden');
                if (previewMeta) {
                    previewMeta.textContent = 'Belum ada file dipilih';
                }
                validateSelectedFileSize();
                return;
            }

            previewEmpty?.classList.add('hidden');
            if (previewMeta) {
                previewMeta.textContent = file.name + ' (' + formatFileSize(file.size) + ')';
            }

            currentObjectUrl = URL.createObjectURL(file);

            if (file.type === 'application/pdf' || /\.pdf$/i.test(file.name)) {
                if (previewPdf) {
                    previewPdf.src = currentObjectUrl;
                }
                previewPdfWrap?.classList.remove('hidden');
            } else if (file.type.startsWith('image/')) {
                if (previewImg) {
                    previewImg.src = currentObjectUrl;
                }
                previewImgWrap?.classList.remove('hidden');
                previewImgWrap?.classList.add('flex');
            } else {
                previewEmpty?.classList.remove('hidden');
            }

            validateSelectedFileSize();
        }

        typeSelect?.addEventListener('change', updateSelectedDocInfo);
        fileInput?.addEventListener('change', renderLivePreview);

        document.querySelectorAll('.quick-select-doc-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const docId = btn.getAttribute('data-select-doc-id');
                if (typeSelect && docId) {
                    typeSelect.value = docId;
                    updateSelectedDocInfo();
                    typeSelect.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    fileInput?.focus();
                }
            });
        });

        updateSelectedDocInfo();

        // Modal Preview untuk file yang sudah terunggah
        const modal = document.getElementById('stored-doc-preview-modal');
        const dialog = document.getElementById('stored-doc-preview-dialog');
        const titleEl = document.getElementById('stored-doc-preview-title');
        const modalImg = document.getElementById('stored-doc-preview-img');
        const modalPdf = document.getElementById('stored-doc-preview-pdf');
        const closeBtn = document.getElementById('stored-doc-preview-close');

        function closeStoredPreview() {
            modal?.classList.add('hidden');
            modal?.classList.remove('flex');
            if (modalImg) modalImg.src = '';
            if (modalPdf) modalPdf.src = '';
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('.stored-preview-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const url = btn.getAttribute('data-file-url') || '';
                const name = btn.getAttribute('data-file-name') || 'Preview Berkas';
                const mime = btn.getAttribute('data-file-mime') || '';

                if (!url || !modal) return;
                if (titleEl) titleEl.textContent = 'Preview: ' + name;

                modalImg?.classList.add('hidden');
                modalPdf?.classList.add('hidden');

                if (mime === 'application/pdf') {
                    if (modalPdf) modalPdf.src = url;
                    modalPdf?.classList.remove('hidden');
                } else {
                    if (modalImg) modalImg.src = url;
                    modalImg?.classList.remove('hidden');
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.classList.add('overflow-hidden');
            });
        });

        closeBtn?.addEventListener('click', closeStoredPreview);
        modal?.addEventListener('click', function (event) {
            if (dialog && !dialog.contains(event.target)) {
                closeStoredPreview();
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                closeStoredPreview();
            }
        });

        document.querySelectorAll('.delete-submission-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                const docName = form.getAttribute('data-doc-name') || 'berkas ini';

                if (typeof window.Swal === 'function') {
                    window.Swal.fire({
                        title: 'Hapus berkas?',
                        text: 'File ' + docName + ' akan dihapus permanen.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc2626',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, hapus',
                        cancelButtonText: 'Batal',
                        reverseButtons: true,
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                } else if (window.confirm('Hapus berkas ' + docName + '?')) {
                    form.submit();
                }
            });
        });
    })();
</script>

