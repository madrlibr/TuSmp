@php
    $inputClass = 'block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800';
@endphp

<div class="space-y-6">
    @include('students.partials._error_summary')

    <!-- Section A: Kegemaran Siswa -->
    <section class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
        <div class="mb-5 border-b border-slate-200 pb-3.5">
            <h2 class="text-base font-semibold text-slate-900">A. Kegemaran Siswa</h2>
            <p class="mt-0.5 text-xs text-slate-500">Minat dan bakat siswa di bidang kesenian maupun olah raga.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="hobby-kesenian" class="mb-1.5 block text-sm font-medium text-slate-800">Kesenian</label>
                <textarea id="hobby-kesenian" name="kegemaran_kesenian" rows="3" placeholder="Contoh: Seni Tari, Musik, Menggambar, Kaligrafi" class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">{{ old('kegemaran_kesenian', $student->kegemaran_kesenian ?? '') }}</textarea>
                @error('kegemaran_kesenian') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="hobby-olahraga" class="mb-1.5 block text-sm font-medium text-slate-800">Olah Raga</label>
                <textarea id="hobby-olahraga" name="kegemaran_olahraga" rows="3" placeholder="Contoh: Futsal, Bulu Tangkis, Bola Voli, Pencak Silat" class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">{{ old('kegemaran_olahraga', $student->kegemaran_olahraga ?? '') }}</textarea>
                @error('kegemaran_olahraga') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <!-- Section B: Prestasi / Kejuaraan -->
    <section class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
        <div class="mb-5 border-b border-slate-200 pb-3.5">
            <h2 class="text-base font-semibold text-slate-900">B. Prestasi / Kejuaraan yang Pernah Diraih</h2>
            <p class="mt-0.5 text-xs text-slate-500">Catat maksimal 3 prestasi atau kejuaraan terbaik yang pernah diraih.</p>
        </div>

        <div class="space-y-4">
            <div>
                <label for="prestasi-1" class="mb-1.5 block text-sm font-medium text-slate-800">1. Prestasi / Kejuaraan Pertama</label>
                <input id="prestasi-1" name="prestasi_1" type="text" value="{{ old('prestasi_1', $student->prestasi_1 ?? '') }}" placeholder="Contoh: Juara 1 Olimpiade Matematika Tingkat Kecamatan (2025)" class="{{ $inputClass }}" />
                @error('prestasi_1') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="prestasi-2" class="mb-1.5 block text-sm font-medium text-slate-800">2. Prestasi / Kejuaraan Kedua</label>
                <input id="prestasi-2" name="prestasi_2" type="text" value="{{ old('prestasi_2', $student->prestasi_2 ?? '') }}" placeholder="Contoh: Juara 2 Lomba Pidato Bahasa Sunda" class="{{ $inputClass }}" />
                @error('prestasi_2') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="prestasi-3" class="mb-1.5 block text-sm font-medium text-slate-800">3. Prestasi / Kejuaraan Ketiga</label>
                <input id="prestasi-3" name="prestasi_3" type="text" value="{{ old('prestasi_3', $student->prestasi_3 ?? '') }}" placeholder="Contoh: Juara Harapan 1 Lomba Pramuka" class="{{ $inputClass }}" />
                @error('prestasi_3') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <div class="flex flex-wrap items-center justify-end gap-2.5">
        <button
            type="submit"
            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
        >
            Simpan Kegemaran &amp; Prestasi
        </button>
    </div>
</div>
