<x-app-layout>
    <x-slot name="breadcrumb">Naik Kelas</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Naik Kelas</h1>
                <p class="mt-1 text-sm text-slate-600">Siswa tiap tingkat di-rolling secara acak dan merata ke seluruh kelas tingkat berikutnya. Proses ini otomatis mengaktifkan tahun ajaran berikutnya, dan riwayat tahun sebelumnya tetap tersimpan.</p>
            </div>
            <a
                href="{{ route('admin.students.index') }}"
                class="inline-flex h-11 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                <span>Kembali ke Data Siswa</span>
            </a>
        </div>
    </x-slot>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <p class="font-medium">Naik kelas belum diproses. Periksa kembali pengaturan berikut:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (! $activeYear)
        <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-semibold">Tahun ajaran aktif belum ditentukan.</p>
            <p class="mt-1">Aktifkan salah satu tahun ajaran terlebih dahulu agar data siswa terhubung ke tahun ajaran dan proses naik kelas dapat dijalankan.</p>
            <a href="{{ route('admin.tahun-ajaran.index') }}" class="mt-3 inline-flex h-9 items-center rounded-lg border border-amber-300 bg-white px-3 text-xs font-medium text-amber-900 transition-colors hover:bg-amber-100">Kelola Tahun Ajaran</a>
        </div>
    @else
        <div class="mb-4 grid gap-3 sm:grid-cols-2">
            <div class="rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Tahun Ajaran Aktif</p>
                <p class="mt-1 text-base font-semibold text-slate-900">{{ $activeYear->nama }}</p>
                <p class="mt-1 text-xs text-slate-500">Kelas asal yang ditampilkan di bawah mengikuti data tahun ajaran ini.</p>
            </div>
            <div class="rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Tahun Ajaran Tujuan</p>
                <p class="mt-1 text-base font-semibold text-blue-800">{{ $nextYearLabel }}</p>
                <p class="mt-1 text-xs text-slate-500">Otomatis dibuat dan diaktifkan setelah proses naik kelas selesai.</p>
            </div>
        </div>
    @endif

    @if ($rows->isEmpty())
        <div class="rounded-xl bg-white p-6 text-sm text-slate-600 shadow-xs ring-1 ring-slate-200/80">
            Belum ada tingkat 7, 8, atau 9 (VII, VIII, IX) yang dapat diproses. Pastikan data tingkat dan kelas sudah sesuai.
        </div>
    @else
        @php
            $defaultTingkat = $rows->filter(fn ($row) => $row['bisa_diproses'])->pluck('tingkat.id')->all();
            $selectedTingkat = array_map('intval', (array) old('tingkat_ids', $defaultTingkat));
            $tujuanLabel = $nextYearLabel ?? 'tahun ajaran berikutnya';
        @endphp

        <form id="naik-kelas-form" method="POST" action="{{ route('admin.naik-kelas.store') }}" class="space-y-4" data-tujuan="{{ $tujuanLabel }}">
            @csrf

            <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
                    <p class="text-sm font-medium text-slate-800">Rolling Otomatis per Tingkat</p>
                    <p class="text-xs text-slate-500 tabular-nums">
                        Total siswa aktif: <span class="font-semibold text-slate-800">{{ $totalSiswaAktif }}</span>
                    </p>
                </div>
                <div class="divide-y divide-slate-200">
                    @foreach ($rows as $row)
                        @php
                            $tingkat = $row['tingkat'];
                            $checked = in_array((int) $tingkat->id, $selectedTingkat, true) && $row['bisa_diproses'];
                            $namaTingkat = trim(($tingkat->kode_tingkat ? 'Tingkat '.$tingkat->kode_tingkat : $tingkat->nama_tingkat).' - '.$tingkat->nama_tingkat);
                        @endphp
                        <div @class([
                            'flex flex-col gap-4 p-4 sm:p-5',
                            'opacity-60' => ! $row['bisa_diproses'],
                        ])>
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <label class="flex cursor-pointer items-start gap-3">
                                    <input
                                        type="checkbox"
                                        name="tingkat_ids[]"
                                        value="{{ $tingkat->id }}"
                                        @checked($checked)
                                        @disabled(! $row['bisa_diproses'])
                                        class="mt-0.5 size-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800 disabled:cursor-not-allowed"
                                    />
                                    <span>
                                        <span class="block text-sm font-semibold text-slate-900">{{ $namaTingkat }}</span>
                                        <span class="mt-0.5 block text-xs text-slate-500 tabular-nums">{{ $row['jumlah'] }} siswa siap diproses</span>
                                    </span>
                                </label>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20">
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m16 3 4 4-4 4" /><path d="M20 7H4" /><path d="m8 21-4-4 4-4" /><path d="M4 17h16" /></svg>
                                    Rolling acak &amp; merata
                                </span>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="rounded-lg bg-slate-50 p-3 ring-1 ring-inset ring-slate-200">
                                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Kelas Asal</p>
                                    <div class="mt-2 flex flex-wrap gap-1.5">
                                        @forelse ($row['kelas'] as $kelas)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-white px-2.5 py-0.5 text-xs font-medium text-slate-700 ring-1 ring-inset ring-slate-300">
                                                {{ $kelas->nama_kelas }}
                                                <span class="text-slate-400 tabular-nums">({{ $kelas->students_count }})</span>
                                            </span>
                                        @empty
                                            <span class="text-xs text-slate-500">Belum ada kelas.</span>
                                        @endforelse
                                    </div>
                                </div>
                                <div class="rounded-lg bg-slate-50 p-3 ring-1 ring-inset ring-slate-200">
                                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Tujuan</p>
                                    @if ($row['is_alumni'])
                                        <div class="mt-2">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-800/20">
                                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 10v6M2 10l10-5 10 5-10-5z" /><path d="M6 12v5c3 3 9 3 12 0v-5" /></svg>
                                                Alumni (Lulus)
                                            </span>
                                        </div>
                                    @elseif ($row['tujuan_kelas']->isEmpty())
                                        <p class="mt-2 text-xs text-red-600">Belum ada kelas tingkat berikutnya. Buat kelas tujuan terlebih dahulu.</p>
                                    @else
                                        <div class="mt-2 flex flex-wrap gap-1.5">
                                            @foreach ($row['tujuan_kelas'] as $kelasTujuan)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-white px-2.5 py-0.5 text-xs font-medium text-slate-700 ring-1 ring-inset ring-slate-300">
                                                    {{ $kelasTujuan->nama_kelas }}
                                                    <span class="text-slate-400 tabular-nums">({{ $kelasTujuan->students_count }})</span>
                                                </span>
                                            @endforeach
                                        </div>
                                        <p class="mt-2 text-xs text-slate-500">
                                            Seluruh siswa tingkat ini diacak lalu dibagi merata ke {{ $row['tujuan_kelas']->count() }} kelas tingkat {{ $row['level'] + 1 }} di atas.
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80 sm:p-5">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="tahun_lulus" class="mb-1.5 block text-sm font-medium text-slate-800">Tahun Lulus Alumni (Kelas IX)</label>
                        <input
                            id="tahun_lulus"
                            name="tahun_lulus"
                            type="number"
                            min="2000"
                            max="2100"
                            value="{{ old('tahun_lulus', $tahunDefault) }}"
                            class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        />
                        @error('tahun_lulus')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="tanggal_lulus" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal Lulus (opsional)</label>
                        <input
                            id="tanggal_lulus"
                            name="tanggal_lulus"
                            type="date"
                            value="{{ old('tanggal_lulus') }}"
                            class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        />
                        @error('tanggal_lulus')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <p class="mt-3 text-xs text-slate-500">
                    Siswa kelas IX dipindahkan ke modul Alumni untuk tahun ajaran tujuan dan tidak dapat melakukan absensi lagi. Data siswa serta akun login tetap disimpan agar posisi kelas dapat dipulihkan dengan mengaktifkan kembali tahun ajaran sebelumnya.
                </p>
                <div class="mt-4 flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                    <a
                        href="{{ route('admin.students.index') }}"
                        class="inline-flex h-11 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        @disabled(! $activeYear)
                        class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5" /><path d="m5 12 7-7 7 7" /></svg>
                        <span>Proses Naik Kelas</span>
                    </button>
                </div>
            </div>
        </form>

        <script>
            document.getElementById('naik-kelas-form')?.addEventListener('submit', function (event) {
                event.preventDefault();
                const form = this;
                const checkedCount = form.querySelectorAll('input[name="tingkat_ids[]"]:checked').length;

                if (checkedCount === 0) {
                    const pesanKosong = 'Pilih minimal satu tingkat untuk diproses.';
                    if (typeof window.showToast === 'function') {
                        window.showToast('warning', pesanKosong);
                    } else if (typeof window.Swal === 'function') {
                        window.Swal.fire({ icon: 'warning', title: 'Belum Ada Tingkat Dipilih', text: pesanKosong, confirmButtonColor: '#1e40af' });
                    } else {
                        window.alert(pesanKosong);
                    }
                    return;
                }

                const tujuan = form.getAttribute('data-tujuan') || 'tahun ajaran berikutnya';
                const pesanKonfirmasi = 'Proses naik kelas akan me-rolling siswa secara acak ke seluruh kelas tingkat berikutnya dan mengaktifkan tahun ajaran ' + tujuan + '. Siswa kelas IX akan dipindahkan ke Alumni untuk tahun ajaran tujuan. Lanjutkan?';

                if (typeof window.Swal === 'function') {
                    window.Swal.fire({
                        title: 'Proses naik kelas & kelulusan?',
                        text: pesanKonfirmasi,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#1e40af',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, Proses Naik Kelas',
                        cancelButtonText: 'Batal',
                        reverseButtons: true,
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                } else if (window.confirm(pesanKonfirmasi)) {
                    form.submit();
                }
            });
        </script>
    @endif
</x-app-layout>
