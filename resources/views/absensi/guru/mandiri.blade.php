<x-app-layout>
    <x-slot name="breadcrumb">Absen Mandiri Guru</x-slot>

    <x-slot name="header">
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Absen Mandiri Guru</h1>
        <p class="mt-1 text-sm text-slate-600">Catat sakit atau izin untuk diri sendiri tanpa pengajuan; setiap catatan tercatat di audit.</p>
    </x-slot>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]">
        <section class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80" x-data="{ cakupan: '{{ old('cakupan', 'harian') }}' }">
            <h2 class="text-sm font-semibold text-slate-900">Form Absen Mandiri</h2>
            <p class="mt-0.5 text-xs text-slate-500">Berlaku untuk hari ini ({{ now('Asia/Jakarta')->translatedFormat('l, d F Y') }}).</p>

            <form method="POST" action="{{ route('guru.absensi.mandiri.store') }}" class="mt-4 space-y-4">
                @csrf

                <div>
                    <label for="mandiri-cakupan" class="mb-1.5 block text-sm font-medium text-slate-800">Cakupan</label>
                    <select
                        id="mandiri-cakupan"
                        name="cakupan"
                        x-model="cakupan"
                        class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="harian">Sehari penuh</option>
                        <option value="slot">Per jam pelajaran</option>
                    </select>
                    @error('cakupan')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div x-show="cakupan === 'slot'" x-cloak>
                    <label for="mandiri-jam" class="mb-1.5 block text-sm font-medium text-slate-800">Jam Pelajaran</label>
                    <select
                        id="mandiri-jam"
                        name="jam_pelajaran_id"
                        :required="cakupan === 'slot'"
                        class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">Pilih jam pelajaran</option>
                        @foreach($jadwalHariIni as $jadwal)
                            @php
                                $sudahTercatat = $slotHariIni->contains('jam_pelajaran_id', $jadwal->jam_pelajaran_id);
                            @endphp
                            <option value="{{ $jadwal->jam_pelajaran_id }}" @selected(old('jam_pelajaran_id') == $jadwal->jam_pelajaran_id) @disabled($sudahTercatat)>
                                Jam ke-{{ $jadwal->jamPelajaran?->urutan ?? '-' }} · {{ substr((string) $jadwal->jamPelajaran?->jam_mulai, 0, 5) }}–{{ substr((string) $jadwal->jamPelajaran?->jam_selesai, 0, 5) }} · {{ $jadwal->kelas?->nama_kelas ?? '-' }} · {{ $jadwal->mataPelajaran?->nama_mata_pelajaran ?? '-' }}{{ $sudahTercatat ? ' (sudah tercatat)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @if($jadwalHariIni->isEmpty())
                        <p class="mt-1.5 text-xs text-slate-500">Belum ada jadwal mengajar hari ini.</p>
                    @endif
                    @error('jam_pelajaran_id')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="mandiri-status" class="mb-1.5 block text-sm font-medium text-slate-800">Status</label>
                    <select
                        id="mandiri-status"
                        name="status"
                        class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="sakit" @selected(old('status') === 'sakit')>Sakit</option>
                        <option value="izin" @selected(old('status') === 'izin')>Izin</option>
                    </select>
                    @error('status')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="mandiri-alasan" class="mb-1.5 block text-sm font-medium text-slate-800">Alasan</label>
                    <textarea
                        id="mandiri-alasan"
                        name="alasan"
                        rows="3"
                        maxlength="500"
                        placeholder="Contoh: sakit demam / urusan keluarga"
                        class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >{{ old('alasan') }}</textarea>
                    @error('alasan')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-2.5 border-t border-slate-200 pt-4">
                    <button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                        Simpan Absen Mandiri
                    </button>
                </div>
            </form>
        </section>

        <div class="space-y-4">
            @if($entriHarian)
                <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900 ring-1 ring-blue-800/10">
                    Hari ini Anda sudah tercatat <strong>{{ ucfirst($entriHarian->status) }}</strong> sehari penuh ({{ $entriHarian->keterangan ?: '-' }}).
                </div>
            @endif

            <section class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                <div class="border-b border-slate-200 px-4 py-3">
                    <h2 class="text-sm font-semibold text-slate-900">Kehadiran Hari Ini per Jam Pelajaran</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50/80 text-xs text-slate-600">
                            <tr>
                                <th scope="col" class="px-4 py-2.5 text-left font-medium">Jam</th>
                                <th scope="col" class="px-4 py-2.5 text-left font-medium">Kelas &amp; Mapel</th>
                                <th scope="col" class="px-4 py-2.5 text-left font-medium">Scan Masuk</th>
                                <th scope="col" class="px-4 py-2.5 text-left font-medium">Scan Selesai</th>
                                <th scope="col" class="px-4 py-2.5 text-left font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($slotHariIni as $slot)
                                <tr class="hover:bg-blue-50/40">
                                    <td class="px-4 py-2.5 text-slate-700 tabular-nums">Jam {{ $slot->jamPelajaran?->urutan ?? '-' }}</td>
                                    <td class="px-4 py-2.5 text-slate-900">
                                        <span class="font-medium">{{ $slot->kelas?->nama_kelas ?? '-' }}</span>
                                        <span class="text-slate-500">· {{ $slot->mataPelajaran?->nama_mata_pelajaran ?? '-' }}</span>
                                    </td>
                                    <td class="px-4 py-2.5 text-slate-600 tabular-nums">{{ $slot->waktu_masuk?->format('H:i') ?? '-' }}</td>
                                    <td class="px-4 py-2.5 text-slate-600 tabular-nums">{{ $slot->waktu_selesai?->format('H:i') ?? '-' }}</td>
                                    <td class="px-4 py-2.5">
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $slot->isLengkap() ? 'bg-emerald-50 text-emerald-700 ring-emerald-700/20' : ($slot->status === 'hadir' ? 'bg-amber-50 text-amber-700 ring-amber-700/20' : 'bg-blue-50 text-blue-800 ring-blue-800/20') }}">
                                            {{ $slot->isLengkap() ? 'Hadir' : ($slot->status === 'hadir' ? 'Belum selesai' : ucfirst($slot->status)) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada catatan kehadiran per jam pelajaran hari ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                <div class="border-b border-slate-200 px-4 py-3">
                    <h2 class="text-sm font-semibold text-slate-900">Riwayat Terakhir</h2>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($riwayat as $item)
                        <div class="flex items-center justify-between gap-3 px-4 py-2.5 text-xs">
                            <div class="min-w-0">
                                <p class="font-medium text-slate-900">{{ $item->tanggal?->translatedFormat('d F Y') }} · {{ $item->kelas?->nama_kelas ?? '-' }}</p>
                                <p class="truncate text-slate-500">{{ $item->mataPelajaran?->nama_mata_pelajaran ?? '-' }} · {{ $item->alasan ?: $item->sumber }}</p>
                            </div>
                            <span class="shrink-0 font-semibold text-slate-700">{{ $item->isLengkap() ? 'Hadir' : ucfirst($item->status) }}</span>
                        </div>
                    @empty
                        <p class="px-4 py-6 text-center text-xs text-slate-500">Belum ada riwayat.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
