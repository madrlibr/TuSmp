<x-app-layout>
    <x-slot name="breadcrumb">Absensi Manual</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Absensi Manual</h1>
            <p class="mt-1 text-sm text-slate-600">Catat kehadiran tanpa scan. Pilih beberapa siswa sekaligus, lalu pantau hasilnya secara langsung.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-4">
        <section aria-labelledby="statistik-manual">
            <h2 id="statistik-manual" class="mb-2 text-sm font-semibold text-slate-800">Statistik Hari Ini</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ([
                    ['label' => 'Total tercatat', 'nilai' => array_sum($statistik), 'warna' => 'text-slate-900'],
                    ['label' => 'Hadir (H)', 'nilai' => $statistik['hadir'], 'warna' => 'text-blue-800'],
                    ['label' => 'Terlambat (T)', 'nilai' => $statistik['terlambat'], 'warna' => 'text-amber-800'],
                    ['label' => 'Sakit / Izin', 'nilai' => $statistik['sakit'] + $statistik['izin'], 'warna' => 'text-emerald-800'],
                    ['label' => 'Alpa (A)', 'nilai' => $statistik['alpa'], 'warna' => 'text-red-800'],
                ] as $kartu)
                    <div class="rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80">
                        <p class="text-xs font-medium text-slate-500">{{ $kartu['label'] }}</p>
                        <p class="mt-1 text-2xl font-semibold tabular-nums {{ $kartu['warna'] }}">{{ $kartu['nilai'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <form method="POST" action="{{ route('absensi.manual.store') }}" class="space-y-4 rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80">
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

            <div class="grid gap-4 lg:grid-cols-2">
                <fieldset>
                    <legend class="mb-1.5 text-sm font-medium text-slate-800">Jenis Absensi</legend>
                    <div class="grid grid-cols-3 gap-3">
                        <label class="flex min-h-14 cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 has-[:checked]:border-blue-800 has-[:checked]:bg-blue-50 focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-blue-800">
                            <input type="radio" id="manual-jenis-siswa" name="jenis" value="siswa" checked class="size-4 accent-blue-800">
                            <span class="text-sm font-medium text-slate-800">Siswa</span>
                        </label>
                        <label class="flex min-h-14 cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 has-[:checked]:border-blue-800 has-[:checked]:bg-blue-50 focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-blue-800">
                            <input type="radio" id="manual-jenis-guru" name="jenis" value="guru" @checked(old('jenis') === 'guru') class="size-4 accent-blue-800">
                            <span class="text-sm font-medium text-slate-800">Guru</span>
                        </label>
                        <label class="flex min-h-14 cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 has-[:checked]:border-blue-800 has-[:checked]:bg-blue-50 focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-blue-800">
                            <input type="radio" id="manual-jenis-tendik" name="jenis" value="tendik" @checked(old('jenis') === 'tendik') class="size-4 accent-blue-800">
                            <span class="text-sm font-medium text-slate-800">Tendik</span>
                        </label>
                    </div>
                </fieldset>

                <fieldset id="manual-mode">
                    <legend class="mb-1.5 text-sm font-medium text-slate-800">Mode</legend>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex min-h-14 cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-3.5 has-[:checked]:border-blue-800 has-[:checked]:bg-blue-50 focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-blue-800">
                            <input type="radio" name="mode" value="masuk" @checked(old('mode', 'masuk') === 'masuk') class="size-4 accent-blue-800">
                            <span class="text-sm font-medium text-slate-800">Masuk</span>
                        </label>
                        <label class="flex min-h-14 cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-3.5 has-[:checked]:border-blue-800 has-[:checked]:bg-blue-50 focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-blue-800">
                            <input type="radio" name="mode" value="pulang" @checked(old('mode') === 'pulang') class="size-4 accent-blue-800">
                            <span class="text-sm font-medium text-slate-800">Pulang</span>
                        </label>
                    </div>
                </fieldset>
            </div>

            <div id="manual-siswa">
                <div class="mb-2 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Pilih Siswa</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Centang satu atau beberapa siswa. Gunakan filter untuk mempersempit daftar.</p>
                    </div>
                    <div class="flex flex-wrap items-end gap-2">
                        <div>
                            <label for="manual-tingkat" class="mb-1 block text-xs font-medium text-slate-700">Tingkat</label>
                            <select id="manual-tingkat" name="tingkat_id" class="block h-11 rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                                <option value="">Semua</option>
                                @foreach ($tingkats as $tingkat)
                                    <option value="{{ $tingkat->id }}">{{ $tingkat->nama_tingkat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="manual-kelas" class="mb-1 block text-xs font-medium text-slate-700">Rombel</label>
                            <select id="manual-kelas" name="kelas_id" class="block h-11 rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                                <option value="">Semua</option>
                                @foreach ($kelases as $kelas)
                                    <option value="{{ $kelas->id }}" data-tingkat="{{ $kelas->tingkat_id }}">{{ $kelas->nama_kelas }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="manual-cari" class="mb-1 block text-xs font-medium text-slate-700">Cari</label>
                            <input id="manual-cari" type="text" placeholder="Nama / NISN" class="block h-11 rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                        </div>
                        <button type="button" id="manual-pilih-terfilter" class="inline-flex h-11 cursor-pointer items-center rounded-lg border border-blue-200 bg-blue-50 px-3 text-sm font-medium text-blue-800 transition-colors duration-150 hover:bg-blue-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Pilih terfilter</button>
                        <button type="button" id="manual-hapus-pilihan" class="inline-flex h-11 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Hapus pilihan</button>
                    </div>
                </div>

                <div class="max-h-72 overflow-auto rounded-lg border border-slate-200">
                    <table class="w-full text-left text-sm">
                        <thead class="sticky top-0 border-b border-slate-200 bg-slate-50 text-xs font-medium text-slate-600">
                            <tr>
                                <th scope="col" class="px-3.5 py-2.5"><span class="sr-only">Pilih</span></th>
                                <th scope="col" class="px-3 py-2.5">Nama</th>
                                <th scope="col" class="px-3 py-2.5">NISN</th>
                                <th scope="col" class="px-3 py-2.5">Rombel</th>
                            </tr>
                        </thead>
                        <tbody id="manual-daftar-siswa" class="divide-y divide-slate-200">
                            @foreach ($siswas as $siswa)
                                <tr
                                    class="baris-siswa transition-colors duration-150 hover:bg-blue-50/40"
                                    data-tingkat="{{ $siswa->kelas?->tingkat_id ?? '' }}"
                                    data-kelas="{{ $siswa->kelas_id ?? '' }}"
                                    data-teks="{{ strtolower($siswa->nama.' '.$siswa->nisn.' '.($siswa->kelas?->nama_kelas ?? '')) }}"
                                >
                                    <td class="px-3.5 py-2.5">
                                        <input type="checkbox" name="student_ids[]" value="{{ $siswa->id }}" class="pilih-siswa size-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800" aria-label="Pilih {{ $siswa->nama }}">
                                    </td>
                                    <td class="px-3 py-2.5 font-medium text-slate-900">{{ $siswa->nama }}</td>
                                    <td class="px-3 py-2.5 font-mono text-xs text-slate-600">{{ $siswa->nisn }}</td>
                                    <td class="px-3 py-2.5 text-slate-600">{{ $siswa->kelas?->nama_kelas ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p id="manual-jumlah-pilih" class="mt-1.5 text-xs text-slate-500">0 siswa dipilih.</p>
            </div>

            <div id="manual-guru" hidden>
                <div class="mb-2 flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Pilih Guru</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Centang satu atau beberapa guru.</p>
                    </div>
                    <div>
                        <label for="manual-cari-guru" class="mb-1 block text-xs font-medium text-slate-700">Cari guru</label>
                        <input id="manual-cari-guru" type="text" placeholder="Nama guru" class="block h-11 rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    </div>
                </div>
                <div class="max-h-72 overflow-auto rounded-lg border border-slate-200">
                    <table class="w-full text-left text-sm">
                        <thead class="sticky top-0 border-b border-slate-200 bg-slate-50 text-xs font-medium text-slate-600">
                            <tr>
                                <th scope="col" class="px-3.5 py-2.5"><span class="sr-only">Pilih</span></th>
                                <th scope="col" class="px-3 py-2.5">Nama</th>
                                <th scope="col" class="px-3 py-2.5">Role</th>
                            </tr>
                        </thead>
                        <tbody id="manual-daftar-guru" class="divide-y divide-slate-200">
                            @foreach ($gurus as $guru)
                                <tr class="baris-guru transition-colors duration-150 hover:bg-blue-50/40" data-teks="{{ strtolower($guru->name) }}">
                                    <td class="px-3.5 py-2.5">
                                        <input type="checkbox" name="user_ids[]" value="{{ $guru->id }}" class="pilih-guru size-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800" aria-label="Pilih {{ $guru->name }}">
                                    </td>
                                    <td class="px-3 py-2.5 font-medium text-slate-900">{{ $guru->name }}</td>
                                    <td class="px-3 py-2.5 text-slate-600">{{ ucfirst($guru->role) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p id="manual-jumlah-guru" class="mt-1.5 text-xs text-slate-500">0 guru dipilih.</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-[14rem_minmax(0,1fr)]">
                    <div>
                        <label for="manual-cakupan" class="mb-1.5 block text-sm font-medium text-slate-800">Cakupan Guru</label>
                        <select id="manual-cakupan" name="cakupan" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                            <option value="slot" @selected(old('cakupan', 'slot') === 'slot')>Per Jam Pelajaran</option>
                            <option value="harian" @selected(old('cakupan') === 'harian')>Sehari Penuh (luar jadwal)</option>
                        </select>
                        <p class="mt-1 text-xs text-slate-500">Gunakan "Sehari Penuh" bila ada acara/rapat dadakan tanpa jadwal mengajar.</p>
                    </div>

                    <div id="manual-slot-jam">
                        <span class="mb-1.5 block text-sm font-medium text-slate-800">Pilih Jam Pelajaran</span>
                        @forelse($jamPelajaranHariIni as $jam)
                            <label class="mb-2 flex cursor-pointer items-start gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 transition-colors duration-150 hover:bg-blue-50/40">
                                <input
                                    type="checkbox"
                                    name="jam_pelajaran_ids[]"
                                    value="{{ $jam->id }}"
                                    @checked(in_array($jam->id, array_map('intval', (array) old('jam_pelajaran_ids', []))))
                                    class="pilih-jam mt-0.5 size-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800"
                                >
                                <span class="min-w-0 text-xs">
                                    <span class="font-semibold text-slate-900">Jam ke-{{ $jam->urutan }} · {{ substr((string) $jam->jam_mulai, 0, 5) }}–{{ substr((string) $jam->jam_selesai, 0, 5) }}</span>
                                    <span class="mt-0.5 block text-slate-500">
                                        @forelse($jam->jadwalPelajaran as $sel)
                                            {{ $sel->kelas?->nama_kelas ?? '-' }} · {{ $sel->mataPelajaran?->nama_mata_pelajaran ?? '-' }}{{ ! $loop->last ? ' | ' : '' }}
                                        @empty
                                            Belum ada jadwal di jam ini
                                        @endforelse
                                    </span>
                                </span>
                            </label>
                        @empty
                            <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-3 text-xs text-slate-500">Belum ada jam pelajaran aktif hari ini. Pilih cakupan "Sehari Penuh" bila diperlukan.</p>
                        @endforelse
                        @error('jam_pelajaran_ids')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div id="manual-tendik" hidden>
                <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_16rem]">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Pilih Tendik</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Satu entri per tendik per hari. Centang satu atau beberapa tendik.</p>
                        <div class="mt-2 max-h-60 overflow-auto rounded-lg border border-slate-200">
                            <table class="w-full text-left text-sm">
                                <thead class="sticky top-0 border-b border-slate-200 bg-slate-50 text-xs font-medium text-slate-600">
                                    <tr>
                                        <th scope="col" class="px-3.5 py-2.5"><span class="sr-only">Pilih</span></th>
                                        <th scope="col" class="px-3 py-2.5">Nama</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200">
                                    @forelse($tendiks as $tendik)
                                        <tr class="baris-tendik transition-colors duration-150 hover:bg-blue-50/40" data-teks="{{ strtolower($tendik->name) }}">
                                            <td class="px-3.5 py-2.5">
                                                <input type="checkbox" name="user_ids[]" value="{{ $tendik->id }}" class="pilih-tendik size-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800" aria-label="Pilih {{ $tendik->name }}">
                                            </td>
                                            <td class="px-3 py-2.5 font-medium text-slate-900">{{ $tendik->name }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="2" class="px-4 py-6 text-center text-xs text-slate-500">Belum ada akun tendik.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <p id="manual-jumlah-tendik" class="mt-1.5 text-xs text-slate-500">0 tendik dipilih.</p>
                    </div>
                    <div>
                        <label for="manual-ruangan" class="mb-1.5 block text-sm font-medium text-slate-800">Ruangan <span class="font-normal text-slate-500">(opsional, untuk Hadir)</span></label>
                        <select id="manual-ruangan" name="ruangan_id" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                            <option value="">Tanpa ruangan</option>
                            @foreach($ruangans as $ruangan)
                                <option value="{{ $ruangan->id }}" @selected((string) old('ruangan_id') === (string) $ruangan->id)>{{ $ruangan->nama_ruangan }} ({{ $ruangan->kode_ruangan }})</option>
                            @endforeach
                        </select>
                        @error('ruangan_id')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="manual-tanggal" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal</label>
                    <input id="manual-tanggal" name="tanggal" type="date" value="{{ old('tanggal', $tanggalHariIni) }}" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                </div>
                <div>
                    <label for="manual-waktu" class="mb-1.5 block text-sm font-medium text-slate-800">Waktu</label>
                    <input id="manual-waktu" name="waktu" type="datetime-local" value="{{ old('waktu', now('Asia/Jakarta')->format('Y-m-d\TH:i')) }}" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                    <p class="mt-1 text-xs text-slate-500">Diisi otomatis dengan waktu sekarang (Asia/Jakarta). Boleh diubah bila diperlukan.</p>
                </div>
            </div>

            <div>
                <label for="manual-status" class="mb-1.5 block text-sm font-medium text-slate-800">Status</label>
                <select id="manual-status" name="status" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="hadir" @selected(old('status') === 'hadir')>Hadir (H)</option>
                    <option value="terlambat" @selected(old('status') === 'terlambat') id="status-terlambat">Terlambat (T)</option>
                    <option value="sakit" @selected(old('status') === 'sakit')>Sakit (S)</option>
                    <option value="izin" @selected(old('status') === 'izin')>Izin (I)</option>
                    <option value="alpa" id="status-alpa" @selected(old('status') === 'alpa')>Alpa (A)</option>
                </select>
                <p class="mt-1 text-xs text-slate-500">Guru &amp; Tendik hanya mengenal Hadir, Sakit, dan Izin; absensi Guru dicatat per jam pelajaran, Tendik sekali sehari.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="manual-alasan" class="mb-1.5 block text-sm font-medium text-slate-800">Alasan</label>
                    <textarea id="manual-alasan" name="alasan" rows="2" maxlength="500" placeholder="Contoh: lupa scan, lapor ke piket" class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">{{ old('alasan') }}</textarea>
                </div>
                <div>
                    <label for="manual-keterangan" class="mb-1.5 block text-sm font-medium text-slate-800">Keterangan (opsional)</label>
                    <input id="manual-keterangan" name="keterangan" type="text" maxlength="500" value="{{ old('keterangan') }}" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                </div>
            </div>

            <div class="flex items-center justify-end border-t border-slate-200 pt-4">
                <button type="submit" class="inline-flex h-11 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Simpan Absensi Manual</button>
            </div>
        </form>

        <section aria-labelledby="manual-real-time" class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3 sm:px-5">
                <div>
                    <h2 id="manual-real-time" class="text-sm font-semibold text-slate-900">Tabel Absensi Real-time</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Data diperbarui otomatis setiap 15 detik.</p>
                </div>
                <button type="button" id="manual-segarakan" class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/></svg>
                    Segarkan
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-3 sm:pl-5">Nama</th>
                            <th scope="col" class="px-4 py-3">NISN</th>
                            <th scope="col" class="px-4 py-3">Rombel / Kelas</th>
                            <th scope="col" class="px-4 py-3">Jenis</th>
                            <th scope="col" class="px-4 py-3">Mode / Jam</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Waktu</th>
                            <th scope="col" class="px-4 py-3">Sumber</th>
                        </tr>
                    </thead>
                    <tbody id="manual-data-baris" class="divide-y divide-slate-200">
                        @forelse ($entri as $item)
                            <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                                <td class="px-4 py-3 font-medium text-slate-900 sm:pl-5">{{ $item['nama'] }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $item['nisn'] }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $item['kelas'] }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $item['jenis'] }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $item['mode'] }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $item['status'] === 'hadir' ? 'bg-emerald-50 text-emerald-800' : ($item['status'] === 'terlambat' ? 'bg-orange-50 text-orange-800' : ($item['status'] === 'alpa' ? 'bg-red-50 text-red-800' : 'bg-blue-50 text-blue-800')) }}">{{ $item['status_label'] }}</span>
                                </td>
                                <td class="px-4 py-3 tabular-nums text-slate-600">{{ $item['waktu'] }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ ucfirst($item['sumber']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">Belum ada absensi pada tanggal ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const jenisSiswa = document.getElementById('manual-jenis-siswa');
            const jenisGuru = document.getElementById('manual-jenis-guru');
            const jenisTendik = document.getElementById('manual-jenis-tendik');
            const panelSiswa = document.getElementById('manual-siswa');
            const panelGuru = document.getElementById('manual-guru');
            const panelTendik = document.getElementById('manual-tendik');
            const ruanganSelect = document.getElementById('manual-ruangan');
            const terlambat = document.getElementById('status-terlambat');
            const alpa = document.getElementById('status-alpa');
            const statusSelect = document.getElementById('manual-status');
            const modeField = document.getElementById('manual-mode');
            const cakupan = document.getElementById('manual-cakupan');
            const slotJam = document.getElementById('manual-slot-jam');
            const pilihJam = [...document.querySelectorAll('.pilih-jam')];
            const daftarSiswa = [...document.querySelectorAll('.baris-siswa')];
            const pilihSiswa = [...document.querySelectorAll('.pilih-siswa')];
            const jumlahPilih = document.getElementById('manual-jumlah-pilih');
            const filterTingkat = document.getElementById('manual-tingkat');
            const filterKelas = document.getElementById('manual-kelas');
            const filterCari = document.getElementById('manual-cari');
            const tanggalInput = document.getElementById('manual-tanggal');
            const waktuInput = document.getElementById('manual-waktu');
            const badanData = document.getElementById('manual-data-baris');

            function sesuaikanCakupan() {
                const untukSlot = jenisGuru.checked && cakupan.value === 'slot';
                slotJam.hidden = ! untukSlot;
                pilihJam.forEach(function (input) { input.disabled = ! untukSlot; });
            }

            function sesuaikanJenis() {
                const untukGuru = jenisGuru.checked;
                const untukTendik = jenisTendik.checked;
                const nonSiswa = untukGuru || untukTendik;

                modeField.hidden = nonSiswa;
                modeField.querySelectorAll('input').forEach(function (input) { input.disabled = nonSiswa; });
                panelSiswa.hidden = nonSiswa;
                panelGuru.hidden = ! untukGuru;
                panelTendik.hidden = ! untukTendik;
                panelSiswa.querySelectorAll('input').forEach(function (input) { input.disabled = nonSiswa; });
                panelGuru.querySelectorAll('input').forEach(function (input) { input.disabled = ! untukGuru; });
                panelTendik.querySelectorAll('input, select').forEach(function (input) { input.disabled = ! untukTendik; });
                cakupan.disabled = ! untukGuru;
                ruanganSelect.disabled = ! untukTendik;
                terlambat.disabled = nonSiswa;
                alpa.disabled = nonSiswa;

                if (nonSiswa && (statusSelect.value === 'terlambat' || statusSelect.value === 'alpa')) {
                    statusSelect.value = 'hadir';
                }

                sesuaikanCakupan();
            }

            const pilihGuru = [...document.querySelectorAll('.pilih-guru')];
            const jumlahGuru = document.getElementById('manual-jumlah-guru');
            const cariGuru = document.getElementById('manual-cari-guru');
            const pilihTendik = [...document.querySelectorAll('.pilih-tendik')];
            const jumlahTendik = document.getElementById('manual-jumlah-tendik');

            function perbaruiJumlah() {
                jumlahPilih.textContent = pilihSiswa.filter(function (input) { return input.checked; }).length + ' siswa dipilih.';
                jumlahGuru.textContent = pilihGuru.filter(function (input) { return input.checked; }).length + ' guru dipilih.';
                jumlahTendik.textContent = pilihTendik.filter(function (input) { return input.checked; }).length + ' tendik dipilih.';
            }

            function terapkanFilter() {
                const tingkat = filterTingkat.value;
                const kelas = filterKelas.value;
                const cari = filterCari.value.trim().toLowerCase();

                daftarSiswa.forEach(function (baris) {
                    const cocok = (! tingkat || baris.dataset.tingkat === tingkat)
                        && (! kelas || baris.dataset.kelas === kelas)
                        && (! cari || baris.dataset.teks.includes(cari));
                    baris.hidden = ! cocok;
                });
            }

            function warnaStatus(status) {
                return {
                    hadir: 'bg-emerald-50 text-emerald-800',
                    terlambat: 'bg-orange-50 text-orange-800',
                    sakit: 'bg-amber-50 text-amber-800',
                    izin: 'bg-blue-50 text-blue-800',
                    alpa: 'bg-red-50 text-red-800',
                }[status] || 'bg-blue-50 text-blue-800';
            }

            function aman(nilai) {
                return String(nilai ?? '').replace(/[&<>"']/g, function (karakter) {
                    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[karakter];
                });
            }

            async function segarkan() {
                if (! badanData) return;

                try {
                    const respons = await fetch('{{ route('absensi.manual.data') }}?tanggal=' + encodeURIComponent(tanggalInput.value), {
                        headers: { 'Accept': 'application/json' },
                    });

                    if (! respons.ok) return;

                    const baris = await respons.json();
                    badanData.innerHTML = '';

                    if (baris.length === 0) {
                        badanData.innerHTML = '<tr><td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">Belum ada absensi pada tanggal ini.</td></tr>';

                        return;
                    }

                    baris.forEach(function (item) {
                        const tr = document.createElement('tr');
                        tr.className = 'transition-colors duration-150 hover:bg-blue-50/40';
                        tr.innerHTML =
                            '<td class="px-4 py-3 font-medium text-slate-900 sm:pl-5">' + aman(item.nama) + '</td>' +
                            '<td class="px-4 py-3 font-mono text-xs text-slate-600">' + aman(item.nisn) + '</td>' +
                            '<td class="px-4 py-3 text-slate-600">' + aman(item.kelas) + '</td>' +
                            '<td class="px-4 py-3 text-slate-600">' + aman(item.jenis) + '</td>' +
                            '<td class="px-4 py-3 text-slate-600">' + aman(item.mode) + '</td>' +
                            '<td class="px-4 py-3"><span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ' + warnaStatus(item.status) + '">' + aman(item.status_label || item.status) + '</span></td>' +
                            '<td class="px-4 py-3 tabular-nums text-slate-600">' + aman(item.waktu) + '</td>' +
                            '<td class="px-4 py-3 text-slate-600">' + aman(item.sumber) + '</td>';
                        badanData.appendChild(tr);
                    });
                } catch (error) {
                    // Biarkan tabel terakhir tetap tampil bila jaringan gagal.
                }
            }

            jenisSiswa.addEventListener('change', sesuaikanJenis);
            jenisGuru.addEventListener('change', sesuaikanJenis);
            jenisTendik.addEventListener('change', sesuaikanJenis);
            cakupan.addEventListener('change', sesuaikanCakupan);
            pilihSiswa.forEach(function (input) { input.addEventListener('change', perbaruiJumlah); });
            pilihGuru.forEach(function (input) { input.addEventListener('change', perbaruiJumlah); });
            pilihTendik.forEach(function (input) { input.addEventListener('change', perbaruiJumlah); });

            cariGuru.addEventListener('input', function () {
                const cari = cariGuru.value.trim().toLowerCase();

                document.querySelectorAll('.baris-guru').forEach(function (baris) {
                    baris.hidden = !! cari && ! baris.dataset.teks.includes(cari);
                });
            });
            [filterTingkat, filterKelas, filterCari].forEach(function (input) { input.addEventListener('input', terapkanFilter); });

            filterTingkat.addEventListener('change', function () {
                [...filterKelas.options].forEach(function (opsi) {
                    opsi.hidden = !! filterTingkat.value && opsi.dataset.tingkat !== filterTingkat.value;
                });

                if (filterKelas.selectedOptions[0]?.hidden) filterKelas.value = '';
            });

            document.getElementById('manual-pilih-terfilter').addEventListener('click', function () {
                daftarSiswa.forEach(function (baris) {
                    if (! baris.hidden) baris.querySelector('.pilih-siswa').checked = true;
                });
                perbaruiJumlah();
            });

            document.getElementById('manual-hapus-pilihan').addEventListener('click', function () {
                [...pilihSiswa, ...pilihGuru].forEach(function (input) { input.checked = false; });
                perbaruiJumlah();
            });

            document.getElementById('manual-segarakan').addEventListener('click', segarkan);
            tanggalInput.addEventListener('change', segarkan);

            sesuaikanJenis();
            perbaruiJumlah();
            terapkanFilter();

            if (! waktuInput.value) {
                const sekarang = new Date();
                const patokan = new Date(sekarang.getTime() - sekarang.getTimezoneOffset() * 60000);
                waktuInput.value = patokan.toISOString().slice(0, 16);
            }

            segarkan();
            window.setInterval(segarkan, 15000);
        });
    </script>
</x-app-layout>
