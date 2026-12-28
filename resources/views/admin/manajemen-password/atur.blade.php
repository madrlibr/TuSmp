<x-app-layout>
    <x-slot name="breadcrumb">Manajemen Password Siswa / Atur per Kelas</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Atur Password per Kelas</h1>
                <p class="mt-1 text-sm text-slate-600">Pilih kelas atau semua kelas, lihat data siswanya, lalu atur password massal sesuai NISN, tanggal lahir, acak, atau custom.</p>
            </div>
            <a
                href="{{ $backUrl }}"
                class="inline-flex h-9 shrink-0 items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7" /><path d="M19 12H5" /></svg>
                <span>Kembali ke Daftar Akun</span>
            </a>
        </div>
    </x-slot>

    <div class="space-y-5">
        <!-- 1. Pilih Kelas -->
        <section class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <div class="border-b border-slate-200 px-4 py-4 sm:px-5">
                <h2 class="text-base font-semibold tracking-tight text-slate-900">1. Pilih Kelas</h2>
                <p class="mt-1 text-sm text-slate-600">Pilih <span class="font-medium text-slate-800">Semua Kelas</span> untuk mengatur password seluruh siswa aktif, atau pilih satu kelas tertentu.</p>
            </div>

            <form method="GET" action="{{ route('admin.manajemen-password.atur') }}" class="flex flex-col gap-3 p-4 sm:flex-row sm:items-end sm:p-5">
                <div class="w-full sm:max-w-md">
                    <label for="atur-kelas-id" class="mb-1.5 block text-sm font-medium text-slate-800">Kelas</label>
                    <select
                        id="atur-kelas-id"
                        name="kelas_id"
                        onchange="this.form.submit()"
                        class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">Semua Kelas ({{ $totalSemua }} siswa)</option>
                        @foreach ($kelasList as $kelasOption)
                            <option value="{{ $kelasOption->id }}" @selected((string) $selectedKelasId === (string) $kelasOption->id)>
                                {{ $kelasOption->nama_kelas }}@if ($kelasOption->tingkat) ({{ $kelasOption->tingkat->kode_tingkat }})@endif — {{ $kelasOption->students_count }} siswa
                            </option>
                        @endforeach
                    </select>
                </div>

                <button
                    type="submit"
                    class="inline-flex h-10 w-full shrink-0 cursor-pointer items-center justify-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800 sm:w-auto"
                >
                    Tampilkan Siswa
                </button>
            </form>
        </section>

        <!-- 2. Data Siswa -->
        <section class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-4 sm:px-5">
                <div>
                    <h2 class="text-base font-semibold tracking-tight text-slate-900">2. Data Siswa</h2>
                    <p class="mt-1 text-sm text-slate-600">Daftar siswa yang akan terdampak pada cakupan <span class="font-medium text-slate-800">{{ $scopeLabel }}</span>.</p>
                </div>
                <span class="inline-flex items-center gap-2 rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20 tabular-nums">
                    {{ $scopeLabel }} · {{ $totalTarget }} siswa
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm whitespace-nowrap">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                        <tr>
                            <th scope="col" class="py-3 pr-4 pl-4 sm:pl-5">#</th>
                            <th scope="col" class="px-4 py-3">Nama Siswa</th>
                            <th scope="col" class="px-4 py-3">NISN</th>
                            <th scope="col" class="px-4 py-3">Kelas</th>
                            <th scope="col" class="px-4 py-3">Username</th>
                            <th scope="col" class="px-4 py-3">Password Saat Ini</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($students as $student)
                            <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                                <td class="py-3 pr-4 pl-4 text-slate-500 tabular-nums sm:pl-5">
                                    {{ ($students->currentPage() - 1) * $students->perPage() + $loop->iteration }}
                                </td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $student->nama ?: '-' }}</td>
                                <td class="px-4 py-3 font-mono text-slate-600">{{ $student->nisn ?: '-' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <span class="font-medium text-slate-800">{{ $student->kelas?->nama_kelas ?? '-' }}</span>
                                        @if ($student->kelas?->tingkat)
                                            <span class="inline-flex items-center rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20">
                                                {{ $student->kelas->tingkat->kode_tingkat }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $student->user?->email ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    @if ($student->login_password !== null && $student->login_password !== '')
                                        <code class="inline-flex items-center rounded-md bg-slate-50 px-2 py-1 font-mono text-xs font-semibold text-slate-900 ring-1 ring-inset ring-slate-200">{{ $student->login_password }}</code>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                            Perlu diatur
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-12 text-center">
                                    <p class="text-sm font-medium text-slate-700">Tidak ada siswa aktif pada cakupan ini.</p>
                                    <p class="mt-1 text-xs text-slate-500">Pilih kelas lain atau pilih Semua Kelas.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($students->hasPages())
                <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                    <p class="text-xs text-slate-500 tabular-nums">
                        Halaman <span class="font-medium text-slate-800">{{ $students->currentPage() }}</span> dari <span class="font-medium text-slate-800">{{ $students->lastPage() }}</span>
                    </p>
                    <div>
                        {{ $students->links() }}
                    </div>
                </div>
            @endif
        </section>

        <!-- 3. Atur Password -->
        <section class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <div class="border-b border-slate-200 px-4 py-4 sm:px-5">
                <h2 class="text-base font-semibold tracking-tight text-slate-900">3. Atur Password</h2>
                <p class="mt-1 text-sm text-slate-600">Pilih mode password, lalu periksa ringkasan dan simpan. Password lama tidak dapat dikembalikan.</p>
            </div>

            @if ($totalTarget === 0)
                <div class="px-4 py-12 text-center sm:px-5">
                    <p class="text-sm font-medium text-slate-700">Belum ada siswa yang bisa diatur pada cakupan ini.</p>
                    <p class="mt-1 text-xs text-slate-500">Pilih kelas yang memiliki siswa aktif terlebih dahulu.</p>
                </div>
            @else
                @php
                    $modeDescriptions = [
                        'acak' => 'Password unik 8 karakter dibuat otomatis untuk setiap siswa.',
                        'nisn' => 'Password disamakan dengan NISN masing-masing siswa.',
                        'tanggal_lahir' => 'Password memakai tanggal lahir format ddmmyyyy, contoh 12052011.',
                        'custom' => 'Satu password yang sama untuk semua siswa dalam cakupan ini.',
                    ];
                @endphp

                <form
                    id="form-atur-password"
                    method="POST"
                    action="{{ route('admin.manajemen-password.update') }}"
                    x-data="{
                        mode: @js(old('mode', 'nisn')),
                        scopeLabel: @js($scopeLabel),
                        totalTarget: @js($totalTarget),
                        modeLabels: @js($modes),
                    }"
                >
                    @csrf
                    <input type="hidden" name="kelas_id" value="{{ $selectedKelasId }}">

                    @if ($errors->hasAny(['kelas_id', 'mode', 'custom_password']))
                        <div class="mx-4 mt-4 flex items-start gap-2.5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 sm:mx-5">
                            <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="M12 8v4" /><path d="M12 16h.01" /></svg>
                            <span>Periksa kembali isian yang ditandai merah di bawah, lalu coba simpan lagi.</span>
                        </div>
                    @endif

                    <div class="space-y-5 p-4 sm:p-5">
                        <div>
                            <span class="mb-2 block text-sm font-medium text-slate-800">Mode Password</span>
                            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                                @foreach ($modes as $modeValue => $modeLabel)
                                    <div>
                                        <input
                                            type="radio"
                                            id="atur-mode-{{ $modeValue }}"
                                            name="mode"
                                            value="{{ $modeValue }}"
                                            x-model="mode"
                                            @checked(old('mode', 'nisn') === $modeValue)
                                            class="peer sr-only"
                                        />
                                        <label
                                            for="atur-mode-{{ $modeValue }}"
                                            class="flex h-full cursor-pointer flex-col gap-1 rounded-lg border border-slate-200 bg-white p-3 text-left transition-colors duration-150 hover:bg-slate-50 peer-checked:border-blue-800 peer-checked:bg-blue-50 peer-checked:ring-1 peer-checked:ring-blue-800/20 peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-blue-800"
                                        >
                                            <span class="text-sm font-semibold text-slate-900">{{ $modeLabel }}</span>
                                            <span class="text-xs leading-relaxed text-slate-600">{{ $modeDescriptions[$modeValue] ?? '' }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                            @error('mode')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div x-show="mode === 'custom'" x-cloak class="max-w-md">
                            <label for="atur-custom-password" class="mb-1.5 block text-sm font-medium text-slate-800">Password Custom</label>
                            <input
                                id="atur-custom-password"
                                name="custom_password"
                                type="text"
                                value="{{ old('custom_password') }}"
                                minlength="6"
                                maxlength="100"
                                autocomplete="off"
                                placeholder="Minimal 6 karakter"
                                x-bind:required="mode === 'custom'"
                                aria-invalid="{{ $errors->has('custom_password') ? 'true' : 'false' }}"
                                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 font-mono text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:font-sans placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                            />
                            @error('custom_password')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                            <p class="mt-2 text-xs text-slate-500">Password ini akan dipakai oleh seluruh siswa pada cakupan {{ $scopeLabel }}.</p>
                        </div>

                        <div class="flex items-start gap-3 rounded-lg border border-blue-200 bg-blue-50/70 px-4 py-3.5">
                            <svg class="mt-0.5 size-4 shrink-0 text-blue-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="M12 16v-4" /><path d="M12 8h.01" /></svg>
                            <div class="min-w-0 flex-1 text-sm text-slate-700">
                                <p>
                                    Password <span class="font-semibold text-slate-900" x-text="totalTarget"></span> siswa pada
                                    <span class="font-semibold text-slate-900" x-text="scopeLabel"></span> akan diganti dengan mode
                                    <span class="font-semibold text-blue-800" x-text="modeLabels[mode] || ''"></span>.
                                </p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600" x-show="mode === 'acak'">Setiap siswa mendapat password acak 8 karakter yang berbeda satu sama lain.</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600" x-show="mode === 'nisn'">Password setiap siswa sama dengan NISN masing-masing. Siswa tanpa NISN akan dilewati.</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600" x-show="mode === 'tanggal_lahir'">Password memakai tanggal lahir dengan format ddmmyyyy (hari-bulan-tahun), contoh 12052011. Siswa tanpa tanggal lahir akan dilewati.</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600" x-show="mode === 'custom'">Seluruh siswa pada cakupan ini akan memakai password custom yang sama.</p>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 border-t border-slate-200 bg-slate-50/60 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                        <p class="text-xs leading-relaxed text-slate-500">
                            Perubahan berlaku untuk <span class="font-medium text-slate-700 tabular-nums">{{ $totalTarget }} siswa</span> pada {{ $scopeLabel }}, bukan hanya halaman yang tampil.
                        </p>
                        <button
                            type="submit"
                            id="simpan-password-btn"
                            class="inline-flex h-9 shrink-0 cursor-pointer items-center justify-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                        >
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2" /><path d="M7 11V7a5 5 0 0 1 10 0v4" /></svg>
                            <span>Simpan Password {{ $totalTarget }} Siswa</span>
                        </button>
                    </div>
                </form>
            @endif
        </section>
    </div>

    <script>
        (function () {
            const form = document.getElementById('form-atur-password');

            if (!form) {
                return;
            }

            form.addEventListener('submit', function (event) {
                event.preventDefault();

                const modeInput = form.querySelector('input[name="mode"]:checked');
                const mode = modeInput ? modeInput.value : '';
                const labels = @js($modes);
                const scope = @js($scopeLabel);
                const total = @js($totalTarget);
                const modeLabel = labels[mode] || mode;
                const message = 'Password ' + total + ' siswa pada ' + scope
                    + ' akan diganti dengan mode ' + modeLabel
                    + '. Password lama tidak dapat dikembalikan. Lanjutkan?';

                const submitForm = function () {
                    form.submit();
                };

                if (window.Swal && typeof window.Swal.fire === 'function') {
                    window.Swal.fire({
                        icon: 'warning',
                        title: 'Simpan Perubahan Password?',
                        text: message,
                        showCancelButton: true,
                        confirmButtonText: 'Ya, simpan password',
                        cancelButtonText: 'Batal',
                        confirmButtonColor: '#1e40af',
                        cancelButtonColor: '#64748b',
                        reverseButtons: true,
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            submitForm();
                        }
                    });
                } else if (window.confirm(message)) {
                    submitForm();
                }
            });
        })();
    </script>
</x-app-layout>
