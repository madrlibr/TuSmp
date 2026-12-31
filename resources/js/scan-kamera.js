/**
 * Live QR scanner for the attendance page.
 *
 * Uses the native BarcodeDetector when available and falls back to ZXing.
 * The mirror toggle only flips the CSS preview, never the frames sent to the
 * decoder, so a flipped preview does not change what the scanner reads.
 */
export function initScanKamera(options) {
    const {
        video,
        kodeInput,
        jenisSelect,
        submitForm,
        mirrorButton,
        gantiButton,
        statusElement,
    } = options;

    let stream = null;
    let controls = null;
    let loopAktif = false;
    let facingMode = 'environment';
    let mirror = false;
    let selesai = false;

    function pesan(teks, error = false) {
        if (! statusElement) {
            return;
        }

        statusElement.textContent = teks;
        statusElement.classList.toggle('text-red-600', error);
        statusElement.classList.toggle('text-emerald-700', ! error);
    }

    async function hentikan() {
        loopAktif = false;

        if (controls) {
            try {
                controls.stop();
            } catch (e) {
                // Controls may already be stopped when a QR was just decoded.
            }
            controls = null;
        }

        if (stream) {
            stream.getTracks().forEach((track) => track.stop());
            stream = null;
        }

        if (video) {
            video.srcObject = null;
        }
    }

    function mulaiNative() {
        const detector = new window.BarcodeDetector({ formats: ['qr_code'] });
        loopAktif = true;

        const loop = async () => {
            if (! loopAktif || selesai) {
                return;
            }

            try {
                const hasil = await detector.detect(video);

                if (hasil.length > 0) {
                    terdeteksi(hasil[0].rawValue);
                    return;
                }
            } catch (e) {
                // A frame can be unreadable while the camera is starting.
            }

            window.requestAnimationFrame(loop);
        };

        loop();
    }

    async function mulaiZxing() {
        try {
            // Loaded only on browsers without BarcodeDetector to keep the initial bundle small.
            const { BrowserQRCodeReader } = await import('@zxing/browser');
            const reader = new BrowserQRCodeReader();
            controls = await reader.decodeFromVideoElement(video, (result) => {
                if (result) {
                    terdeteksi(result.getText());
                }
            });
        } catch (e) {
            pesan('Pemindai QR gagal dimulai. Silakan isi kode QR secara manual.', true);
        }
    }

    async function mulai() {
        await hentikan();

        if (! navigator.mediaDevices || ! navigator.mediaDevices.getUserMedia) {
            pesan('Kamera tidak tersedia pada browser ini. Silakan isi kode QR secara manual.', true);
            return;
        }

        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode },
                audio: false,
            });
        } catch (e) {
            pesan('Izin kamera ditolak. Silakan isi kode QR secara manual.', true);
            return;
        }

        video.srcObject = stream;

        try {
            await video.play();
        } catch (e) {
            pesan('Kamera tidak dapat diputar. Silakan isi kode QR secara manual.', true);
            return;
        }

        pesan('Arahkan kamera ke QR kartu.', false);

        if ('BarcodeDetector' in window) {
            mulaiNative();
        } else {
            await mulaiZxing();
        }
    }

    function pilihJenis(nilai) {
        if (jenisSelect instanceof HTMLSelectElement) {
            jenisSelect.value = nilai;

            return;
        }

        document.querySelectorAll('input[name="jenis"]').forEach(function (radio) {
            radio.checked = radio.value === nilai;
        });
    }

    function terdeteksi(nilai) {
        if (selesai || ! nilai) {
            return;
        }

        selesai = true;
        kodeInput.value = nilai;

        if (nilai.startsWith('K:')) {
            pilihJenis('guru');
        } else if (nilai.startsWith('R:')) {
            pilihJenis('tendik');
        } else if (nilai.startsWith('S:')) {
            pilihJenis('siswa');
        }

        pesan('QR terbaca. Mengirim absensi...', false);
        hentikan().then(() => submitForm());
    }

    mirrorButton?.addEventListener('click', () => {
        mirror = ! mirror;
        video.style.transform = mirror ? 'scaleX(-1)' : '';
        mirrorButton.setAttribute('aria-pressed', String(mirror));

        const label = mirrorButton.querySelector('[data-mirror-label]');

        if (label) {
            label.textContent = mirror ? 'Unmirror' : 'Mirror';
        }
    });

    gantiButton?.addEventListener('click', () => {
        facingMode = facingMode === 'environment' ? 'user' : 'environment';
        mulai();
    });

    window.addEventListener('beforeunload', () => {
        hentikan();
    });

    mulai();

    return { mulai, hentikan };
}
