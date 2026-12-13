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

        <form
            id="scan-form"
            method="POST"
            action="{{ route('absensi.scan.store') }}"
            x-data="{ jenis: 'siswa' }"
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
                    <select id="scan-jenis" name="jenis" x-model="jenis" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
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

            <div x-show="jenis === 'siswa'">
                <label for="scan-kode" class="mb-1.5 block text-sm font-medium text-slate-800">Kode QR Siswa</label>
                <input
                    id="scan-kode"
                    name="kode_qr"
                    type="text"
                    :disabled="jenis === 'guru'"
                    autocomplete="off"
                    placeholder="S:0135482910"
                    class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                />
                <p class="mt-1 text-xs text-slate-500">Format kode: S:&lt;NISN&gt;. Kartu lama mengikuti pola yang sudah dikonfigurasi.</p>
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
        document.getElementById('scan-form')?.addEventListener('submit', function (event) {
            const form = this;

            if (form.dataset.ready === '1') {
                return;
            }

            event.preventDefault();

            if (!navigator.geolocation) {
                window.showToast('error', 'GPS tidak tersedia pada perangkat ini.');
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
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        });
    </script>
</x-app-layout>
