<x-app-layout>
    <x-slot name="breadcrumb">Scan Absensi</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Scan Absensi</h1>
            <p class="mt-1 text-sm text-slate-600">Pindai kartu QR siswa atau QR kelas sesuai jadwal mengajar sebagai guru.</p>
        </div>
    </x-slot>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(18rem,1fr)]" x-data="{ jenis: 'siswa' }">
        <form
            id="scan-form"
            method="POST"
            action="{{ route('absensi.scan.store') }}"
            class="space-y-4"
        >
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

            <fieldset x-show="jenis === 'siswa'">
                <legend class="sr-only">Mode Scan</legend>
                <div class="grid grid-cols-2 gap-2.5">
                    <label class="flex min-h-14 cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white text-sm font-bold tracking-wide text-slate-700 uppercase transition-all duration-150 hover:border-blue-300 has-[:checked]:border-blue-800 has-[:checked]:bg-blue-800 has-[:checked]:text-white has-[:checked]:shadow-sm focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-blue-800">
                        <input type="radio" name="mode" value="masuk" checked class="sr-only">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 4h2a3 3 0 0 1 3 3v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a3 3 0 0 1 3-3h2"/><path d="m9 12 2 2 4-4"/></svg>
                        Scan Masuk
                    </label>
                    <label class="flex min-h-14 cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white text-sm font-bold tracking-wide text-slate-700 uppercase transition-all duration-150 hover:border-blue-300 has-[:checked]:border-blue-800 has-[:checked]:bg-blue-800 has-[:checked]:text-white has-[:checked]:shadow-sm focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-blue-800">
                        <input type="radio" name="mode" value="pulang" class="sr-only">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H6a2 2 0 0 1-2-2V7a3 3 0 0 1 3-3h2"/><path d="m15 12-2 2-4-4"/><path d="M15 3h-2a3 3 0 0 0-3 3v11a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1"/></svg>
                        Scan Pulang
                    </label>
                </div>
            </fieldset>

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-[#0b1224] shadow-xs">
                <div class="relative flex min-h-[22rem] items-center justify-center sm:min-h-[28rem]">
                    <video id="scan-video" class="h-full max-h-[34rem] w-full object-cover" playsinline muted autoplay aria-label="Pratinjau kamera untuk memindai QR"></video>
                    <div class="absolute right-3 bottom-3 flex gap-2">
                        <button
                            type="button"
                            id="scan-mirror"
                            aria-pressed="false"
                            class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-lg border border-white/20 bg-white/10 px-3.5 text-sm font-medium text-white backdrop-blur-sm transition-colors duration-150 hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-white"
                        >
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v18"/><path d="M8 7 4 12l4 5"/><path d="m16 7 4 5-4 5"/></svg>
                            <span data-mirror-label>Mirror</span>
                        </button>
                        <button
                            type="button"
                            id="scan-ganti-kamera"
                            class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-lg border border-white/20 bg-white/10 px-3.5 text-sm font-medium text-white backdrop-blur-sm transition-colors duration-150 hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-white"
                        >
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8a2 2 0 0 1 2-2h2l1-2h8l1 2h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/><circle cx="12" cy="12" r="3.5"/></svg>
                            <span>Ganti Kamera</span>
                        </button>
                    </div>
                </div>
                <p id="scan-kamera-status" role="status" class="border-t border-white/10 bg-white/5 px-4 py-2 text-xs text-slate-300">Menyiapkan kamera...</p>
            </div>

            <div id="scan-kamera-peringatan" class="flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
                <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                <span>Kamera tidak tersedia atau ditolak. Gunakan input kode manual di bawah.</span>
            </div>

            <div class="space-y-3 rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80">
                <fieldset>
                    <legend class="mb-1.5 text-xs font-semibold text-slate-700">Jenis Absensi</legend>
                    <div class="grid grid-cols-3 gap-2">
                        <label class="flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-200 bg-slate-50 text-sm font-medium text-slate-700 transition-colors duration-150 has-[:checked]:border-blue-800 has-[:checked]:bg-blue-50 has-[:checked]:text-blue-800">
                            <input type="radio" name="jenis" value="siswa" x-model="jenis" checked class="size-4 accent-blue-800">
                            <span>Siswa</span>
                        </label>
                        <label class="flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-200 bg-slate-50 text-sm font-medium text-slate-700 transition-colors duration-150 has-[:checked]:border-blue-800 has-[:checked]:bg-blue-50 has-[:checked]:text-blue-800">
                            <input type="radio" name="jenis" value="guru" x-model="jenis" class="size-4 accent-blue-800">
                            <span>Guru</span>
                        </label>
                        <label class="flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-200 bg-slate-50 text-sm font-medium text-slate-700 transition-colors duration-150 has-[:checked]:border-blue-800 has-[:checked]:bg-blue-50 has-[:checked]:text-blue-800">
                            <input type="radio" name="jenis" value="tendik" x-model="jenis" class="size-4 accent-blue-800">
                            <span>Tendik</span>
                        </label>
                    </div>
                </fieldset>

                <label for="scan-kode" class="block text-xs font-semibold text-slate-700">Atau ketik kode kartu secara manual</label>
                <div class="flex gap-2">
                    <input
                        id="scan-kode"
                        name="kode_qr"
                        type="text"
                        autocomplete="off"
                        :placeholder="jenis === 'tendik' ? 'MIS. R:AbCd1234EfGh5678' : (jenis === 'guru' ? 'MIS. K:AbCd1234EfGh5678' : 'MIS. 1234567890 (ATAU URL KARTU)')"
                        class="block h-11 min-w-0 flex-1 rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    />
                    <button type="submit" class="inline-flex h-11 shrink-0 cursor-pointer items-center gap-1.5 rounded-lg bg-blue-800 px-4 text-sm font-semibold text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        Proses
                    </button>
                </div>
                <p class="text-[11px] text-slate-500" x-show="jenis === 'siswa'">Siswa: S:&lt;NISN&gt; · Mode aktif: <span id="scan-mode-label" class="font-semibold text-blue-800">SCAN MASUK</span> — arahkan kamera ke QR kartu.</p>
                <p class="text-[11px] text-slate-500" x-show="jenis === 'guru'">Guru: K:&lt;token kelas&gt; · Pindai QR yang ditempel di kelas sesuai jadwal: <strong>scan pertama = masuk</strong>, <strong>scan kedua = selesai</strong>.</p>
                <p class="text-[11px] text-slate-500" x-show="jenis === 'tendik'">Tendik: R:&lt;token ruangan&gt; · Pindai QR ruangan <strong>sekali sehari</strong>, tanpa aturan waktu; tetap dalam radius sekolah.</p>

                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="flex min-h-11 cursor-pointer items-center gap-3 text-sm font-medium text-slate-800">
                            <input type="checkbox" id="scan-koordinat-manual" name="koordinat_manual" value="1" class="size-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800">
                            <span>Input koordinat manual</span>
                        </label>
                        <button type="button" id="scan-gunakan-gps" class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3.5"/><path d="M12 2v3"/><path d="M12 19v3"/><path d="M2 12h3"/><path d="M19 12h3"/></svg>
                            Gunakan GPS
                        </button>
                    </div>
                    <fieldset id="scan-manual-fields" disabled class="mt-2 grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="scan-latitude" class="mb-1 block text-xs font-medium text-slate-700">Latitude</label>
                            <input id="scan-latitude" name="latitude" type="number" step="any" placeholder="-6.8312345" class="block h-11 w-full rounded-lg border-0 bg-white px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                        </div>
                        <div>
                            <label for="scan-longitude" class="mb-1 block text-xs font-medium text-slate-700">Longitude</label>
                            <input id="scan-longitude" name="longitude" type="number" step="any" placeholder="107.4212345" class="block h-11 w-full rounded-lg border-0 bg-white px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="scan-alasan" class="mb-1 block text-xs font-medium text-slate-700">Alasan koordinat manual</label>
                            <textarea id="scan-alasan" name="alasan" rows="2" maxlength="500" placeholder="Contoh: GPS perangkat tidak tersedia" class="block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:ring-2 focus:ring-inset focus:ring-blue-800"></textarea>
                        </div>
                    </fieldset>
                    <p class="mt-1 text-[11px] text-slate-500">Setiap pengisian koordinat manual tercatat di audit, termasuk yang ditolak.</p>
                    <p id="scan-lokasi-status" role="status" class="mt-1 text-xs text-slate-600"></p>
                </div>

                @if (Auth::user()->hasRole('admin'))
                    <label x-show="jenis === 'siswa'" class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border border-amber-200 bg-amber-50 px-3.5 text-sm text-amber-900">
                        <input type="checkbox" name="piket_override" value="1" class="size-4 rounded border-amber-300 text-blue-800 focus:ring-blue-800">
                        <span>Mode Piket (paksa catat) — untuk siswa yang terlambat setelah batas auto-alpa. Status tetap tercatat sebagai terlambat.</span>
                    </label>
                @endakses
            </div>
        </form>

        <aside class="space-y-4">
            <div x-show="jenis === 'guru'" x-cloak class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                <div class="border-b border-slate-200 px-4 py-3">
                    <p class="text-xs font-bold tracking-wide text-slate-700 uppercase">Jadwal &amp; Status Slot Hari Ini</p>
                    <p class="mt-0.5 text-[11px] text-slate-500">Scan QR kelas dua kali per jam pelajaran: masuk &amp; selesai.</p>
                </div>
                @php
                    $slotAktif = $slotGuru->first(fn (array $slot): bool => in_array($slot['status'], ['belum_scan', 'menunggu_selesai'], true));
                @endphp
                @if($slotAktif)
                    <div class="border-b border-blue-100 bg-blue-50 px-4 py-2.5 text-xs text-blue-900">
                        <span class="font-semibold">Sedang berlangsung:</span> Jam ke-{{ $slotAktif['urutan'] }} · {{ $slotAktif['kelas'] }} · {{ $slotAktif['mapel'] }}
                        <span class="mt-0.5 block text-[11px] text-blue-800">{{ $slotAktif['statusLabel'] }}{{ $slotAktif['waktu_masuk'] ? ' (masuk '.$slotAktif['waktu_masuk'].')' : '' }}</span>
                    </div>
                @endif
                <div class="divide-y divide-slate-100">
                    @forelse($slotGuru as $slot)
                        <div class="flex items-center justify-between gap-2 px-4 py-2.5 text-xs">
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900">Jam ke-{{ $slot['urutan'] }} · {{ $slot['kelas'] }}</p>
                                <p class="truncate text-[11px] text-slate-500">{{ $slot['mapel'] }} · {{ $slot['jam_mulai'] }}–{{ $slot['jam_selesai'] }}</p>
                            </div>
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-medium ring-1 ring-inset {{ $slot['status'] === 'hadir' ? 'bg-emerald-50 text-emerald-800 ring-emerald-800/20' : ($slot['status'] === 'menunggu_selesai' ? 'bg-amber-50 text-amber-800 ring-amber-800/20' : 'bg-slate-100 text-slate-600 ring-slate-500/20') }}">
                                {{ $slot['statusLabel'] }}
                            </span>
                        </div>
                    @empty
                        <p class="px-4 py-6 text-center text-xs text-slate-500">Belum ada jadwal mengajar hari ini.</p>
                    @endforelse
                </div>
            </div>

            <div x-show="jenis === 'tendik'" x-cloak class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                <div class="border-b border-slate-200 px-4 py-3">
                    <p class="text-xs font-bold tracking-wide text-slate-700 uppercase">Status Scan Tendik Hari Ini</p>
                    <p class="mt-0.5 text-[11px] text-slate-500">Scan QR ruangan sekali per hari, tanpa batas waktu.</p>
                </div>
                <div class="px-4 py-3 text-xs">
                    @if($absensiTendikHariIni)
                        <p class="font-semibold text-emerald-800">Sudah absen: {{ $absensiTendikHariIni->ruangan?->nama_ruangan ?? '-' }} ({{ $absensiTendikHariIni->ruangan?->kode_ruangan ?? '-' }}) · {{ $absensiTendikHariIni->waktu?->format('H:i') ?? '-' }}</p>
                    @else
                        <p class="font-semibold text-amber-800">Belum scan hari ini.</p>
                    @endif
                </div>
                <div class="border-t border-slate-100 px-4 py-2.5">
                    <p class="mb-1.5 text-[11px] font-semibold uppercase text-slate-500">Daftar Ruangan Aktif</p>
                    <ul class="space-y-1 text-xs">
                        @forelse($ruanganAktif as $ruangan)
                            <li class="flex items-center justify-between gap-2 text-slate-700">
                                <span class="truncate">{{ $ruangan->nama_ruangan }}</span>
                                <span class="font-mono text-[11px] text-slate-500">{{ $ruangan->kode_ruangan }}</span>
                            </li>
                        @empty
                            <li class="text-slate-500">Belum ada ruangan aktif.</li>
                        @endforelse
                    </ul>
                </div>
            </div>

            <div x-show="jenis === 'siswa'" class="rounded-xl bg-white p-5 text-center shadow-xs ring-1 ring-slate-200/80">
                <p id="scan-jam" class="text-4xl font-extrabold tracking-tight text-slate-900 tabular-nums">--:--:--</p>
                <p id="scan-tanggal" class="mt-1 text-xs font-semibold tracking-wide text-slate-500 uppercase">{{ now('Asia/Jakarta')->translatedFormat('l, d F Y') }}</p>

                <div class="mt-4 grid gap-2 border-t border-slate-200 pt-4 text-left">
                    <div class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2.5">
                        <span class="text-[11px] font-semibold text-slate-500 uppercase">Menuju Jam Pulang</span>
                        <span id="hitung-pulang" class="text-sm font-bold text-blue-800 tabular-nums" data-target="{{ $pulangMulai ?? '' }}">--:--:--</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2.5">
                        <span class="text-[11px] font-semibold text-slate-500 uppercase">Toleransi Habis</span>
                        <span id="hitung-toleransi" class="text-sm font-bold text-orange-800 tabular-nums" data-target="{{ $toleransiSelesai ?? '' }}">--:--:--</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2.5">
                        <span class="text-[11px] font-semibold text-slate-500 uppercase">Sisa Durasi Scan Pulang ({{ $jadwal->durasi_pulang ?? 0 }} mnt)</span>
                        <span
                            id="hitung-durasi-pulang"
                            class="text-sm font-bold text-slate-900 tabular-nums"
                            data-target="{{ $pulangSelesai ?? '' }}"
                            data-mulai="{{ $pulangMulai ?? '' }}"
                        >--:--:--</span>
                    </div>
                </div>
            </div>

            <div x-show="jenis === 'guru'" x-cloak class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                <div class="border-b border-slate-200 px-4 py-3">
                    <h2 class="text-xs font-bold tracking-wide text-slate-700 uppercase">Slot Guru Terakhir Hari Ini</h2>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($slotTerakhir as $item)
                        <div class="flex items-center justify-between gap-3 px-4 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $item->kelas?->nama_kelas ?? '-' }} · {{ $item->mataPelajaran?->nama_mata_pelajaran ?? '-' }}</p>
                                <p class="truncate text-[11px] text-slate-500">Jam {{ $item->jamPelajaran?->urutan ?? '-' }} · {{ $item->waktu_masuk?->format('H:i') ?? '-' }}{{ $item->waktu_selesai ? '–'.$item->waktu_selesai->format('H:i') : '' }}</p>
                            </div>
                            @php
                                $labelSlot = $item->isLengkap() ? 'Hadir' : ($item->status === 'hadir' ? 'Belum selesai' : ucfirst($item->status));
                            @endphp
                            <span class="shrink-0 rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20">{{ $labelSlot }}</span>
                        </div>
                    @empty
                        <p class="px-4 py-8 text-center text-xs text-slate-500">Belum ada slot guru hari ini.</p>
                    @endforelse
                </div>
            </div>

            <div x-show="jenis === 'siswa'" class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                <div class="border-b border-slate-200 px-4 py-3">
                    <h2 class="text-xs font-bold tracking-wide text-slate-700 uppercase">Scan Siswa Terakhir Hari Ini</h2>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($terakhir as $item)
                        <div class="flex items-center justify-between gap-3 px-4 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $item->student?->nama ?? '-' }}</p>
                                <p class="truncate text-[11px] text-slate-500">{{ $item->student?->kelas?->nama_kelas ?? '-' }} · {{ $item->waktu?->format('H:i') }}</p>
                            </div>
                            <x-status-badge :status="$item->status" />
                        </div>
                    @empty
                        <p class="px-4 py-8 text-center text-xs text-slate-500">Belum ada scan hari ini.</p>
                    @endforelse
                </div>
            </div>

            @if ($pengaturan)
                <div class="rounded-xl bg-white p-4 text-xs text-slate-600 shadow-xs ring-1 ring-slate-200/80">
                    <p class="font-semibold text-slate-800">Lokasi Sekolah</p>
                    <p class="mt-1 tabular-nums">{{ $pengaturan->sekolah_latitude }}, {{ $pengaturan->sekolah_longitude }} · radius {{ $pengaturan->radius_izin_scan }} m</p>
                    @akses('pengaturan_lokasi', 'view')
                        <a href="{{ route('admin.pengaturan-lokasi.index') }}" class="mt-2 inline-flex items-center gap-1 font-medium text-blue-800 hover:underline">Ubah lokasi sekolah</a>
                    @endakses
                </div>
            @endif
        </aside>
    </div>

    @if (session('scan_berhasil'))
        @php $hasilScan = session('scan_berhasil'); @endphp
        <div
            x-data="{ tampil: true }"
            x-init="window.setTimeout(function () { tampil = false; }, 2500)"
            x-show="tampil"
            x-cloak
            x-transition:enter="transition duration-200 ease-out"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition duration-200 ease-in"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="pointer-events-none fixed inset-0 z-[110] flex items-center justify-center p-4"
            role="status"
            aria-live="polite"
        >
            <div class="w-full max-w-sm rounded-2xl bg-white p-6 text-center shadow-2xl ring-1 ring-slate-200">
                <div class="mx-auto flex size-24 items-center justify-center overflow-hidden rounded-full bg-slate-100 text-2xl font-bold text-slate-500 ring-4 ring-blue-50">
                    @if (! empty($hasilScan['foto']))
                        <img src="{{ $hasilScan['foto'] }}" alt="{{ $hasilScan['nama'] }}" class="size-full object-cover">
                    @else
                        {{ strtoupper(mb_substr((string) $hasilScan['nama'], 0, 2)) }}
                    @endif
                </div>
                <p class="mt-3 text-lg font-bold text-slate-900">{{ $hasilScan['nama'] }}</p>
                <p class="mt-0.5 font-mono text-xs text-slate-500">{{ $hasilScan['sub'] ?? $hasilScan['nisn'] }}</p>
                <div class="mt-3 flex items-center justify-center gap-2">
                    <x-status-badge :status="$hasilScan['status']" />
                    <span class="text-xs font-medium text-slate-500 uppercase">{{ $hasilScan['faseLabel'] ?? $hasilScan['mode'] }}</span>
                </div>
            </div>
        </div>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('scan-form');
            const jam = document.getElementById('scan-jam');
            const tanggal = document.getElementById('scan-tanggal');
            const peringatan = document.getElementById('scan-kamera-peringatan');

            function perbaruiHitungMundur(elemen) {
                if (! elemen) return;
                if (! elemen.dataset.target) {
                    elemen.textContent = '-';
                    return;
                }

                const selisih = new Date(elemen.dataset.target).getTime() - Date.now();

                if (selisih <= 0) {
                    elemen.textContent = '00:00:00';
                    return;
                }

                const jamSisa = Math.floor(selisih / 3600000);
                const menitSisa = Math.floor((selisih % 3600000) / 60000);
                const detikSisa = Math.floor((selisih % 60000) / 1000);

                elemen.textContent = [jamSisa, menitSisa, detikSisa]
                    .map(function (nilai) { return String(nilai).padStart(2, '0'); })
                    .join(':');
            }

            function formatHitung(selisih) {
                const jamSisa = Math.floor(selisih / 3600000);
                const menitSisa = Math.floor((selisih % 3600000) / 60000);
                const detikSisa = Math.floor((selisih % 60000) / 1000);

                return [jamSisa, menitSisa, detikSisa]
                    .map(function (nilai) { return String(nilai).padStart(2, '0'); })
                    .join(':');
            }

            function perbaruiDurasiPulang(elemen) {
                if (! elemen) return;
                if (! elemen.dataset.target || ! elemen.dataset.mulai) {
                    elemen.textContent = '-';
                    return;
                }

                const sekarang = Date.now();
                const mulai = new Date(elemen.dataset.mulai).getTime();
                const selesai = new Date(elemen.dataset.target).getTime();

                if (sekarang < mulai) {
                    elemen.textContent = '--:--:--';
                    return;
                }

                elemen.textContent = selesai <= sekarang ? '00:00:00' : formatHitung(selesai - sekarang);
            }

            function perbaruiJam() {
                const sekarang = new Date();
                const jakarta = new Intl.DateTimeFormat('id-ID', {
                    timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false,
                }).format(sekarang);
                const hari = new Intl.DateTimeFormat('id-ID', {
                    timeZone: 'Asia/Jakarta', weekday: 'long', day: '2-digit', month: 'long', year: 'numeric',
                }).format(sekarang);

                if (jam) jam.textContent = jakarta;
                if (tanggal) tanggal.textContent = hari.toUpperCase();
                perbaruiHitungMundur(document.getElementById('hitung-pulang'));
                perbaruiHitungMundur(document.getElementById('hitung-toleransi'));
                perbaruiDurasiPulang(document.getElementById('hitung-durasi-pulang'));
            }

            perbaruiJam();
            window.setInterval(perbaruiJam, 1000);

            if (! form) {
                return;
            }

            const inputLat = document.getElementById('scan-latitude');
            const inputLon = document.getElementById('scan-longitude');
            const statusLokasi = document.getElementById('scan-lokasi-status');
            const manualCheckbox = document.getElementById('scan-koordinat-manual');
            const manualFields = document.getElementById('scan-manual-fields');
            const modeLabel = document.getElementById('scan-mode-label');
            const inputAlasan = document.getElementById('scan-alasan');
            const KUNCI_KOORDINAT = 'tu_scan_koordinat_manual';

            function setModeManual(aktif) {
                if (! manualCheckbox || ! manualFields) return;
                manualCheckbox.checked = aktif;
                manualFields.disabled = ! aktif;
            }

            function simpanKoordinat() {
                try {
                    localStorage.setItem(KUNCI_KOORDINAT, JSON.stringify({
                        latitude: inputLat?.value || '',
                        longitude: inputLon?.value || '',
                        manual: !!(manualCheckbox && manualCheckbox.checked),
                        alasan: inputAlasan?.value || '',
                    }));
                } catch (error) {
                    // Abaikan bila penyimpanan lokal tidak tersedia.
                }
            }

            function muatKoordinat() {
                try {
                    const tersimpan = JSON.parse(localStorage.getItem(KUNCI_KOORDINAT) || '{}');
                    if (tersimpan.latitude && inputLat) inputLat.value = tersimpan.latitude;
                    if (tersimpan.longitude && inputLon) inputLon.value = tersimpan.longitude;
                    if (inputAlasan && tersimpan.alasan) inputAlasan.value = tersimpan.alasan;

                    if (manualCheckbox) {
                        setModeManual(!! tersimpan.manual || (inputLat.value !== '' && inputLon.value !== ''));
                    }
                } catch (error) {
                    // Abaikan data tersimpan yang rusak.
                }
            }

            manualCheckbox?.addEventListener('change', function () {
                manualFields.disabled = ! manualCheckbox.checked;
                simpanKoordinat();
            });

            document.getElementById('scan-gunakan-gps')?.addEventListener('click', function () {
                if (! navigator.geolocation) {
                    if (statusLokasi) statusLokasi.textContent = 'GPS tidak tersedia pada perangkat ini.';
                    return;
                }

                if (statusLokasi) statusLokasi.textContent = 'Mengambil lokasi perangkat...';

                navigator.geolocation.getCurrentPosition(
                    function (position) {
                        setModeManual(false);
                        inputLat.value = position.coords.latitude;
                        inputLon.value = position.coords.longitude;
                        if (statusLokasi) statusLokasi.textContent = 'Koordinat GPS berhasil diisi.';
                    },
                    function () {
                        if (statusLokasi) statusLokasi.textContent = 'Lokasi tidak dapat diambil. Izinkan akses GPS atau isi koordinat manual.';
                    },
                    { enableHighAccuracy: true, timeout: 10000 }
                );
            });

            [inputLat, inputLon].forEach(function (input) {
                input?.addEventListener('input', function () {
                    if (inputLat.value !== '' || inputLon.value !== '') setModeManual(true);
                    simpanKoordinat();
                });
            });

            inputAlasan?.addEventListener('input', simpanKoordinat);

            muatKoordinat();

            document.querySelectorAll('input[name="mode"]').forEach(function (radio) {
                radio.addEventListener('change', function () {
                    if (modeLabel) modeLabel.textContent = 'SCAN ' + radio.value.toUpperCase();
                });
            });

            if (peringatan) peringatan.hidden = true;

            function kirimDenganLokasi() {
                if (form.dataset.sending === '1') return;
                form.dataset.sending = '1';

                function kirim() {
                    form.dataset.ready = '1';
                    form.submit();
                }

                if (manualCheckbox && manualCheckbox.checked) {
                    if (inputLat.value === '' || inputLon.value === '') {
                        window.showToast('error', 'Latitude dan longitude wajib diisi untuk koordinat manual.');
                        form.dataset.sending = '';
                        return;
                    }
                    kirim();
                    return;
                }

                if (inputLat.value !== '' && inputLon.value !== '') {
                    kirim();
                    return;
                }

                if (! navigator.geolocation) {
                    window.showToast('error', 'GPS tidak tersedia pada perangkat ini.');
                    form.dataset.sending = '';
                    return;
                }

                navigator.geolocation.getCurrentPosition(
                    function (position) {
                        inputLat.value = position.coords.latitude;
                        inputLon.value = position.coords.longitude;
                        kirim();
                    },
                    function () {
                        window.showToast('error', 'Lokasi tidak dapat diambil. Izinkan akses GPS atau isi koordinat manual.');
                        form.dataset.sending = '';
                    },
                    { enableHighAccuracy: true, timeout: 10000 }
                );
            }

            form.addEventListener('submit', function (event) {
                if (form.dataset.ready === '1') return;
                event.preventDefault();
                kirimDenganLokasi();
            });

            if (window.ScanKamera) {
                window.ScanKamera.init({
                    video: document.getElementById('scan-video'),
                    kodeInput: document.getElementById('scan-kode'),
                    submitForm: kirimDenganLokasi,
                    mirrorButton: document.getElementById('scan-mirror'),
                    gantiButton: document.getElementById('scan-ganti-kamera'),
                    statusElement: document.getElementById('scan-kamera-status'),
                });
            }
        });
    </script>
</x-app-layout>
