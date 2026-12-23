<x-app-layout>
    <x-slot name="breadcrumb">Pengaturan Absensi / Kalender Libur / Tarik API</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Tarik Libur Nasional dari API</h1>
                <p class="mt-1 text-sm text-slate-600">Ambil daftar libur nasional satu tahun — tidak perlu input satu per satu.</p>
            </div>
            <a href="{{ route('admin.kalender-libur.index') }}" class="inline-flex h-11 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                Kembali ke Kalender
            </a>
        </div>
    </x-slot>

    <div class="space-y-4">
        <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-xs text-blue-900">
            <p class="font-semibold">Catatan</p>
            <ul class="mt-1.5 list-disc space-y-1 pl-5">
                <li>Sumber: api-harilibur.netlify.app — hanya libur berstatus nasional yang diambil (libur daerah diabaikan).</li>
                <li>Tanggal yang sudah ada di kalender ditandai <strong>Sudah Ada</strong> dan dilewati otomatis.</li>
                <li>Tipe default <strong>Penuh</strong> (tanpa absensi). Bila diubah menjadi <strong>Acara</strong>, siswa tetap masuk.</li>
                <li>Nama hari libur diambil langsung dari API saat menarik data — tidak diperbarui dari form.</li>
            </ul>
        </div>

        <form method="GET" action="{{ route('admin.kalender-libur.api') }}" class="flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80">
            <div>
                <label for="api-tahun" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Tahun</label>
                <select id="api-tahun" name="tahun" class="block h-11 rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    @for ($t = now('Asia/Jakarta')->year - 1; $t <= now('Asia/Jakarta')->year + 2; $t++)
                        <option value="{{ $t }}" @selected((int) $tahun === $t)>{{ $t }}</option>
                    @endfor
                </select>
            </div>
            <button type="submit" class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-semibold text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/></svg>
                Tarik Data
            </button>
            <span class="self-center text-xs text-slate-500">{{ count($items) }} hari libur nasional ditemukan</span>
        </form>

        @if ($error)
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="alert">{{ $error }}</div>
        @endif

        <form method="POST" action="{{ route('admin.kalender-libur.api.store') }}" id="form-api-libur" class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            @csrf

            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
                <h2 class="text-xs font-bold uppercase tracking-wide text-slate-700">Pratinjau Libur Tahun {{ $tahun }}</h2>
                <div class="flex items-center gap-2">
                    <button type="button" id="pilih-baru" class="inline-flex h-11 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Pilih yang Baru</button>
                    <button type="submit" class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-semibold text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Simpan Terpilih</button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="w-16 px-4 py-3">Pilih</th>
                            <th scope="col" class="px-4 py-3">Tanggal</th>
                            <th scope="col" class="px-4 py-3">Nama Hari Libur</th>
                            <th scope="col" class="w-40 px-4 py-3">Tipe</th>
                            <th scope="col" class="w-28 px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($items as $index => $item)
                            @php $ada = in_array($item['tanggal'], $sudahAda, true); @endphp
                            <tr class="transition-colors duration-150 hover:bg-blue-50/30">
                                <td class="px-4 py-3">
                                    <input type="checkbox" name="tanggal[]" value="{{ $item['tanggal'] }}" class="pilih-api size-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800" @disabled($ada) aria-label="Pilih {{ $item['nama'] }}">
                                    <input type="hidden" name="nama[]" value="{{ $item['nama'] }}">
                                    <input type="hidden" name="tipe[]" value="libur_penuh">
                                </td>
                                <td class="px-4 py-3 font-medium text-slate-900 whitespace-nowrap">{{ \Carbon\Carbon::parse($item['tanggal'])->translatedFormat('d F Y') }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $item['nama'] }}</td>
                                <td class="px-4 py-3">
                                    <select class="tipe-api block h-10 w-full rounded-lg border-0 bg-slate-50 px-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" @disabled($ada)>
                                        <option value="libur_penuh">Penuh</option>
                                        <option value="acara">Acara</option>
                                    </select>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($ada)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">Sudah Ada</span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">Baru</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">Tidak ada data. Klik "Tarik Data" untuk mengambil dari API.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.pilih-api').forEach(function (checkbox) {
                checkbox.checked = ! checkbox.disabled;
            });

            document.querySelectorAll('.tipe-api').forEach(function (select) {
                select.addEventListener('change', function () {
                    const indeks = [...document.querySelectorAll('.tipe-api')].indexOf(select);
                    const inputs = document.querySelectorAll('input[name="tipe[]"]');

                    if (inputs[indeks]) inputs[indeks].value = select.value;
                });
            });

            document.getElementById('pilih-baru')?.addEventListener('click', function () {
                document.querySelectorAll('.pilih-api').forEach(function (checkbox) {
                    checkbox.checked = ! checkbox.disabled;
                });
            });

            document.getElementById('form-api-libur')?.addEventListener('submit', function () {
                document.querySelectorAll('.tipe-api').forEach(function (select) {
                    const indeks = [...document.querySelectorAll('.tipe-api')].indexOf(select);
                    const inputs = document.querySelectorAll('input[name="tipe[]"]');

                    if (inputs[indeks]) inputs[indeks].value = select.value;
                });
            });
        });
    </script>
</x-app-layout>
