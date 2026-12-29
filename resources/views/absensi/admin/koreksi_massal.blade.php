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

            <div>
                <label for="km-mode" class="mb-1.5 block text-sm font-medium text-slate-800">Mode Absen</label>
                <select id="km-mode" name="mode" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Semua mode</option>
                    <option value="masuk" @selected(old('mode') === 'masuk')>Masuk</option>
                    <option value="pulang" @selected(old('mode') === 'pulang')>Pulang</option>
                </select>
            </div>

            <div class="flex flex-wrap items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5">
                <span class="text-xs font-medium text-slate-600">Filter cepat</span>
                <button type="button" id="km-cepat-hari-ini" class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/><path d="m9 16 2 2 4-4"/></svg>
                    Hari ini
                </button>
                <button type="button" id="km-cepat-7-hari" class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/></svg>
                    7 hari terakhir
                </button>
                <span class="text-xs text-slate-500">Otomatis mengisi Tanggal Mulai dan Tanggal Selesai sesuai waktu sekolah (Asia/Jakarta).</span>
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

            <div id="km-tabel-pratinjau" class="hidden overflow-hidden rounded-lg border border-slate-200">
                <div class="flex items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-3.5 py-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="text-sm font-medium text-slate-900">Data absensi yang akan dikoreksi</p>
                        <input id="km-cari-baris" type="text" placeholder="Cari nama, NISN, atau rombel" class="block h-11 rounded-lg border-0 bg-white px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    </div>
                    <div class="flex gap-2">
                        <button type="button" id="km-pilih-semua" class="inline-flex min-h-11 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Pilih semua</button>
                        <button type="button" id="km-hapus-pilihan" class="inline-flex min-h-11 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Hapus pilihan</button>
                    </div>
                </div>
                <div class="max-h-80 overflow-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="sticky top-0 border-b border-slate-200 bg-white text-xs font-medium text-slate-600">
                            <tr>
                                <th scope="col" class="px-3.5 py-2.5"><span class="sr-only">Pilih</span></th>
                                <th scope="col" class="px-3 py-2.5">Tanggal</th>
                                <th scope="col" class="px-3 py-2.5">Nama</th>
                                <th scope="col" class="px-3 py-2.5">Rombel</th>
                                <th scope="col" class="px-3 py-2.5">Status</th>
                            </tr>
                        </thead>
                        <tbody id="km-baris-pratinjau" class="divide-y divide-slate-200"></tbody>
                    </table>
                </div>
                <p class="border-t border-slate-200 px-3.5 py-2 text-xs text-slate-500">Centang baris yang ingin dikoreksi. Jika tidak ada pratinjau, koreksi diterapkan ke semua baris yang cocok dengan filter.</p>
            </div>
            <div id="km-ids"></div>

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
            const tabel = document.getElementById('km-tabel-pratinjau');
            const badan = document.getElementById('km-baris-pratinjau');
            const wadahIds = document.getElementById('km-ids');
            const mulai = document.getElementById('km-mulai');
            const selesai = document.getElementById('km-selesai');

            function tanggalJakarta(offsetHari) {
                const waktu = new Date(Date.now() + offsetHari * 86400000);

                return new Intl.DateTimeFormat('en-CA', {
                    timeZone: 'Asia/Jakarta',
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit',
                }).format(waktu);
            }

            function aturRentang(offsetMulai) {
                mulai.value = tanggalJakarta(offsetMulai);
                selesai.value = tanggalJakarta(0);
            }

            document.getElementById('km-cepat-hari-ini').addEventListener('click', function () {
                aturRentang(0);
            });

            document.getElementById('km-cepat-7-hari').addEventListener('click', function () {
                aturRentang(-6);
            });

            function teks(nilai) {
                return String(nilai ?? '').replace(/[&<>"']/g, function (karakter) {
                    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[karakter];
                });
            }

            function tampilkanBaris(baris) {
                badan.innerHTML = '';

                baris.forEach(function (item) {
                    const tr = document.createElement('tr');
                    tr.className = 'baris-pratinjau transition-colors duration-150 hover:bg-blue-50/40';
                    tr.dataset.teks = [item.nama, item.nisn, item.kelas, item.status, item.tanggal].join(' ').toLowerCase();
                    tr.innerHTML =
                        '<td class="px-3.5 py-2.5"><input type="checkbox" class="km-pilih size-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800" value="' + teks(item.id) + '" checked aria-label="Pilih absensi ' + teks(item.nisn) + '"></td>' +
                        '<td class="px-3 py-2.5 whitespace-nowrap text-slate-600">' + teks(item.tanggal) + '</td>' +
                        '<td class="px-3 py-2.5"><span class="block font-medium text-slate-900">' + teks(item.nama) + '</span><span class="block font-mono text-xs text-slate-500">' + teks(item.nisn) + '</span></td>' +
                        '<td class="px-3 py-2.5 text-slate-600">' + teks(item.kelas) + '</td>' +
                        '<td class="px-3 py-2.5"><span class="inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800">' + teks(item.status) + '</span></td>';
                    badan.appendChild(tr);
                });

                tabel.classList.toggle('hidden', baris.length === 0);
            }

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
                    hasil.textContent = json.jumlah + ' catatan ditemukan. Pilih baris yang ingin dikoreksi.';
                    tampilkanBaris(json.baris || []);
                } catch (error) {
                    hasil.textContent = 'Pratinjau gagal. Coba lagi.';
                }
            });

            document.getElementById('km-cari-baris').addEventListener('input', function (event) {
                const cari = event.target.value.trim().toLowerCase();

                badan.querySelectorAll('.baris-pratinjau').forEach(function (baris) {
                    baris.hidden = !! cari && ! baris.dataset.teks.includes(cari);
                });
            });

            document.getElementById('km-pilih-semua').addEventListener('click', function () {
                badan.querySelectorAll('.km-pilih').forEach(function (checkbox) {
                    if (! checkbox.closest('tr').hidden) checkbox.checked = true;
                });
            });

            document.getElementById('km-hapus-pilihan').addEventListener('click', function () {
                badan.querySelectorAll('.km-pilih').forEach(function (checkbox) { checkbox.checked = false; });
            });

            form.addEventListener('submit', function (event) {
                wadahIds.innerHTML = '';

                const terpilih = [...badan.querySelectorAll('.km-pilih:checked')];
                if (terpilih.length === 0) {
                    event.preventDefault();
                    const pesan = 'Pilih minimal satu catatan absensi pada pratinjau terlebih dahulu.';
                    if (typeof window.showToast === 'function') {
                        window.showToast('warning', pesan);
                    } else if (typeof window.Swal === 'function') {
                        window.Swal.fire({ icon: 'warning', title: 'Belum Ada Pilihan', text: pesan, confirmButtonColor: '#1e40af' });
                    } else {
                        window.alert(pesan);
                    }
                    return;
                }

                terpilih.forEach(function (checkbox) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'ids[]';
                    input.value = checkbox.value;
                    wadahIds.appendChild(input);
                });

                event.preventDefault();
                if (typeof window.Swal === 'function') {
                    window.Swal.fire({
                        title: 'Terapkan koreksi massal?',
                        text: terpilih.length + ' catatan absensi yang dipilih akan diperbarui.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#1e40af',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, terapkan',
                        cancelButtonText: 'Batal',
                        reverseButtons: true,
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                } else if (window.confirm('Terapkan koreksi pada ' + terpilih.length + ' catatan absensi yang dipilih?')) {
                    form.submit();
                }
            });
        });
    </script>
</x-app-layout>
