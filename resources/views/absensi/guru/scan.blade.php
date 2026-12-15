<x-app-layout>
    <x-slot name="breadcrumb">Scan Absensi</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Scan Absensi</h1>
            <p class="mt-1 text-sm text-slate-600">Catat kehadiran siswa lewat QR atau absenkan diri sendiri sebagai guru.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-4">
        @if ($pengaturan)
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700">
                <div>
                    <p class="font-medium text-slate-900">Lokasi sekolah</p>
                    <p class="mt-1 tabular-nums">{{ $pengaturan->sekolah_latitude }}, {{ $pengaturan->sekolah_longitude }}</p>
                    <p class="mt-1">Radius izin scan: <span class="font-medium tabular-nums">{{ $pengaturan->radius_izin_scan }} meter</span></p>
                </div>
                @if (Auth::user()->hasRole('admin'))
                    <a
                        href="{{ route('admin.pengaturan-lokasi.index') }}"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-blue-800 transition-colors duration-150 hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                        Ubah Lokasi
                    </a>
                @endif
            </div>
        @else
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="alert">
                Pengaturan lokasi sekolah belum tersedia. Hubungi admin sebelum melakukan scan.
            </div>
        @endif

        <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <div class="bg-slate-900">
                <video id="scan-video" class="aspect-video w-full object-cover" playsinline muted autoplay aria-label="Pratinjau kamera untuk memindai QR"></video>
            </div>
            <div class="flex flex-col gap-3 border-t border-slate-200 p-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        id="scan-mirror"
                        aria-pressed="false"
                        class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v18"/><path d="M8 7 4 12l4 5"/><path d="m16 7 4 5-4 5"/></svg>
                        <span data-mirror-label>Mirror</span>
                    </button>
                    <button
                        type="button"
                        id="scan-ganti-kamera"
                        class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8a2 2 0 0 1 2-2h2l1-2h8l1 2h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/><circle cx="12" cy="12" r="3.5"/></svg>
                        <span>Ganti Kamera</span>
                    </button>
                </div>
                <p id="scan-kamera-status" role="status" class="text-xs text-slate-600">Menyiapkan kamera...</p>
            </div>
        </div>

        <p class="text-xs text-slate-500">Toggle mirror hanya membalik tampilan pratinjau, tidak mengubah hasil pembacaan QR.</p>

        <form
            id="scan-form"
            method="POST"
            action="{{ route('absensi.scan.store') }}"
            class="space-y-4 rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80"
        >
            @csrf

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <fieldset>
                <legend class="mb-1.5 text-sm font-medium text-slate-800">Jenis Absensi</legend>
                <div class="grid grid-cols-2 gap-3">
                    <label class="relative flex min-h-14 cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-3.5 transition-colors duration-150 hover:bg-white has-[:checked]:border-blue-800 has-[:checked]:bg-blue-50 focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-blue-800">
                        <input type="radio" name="jenis" value="siswa" checked class="size-4 shrink-0 accent-blue-800">
                        <svg class="size-4 shrink-0 text-blue-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.128a4 4 0 0 1 0 7.744"/></svg>
                        <span class="text-sm font-medium text-slate-800">Siswa</span>
                    </label>
                    <label class="relative flex min-h-14 cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-3.5 transition-colors duration-150 hover:bg-white has-[:checked]:border-blue-800 has-[:checked]:bg-blue-50 focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-blue-800">
                        <input type="radio" name="jenis" value="guru" class="size-4 shrink-0 accent-blue-800">
                        <svg class="size-4 shrink-0 text-blue-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                        <span class="text-sm font-medium text-slate-800">Guru</span>
                    </label>
                </div>
            </fieldset>

            <fieldset>
                <legend class="mb-1.5 text-sm font-medium text-slate-800">Mode Scan</legend>
                <div class="grid grid-cols-2 gap-3">
                    <label class="relative flex min-h-14 cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-3.5 transition-colors duration-150 hover:bg-white has-[:checked]:border-blue-800 has-[:checked]:bg-blue-50 focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-blue-800">
                        <input type="radio" name="mode" value="masuk" checked class="size-4 shrink-0 accent-blue-800">
                        <svg class="size-4 shrink-0 text-blue-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 4h2a3 3 0 0 1 3 3v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a3 3 0 0 1 3-3h2"/><path d="m9 12 2 2 4-4"/></svg>
                        <span class="text-sm font-medium text-slate-800">Masuk</span>
                    </label>
                    <label class="relative flex min-h-14 cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-3.5 transition-colors duration-150 hover:bg-white has-[:checked]:border-blue-800 has-[:checked]:bg-blue-50 focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-blue-800">
                        <input type="radio" name="mode" value="pulang" class="size-4 shrink-0 accent-blue-800">
                        <svg class="size-4 shrink-0 text-blue-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H6a2 2 0 0 1-2-2V7a3 3 0 0 1 3-3h2"/><path d="m15 12-2 2-4-4"/><path d="M15 3h-2a3 3 0 0 0-3 3v11a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1"/></svg>
                        <span class="text-sm font-medium text-slate-800">Pulang</span>
                    </label>
                </div>
            </fieldset>

            <div>
                <label for="scan-kode" class="mb-1.5 block text-sm font-medium text-slate-800">Kode QR</label>
                <input
                    id="scan-kode"
                    name="kode_qr"
                    type="text"
                    required
                    autocomplete="off"
                    placeholder="S:0135482910 atau G:12"
                    class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                />
                <p class="mt-1 text-xs text-slate-500">Siswa: S:&lt;NISN&gt;. Guru: G:&lt;ID user&gt;. Kartu lama mengikuti pola yang sudah dikonfigurasi.</p>
            </div>

            <div class="space-y-3 rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-sm font-medium text-slate-900">Lokasi scan</p>
                    <button
                        type="button"
                        id="scan-gunakan-gps"
                        class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3.5"/><path d="M12 2v3"/><path d="M12 19v3"/><path d="M2 12h3"/><path d="M19 12h3"/></svg>
                        <span>Gunakan GPS</span>
                    </button>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="scan-latitude" class="mb-1.5 block text-sm font-medium text-slate-800">Latitude</label>
                        <input
                            id="scan-latitude"
                            name="latitude"
                            type="number"
                            step="any"
                            placeholder="-6.8312345"
                            class="block h-11 w-full rounded-lg border-0 bg-white px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        />
                    </div>
                    <div>
                        <label for="scan-longitude" class="mb-1.5 block text-sm font-medium text-slate-800">Longitude</label>
                        <input
                            id="scan-longitude"
                            name="longitude"
                            type="number"
                            step="any"
                            placeholder="107.4212345"
                            class="block h-11 w-full rounded-lg border-0 bg-white px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        />
                    </div>
                </div>

                @can('absensi.manual_koordinat')
                    <label class="flex min-h-11 cursor-pointer items-center gap-3 text-sm text-slate-800">
                        <input type="checkbox" id="scan-koordinat-manual" name="koordinat_manual" value="1" class="size-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800">
                        <span>Input koordinat manual</span>
                    </label>
                    <fieldset id="scan-manual-fields" disabled>
                        <label for="scan-alasan" class="mb-1.5 block text-sm font-medium text-slate-800">Alasan koordinat manual</label>
                        <textarea id="scan-alasan" name="alasan" rows="2" maxlength="500" placeholder="Contoh: GPS perangkat tidak tersedia" class="block w-full rounded-lg border-0 bg-white px-3 py-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:ring-2 focus:ring-inset focus:ring-blue-800"></textarea>
                    </fieldset>
                    <p class="text-xs text-slate-500">Mengetik koordinat otomatis menandai input manual. Setiap input manual dicatat di log audit, termasuk yang ditolak.</p>
                @endcan

                <p id="scan-lokasi-status" role="status" class="text-xs text-slate-600"></p>
            </div>

            @if (Auth::user()->hasRole('admin'))
                <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-800">
                    <input type="checkbox" name="piket_override" value="1" class="size-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800">
                    <span>Paksa catatan setelah batas waktu (piket override)</span>
                </label>
            @endif

            <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                <button type="submit" class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8V6a2 2 0 0 1 2-2h2"/><path d="M16 4h2a2 2 0 0 1 2 2v2"/><path d="M20 16v2a2 2 0 0 1-2 2h-2"/><path d="M8 20H6a2 2 0 0 1-2-2v-2"/><path d="M8 8v8"/><path d="M16 8v8"/></svg>
                    <span>Simpan Absensi</span>
                </button>
            </div>
        </form>

        <p class="text-xs text-slate-500">Scan hanya diperbolehkan di dalam radius sekolah. Pastikan izin lokasi perangkat aktif.</p>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('scan-form');

            if (! form) {
                return;
            }

            const inputLat = document.getElementById('scan-latitude');
            const inputLon = document.getElementById('scan-longitude');
            const statusLokasi = document.getElementById('scan-lokasi-status');
            const tombolGps = document.getElementById('scan-gunakan-gps');
            const manualCheckbox = document.getElementById('scan-koordinat-manual');
            const manualFields = document.getElementById('scan-manual-fields');

            function setModeManual(aktif) {
                if (! manualCheckbox || ! manualFields) {
                    return;
                }

                manualCheckbox.checked = aktif;
                manualFields.disabled = ! aktif;
            }

            if (manualCheckbox && manualFields) {
                manualCheckbox.addEventListener('change', function () {
                    manualFields.disabled = ! manualCheckbox.checked;
                });
            }

            [inputLat, inputLon].forEach(function (input) {
                input?.addEventListener('input', function () {
                    if (inputLat.value !== '' || inputLon.value !== '') {
                        setModeManual(true);
                    }
                });
            });

            function isiKoordinat(lat, lon) {
                inputLat.value = lat;
                inputLon.value = lon;
            }

            if (tombolGps) {
                tombolGps.addEventListener('click', function () {
                    if (! navigator.geolocation) {
                        statusLokasi.textContent = 'GPS tidak tersedia pada perangkat ini.';
                        return;
                    }

                    statusLokasi.textContent = 'Mengambil lokasi perangkat...';

                    navigator.geolocation.getCurrentPosition(
                        function (position) {
                            setModeManual(false);
                            isiKoordinat(position.coords.latitude, position.coords.longitude);
                            statusLokasi.textContent = 'Koordinat GPS berhasil diisi.';
                        },
                        function () {
                            statusLokasi.textContent = 'Lokasi tidak dapat diambil. Izinkan akses GPS atau isi koordinat manual.';
                        },
                        { enableHighAccuracy: true, timeout: 10000 }
                    );
                });
            }

            function kirimDenganLokasi() {
                if (form.dataset.sending === '1') {
                    return;
                }

                form.dataset.sending = '1';

                function kirim() {
                    form.dataset.ready = '1';
                    form.submit();
                }

                if (manualCheckbox && manualCheckbox.checked) {
                    if (inputLat.value === '' || inputLon.value === '') {
                        window.showToast('error', 'Latitude dan longitude wajib diisi untuk koordinat manual.');
                        form.dataset.sending = '';
                        return;
                    }

                    kirim();
                    return;
                }

                if (inputLat.value !== '' && inputLon.value !== '') {
                    kirim();
                    return;
                }

                if (! navigator.geolocation) {
                    window.showToast('error', 'GPS tidak tersedia pada perangkat ini.');
                    form.dataset.sending = '';
                    return;
                }

                navigator.geolocation.getCurrentPosition(
                    function (position) {
                        isiKoordinat(position.coords.latitude, position.coords.longitude);
                        kirim();
                    },
                    function () {
                        window.showToast('error', 'Lokasi tidak dapat diambil. Izinkan akses GPS atau isi koordinat manual.');
                        form.dataset.sending = '';
                    },
                    { enableHighAccuracy: true, timeout: 10000 }
                );
            }

            form.addEventListener('submit', function (event) {
                if (form.dataset.ready === '1') {
                    return;
                }

                event.preventDefault();
                kirimDenganLokasi();
            });

            if (window.ScanKamera) {
                window.ScanKamera.init({
                    video: document.getElementById('scan-video'),
                    kodeInput: document.getElementById('scan-kode'),
                    submitForm: kirimDenganLokasi,
                    mirrorButton: document.getElementById('scan-mirror'),
                    gantiButton: document.getElementById('scan-ganti-kamera'),
                    statusElement: document.getElementById('scan-kamera-status'),
                });
            }
        });
    </script>
</x-app-layout>
