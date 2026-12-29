<x-app-layout>
    <x-slot name="breadcrumb">Data Siswa</x-slot>

    <x-slot name="header">
        @php
            $exportQuery = array_filter([
                'search' => $search !== '' ? $search : null,
                'tingkat_id' => $selectedTingkatId !== '' ? $selectedTingkatId : null,
                'kelas_id' => $selectedKelasId !== '' ? $selectedKelasId : null,
                'jenis_kelamin' => $selectedJenisKelamin !== '' ? $selectedJenisKelamin : null,
            ], fn ($value) => filled($value));
        @endphp
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Kelola Data Siswa</h1>
                <p class="mt-1 text-sm text-slate-600">Daftar buku induk peserta didik, data keluarga, riwayat pendidikan, dan kelengkapan berkas siswa.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('admin.students.import') }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50 hover:text-blue-800"
                >
                    <svg class="size-4 text-blue-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="17 8 12 3 7 8" /><line x1="12" x2="12" y1="3" y2="15" /></svg>
                    <span>Import</span>
                </a>

                <div class="relative" x-data="{ exportOpen: false }" @click.outside="exportOpen = false">
                    <button
                        type="button"
                        @click="exportOpen = !exportOpen"
                        :aria-expanded="exportOpen.toString()"
                        class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50 hover:text-blue-800"
                    >
                        <svg class="size-4 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="7 10 12 15 17 10" /><line x1="12" x2="12" y1="15" y2="3" /></svg>
                        <span>Export</span>
                        <svg class="size-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                    </button>

                    <div
                        x-show="exportOpen"
                        x-cloak
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 scale-95"
                        x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 scale-100"
                        x-transition:leave-end="opacity-0 scale-95"
                        class="absolute right-0 z-20 mt-1.5 w-44 origin-top-right rounded-xl bg-white p-1.5 shadow-lg ring-1 ring-slate-200"
                    >
                        <a
                            href="{{ route('admin.students.export', array_merge($exportQuery, ['format' => 'xlsx'])) }}"
                            class="flex h-9 items-center gap-2 rounded-lg px-2.5 text-xs font-medium text-slate-700 transition-colors hover:bg-blue-50 hover:text-blue-800"
                        >
                            <span>Excel (.xlsx)</span>
                        </a>
                        <a
                            href="{{ route('admin.students.export', array_merge($exportQuery, ['format' => 'csv'])) }}"
                            class="flex h-9 items-center gap-2 rounded-lg px-2.5 text-xs font-medium text-slate-700 transition-colors hover:bg-blue-50 hover:text-blue-800"
                        >
                            <span>CSV (.csv)</span>
                        </a>
                    </div>
                </div>

                @if ($totalAllStudents > 0)
                    <form
                        id="delete-all-students-form"
                        method="POST"
                        action="{{ route('admin.students.destroy-all') }}"
                        data-total-students="{{ $totalAllStudents }}"
                        class="inline"
                    >
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            id="delete-all-students-btn"
                            class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-3.5 text-sm font-medium text-red-700 shadow-xs transition-colors duration-150 hover:bg-red-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600"
                        >
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18" /><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" /><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" /><line x1="10" x2="10" y1="11" y2="17" /><line x1="14" x2="14" y1="11" y2="17" /></svg>
                            <span>Hapus Semua</span>
                        </button>
                    </form>
                @endif

                <a
                    href="{{ route('admin.naik-kelas.index') }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50 hover:text-blue-800"
                >
                    <svg class="size-4 text-blue-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5" /><path d="m5 12 7-7 7 7" /></svg>
                    <span>Naik Kelas</span>
                </a>

                <a
                    href="{{ route('admin.alumni.index') }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50 hover:text-blue-800"
                >
                    <svg class="size-4 text-amber-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 10v6M2 10l10-5 10 5-10 5z" /><path d="M6 12v5c3 3 9 3 12 0v-5" /></svg>
                    <span>Alumni</span>
                </a>

                <a
                    href="{{ route('admin.students.create') }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14" /><path d="M12 5v14" /></svg>
                    <span>Tambah Siswa</span>
                </a>
            </div>
        </div>
    </x-slot>

    @if (session('import_warnings') && count(session('import_warnings')) > 0)
        <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
            <p class="font-semibold">Catatan Import:</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                @foreach (array_slice(session('import_warnings'), 0, 5) as $warning)
                    <li>{{ $warning }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
        <!-- Search & Filter Toolbar -->
        <form method="GET" action="{{ route('admin.students.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4">
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative min-w-[210px] flex-1 sm:max-w-xs">
                    <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34" /><circle cx="11" cy="11" r="8" /></svg>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari nama, NISN, NIPD, kelas..."
                        aria-label="Cari siswa"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    />
                </div>

                <div class="w-full sm:w-44">
                    <select
                        name="tingkat_id"
                        aria-label="Filter tingkat"
                        onchange="const k = this.form.querySelector('[name=kelas_id]'); if (k) k.value = ''; this.form.submit();"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">Semua Tingkat</option>
                        @foreach ($tingkats as $tingkatOption)
                            <option value="{{ $tingkatOption->id }}" @selected((string) $selectedTingkatId === (string) $tingkatOption->id)>
                                {{ $tingkatOption->kode_tingkat }} — {{ $tingkatOption->nama_tingkat }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-44">
                    <select
                        name="kelas_id"
                        aria-label="Filter kelas"
                        onchange="this.form.submit()"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">Semua Kelas</option>
                        @foreach ($kelasList as $kelasOption)
                            <option value="{{ $kelasOption->id }}" @selected((string) $selectedKelasId === (string) $kelasOption->id)>
                                {{ $kelasOption->nama_kelas }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-36">
                    <select
                        name="jenis_kelamin"
                        aria-label="Filter jenis kelamin"
                        onchange="this.form.submit()"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">Semua L/P</option>
                        <option value="L" @selected($selectedJenisKelamin === 'L')>Laki-laki</option>
                        <option value="P" @selected($selectedJenisKelamin === 'P')>Perempuan</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900"
                    >
                        Cari
                    </button>

                    @if ($search !== '' || $selectedTingkatId !== '' || $selectedKelasId !== '' || $selectedJenisKelamin !== '')
                        <a
                            href="{{ route('admin.students.index') }}"
                            class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            <!-- Summary Counts: Total Siswa, L = X, P = Y -->
            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-800 ring-1 ring-inset ring-slate-600/20 tabular-nums">
                        <span class="size-1.5 rounded-full bg-slate-700" aria-hidden="true"></span>
                        Total Siswa = {{ $students->total() }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-800 ring-1 ring-inset ring-blue-800/20 tabular-nums">
                        <span class="size-1.5 rounded-full bg-blue-700" aria-hidden="true"></span>
                        L = {{ $countL }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20 tabular-nums">
                        <span class="size-1.5 rounded-full bg-rose-600" aria-hidden="true"></span>
                        P = {{ $countP }}
                    </span>
                </div>

                <p class="text-xs text-slate-500 tabular-nums">
                    Total: <span class="font-semibold text-slate-800">{{ $students->total() }}</span> siswa
                </p>
            </div>
        </form>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                    <tr>
                        <th scope="col" class="py-3 pr-4 pl-4 sm:pl-5">#</th>
                        <th scope="col" class="px-4 py-3">Nama Siswa</th>
                        <th scope="col" class="px-4 py-3">NISN / NIK / NIPD</th>
                        <th scope="col" class="px-4 py-3">Kelas</th>
                        <th scope="col" class="px-4 py-3">L/P &amp; TTL</th>
                        <th scope="col" class="px-4 py-3">Kontak / Tinggal</th>
                        <th scope="col" class="px-4 py-3">Berkas</th>
                        <th scope="col" class="py-3 pr-4 pl-4 text-right sm:pr-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($students as $student)
                        @php
                            $editParams = array_filter([
                                'student' => $student,
                                'search' => $search !== '' ? $search : null,
                                'tingkat_id' => $selectedTingkatId !== '' ? $selectedTingkatId : null,
                                'kelas_id' => $selectedKelasId !== '' ? $selectedKelasId : null,
                                'jenis_kelamin' => $selectedJenisKelamin !== '' ? $selectedJenisKelamin : null,
                                'page' => $students->currentPage() > 1 ? $students->currentPage() : null,
                            ], fn ($value) => filled($value));
                            $avatarThumbUrl = $student->avatarThumbUrl();
                        @endphp
                        <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                            <td class="py-3 pr-4 pl-4 text-slate-500 tabular-nums sm:pl-5">
                                {{ ($students->currentPage() - 1) * $students->perPage() + $loop->iteration }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2.5">
                                    @if ($avatarThumbUrl)
                                        <img
                                            src="{{ $avatarThumbUrl }}"
                                            alt="{{ $student->nama }}"
                                            width="32"
                                            height="32"
                                            loading="lazy"
                                            decoding="async"
                                            class="size-8 shrink-0 rounded-full object-cover ring-1 ring-slate-200"
                                        />
                                    @else
                                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-blue-800 text-xs font-semibold text-white">
                                            {{ $student->initials() }}
                                        </span>
                                    @endif
                                    <div>
                                        <div class="font-medium text-slate-900">{{ $student->nama }}</div>
                                        <div class="text-xs text-slate-500">
                                            {{ $student->nama_panggilan ? 'Panggilan: '.$student->nama_panggilan : ($student->user?->email ?? '-') }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs tabular-nums">
                                <div class="font-medium text-slate-800">NISN: {{ $student->nisn ?: '-' }}</div>
                                <div class="text-slate-500">NIK: {{ $student->nik ?: '-' }}</div>
                                <div class="text-slate-500">NIPD: {{ $student->nipd ?: '-' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                @if ($student->kelas)
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20">
                                        {{ $student->kelas->nama_kelas }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">Belum diatur</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-xs font-medium text-slate-800">{{ $student->jenisKelaminLabel() }}</div>
                                <div class="text-xs text-slate-500">{{ $student->ttlLabel() }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-xs font-medium text-slate-800 tabular-nums">{{ $student->no_telepon ?: '-' }}</div>
                                <div class="text-xs text-slate-500">{{ $student->tinggal_dengan ?: '-' }}</div>
                            </td>
                            <td class="px-4 py-3 tabular-nums">
                                <span class="text-xs font-semibold text-slate-900">{{ $student->submissions_count }}</span>
                                <span class="text-xs text-slate-500">/ {{ $totalDocumentTypes }} berkas</span>
                            </td>
                            <td class="py-3 pr-4 pl-4 text-right sm:pr-5">
                                <div class="inline-flex items-center gap-1.5">
                                    <a
                                        href="{{ route('admin.students.edit', $editParams) }}"
                                        class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800"
                                    >
                                        Kelola Data
                                    </a>

                                    <a
                                        href="{{ route('admin.students.buku-induk', $student) }}"
                                        title="Unduh PDF Buku Induk {{ $student->nama }}"
                                        class="inline-flex h-8 items-center gap-1 rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800"
                                    >
                                        <svg class="size-3.5 text-blue-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H19a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H6.5a1 1 0 0 1 0-5H20" /><path d="M8 7h6" /><path d="M8 11h8" /></svg>
                                        <span>Buku Induk</span>
                                    </a>

                                    <a
                                        href="{{ route('admin.students.kartu', $student) }}"
                                        class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800"
                                    >
                                        Kartu
                                    </a>

                                    <a
                                        href="{{ route('admin.students.documents', $editParams) }}"
                                        class="inline-flex h-8 items-center rounded-md border border-blue-200 bg-blue-50 px-2.5 text-xs font-medium text-blue-800 transition-colors duration-150 hover:bg-blue-100"
                                    >
                                        Berkas
                                    </a>

                                    <form method="POST" action="{{ route('admin.students.destroy', $student) }}" class="inline delete-student-form" data-student-name="{{ $student->nama }}">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="filter_search" value="{{ $search }}">
                                        <input type="hidden" name="filter_tingkat_id" value="{{ $selectedTingkatId }}">
                                        <input type="hidden" name="filter_kelas_id" value="{{ $selectedKelasId }}">
                                        <input type="hidden" name="filter_jenis_kelamin" value="{{ $selectedJenisKelamin }}">
                                        <input type="hidden" name="filter_page" value="{{ $students->currentPage() }}">
                                        <button
                                            type="submit"
                                            class="inline-flex h-8 cursor-pointer items-center rounded-md border border-red-200 bg-white px-2.5 text-xs font-medium text-red-600 transition-colors duration-150 hover:bg-red-50"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">
                                Tidak ada data siswa yang sesuai dengan pencarian atau filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if ($students->hasPages() || $students->total() > 0)
            <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <p class="text-xs text-slate-500 tabular-nums">
                    @if ($students->total() > 0)
                        Menampilkan <span class="font-medium text-slate-800">{{ $students->firstItem() }}</span>–<span class="font-medium text-slate-800">{{ $students->lastItem() }}</span> dari <span class="font-medium text-slate-800">{{ $students->total() }}</span> siswa
                    @else
                        0 siswa
                    @endif
                </p>
                <div>
                    {{ $students->links() }}
                </div>
            </div>
        @endif
    </div>

    <script>
        document.querySelectorAll('.delete-student-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                const studentName = form.getAttribute('data-student-name') || 'siswa ini';

                if (typeof window.Swal === 'function') {
                    window.Swal.fire({
                        title: 'Hapus data siswa?',
                        text: 'Seluruh data dan berkas milik ' + studentName + ' akan dihapus permanen.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc2626',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, hapus',
                        cancelButtonText: 'Batal',
                        reverseButtons: true,
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                } else if (window.confirm('Hapus seluruh data dan berkas milik ' + studentName + '?')) {
                    form.submit();
                }
            });
        });

        document.getElementById('delete-all-students-form')?.addEventListener('submit', function (event) {
            event.preventDefault();
            const form = this;
            const totalStudents = form.getAttribute('data-total-students') || '0';

            if (typeof window.Swal !== 'function') {
                if (window.confirm('Hapus seluruh ' + totalStudents + ' data siswa?') &&
                    window.confirm('Konfirmasi terakhir: data tidak dapat dikembalikan. Tetap hapus semua?')) {
                    form.submit();
                }
                return;
            }

            window.Swal.fire({
                title: 'Hapus semua data siswa?',
                text: 'Anda akan menghapus seluruh ' + totalStudents + ' data siswa beserta berkas dan foto profilnya.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Lanjutkan',
                cancelButtonText: 'Batal',
                reverseButtons: true,
            }).then(function (firstResult) {
                if (!firstResult.isConfirmed) {
                    return;
                }

                window.Swal.fire({
                    title: 'Konfirmasi Terakhir!',
                    text: 'Data yang sudah dihapus TIDAK DAPAT dikembalikan. Apakah Anda benar-benar yakin ingin menghapus semua data siswa?',
                    icon: 'error',
                    showCancelButton: true,
                    confirmButtonColor: '#b91c1c',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, Hapus Semua Permanen',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                }).then(function (secondResult) {
                    if (secondResult.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });
    </script>
</x-app-layout>
