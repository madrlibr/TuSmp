<x-app-layout>
    <x-slot name="breadcrumb">Isi Survey</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $survey->judul }}</h1>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $tanggalHariIni }} · {{ $totalPertanyaan }} pertanyaan
                </p>
            </div>
            <a
                href="{{ route('siswa.survey.index') }}"
                class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                <span>Kembali</span>
            </a>
        </div>
    </x-slot>

    <div
        x-data="{
            detik: 0,
            timerId: null,
            formatWaktu() {
                const jam = Math.floor(this.detik / 3600);
                const menit = Math.floor((this.detik % 3600) / 60);
                const sisa = this.detik % 60;
                const pad = (n) => String(n).padStart(2, '0');
                return jam > 0 ? `${pad(jam)}:${pad(menit)}:${pad(sisa)}` : `${pad(menit)}:${pad(sisa)}`;
            },
            init() {
                this.timerId = window.setInterval(() => { this.detik += 1; }, 1000);
            }
        }"
        class="space-y-4"
    >
        <!-- Sticky Timer Bar -->
        <div class="sticky top-16 z-20 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white px-4 py-3 shadow-xs ring-1 ring-blue-200">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex size-9 items-center justify-center rounded-lg bg-blue-50 text-blue-800">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="M12 6v6l4 2" /></svg>
                </span>
                <div>
                    <p class="text-xs font-medium text-slate-500">Waktu Pengerjaan</p>
                    <p class="font-mono text-lg font-semibold text-blue-800 tabular-nums" x-text="formatWaktu()">00:00</p>
                </div>
            </div>
            @if ($sudahHariIni)
                <span class="inline-flex items-center rounded-full bg-amber-50 px-3 py-1 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-600/20">
                    Anda sudah mengisi hari ini — mengirim ulang akan memperbarui jawaban hari ini.
                </span>
            @endif
        </div>

        <form method="POST" action="{{ route('siswa.survey.store', $survey) }}" class="space-y-4">
            @csrf
            <input type="hidden" name="durasi_detik" :value="detik">

            @php $nomorUrut = 1; @endphp
            @foreach ($kategoris as $kategori)
                @php
                    $skalaOptions = $kategori->skalaOptions();
                @endphp
                <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
                    <div class="border-b border-slate-200 bg-slate-50/80 px-5 py-3">
                        <h2 class="text-sm font-semibold text-slate-900">{{ $kategori->nama_kategori }}</h2>
                        @if ($kategori->deskripsi)
                            <p class="mt-0.5 text-xs text-slate-500">{{ $kategori->deskripsi }}</p>
                        @endif
                    </div>

                    <div class="divide-y divide-slate-200">
                        @foreach ($kategori->pertanyaans as $pertanyaan)
                            @php
                                $fieldName = 'jawaban.'.$pertanyaan->id;
                                $oldValue = old($fieldName);
                            @endphp
                            <fieldset class="p-5">
                                <legend class="mb-3 block text-sm font-medium text-slate-900">
                                    <span class="mr-1.5 font-semibold text-blue-800 tabular-nums">{{ $nomorUrut++ }}.</span>
                                    {{ $pertanyaan->pertanyaan }}
                                </legend>

                                <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
                                    @foreach ($skalaOptions as $nilai => $opsi)
                                        <label class="relative flex cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-blue-50/50 has-[:checked]:border-blue-800 has-[:checked]:bg-blue-50 has-[:checked]:text-blue-900 has-[:checked]:ring-1 has-[:checked]:ring-blue-800">
                                            <input
                                                type="radio"
                                                name="jawaban[{{ $pertanyaan->id }}]"
                                                value="{{ $nilai }}"
                                                @checked((string) $oldValue === (string) $nilai)
                                                required
                                                class="size-4 border-slate-300 text-blue-800 focus:ring-blue-800"
                                            />
                                            <span class="text-lg leading-none" aria-hidden="true">{{ $opsi['emoji'] }}</span>
                                            <span class="min-w-0 flex-1 truncate">{{ $nilai }}: {{ $opsi['label'] }}</span>
                                        </label>
                                    @endforeach
                                </div>

                                @error($fieldName)
                                    <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </fieldset>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div class="flex items-center justify-end gap-2.5 rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80">
                <a
                    href="{{ route('siswa.survey.index') }}"
                    class="inline-flex h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-lg bg-blue-800 px-5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z" /><path d="M22 2 11 13" /></svg>
                    <span>Kirim Jawaban Survey</span>
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
