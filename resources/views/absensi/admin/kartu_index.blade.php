<x-app-layout>
    <x-slot name="breadcrumb">Cetak Kartu Siswa</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Cetak Kartu Siswa</h1>
            <p class="mt-1 text-sm text-slate-600">Pilih siswa, lalu cetak kartu depan (portrait 50×80 mm) dan belakang (landscape 80×50 mm).</p>
        </div>
    </x-slot>

    <div class="space-y-4">
        <form method="GET" action="{{ route('admin.cetak-kartu.index') }}" class="grid gap-3 rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="kartu-tingkat" class="mb-1.5 block text-sm font-medium text-slate-800">Tingkat</label>
                <select id="kartu-tingkat" name="tingkat_id" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Semua tingkat</option>
                    @foreach ($tingkats as $tingkat)
                        <option value="{{ $tingkat->id }}" @selected($tingkatId === (string) $tingkat->id)>{{ $tingkat->nama_tingkat }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="kartu-kelas" class="mb-1.5 block text-sm font-medium text-slate-800">Rombel</label>
                <select id="kartu-kelas" name="kelas_id" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Semua rombel</option>
                    @foreach ($kelases as $kelas)
                        <option value="{{ $kelas->id }}" @selected($kelasId === (string) $kelas->id)>{{ $kelas->nama_kelas }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="kartu-q" class="mb-1.5 block text-sm font-medium text-slate-800">Cari siswa</label>
                <input id="kartu-q" name="q" type="text" value="{{ $q }}" placeholder="Nama / NISN" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="inline-flex h-11 flex-1 cursor-pointer items-center justify-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Terapkan Filter</button>
                <a href="{{ route('admin.cetak-kartu.index') }}" class="inline-flex h-11 items-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Reset</a>
            </div>
        </form>

        <form id="form-kartu" method="GET" action="{{ route('admin.cetak-kartu.preview') }}" target="_blank">
            <input type="hidden" id="kartu-sisi" name="sisi" value="depan">

            <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-3 sm:px-5">
                    <div>
                        <p class="text-sm font-semibold text-slate-900">Daftar Siswa</p>
                        <p id="kartu-jumlah" class="mt-0.5 text-xs text-slate-500">0 siswa dipilih dari {{ $siswas->count() }} siswa.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" id="kartu-pilih-semua" class="inline-flex h-11 cursor-pointer items-center rounded-lg border border-blue-200 bg-blue-50 px-3 text-sm font-medium text-blue-800 transition-colors duration-150 hover:bg-blue-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Pilih Semua</button>
                        <button type="button" id="kartu-hapus" class="inline-flex h-11 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Kosongkan</button>
                        <button type="submit" class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Buka Pratinjau</button>
                        <button type="submit" formaction="{{ route('admin.cetak-kartu.pdf') }}" onclick="document.getElementById('kartu-sisi').value='depan'" class="inline-flex h-11 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">PDF Depan</button>
                        <button type="submit" formaction="{{ route('admin.cetak-kartu.pdf') }}" onclick="document.getElementById('kartu-sisi').value='belakang'" class="inline-flex h-11 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">PDF Belakang</button>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                            <tr>
                                <th scope="col" class="px-4 py-3 sm:pl-5"><span class="sr-only">Pilih</span></th>
                                <th scope="col" class="px-4 py-3">Nama</th>
                                <th scope="col" class="px-4 py-3">NISN</th>
                                <th scope="col" class="px-4 py-3">Rombel</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse ($siswas as $siswa)
                                <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                                    <td class="px-4 py-3 sm:pl-5">
                                        <input type="checkbox" name="siswa_ids[]" value="{{ $siswa->id }}" class="pilih-kartu size-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800" aria-label="Pilih {{ $siswa->nama }}">
                                    </td>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $siswa->nama }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $siswa->nisn }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $siswa->kelas?->nama_kelas ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-slate-500">Tidak ada siswa yang sesuai filter.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const pilih = [...document.querySelectorAll('.pilih-kartu')];
            const jumlah = document.getElementById('kartu-jumlah');

            function perbarui() {
                jumlah.textContent = pilih.filter(function (input) { return input.checked; }).length + ' siswa dipilih dari {{ $siswas->count() }} siswa.';
            }

            pilih.forEach(function (input) { input.addEventListener('change', perbarui); });

            document.getElementById('kartu-pilih-semua').addEventListener('click', function () {
                pilih.forEach(function (input) { input.checked = true; });
                perbarui();
            });

            document.getElementById('kartu-hapus').addEventListener('click', function () {
                pilih.forEach(function (input) { input.checked = false; });
                perbarui();
            });

            document.getElementById('form-kartu').addEventListener('submit', function (event) {
                if (! pilih.some(function (input) { return input.checked; })) {
                    event.preventDefault();
                    window.alert('Pilih minimal satu siswa.');
                }
            });
        });
    </script>
</x-app-layout>
