@props([
    'inputId' => 'user-avatar',
    'label' => 'Foto Profil',
    'isEdit' => false,
    'currentAvatarUrl' => null,
    'fallbackInitials' => 'TU',
    'noPhotoMessage' => 'Pilih foto terlebih dahulu.',
    'helperText' => 'Format yang didukung: JPG, PNG, atau WebP. Klik foto profil untuk menyesuaikan posisi & ukuran gambar.',
])

<div>
    <label for="{{ $inputId }}" class="mb-1.5 block text-sm font-medium text-slate-800">
        {{ $label }} <span class="font-normal text-slate-500">(opsional, maks. 2 MB)</span>
    </label>
    <div class="flex flex-wrap items-center gap-4">
        <button
            type="button"
            id="avatar-adjust-trigger"
            title="Klik untuk menyesuaikan foto profil"
            aria-label="Sesuaikan foto profil"
            class="group relative flex size-16 shrink-0 cursor-pointer items-center justify-center overflow-hidden rounded-full bg-blue-800 text-base font-semibold text-white ring-2 ring-blue-100 transition hover:ring-blue-400 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
        >
            <img
                id="avatar-preview-img"
                src="{{ $currentAvatarUrl ?? '' }}"
                alt="Preview foto profil"
                class="{{ $currentAvatarUrl ? '' : 'hidden ' }}size-full object-cover"
            />
            <span id="avatar-preview-fallback" class="{{ $currentAvatarUrl ? 'hidden' : '' }}">
                {{ $fallbackInitials }}
            </span>
            <span
                id="avatar-adjust-overlay"
                class="{{ $currentAvatarUrl ? '' : 'hidden ' }}absolute inset-0 flex items-center justify-center bg-slate-900/50 text-white opacity-0 transition-opacity duration-150 group-hover:opacity-100"
                aria-hidden="true"
            >
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 2v14a2 2 0 0 0 2 2h14" />
                    <path d="M18 22V8a2 2 0 0 0-2-2H2" />
                </svg>
            </span>
        </button>

        <div class="min-w-0 flex-1 space-y-2">
            <input
                id="{{ $inputId }}"
                name="avatar"
                type="file"
                accept="image/png,image/jpeg,image/webp"
                class="block w-full cursor-pointer rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-600 file:mr-3 file:cursor-pointer file:border-0 file:bg-blue-800 file:px-3.5 file:py-2 file:text-xs file:font-medium file:text-white hover:file:bg-blue-900"
            />
            <p class="text-xs text-slate-500">{{ $helperText }}</p>

            @if ($isEdit && $currentAvatarUrl)
                <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-slate-600">
                    <input id="remove-avatar-checkbox" type="checkbox" name="remove_avatar" value="1" class="rounded border-slate-300 text-blue-800 focus:ring-blue-800" />
                    <span>Hapus foto saat ini</span>
                </label>
            @endif
        </div>
    </div>
    <p id="avatar-client-error" class="mt-1.5 hidden text-xs text-red-600" role="alert"></p>
    @error('avatar')
        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>

<!-- Modal Penyesuaian Foto Profil -->
<div
    id="avatar-adjust-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="avatar-adjust-modal-title"
    class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
>
    <div id="avatar-adjust-dialog" class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-slate-200">
        <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-5 py-4">
            <div>
                <h2 id="avatar-adjust-modal-title" class="text-base font-semibold text-slate-900">Sesuaikan Foto Profil</h2>
                <p class="mt-0.5 text-xs text-slate-500">Geser foto atau atur zoom agar pas di bingkai lingkaran.</p>
            </div>
            <button
                type="button"
                id="avatar-modal-close"
                aria-label="Tutup"
                class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6 6 18" />
                    <path d="m6 6 12 12" />
                </svg>
            </button>
        </div>

        <div class="space-y-4 p-5">
            <div
                id="avatar-crop-stage"
                class="relative mx-auto size-64 cursor-grab overflow-hidden rounded-xl bg-slate-100 ring-1 ring-slate-200 select-none touch-none active:cursor-grabbing sm:size-72"
                style="background-image: linear-gradient(45deg, #e2e8f0 25%, transparent 25%), linear-gradient(-45deg, #e2e8f0 25%, transparent 25%), linear-gradient(45deg, transparent 75%, #e2e8f0 75%), linear-gradient(-45deg, transparent 75%, #e2e8f0 75%); background-size: 16px 16px; background-position: 0 0, 0 8px, 8px -8px, -8px 0;"
            >
                <canvas id="avatar-crop-canvas" class="block size-full"></canvas>
                <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                    <div
                        class="rounded-full border-2 border-white/95"
                        style="width: 84%; height: 84%; box-shadow: 0 0 0 9999px rgba(15, 23, 42, 0.55);"
                    ></div>
                </div>
            </div>

            <div class="space-y-3">
                <div class="flex items-center gap-2.5">
                    <button
                        type="button"
                        id="avatar-zoom-out"
                        aria-label="Perkecil zoom"
                        class="inline-flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-700 transition-colors hover:bg-slate-50"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14" /></svg>
                    </button>
                    <input
                        id="avatar-zoom-range"
                        type="range"
                        min="0.4"
                        max="3"
                        step="0.01"
                        value="1"
                        aria-label="Zoom foto"
                        class="h-2 w-full cursor-pointer accent-blue-800"
                    />
                    <button
                        type="button"
                        id="avatar-zoom-in"
                        aria-label="Perbesar zoom"
                        class="inline-flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-700 transition-colors hover:bg-slate-50"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14" /><path d="M12 5v14" /></svg>
                    </button>
                    <span id="avatar-zoom-label" class="w-11 shrink-0 text-right text-xs font-medium text-slate-600 tabular-nums">100%</span>
                </div>

                <div class="flex items-center justify-between gap-2">
                    <button
                        type="button"
                        id="avatar-rotate-btn"
                        class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50"
                    >
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8" /><path d="M21 3v5h-5" /></svg>
                        <span>Putar 90°</span>
                    </button>
                    <button
                        type="button"
                        id="avatar-reset-btn"
                        class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50"
                    >
                        <span>Reset Posisi</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 bg-slate-50 px-5 py-3.5">
            <button
                type="button"
                id="avatar-modal-cancel"
                class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
            >
                Batal
            </button>
            <button
                type="button"
                id="avatar-modal-apply"
                class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors hover:bg-blue-900"
            >
                Terapkan
            </button>
        </div>
    </div>
</div>

<script>
    (function () {
        const CIRCLE_RATIO = 0.84;
        const OUTPUT_SIZE = 512;
        const MAX_PNG_BYTES = 1800 * 1024;
        const NO_PHOTO_MSG = @js($noPhotoMessage);

        const fileInput = document.getElementById(@js($inputId));
        const triggerBtn = document.getElementById('avatar-adjust-trigger');
        const previewImg = document.getElementById('avatar-preview-img');
        const fallback = document.getElementById('avatar-preview-fallback');
        const overlay = document.getElementById('avatar-adjust-overlay');
        const clientError = document.getElementById('avatar-client-error');
        const removeCheckbox = document.getElementById('remove-avatar-checkbox');

        const modal = document.getElementById('avatar-adjust-modal');
        const dialog = document.getElementById('avatar-adjust-dialog');
        const stage = document.getElementById('avatar-crop-stage');
        const canvas = document.getElementById('avatar-crop-canvas');
        const zoomRange = document.getElementById('avatar-zoom-range');
        const zoomLabel = document.getElementById('avatar-zoom-label');
        const zoomOutBtn = document.getElementById('avatar-zoom-out');
        const zoomInBtn = document.getElementById('avatar-zoom-in');
        const rotateBtn = document.getElementById('avatar-rotate-btn');
        const resetBtn = document.getElementById('avatar-reset-btn');
        const closeBtn = document.getElementById('avatar-modal-close');
        const cancelBtn = document.getElementById('avatar-modal-cancel');
        const applyBtn = document.getElementById('avatar-modal-apply');

        const initialAvatarUrl = @js($currentAvatarUrl);
        let originalSrc = initialAvatarUrl || '';
        let originalFileName = 'avatar.png';
        let originalMime = initialAvatarUrl && /\.(jpe?g)(\?|$)/i.test(initialAvatarUrl) ? 'image/jpeg' : 'image/png';
        let previewObjectUrl = null;
        let hasUploadedFile = false;

        let appliedCrop = { normX: 0, normY: 0, zoom: 1, rotation: 0 };
        let workingCrop = { normX: 0, normY: 0, zoom: 1, rotation: 0 };
        let loadedImg = null;
        let isDragging = false;
        let dragStartX = 0;
        let dragStartY = 0;
        let startNormX = 0;
        let startNormY = 0;
        let minZoom = 0.4;

        function clearClientError() {
            if (!clientError) {
                return;
            }
            clientError.textContent = '';
            clientError.classList.add('hidden');
            triggerBtn?.classList.remove('ring-red-500');
            triggerBtn?.classList.add('ring-blue-100');
        }

        function showNoPhotoError() {
            if (clientError) {
                clientError.textContent = NO_PHOTO_MSG;
                clientError.classList.remove('hidden');
            }
            triggerBtn?.classList.remove('ring-blue-100');
            triggerBtn?.classList.add('ring-red-500');

            if (typeof window.showToast === 'function') {
                window.showToast('error', NO_PHOTO_MSG);
            }
        }

        function showPreview(src) {
            if (!previewImg) {
                return;
            }
            previewImg.src = src;
            previewImg.classList.remove('hidden');
            fallback?.classList.add('hidden');
            overlay?.classList.remove('hidden');
        }

        function showFallback() {
            if (!previewImg) {
                return;
            }
            previewImg.src = '';
            previewImg.classList.add('hidden');
            fallback?.classList.remove('hidden');
            overlay?.classList.add('hidden');
        }

        function hasActivePhoto() {
            if (hasUploadedFile && originalSrc) {
                return true;
            }
            if (initialAvatarUrl && !(removeCheckbox && removeCheckbox.checked)) {
                return true;
            }
            return false;
        }

        function getRotatedDimensions(img, rotation) {
            const swap = Math.abs(rotation) % 180 === 90;
            return {
                width: swap ? img.naturalHeight : img.naturalWidth,
                height: swap ? img.naturalWidth : img.naturalHeight,
            };
        }

        function computeMinZoom(img, rotation) {
            const dims = getRotatedDimensions(img, rotation);
            const cover = Math.max(1 / dims.width, 1 / dims.height);
            const contain = Math.min(1 / dims.width, 1 / dims.height);
            return Math.max(0.2, Math.min(0.5, Number(((contain / cover) * 0.85).toFixed(2))));
        }

        function updateZoomUI() {
            if (zoomRange) {
                zoomRange.min = String(minZoom);
                zoomRange.value = String(workingCrop.zoom);
            }
            if (zoomLabel) {
                zoomLabel.textContent = Math.round(workingCrop.zoom * 100) + '%';
            }
        }

        function drawPreviewCanvas() {
            if (!canvas || !stage || !loadedImg) {
                return;
            }

            const stageSize = stage.clientWidth || 288;
            const dpr = window.devicePixelRatio || 1;
            canvas.width = Math.round(stageSize * dpr);
            canvas.height = Math.round(stageSize * dpr);

            const ctx = canvas.getContext('2d');
            if (!ctx) {
                return;
            }

            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            ctx.clearRect(0, 0, stageSize, stageSize);

            const circleDiameter = stageSize * CIRCLE_RATIO;
            const dims = getRotatedDimensions(loadedImg, workingCrop.rotation);
            const baseScale = Math.max(circleDiameter / dims.width, circleDiameter / dims.height);
            const scale = baseScale * workingCrop.zoom;

            ctx.save();
            ctx.translate(
                stageSize / 2 + workingCrop.normX * circleDiameter,
                stageSize / 2 + workingCrop.normY * circleDiameter
            );
            ctx.rotate((workingCrop.rotation * Math.PI) / 180);
            ctx.drawImage(
                loadedImg,
                (-loadedImg.naturalWidth * scale) / 2,
                (-loadedImg.naturalHeight * scale) / 2,
                loadedImg.naturalWidth * scale,
                loadedImg.naturalHeight * scale
            );
            ctx.restore();
        }

        function openModal() {
            if (!modal || !originalSrc) {
                return;
            }

            const img = new Image();
            if (/^https?:\/\//i.test(originalSrc)) {
                img.crossOrigin = 'anonymous';
            }
            img.onload = function () {
                loadedImg = img;
                workingCrop = { ...appliedCrop };
                minZoom = computeMinZoom(img, workingCrop.rotation);
                workingCrop.zoom = Math.max(minZoom, Math.min(3, workingCrop.zoom));

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.classList.add('overflow-hidden');
                updateZoomUI();
                requestAnimationFrame(drawPreviewCanvas);
            };
            img.onerror = function () {
                if (typeof window.showToast === 'function') {
                    window.showToast('error', 'Gagal memuat foto untuk disesuaikan.');
                }
            };
            img.src = originalSrc;
        }

        function closeModal() {
            if (!modal) {
                return;
            }
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
            isDragging = false;
        }

        function canvasToBlob(offscreen, mime, quality) {
            return new Promise(function (resolve) {
                offscreen.toBlob(resolve, mime, quality);
            });
        }

        async function applyCrop() {
            if (!loadedImg) {
                return;
            }

            const offscreen = document.createElement('canvas');
            offscreen.width = OUTPUT_SIZE;
            offscreen.height = OUTPUT_SIZE;

            const ctx = offscreen.getContext('2d');
            if (!ctx) {
                return;
            }

            const dims = getRotatedDimensions(loadedImg, workingCrop.rotation);
            const baseScale = Math.max(OUTPUT_SIZE / dims.width, OUTPUT_SIZE / dims.height);
            const scale = baseScale * workingCrop.zoom;

            if (originalMime === 'image/jpeg') {
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, OUTPUT_SIZE, OUTPUT_SIZE);
            }

            ctx.save();
            ctx.translate(
                OUTPUT_SIZE / 2 + workingCrop.normX * OUTPUT_SIZE,
                OUTPUT_SIZE / 2 + workingCrop.normY * OUTPUT_SIZE
            );
            ctx.rotate((workingCrop.rotation * Math.PI) / 180);
            ctx.drawImage(
                loadedImg,
                (-loadedImg.naturalWidth * scale) / 2,
                (-loadedImg.naturalHeight * scale) / 2,
                loadedImg.naturalWidth * scale,
                loadedImg.naturalHeight * scale
            );
            ctx.restore();

            let targetMime = originalMime === 'image/jpeg' ? 'image/jpeg' : 'image/png';
            let blob = await canvasToBlob(offscreen, targetMime, 0.92);

            if (blob && targetMime === 'image/png' && blob.size > MAX_PNG_BYTES) {
                const webpBlob = await canvasToBlob(offscreen, 'image/webp', 0.9);
                if (webpBlob && webpBlob.size <= MAX_PNG_BYTES) {
                    blob = webpBlob;
                    targetMime = 'image/webp';
                } else {
                    const jpgCanvas = document.createElement('canvas');
                    jpgCanvas.width = OUTPUT_SIZE;
                    jpgCanvas.height = OUTPUT_SIZE;
                    const jpgCtx = jpgCanvas.getContext('2d');
                    if (jpgCtx) {
                        jpgCtx.fillStyle = '#ffffff';
                        jpgCtx.fillRect(0, 0, OUTPUT_SIZE, OUTPUT_SIZE);
                        jpgCtx.drawImage(offscreen, 0, 0);
                        blob = await canvasToBlob(jpgCanvas, 'image/jpeg', 0.9);
                        targetMime = 'image/jpeg';
                    }
                }
            }

            if (!blob) {
                return;
            }

            const ext = targetMime === 'image/jpeg' ? 'jpg' : (targetMime === 'image/webp' ? 'webp' : 'png');
            const baseName = (originalFileName || 'avatar').replace(/\.[^.]+$/, '');
            const croppedFile = new File([blob], baseName + '.' + ext, { type: targetMime });

            if (fileInput && typeof DataTransfer !== 'undefined') {
                const dt = new DataTransfer();
                dt.items.add(croppedFile);
                fileInput.files = dt.files;
            }

            if (previewObjectUrl) {
                URL.revokeObjectURL(previewObjectUrl);
            }
            previewObjectUrl = URL.createObjectURL(blob);
            showPreview(previewObjectUrl);

            appliedCrop = { ...workingCrop };
            hasUploadedFile = true;
            if (removeCheckbox) {
                removeCheckbox.checked = false;
            }
            clearClientError();
            closeModal();
        }

        fileInput?.addEventListener('change', function (event) {
            const file = event.target.files?.[0];
            if (!file || !file.type.startsWith('image/')) {
                return;
            }

            const reader = new FileReader();
            reader.onload = function (e) {
                originalSrc = e.target.result;
                originalFileName = file.name || 'avatar.png';
                originalMime = file.type || 'image/png';
                appliedCrop = { normX: 0, normY: 0, zoom: 1, rotation: 0 };
                hasUploadedFile = true;

                if (removeCheckbox) {
                    removeCheckbox.checked = false;
                }
                clearClientError();
                showPreview(originalSrc);
            };
            reader.readAsDataURL(file);
        });

        removeCheckbox?.addEventListener('change', function () {
            if (this.checked) {
                hasUploadedFile = false;
                if (fileInput) {
                    fileInput.value = '';
                }
                showFallback();
            } else if (initialAvatarUrl) {
                originalSrc = initialAvatarUrl;
                appliedCrop = { normX: 0, normY: 0, zoom: 1, rotation: 0 };
                clearClientError();
                showPreview(initialAvatarUrl);
            }
        });

        triggerBtn?.addEventListener('click', function () {
            if (!hasActivePhoto()) {
                showNoPhotoError();
                return;
            }
            clearClientError();
            openModal();
        });

        stage?.addEventListener('pointerdown', function (event) {
            if (!loadedImg) {
                return;
            }
            isDragging = true;
            dragStartX = event.clientX;
            dragStartY = event.clientY;
            startNormX = workingCrop.normX;
            startNormY = workingCrop.normY;
            stage.setPointerCapture(event.pointerId);
        });

        stage?.addEventListener('pointermove', function (event) {
            if (!isDragging || !stage) {
                return;
            }
            const stageSize = stage.clientWidth || 288;
            const circleDiameter = stageSize * CIRCLE_RATIO;
            workingCrop.normX = startNormX + (event.clientX - dragStartX) / circleDiameter;
            workingCrop.normY = startNormY + (event.clientY - dragStartY) / circleDiameter;
            drawPreviewCanvas();
        });

        function stopDragging(event) {
            if (!isDragging) {
                return;
            }
            isDragging = false;
            if (event && stage?.hasPointerCapture?.(event.pointerId)) {
                stage.releasePointerCapture(event.pointerId);
            }
        }

        stage?.addEventListener('pointerup', stopDragging);
        stage?.addEventListener('pointercancel', stopDragging);

        stage?.addEventListener('wheel', function (event) {
            event.preventDefault();
            const delta = event.deltaY < 0 ? 0.08 : -0.08;
            workingCrop.zoom = Math.max(minZoom, Math.min(3, Number((workingCrop.zoom + delta).toFixed(2))));
            updateZoomUI();
            drawPreviewCanvas();
        }, { passive: false });

        zoomRange?.addEventListener('input', function () {
            workingCrop.zoom = Math.max(minZoom, Math.min(3, parseFloat(this.value) || 1));
            updateZoomUI();
            drawPreviewCanvas();
        });

        zoomOutBtn?.addEventListener('click', function () {
            workingCrop.zoom = Math.max(minZoom, Number((workingCrop.zoom - 0.1).toFixed(2)));
            updateZoomUI();
            drawPreviewCanvas();
        });

        zoomInBtn?.addEventListener('click', function () {
            workingCrop.zoom = Math.min(3, Number((workingCrop.zoom + 0.1).toFixed(2)));
            updateZoomUI();
            drawPreviewCanvas();
        });

        rotateBtn?.addEventListener('click', function () {
            if (!loadedImg) {
                return;
            }
            workingCrop.rotation = (workingCrop.rotation + 90) % 360;
            minZoom = computeMinZoom(loadedImg, workingCrop.rotation);
            workingCrop.zoom = Math.max(minZoom, workingCrop.zoom);
            updateZoomUI();
            drawPreviewCanvas();
        });

        resetBtn?.addEventListener('click', function () {
            if (!loadedImg) {
                return;
            }
            workingCrop = { normX: 0, normY: 0, zoom: 1, rotation: 0 };
            minZoom = computeMinZoom(loadedImg, 0);
            updateZoomUI();
            drawPreviewCanvas();
        });

        closeBtn?.addEventListener('click', closeModal);
        cancelBtn?.addEventListener('click', closeModal);
        applyBtn?.addEventListener('click', applyCrop);

        modal?.addEventListener('click', function (event) {
            if (dialog && !dialog.contains(event.target)) {
                closeModal();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                closeModal();
            }
        });
    })();
</script>

