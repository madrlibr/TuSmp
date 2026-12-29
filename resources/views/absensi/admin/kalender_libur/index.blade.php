<x-app-layout>
    <x-slot name="breadcrumb">Pengaturan Absensi / Kalender Libur</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Kelola Kalender Libur</h1>
            <p class="mt-1 text-sm text-slate-600">Libur sekolah, libur per tingkat atau rombel, dan jadwal jam khusus untuk acara tertentu.</p>
        </div>
    </x-slot>

    <div
        x-cloak
        x-data="{
            open: false,
            editing: null,
            fields: {
                tahun_ajaran_id: '',
                jenis: 'satuan',
                cakupan: 'seluruh',
                tipe: 'libur_penuh',
                tanggal_mulai: '',
                tanggal_selesai: '',
                target_tingkat_id: '',
                target_kelas_id: '',
                target_kelas_ids: [],
                keterangan: '',
                jam_masuk: null,
                toleransi_terlambat: null,
                jam_auto_alpa: null,
                jam_mulai_pulang: null,
                durasi_pulang: null,
                is_libur: false,
            },
            kosong() {
                return {
                    tahun_ajaran_id: '',
                    jenis: 'satuan',
                    cakupan: 'seluruh',
                    tipe: 'libur_penuh',
                    tanggal_mulai: '',
                    tanggal_selesai: '',
                    target_tingkat_id: '',
                    target_kelas_id: '',
                    keterangan: '',
                    jam_masuk: null,
                    toleransi_terlambat: null,
                    jam_auto_alpa: null,
                    jam_mulai_pulang: null,
                    durasi_pulang: null,
                    is_libur: false,
                };
            },
            bersihkanTarget() {
                if (this.fields.cakupan !== 'tingkat') this.fields.target_tingkat_id = '';
                if (this.fields.cakupan !== 'kelas') {
                    this.fields.target_kelas_id = '';
                    this.fields.target_kelas_ids = [];
                }
            },
            bersihkanOverride() {
                if (this.fields.tipe !== 'acara') {
                    this.fields.jam_masuk = null;
                    this.fields.toleransi_terlambat = null;
                    this.fields.jam_auto_alpa = null;
                    this.fields.jam_mulai_pulang = null;
                    this.fields.durasi_pulang = null;
                    this.fields.is_libur = false;
                }
            },
            bukaTambah() {
                this.editing = null;
                this.fields = this.kosong();
                this.open = true;
                window.document.getElementById('form-libur')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                this.$nextTick(() => this.$refs.jenis?.focus());
            },
            bukaEdit(data) {
                const o = data.jadwal_khusus || {};
                this.editing = data.id;
                this.fields = {
                    tahun_ajaran_id: data.tahun_ajaran_id ?? '',
                    jenis: data.jenis,
                    cakupan: data.cakupan,
                    tipe: data.tipe,
                    tanggal_mulai: data.tanggal_mulai,
                    tanggal_selesai: data.tanggal_selesai,
                    target_tingkat_id: data.target_tingkat_id ?? '',
                    target_kelas_id: data.target_kelas_id ?? '',
                    target_kelas_ids: data.target_kelas_ids ?? [],
                    keterangan: data.keterangan ?? '',
                    jam_masuk: o.jam_masuk ?? null,
                    toleransi_terlambat: o.toleransi_terlambat ?? null,
                    jam_auto_alpa: o.jam_auto_alpa ?? null,
                    jam_mulai_pulang: o.jam_mulai_pulang ?? null,
                    durasi_pulang: o.durasi_pulang ?? null,
                    is_libur: o.is_libur ?? false,
                };
                this.open = true;
                window.document.getElementById('form-libur')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                this.$nextTick(() => this.$refs.jenis?.focus());
            },
            tutup() {
                this.editing = null;
                this.fields = this.kosong();
            },
        }"
        @keydown.escape.window="tutup()"
        class="space-y-4"
    >
        <x-absensi.settings-tabs active="libur" />

        <div class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_24rem]">
            <div class="space-y-4">
        <section aria-labelledby="kalender-bulanan" class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-3 sm:px-5">
                <div>
                    <h2 id="kalender-bulanan" class="text-sm font-semibold text-slate-900">Kalender Bulanan</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $labelBulan }} · klik tanggal untuk menambah entri pada hari tersebut.</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.kalender-libur.index', array_filter(['tahun_ajaran_id' => $tahunAjaranId, 'bulan' => $bulanSebelumnya])) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800" aria-label="Bulan sebelumnya">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    </a>
                    <form method="GET" action="{{ route('admin.kalender-libur.index') }}">
                        @if ($tahunAjaranId !== '')
                            <input type="hidden" name="tahun_ajaran_id" value="{{ $tahunAjaranId }}">
                        @endif
                        <input id="kalender-bulan" name="bulan" type="month" value="{{ $bulan }}" class="block h-11 rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    </form>
                    <a href="{{ route('admin.kalender-libur.index', array_filter(['tahun_ajaran_id' => $tahunAjaranId, 'bulan' => $bulanBerikutnya])) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800" aria-label="Bulan berikutnya">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    </a>
                </div>
            </div>

            @php
                $peta = [];
                foreach ($entriBulan as $entri) {
                    $hari = (int) $entri->tanggal_mulai->format('d');
                    $sampai = (int) $entri->tanggal_selesai->format('d');
                    for ($h = $hari; $h <= $sampai && $h <= $jumlahHari; $h++) {
                        $peta[$h][] = $entri;
                    }
                }
            @endphp

            <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-50 text-center text-xs font-semibold text-slate-600">
                @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $namaHari)
                    <div class="px-1 py-2">{{ $namaHari }}</div>
                @endforeach
            </div>
            <div class="grid grid-cols-7">
                @for ($i = 0; $i < $offsetHari; $i++)
                    <div class="min-h-20 border-b border-r border-slate-100 bg-slate-50/50"></div>
                @endfor
                @for ($hari = 1; $hari <= $jumlahHari; $hari++)
                    <div class="min-h-20 border-b border-r border-slate-100 p-1.5">
                        <span class="inline-flex size-6 items-center justify-center rounded-full text-xs font-medium text-slate-700">{{ $hari }}</span>
                        <div class="mt-1 space-y-1">
                            @forelse ($peta[$hari] ?? [] as $entri)
                                <button
                                    type="button"
                                    @click="bukaEdit(@js([
                                        'id' => $entri->id,
                                        'tahun_ajaran_id' => $entri->tahun_ajaran_id,
                                        'jenis' => $entri->jenis,
                                        'tipe' => $entri->tipe,
                                        'cakupan' => $entri->cakupan,
                                        'tanggal_mulai' => $entri->tanggal_mulai->toDateString(),
                                        'tanggal_selesai' => $entri->tanggal_selesai->toDateString(),
                                        'keterangan' => $entri->keterangan,
                                        'target_tingkat_id' => $entri->target_tingkat_id,
                                        'target_kelas_id' => $entri->target_kelas_id,
                                        'target_kelas_ids' => $entri->daftarKelasIds(),
                                        'jadwal_khusus' => $entri->jadwalKhusus ? [
                                            'jam_masuk' => $entri->jadwalKhusus->jam_masuk,
                                            'toleransi_terlambat' => $entri->jadwalKhusus->toleransi_terlambat,
                                            'jam_auto_alpa' => $entri->jadwalKhusus->jam_auto_alpa,
                                            'jam_mulai_pulang' => $entri->jadwalKhusus->jam_mulai_pulang,
                                            'durasi_pulang' => $entri->jadwalKhusus->durasi_pulang,
                                            'is_libur' => $entri->jadwalKhusus->is_libur,
                                        ] : null,
                                    ]))"
                                    class="block w-full cursor-pointer truncate rounded-xs px-1.5 py-1 text-left text-[11px] font-medium transition-colors duration-150 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800 {{ $entri->tipe === 'libur_penuh' ? 'bg-amber-100 text-amber-900 hover:bg-amber-200' : 'bg-blue-100 text-blue-900 hover:bg-blue-200' }}"
                                    title="{{ $entri->keterangan ?: ucfirst(str_replace('_', ' ', $entri->tipe)) }}"
                                >
                                    {{ $entri->keterangan ?: ucfirst(str_replace('_', ' ', $entri->tipe)) }}
                                </button>
                            @empty
                            @endforelse
                        </div>
                    </div>
                @endfor
            </div>
        </section>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('admin.kalender-libur.index') }}" class="flex flex-wrap items-center gap-2">
                <label for="filter-tahun-libur" class="text-sm font-medium text-slate-700">Tahun ajaran</label>
                <select id="filter-tahun-libur" name="tahun_ajaran_id" class="block h-11 rounded-lg border-0 bg-white px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Semua tahun ajaran</option>
                    @foreach ($tahunAjarans as $tahun)
                        <option value="{{ $tahun->id }}" @selected((string) $tahun->id === $tahunAjaranId)>{{ $tahun->nama }}</option>
                    @endforeach
                </select>
                <button type="submit" class="inline-flex h-11 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Tampilkan</button>
            </form>

            <a
                href="{{ route('admin.kalender-libur.api') }}"
                class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-4 text-sm font-medium text-blue-800 transition-colors duration-150 hover:bg-blue-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
                <span>Tarik Libur Nasional (API)</span>
            </a>
        </div>

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <p class="font-medium">Data belum tersimpan. Periksa kembali isian berikut:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-2.5 sm:px-5">
                <p class="text-xs text-slate-500"><span id="jumlah-terpilih-libur">0</span> dipilih dari {{ $kalenderLiburs->total() }} hari libur</p>
                <div class="flex gap-2">
                    <button type="button" id="pilih-semua-libur" class="inline-flex min-h-11 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Pilih Semua</button>
                    <button type="button" id="kosongkan-pilihan-libur" class="inline-flex min-h-11 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Kosongkan</button>
                    <form method="POST" action="{{ route('admin.kalender-libur.hapus-banyak') }}" id="form-hapus-banyak-libur">
                        @csrf
                        <div id="ids-hapus-libur"></div>
                        <button type="submit" class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-3 text-xs font-medium text-red-700 transition-colors duration-150 hover:bg-red-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/></svg>
                            Hapus Terpilih
                        </button>
                    </form>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm whitespace-nowrap">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                        <tr>
                            <th scope="col" class="w-12 py-3 pl-4 sm:pl-5">
                                <input type="checkbox" id="pilih-semua-checkbox" class="size-4 cursor-pointer rounded border-slate-300 text-blue-800 focus:ring-blue-800" aria-label="Pilih semua baris">
                            </th>
                            <th scope="col" class="py-3 pr-4">Tanggal</th>
                            <th scope="col" class="px-4 py-3">Jenis</th>
                            <th scope="col" class="px-4 py-3">Cakupan</th>
                            <th scope="col" class="px-4 py-3">Tipe</th>
                            <th scope="col" class="px-4 py-3">Target</th>
                            <th scope="col" class="px-4 py-3">Jam Khusus</th>
                            <th scope="col" class="py-3 pr-4 pl-4 text-right sm:pr-5">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($kalenderLiburs as $item)
                            <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                                <td class="py-3 pl-4 sm:pl-5">
                                    <input type="checkbox" name="ids[]" value="{{ $item->id }}" class="pilih-libur size-4 cursor-pointer rounded border-slate-300 text-blue-800 focus:ring-blue-800" aria-label="Pilih libur {{ $item->keterangan ?: $item->tanggal_mulai->translatedFormat('d F Y') }}">
                                </td>
                                <td class="py-3 pr-4 text-slate-700">
                                    {{ $item->tanggal_mulai->translatedFormat('d F Y') }}
                                    @if ($item->tanggal_selesai->toDateString() !== $item->tanggal_mulai->toDateString())
                                        <span class="block text-xs text-slate-500">s.d. {{ $item->tanggal_selesai->translatedFormat('d F Y') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ ucfirst($item->jenis) }}</td>
                                <td class="px-4 py-3 text-slate-600">
                                    @if ($item->cakupan === 'kelas' && ! empty($item->daftarKelasIds()))
                                        @php $namaKelas = collect($item->daftarKelasIds())->map(fn ($id) => $kelasById[$id] ?? null)->filter()->values(); @endphp
                                        <span class="inline-flex flex-wrap gap-1">
                                            @foreach ($namaKelas as $nama)
                                                <span class="inline-flex rounded-full bg-blue-50 px-2 py-0.5 text-[11px] font-medium text-blue-800">{{ $nama }}</span>
                                            @endforeach
                                        </span>
                                    @elseif ($item->cakupan === 'tingkat')
                                        {{ $item->targetTingkat?->nama_tingkat ?? ucfirst($item->cakupan) }}
                                    @else
                                        <span class="inline-flex rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-medium text-sky-800">Semua Kelas</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($item->tipe === 'libur_penuh')
                                        <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-800/20">Libur penuh</span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20">Acara</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ $item->targetTingkat?->nama_tingkat ?? $item->targetKelas?->nama_kelas ?? 'Seluruh sekolah' }}
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    @if ($item->jadwalKhusus)
                                        {{ $item->jadwalKhusus->jam_mulai_pulang ?? 'Jam diatur' }}
                                    @else
                                        <span class="text-slate-400">Tidak ada</span>
                                    @endif
                                </td>
                                <td class="py-3 pr-4 pl-4 text-right sm:pr-5">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            @click="bukaEdit(@js([
                                                'id' => $item->id,
                                                'tahun_ajaran_id' => $item->tahun_ajaran_id,
                                                'jenis' => $item->jenis,
                                                'cakupan' => $item->cakupan,
                                                'tipe' => $item->tipe,
                                                'tanggal_mulai' => $item->tanggal_mulai->format('Y-m-d'),
                                                'tanggal_selesai' => $item->tanggal_selesai->format('Y-m-d'),
                                                'target_tingkat_id' => $item->target_tingkat_id,
                                                'target_kelas_id' => $item->target_kelas_id,
                                                'target_kelas_ids' => $item->daftarKelasIds(),
                                                'keterangan' => $item->keterangan,
                                                'jadwal_khusus' => $item->jadwalKhusus ? [
                                                    'jam_masuk' => $item->jadwalKhusus->jam_masuk,
                                                    'toleransi_terlambat' => $item->jadwalKhusus->toleransi_terlambat,
                                                    'jam_auto_alpa' => $item->jadwalKhusus->jam_auto_alpa,
                                                    'jam_mulai_pulang' => $item->jadwalKhusus->jam_mulai_pulang,
                                                    'durasi_pulang' => $item->jadwalKhusus->durasi_pulang,
                                                    'is_libur' => $item->jadwalKhusus->is_libur,
                                                ] : null,
                                            ]))"
                                            class="inline-flex h-11 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                                        >
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('admin.kalender-libur.destroy', $item) }}" class="inline delete-kalender-libur-form" data-nama="{{ $item->keterangan ?: $item->tanggal_mulai->translatedFormat('d F Y') }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex h-11 cursor-pointer items-center rounded-lg border border-red-200 bg-white px-3 text-xs font-medium text-red-600 transition-colors duration-150 hover:bg-red-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Belum ada entri kalender libur. Gunakan form Tambah Hari Libur di samping untuk membuat data pertama.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($kalenderLiburs->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 sm:px-5">
                    {{ $kalenderLiburs->links() }}
                </div>
            @endif
        </div>

            </div>

            <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80" id="form-libur">
                <h2 class="text-sm font-bold uppercase tracking-wide text-slate-900" x-text="editing ? 'Ubah Hari Libur' : 'Tambah Hari Libur'"></h2>
                <p class="mt-0.5 text-xs text-slate-500">Isi tanggal dan cakupan, lalu klik Tambah Libur.</p>

                <form method="POST" :action="editing ? '{{ route('admin.kalender-libur.index') }}/' + editing : '{{ route('admin.kalender-libur.store') }}'" class="mt-4 space-y-4">
                    @csrf
                    <input type="hidden" name="_method" :value="editing ? 'PUT' : 'POST'">

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="kl-tahun" class="mb-1.5 block text-sm font-medium text-slate-800">Tahun Ajaran</label>
                            <select id="kl-tahun" name="tahun_ajaran_id" x-model="fields.tahun_ajaran_id" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                                <option value="">Semua tahun ajaran</option>
                                @foreach ($tahunAjarans as $tahun)
                                    <option value="{{ $tahun->id }}">{{ $tahun->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="kl-jenis" class="mb-1.5 block text-sm font-medium text-slate-800">Jenis</label>
                            <select id="kl-jenis" name="jenis" x-ref="jenis" x-model="fields.jenis" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                                <option value="satuan">Satu hari</option>
                                <option value="rentang">Rentang tanggal</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="kl-cakupan" class="mb-1.5 block text-sm font-medium text-slate-800">Cakupan</label>
                            <select id="kl-cakupan" name="cakupan" x-model="fields.cakupan" @change="bersihkanTarget()" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                                <option value="seluruh">Seluruh sekolah</option>
                                <option value="tingkat">Tingkat tertentu</option>
                                <option value="kelas">Rombel tertentu</option>
                            </select>
                        </div>
                        <div>
                            <label for="kl-tipe" class="mb-1.5 block text-sm font-medium text-slate-800">Tipe</label>
                            <select id="kl-tipe" name="tipe" x-model="fields.tipe" @change="bersihkanOverride()" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                                <option value="libur_penuh">Libur penuh</option>
                                <option value="acara">Acara</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="kl-mulai" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal Mulai</label>
                            <input id="kl-mulai" name="tanggal_mulai" type="date" required x-model="fields.tanggal_mulai" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                        </div>
                        <div>
                            <label for="kl-selesai" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal Selesai</label>
                            <input id="kl-selesai" name="tanggal_selesai" type="date" required x-model="fields.tanggal_selesai" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                        </div>
                    </div>

                    <div x-show="fields.cakupan === 'tingkat'">
                        <label for="kl-tingkat" class="mb-1.5 block text-sm font-medium text-slate-800">Tingkat</label>
                        <select id="kl-tingkat" name="target_tingkat_id" x-model="fields.target_tingkat_id" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                            <option value="">Pilih tingkat</option>
                            @foreach ($tingkats as $tingkat)
                                <option value="{{ $tingkat->id }}">{{ $tingkat->kode_tingkat }} ({{ $tingkat->nama_tingkat }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="fields.cakupan === 'kelas'" class="space-y-3 rounded-lg border border-slate-200 bg-slate-50/60 p-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-sm font-medium text-slate-800">Berlaku untuk Kelas</span>
                            <div class="flex gap-2">
                                <button type="button" @click="fields.target_kelas_ids = @js($kelas->pluck('id')->all())" class="inline-flex min-h-11 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Semua</button>
                                <button type="button" @click="fields.target_kelas_ids = []" class="inline-flex min-h-11 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Kosongkan</button>
                            </div>
                        </div>
                        <p class="text-xs text-slate-500">Kosongkan semua = berlaku untuk seluruh sekolah. Pilih beberapa rombel sekaligus bila diperlukan.</p>

                        @foreach ($tingkats as $tingkat)
                            @php $kelasTingkat = $kelas->where('tingkat_id', $tingkat->id)->values(); @endphp
                            @if ($kelasTingkat->isNotEmpty())
                                <div>
                                    <p class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-slate-500">Kelas {{ $tingkat->kode_tingkat }} ({{ $tingkat->nama_tingkat }})</p>
                                    <div class="grid gap-2 sm:grid-cols-2">
                                        @foreach ($kelasTingkat as $kelasItem)
                                            <label class="flex min-h-11 cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-800 transition-colors duration-150 hover:border-blue-300 has-[:checked]:border-blue-800 has-[:checked]:bg-blue-50 focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-blue-800">
                                                <input type="checkbox" name="target_kelas_ids[]" value="{{ $kelasItem->id }}" x-model="fields.target_kelas_ids" class="size-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800">
                                                <span class="truncate">{{ $kelasItem->nama_kelas }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    <div>
                        <label for="kl-keterangan" class="mb-1.5 block text-sm font-medium text-slate-800">Keterangan</label>
                        <textarea id="kl-keterangan" name="keterangan" rows="2" maxlength="500" x-model="fields.keterangan" placeholder="Contoh: Ujian tengah semester" class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"></textarea>
                    </div>

                    <div x-show="fields.tipe === 'acara'" class="space-y-3 rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-3">
                        <p class="text-sm font-medium text-slate-800">Jadwal jam khusus</p>
                        <p class="text-xs text-slate-600">Kosongkan field yang tidak diubah. Field kosong memakai jadwal harian.</p>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="kl-jam-masuk" class="mb-1.5 block text-sm font-medium text-slate-800">Jam Masuk</label>
                                <input id="kl-jam-masuk" name="jam_masuk" type="time" x-model="fields.jam_masuk" class="block h-11 w-full rounded-lg border-0 bg-white px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                            </div>
                            <div>
                                <label for="kl-toleransi" class="mb-1.5 block text-sm font-medium text-slate-800">Toleransi (menit)</label>
                                <input id="kl-toleransi" name="toleransi_terlambat" type="number" min="0" x-model="fields.toleransi_terlambat" class="block h-11 w-full rounded-lg border-0 bg-white px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                            </div>
                            <div>
                                <label for="kl-jam-alpa" class="mb-1.5 block text-sm font-medium text-slate-800">Jam Auto Alpa</label>
                                <input id="kl-jam-alpa" name="jam_auto_alpa" type="time" x-model="fields.jam_auto_alpa" class="block h-11 w-full rounded-lg border-0 bg-white px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                            </div>
                            <div>
                                <label for="kl-jam-pulang" class="mb-1.5 block text-sm font-medium text-slate-800">Jam Mulai Pulang</label>
                                <input id="kl-jam-pulang" name="jam_mulai_pulang" type="time" x-model="fields.jam_mulai_pulang" class="block h-11 w-full rounded-lg border-0 bg-white px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                            </div>
                            <div>
                                <label for="kl-durasi" class="mb-1.5 block text-sm font-medium text-slate-800">Durasi Pulang (menit)</label>
                                <input id="kl-durasi" name="durasi_pulang" type="number" min="0" x-model="fields.durasi_pulang" class="block h-11 w-full rounded-lg border-0 bg-white px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                            </div>
                            <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border border-slate-200 bg-white px-3.5 text-sm text-slate-800">
                                <input type="hidden" name="is_libur" value="0">
                                <input type="checkbox" name="is_libur" value="1" x-model="fields.is_libur" class="size-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800" />
                                <span>Tandai libur pada hari ini</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                        <button type="button" @click="tutup()" class="inline-flex h-11 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Reset</button>
                        <button type="submit" class="inline-flex h-11 flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-blue-800 px-4 text-sm font-semibold text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                            <span x-text="editing ? 'Simpan Perubahan' : 'Tambah Libur'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const pilih = [...document.querySelectorAll('.pilih-libur')];
            const master = document.getElementById('pilih-semua-checkbox');
            const jumlah = document.getElementById('jumlah-terpilih-libur');
            const wadahIds = document.getElementById('ids-hapus-libur');

            function perbarui() {
                const terpilih = pilih.filter(function (input) { return input.checked; });

                if (jumlah) jumlah.textContent = terpilih.length;
                if (master) master.checked = pilih.length > 0 && terpilih.length === pilih.length;

                if (wadahIds) {
                    wadahIds.innerHTML = '';
                    terpilih.forEach(function (input) {
                        const hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = 'ids[]';
                        hidden.value = input.value;
                        wadahIds.appendChild(hidden);
                    });
                }
            }

            pilih.forEach(function (input) { input.addEventListener('change', perbarui); });

            master?.addEventListener('change', function () {
                pilih.forEach(function (input) { input.checked = master.checked; });
                perbarui();
            });

            document.getElementById('pilih-semua-libur')?.addEventListener('click', function () {
                pilih.forEach(function (input) { input.checked = true; });
                perbarui();
            });

            document.getElementById('kosongkan-pilihan-libur')?.addEventListener('click', function () {
                pilih.forEach(function (input) { input.checked = false; });
                perbarui();
            });

            document.getElementById('form-hapus-banyak-libur')?.addEventListener('submit', function (event) {
                event.preventDefault();
                const form = this;
                const terpilih = pilih.filter(function (input) { return input.checked; });

                if (terpilih.length === 0) {
                    const pesan = 'Pilih minimal satu hari libur.';
                    if (typeof window.showToast === 'function') {
                        window.showToast('warning', pesan);
                    } else if (typeof window.Swal === 'function') {
                        window.Swal.fire({ icon: 'warning', title: 'Belum Ada Pilihan', text: pesan, confirmButtonColor: '#1e40af' });
                    } else {
                        window.alert(pesan);
                    }
                    return;
                }

                perbarui();

                if (typeof window.Swal === 'function') {
                    window.Swal.fire({
                        title: 'Hapus ' + terpilih.length + ' hari libur terpilih?',
                        text: 'Entri kalender libur yang dipilih beserta jadwal khususnya akan dihapus permanen.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc2626',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, hapus terpilih',
                        cancelButtonText: 'Batal',
                        reverseButtons: true,
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                } else if (window.confirm('Hapus ' + terpilih.length + ' hari libur yang dipilih?')) {
                    form.submit();
                }
            });

            document.querySelectorAll('.delete-kalender-libur-form').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    const nama = form.getAttribute('data-nama') || 'hari libur ini';

                    if (typeof window.Swal === 'function') {
                        window.Swal.fire({
                            title: 'Hapus hari libur?',
                            text: 'Entri "' + nama + '" akan dihapus permanen.',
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
                    } else if (window.confirm('Hapus entri kalender "' + nama + '"?')) {
                        form.submit();
                    }
                });
            });

            perbarui();
        });
    </script>
</x-app-layout>

