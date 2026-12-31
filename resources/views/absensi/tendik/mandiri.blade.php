<x-app-layout>
    <x-slot name="breadcrumb">Absen Mandiri Tendik</x-slot>

    <x-slot name="header">
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Absen Mandiri Tendik</h1>
        <p class="mt-1 text-sm text-slate-600">Catat sakit atau izin untuk diri sendiri tanpa scan; satu catatan per hari dan tercatat di audit.</p>
    </x-slot>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)]">
        <section class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80">
            <h2 class="text-sm font-semibold text-slate-900">Form Absen Mandiri</h2>
            <p class="mt-0.5 text-xs text-slate-500">Berlaku untuk hari ini ({{ now('Asia/Jakarta')->translatedFormat('l, d F Y') }}).</p>

            <form method="POST" action="{{ route('tendik.absensi.mandiri.store') }}" class="mt-4 space-y-4">
                @csrf

                <div>
                    <label for="tendiri-status" class="mb-1.5 block text-sm font-medium text-slate-800">Status</label>
                    <select
                        id="tendiri-status"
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
                    <label for="tendiri-alasan" class="mb-1.5 block text-sm font-medium text-slate-800">Alasan</label>
                    <textarea
                        id="tendiri-alasan"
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
            <section class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80">
                <h2 class="text-sm font-semibold text-slate-900">Status Hari Ini</h2>
                @if($hariIni)
                    <div class="mt-3 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
                        <p class="font-semibold">{{ ucfirst($hariIni->status) }} · {{ $hariIni->sumber === 'scan' ? 'Scan QR Ruangan' : 'Absen Mandiri / Manual' }}</p>
                        <p class="mt-0.5 text-xs text-blue-800">
                            @if($hariIni->ruangan)
                                {{ $hariIni->ruangan->nama_ruangan }} ({{ $hariIni->ruangan->kode_ruangan }}) · {{ $hariIni->waktu?->format('H:i') ?? '-' }}
                            @else
                                {{ $hariIni->alasan ?: '-' }}
                            @endif
                        </p>
                    </div>
                @else
                    <p class="mt-3 rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-600">Belum ada absensi hari ini. Pindai QR ruangan pada halaman <a href="{{ route('absensi.scan') }}" class="font-medium text-blue-800 hover:underline">Scan Absensi</a> atau catat sakit/izin di samping.</p>
                @endif
            </section>

            <section class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                <div class="border-b border-slate-200 px-4 py-3">
                    <h2 class="text-sm font-semibold text-slate-900">Riwayat Terakhir</h2>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($riwayat as $item)
                        <div class="flex items-center justify-between gap-3 px-4 py-2.5 text-xs">
                            <div class="min-w-0">
                                <p class="font-medium text-slate-900">{{ $item->tanggal?->translatedFormat('d F Y') }}</p>
                                <p class="truncate text-slate-500">{{ $item->ruangan?->nama_ruangan ?? '-' }} {{ $item->waktu ? '· '.$item->waktu->format('H:i') : '' }} {{ $item->alasan ? '· '.$item->alasan : '' }}</p>
                            </div>
                            <span class="shrink-0 font-semibold text-slate-700">{{ ucfirst($item->status) }}</span>
                        </div>
                    @empty
                        <p class="px-4 py-6 text-center text-xs text-slate-500">Belum ada riwayat.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
