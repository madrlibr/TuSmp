<x-app-layout>
    <x-slot name="breadcrumb">Pengaturan Absensi / Lokasi Sekolah</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Pengaturan Lokasi Sekolah</h1>
            <p class="mt-1 text-sm text-slate-600">Tentukan titik sekolah dan radius scan. Klik peta atau geser penanda untuk mengubah koordinat.</p>
        </div>
    </x-slot>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <div class="space-y-4">
        <x-absensi.settings-tabs active="lokasi" />

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <p class="font-medium">Data belum tersimpan. Periksa kembali isian berikut:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            id="form-lokasi"
            method="POST"
            action="{{ route('admin.pengaturan-lokasi.update') }}"
            class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]"
        >
            @csrf
            @method('PUT')

            <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                <div id="peta-lokasi" class="h-[22rem] w-full bg-slate-100" role="application" aria-label="Peta lokasi sekolah"></div>
                <p class="border-t border-slate-200 px-4 py-2.5 text-xs text-slate-500">
                    Peta memakai Leaflet dan tile OpenStreetMap. Geser penanda atau klik titik pada peta untuk menetapkan lokasi sekolah.
                </p>
            </div>

            <div class="space-y-4 rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80">
                <div>
                    <label for="sekolah_latitude" class="mb-1.5 block text-sm font-medium text-slate-800">Latitude sekolah</label>
                    <input
                        id="sekolah_latitude"
                        name="sekolah_latitude"
                        type="number"
                        step="any"
                        required
                        value="{{ old('sekolah_latitude', $pengaturan?->sekolah_latitude ?? -6.8312345) }}"
                        class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    />
                </div>

                <div>
                    <label for="sekolah_longitude" class="mb-1.5 block text-sm font-medium text-slate-800">Longitude sekolah</label>
                    <input
                        id="sekolah_longitude"
                        name="sekolah_longitude"
                        type="number"
                        step="any"
                        required
                        value="{{ old('sekolah_longitude', $pengaturan?->sekolah_longitude ?? 107.4212345) }}"
                        class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    />
                </div>

                <div>
                    <label for="radius_izin_scan" class="mb-1.5 block text-sm font-medium text-slate-800">Radius izin scan (meter)</label>
                    <input
                        id="radius_izin_scan"
                        name="radius_izin_scan"
                        type="number"
                        min="1"
                        max="10000"
                        step="1"
                        required
                        value="{{ old('radius_izin_scan', $pengaturan?->radius_izin_scan ?? 150) }}"
                        class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    />
                    <p class="mt-1 text-xs text-slate-500">Scan diterima bila jarak perangkat ke titik sekolah tidak melebihi radius ini.</p>
                </div>

                <button
                    type="button"
                    id="pakai-lokasi-saya"
                    class="inline-flex min-h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3.5"/><path d="M12 2v3"/><path d="M12 19v3"/><path d="M2 12h3"/><path d="M19 12h3"/></svg>
                    <span>Gunakan lokasi saya</span>
                </button>
                <p id="status-lokasi" role="status" class="text-xs text-slate-600"></p>

                <div class="border-t border-slate-200 pt-4">
                    <button type="submit" class="inline-flex min-h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/></svg>
                        <span>Simpan Pengaturan</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const inputLat = document.getElementById('sekolah_latitude');
            const inputLon = document.getElementById('sekolah_longitude');
            const inputRadius = document.getElementById('radius_izin_scan');
            const status = document.getElementById('status-lokasi');
            const tombolLokasi = document.getElementById('pakai-lokasi-saya');

            if (! inputLat || ! inputLon || typeof L === 'undefined') {
                if (status) {
                    status.textContent = 'Peta tidak dapat dimuat. Periksa koneksi internet, lalu isi koordinat manual di samping.';
                }
                return;
            }

            let lat = parseFloat(inputLat.value) || -6.8312345;
            let lon = parseFloat(inputLon.value) || 107.4212345;
            let radius = parseInt(inputRadius.value, 10) || 150;

            const peta = L.map('peta-lokasi').setView([lat, lon], 16);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors',
                maxZoom: 19,
            }).addTo(peta);

            const lingkaran = L.circle([lat, lon], {
                radius: radius,
                color: '#1d4ed8',
                weight: 1.5,
                fillColor: '#3b82f6',
                fillOpacity: 0.12,
            }).addTo(peta);

            const penanda = L.marker([lat, lon], { draggable: true }).addTo(peta);
            penanda.bindPopup('Titik sekolah').openPopup();

            function perbarui(pLat, pLon) {
                lat = parseFloat(pLat);
                lon = parseFloat(pLon);
                inputLat.value = lat.toFixed(7);
                inputLon.value = lon.toFixed(7);
                penanda.setLatLng([lat, lon]);
                lingkaran.setLatLng([lat, lon]);
                peta.panTo([lat, lon]);
            }

            peta.on('click', function (event) {
                perbarui(event.latlng.lat, event.latlng.lng);
            });

            penanda.on('dragend', function () {
                const posisi = penanda.getLatLng();
                perbarui(posisi.lat, posisi.lng);
            });

            function perbaruiRadius() {
                radius = parseInt(inputRadius.value, 10) || 150;
                lingkaran.setRadius(radius);
            }

            inputRadius.addEventListener('change', perbaruiRadius);
            inputLat.addEventListener('change', function () {
                perbarui(inputLat.value, inputLon.value);
            });
            inputLon.addEventListener('change', function () {
                perbarui(inputLat.value, inputLon.value);
            });

            if (tombolLokasi) {
                tombolLokasi.addEventListener('click', function () {
                    if (! navigator.geolocation) {
                        status.textContent = 'GPS tidak tersedia pada perangkat ini.';
                        return;
                    }

                    status.textContent = 'Mengambil lokasi perangkat...';

                    navigator.geolocation.getCurrentPosition(
                        function (position) {
                            perbarui(position.coords.latitude, position.coords.longitude);
                            status.textContent = 'Lokasi perangkat berhasil dipakai. Simpan untuk menerapkan.';
                        },
                        function () {
                            status.textContent = 'Lokasi tidak dapat diambil. Izinkan akses GPS terlebih dahulu.';
                        },
                        { enableHighAccuracy: true, timeout: 10000 }
                    );
                });
            }

            window.setTimeout(function () {
                peta.invalidateSize();
            }, 200);
        });
    </script>
</x-app-layout>
