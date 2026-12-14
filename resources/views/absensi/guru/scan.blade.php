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
            <div class="rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700">
                <p class="font-medium text-slate-900">Lokasi sekolah</p>
                <p class="mt-1 tabular-nums">{{ $pengaturan->sekolah_latitude }}, {{ $pengaturan->sekolah_longitude }}</p>
                <p class="mt-1">Radius izin scan: <span class="font-medium tabular-nums">{{ $pengaturan->radius_izin_scan }} meter</span></p>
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
            <input type="hidden" name="latitude" id="scan-latitude">
            <input type="hidden" name="longitude" id="scan-longitude">

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="scan-jenis" class="mb-1.5 block text-sm font-medium text-slate-800">Jenis Absensi</label>
                    <select id="scan-jenis" name="jenis" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                        <option value="siswa">Siswa</option>
                        <option value="guru">Guru</option>
                    </select>
                </div>
                <div>
                    <label for="scan-mode" class="mb-1.5 block text-sm font-medium text-slate-800">Mode Scan</label>
                    <select id="scan-mode" name="mode" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                        <option value="masuk">Masuk</option>
                        <option value="pulang">Pulang</option>
                    </select>
                </div>
            </div>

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

            @can('absensi.manual_koordinat')
                <div class="space-y-3 rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                    <label class="flex min-h-11 cursor-pointer items-center gap-3 text-sm text-slate-800">
                        <input type="checkbox" id="scan-koordinat-manual" name="koordinat_manual" value="1" class="size-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800">
                        <span>Input koordinat manual</span>
                    </label>
                    <fieldset id="scan-manual-fields" disabled class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="scan-lat-manual" class="mb-1.5 block text-sm font-medium text-slate-800">Latitude</label>
                            <input id="scan-lat-manual" type="number" step="any" placeholder="-6.8312345" class="block h-11 w-full rounded-lg border-0 bg-white px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                        </div>
                        <div>
                            <label for="scan-lon-manual" class="mb-1.5 block text-sm font-medium text-slate-800">Longitude</label>
                            <input id="scan-lon-manual" type="number" step="any" placeholder="107.4212345" class="block h-11 w-full rounded-lg border-0 bg-white px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="scan-alasan" class="mb-1.5 block text-sm font-medium text-slate-800">Alasan koordinat manual</label>
                            <textarea id="scan-alasan" name="alasan" rows="2" maxlength="500" placeholder="Contoh: GPS perangkat tidak tersedia" class="block w-full rounded-lg border-0 bg-white px-3 py-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:ring-2 focus:ring-inset focus:ring-blue-800"></textarea>
                        </div>
                    </fieldset>
                    <p class="text-xs text-slate-500">Setiap input koordinat manual dicatat di log audit, termasuk yang ditolak.</p>
                </div>
            @endcan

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

            const manualCheckbox = document.getElementById('scan-koordinat-manual');
            const manualFields = document.getElementById('scan-manual-fields');

            if (manualCheckbox && manualFields) {
                manualCheckbox.addEventListener('change', function () {
                    manualFields.disabled = ! manualCheckbox.checked;
                });
            }

            function kirimDenganLokasi() {
                if (form.dataset.sending === '1') {
                    return;
                }

                form.dataset.sending = '1';

                if (manualCheckbox && manualCheckbox.checked) {
                    document.getElementById('scan-latitude').value = document.getElementById('scan-lat-manual').value;
                    document.getElementById('scan-longitude').value = document.getElementById('scan-lon-manual').value;
                    form.dataset.ready = '1';
                    form.submit();
                    return;
                }

                if (! navigator.geolocation) {
                    window.showToast('error', 'GPS tidak tersedia pada perangkat ini.');
                    form.dataset.sending = '';
                    return;
                }

                navigator.geolocation.getCurrentPosition(
                    function (position) {
                        document.getElementById('scan-latitude').value = position.coords.latitude;
                        document.getElementById('scan-longitude').value = position.coords.longitude;
                        form.dataset.ready = '1';
                        form.submit();
                    },
                    function () {
                        window.showToast('error', 'Lokasi tidak dapat diambil. Izinkan akses GPS terlebih dahulu.');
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
                    jenisSelect: document.getElementById('scan-jenis'),
                    submitForm: kirimDenganLokasi,
                    mirrorButton: document.getElementById('scan-mirror'),
                    gantiButton: document.getElementById('scan-ganti-kamera'),
                    statusElement: document.getElementById('scan-kamera-status'),
                });
            }
        });
    </script>
</x-app-layout>
