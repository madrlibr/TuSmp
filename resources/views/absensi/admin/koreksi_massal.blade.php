<x-app-layout>
    <x-slot name="breadcrumb">Koreksi Massal</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Koreksi Massal</h1>
            <p class="mt-1 text-sm text-slate-600">Ubah status banyak catatan sekaligus berdasarkan filter. Setiap perubahan tetap dicatat di log koreksi.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-3xl">
        <form id="koreksi-massal-form" method="POST" action="{{ route('admin.koreksi-massal.apply') }}" class="space-y-4 rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80">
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

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="km-tingkat" class="mb-1.5 block text-sm font-medium text-slate-800">Tingkat</label>
                    <select id="km-tingkat" name="tingkat_id" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                        <option value="">Semua tingkat</option>
                        @foreach ($tingkats as $tingkat)
                            <option value="{{ $tingkat->id }}" @selected((string) old('tingkat_id') === (string) $tingkat->id)>{{ $tingkat->kode_tingkat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="km-kelas" class="mb-1.5 block text-sm font-medium text-slate-800">Rombel</label>
                    <select id="km-kelas" name="kelas_id" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                        <option value="">Semua rombel</option>
                        @foreach ($kelas as $item)
                            <option value="{{ $item->id }}" @selected((string) old('kelas_id') === (string) $item->id)>{{ $item->nama_kelas }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="km-mulai" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal Mulai</label>
                    <input id="km-mulai" name="tanggal_mulai" type="date" value="{{ old('tanggal_mulai') }}" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                </div>
                <div>
                    <label for="km-selesai" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal Selesai</label>
                    <input id="km-selesai" name="tanggal_selesai" type="date" value="{{ old('tanggal_selesai') }}" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                </div>
                <div>
                    <label for="km-status" class="mb-1.5 block text-sm font-medium text-slate-800">Status Saat Ini</label>
                    <select id="km-status" name="status" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                        <option value="">Semua status</option>
                        @foreach (['hadir' => 'Hadir (H)', 'terlambat' => 'Terlambat (T)', 'sakit' => 'Sakit (S)', 'izin' => 'Izin (I)', 'alpa' => 'Alpa (A)'] as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('status') === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="km-status-baru" class="mb-1.5 block text-sm font-medium text-slate-800">Status Baru</label>
                    <select id="km-status-baru" name="status_baru" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                        @foreach (['hadir' => 'Hadir (H)', 'sakit' => 'Sakit (S)', 'izin' => 'Izin (I)', 'alpa' => 'Alpa (A)'] as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('status_baru') === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="button" id="km-pratinjau" class="inline-flex h-11 w-full cursor-pointer items-center justify-center rounded-lg border border-blue-200 bg-blue-50 px-4 text-sm font-medium text-blue-800 transition-colors duration-150 hover:bg-blue-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Pratinjau Jumlah</button>
                </div>
            </div>

            <p id="km-hasil-pratinjau" role="status" class="rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-700">Belum ada pratinjau. Isi minimal satu filter terlebih dahulu.</p>

            <div>
                <label for="km-alasan" class="mb-1.5 block text-sm font-medium text-slate-800">Alasan koreksi massal</label>
                <textarea id="km-alasan" name="alasan" rows="2" maxlength="500" placeholder="Contoh: pembetulan rekap minggu pertama" class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">{{ old('alasan') }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                <button type="submit" class="inline-flex h-11 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Terapkan Koreksi</button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('koreksi-massal-form');
            const tombol = document.getElementById('km-pratinjau');
            const hasil = document.getElementById('km-hasil-pratinjau');

            tombol.addEventListener('click', async function () {
                const data = new FormData(form);
                data.delete('_token');

                try {
                    const respons = await fetch('{{ route('admin.koreksi-massal.preview') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify(Object.fromEntries(data.entries())),
                    });

                    if (! respons.ok) {
                        hasil.textContent = 'Filter belum valid. Periksa kembali isian Anda.';
                        return;
                    }

                    const json = await respons.json();
                    hasil.textContent = json.jumlah + ' catatan akan diubah.';
                } catch (error) {
                    hasil.textContent = 'Pratinjau gagal. Coba lagi.';
                }
            });
        });
    </script>
</x-app-layout>
