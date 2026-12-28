<x-app-layout>
    <x-slot name="breadcrumb">Manajemen Password Siswa / Ubah Password Siswa</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Ubah Password Siswa</h1>
                <p class="mt-1 text-sm text-slate-600">Atur password login baru untuk satu siswa ini saja.</p>
            </div>
            <a
                href="{{ $backUrl }}"
                class="inline-flex h-9 shrink-0 items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7" /><path d="M19 12H5" /></svg>
                <span>Kembali</span>
            </a>
        </div>
    </x-slot>

    <div class="max-w-3xl space-y-5">
        <!-- Informasi Siswa -->
        <section class="rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80 sm:p-5">
            <div class="flex flex-wrap items-start gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-blue-800 text-sm font-semibold text-white">
                    {{ mb_strtoupper(mb_substr($student->nama ?: '-', 0, 2)) }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-base font-semibold text-slate-900">{{ $student->nama ?: '-' }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">
                        NISN: <span class="font-mono text-slate-700">{{ $student->nisn ?: '-' }}</span>
                        · Kelas: <span class="font-medium text-slate-700">{{ $student->kelas?->nama_kelas ?? '-' }}</span>
                        @if ($student->kelas?->tingkat)
                            ({{ $student->kelas->tingkat->kode_tingkat }})
                        @endif
                    </p>
                </div>
                @if ($student->kelas?->tingkat)
                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20">
                        {{ $student->kelas->tingkat->kode_tingkat }}
                    </span>
                @endif
            </div>

            <dl class="mt-4 grid gap-3 border-t border-slate-200 pt-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium text-slate-500">Username (email login)</dt>
                    <dd class="mt-1 font-mono text-sm text-slate-800">{{ $student->user?->email ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Password Saat Ini</dt>
                    <dd class="mt-1">
                        @if ($loginPassword !== null && $loginPassword !== '')
                            <code class="inline-flex items-center rounded-md bg-slate-50 px-2 py-1 font-mono text-xs font-semibold text-slate-900 ring-1 ring-inset ring-slate-200">{{ $loginPassword }}</code>
                        @else
                            <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                Perlu diatur
                            </span>
                        @endif
                    </dd>
                </div>
            </dl>
        </section>

        <!-- Form Password Baru -->
        <section class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <div class="border-b border-slate-200 px-4 py-4 sm:px-5">
                <h2 class="text-base font-semibold tracking-tight text-slate-900">Password Baru</h2>
                <p class="mt-1 text-sm text-slate-600">Password ini langsung berlaku setelah disimpan dan tidak dapat dikembalikan ke password lama.</p>
            </div>

            <form method="POST" action="{{ route('admin.manajemen-password.siswa.update', ['student' => $student->id]) }}">
                @csrf
                <input type="hidden" name="filter_search" value="{{ $listQuery['search'] ?? '' }}">
                <input type="hidden" name="filter_tingkat_id" value="{{ $listQuery['tingkat_id'] ?? '' }}">
                <input type="hidden" name="filter_kelas_id" value="{{ $listQuery['kelas_id'] ?? '' }}">
                <input type="hidden" name="filter_page" value="{{ $listQuery['page'] ?? '' }}">

                @if ($errors->has('password'))
                    <div class="mx-4 mt-4 flex items-start gap-2.5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 sm:mx-5">
                        <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="M12 8v4" /><path d="M12 16h.01" /></svg>
                        <span>Periksa kembali password baru yang diisi, lalu coba simpan lagi.</span>
                    </div>
                @endif

                <div class="p-4 sm:p-5">
                    <label for="password-baru" class="mb-1.5 block text-sm font-medium text-slate-800">Password Baru</label>
                    <input
                        id="password-baru"
                        name="password"
                        type="text"
                        value="{{ old('password') }}"
                        required
                        minlength="6"
                        maxlength="100"
                        autocomplete="off"
                        placeholder="Minimal 6 karakter"
                        aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                        class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 font-mono text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:font-sans placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800 sm:max-w-md"
                    />
                    @error('password')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-2 text-xs text-slate-500">Gunakan minimal 6 karakter. Siswa login memakai username di atas dan password baru ini.</p>

                    @if (filled($student->nisn) || filled($tanggalLahirPassword))
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <span class="text-xs text-slate-500">Isi cepat:</span>
                            @if (filled($student->nisn))
                                <button
                                    type="button"
                                    data-fill-password="{{ $student->nisn }}"
                                    class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                                >
                                    Isi dengan NISN
                                </button>
                            @endif
                            @if (filled($tanggalLahirPassword))
                                <button
                                    type="button"
                                    data-fill-password="{{ $tanggalLahirPassword }}"
                                    class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                                >
                                    Isi tanggal lahir ({{ $tanggalLahirPassword }})
                                </button>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="flex justify-end gap-2.5 border-t border-slate-200 px-4 py-4 sm:px-5">
                    <a
                        href="{{ $backUrl }}"
                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="inline-flex h-9 cursor-pointer items-center justify-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2" /><path d="M7 11V7a5 5 0 0 1 10 0v4" /></svg>
                        <span>Simpan Password</span>
                    </button>
                </div>
            </form>
        </section>
    </div>

    <script>
        (function () {
            const input = document.getElementById('password-baru');
            if (!input) {
                return;
            }

            document.addEventListener('click', function (event) {
                const button = event.target.closest('[data-fill-password]');
                if (!button) {
                    return;
                }

                input.value = button.getAttribute('data-fill-password') || '';
                input.focus();
            });
        })();
    </script>
</x-app-layout>
