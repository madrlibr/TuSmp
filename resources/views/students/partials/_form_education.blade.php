@php
    $inputClass = 'block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800';
@endphp

<div class="space-y-6">
    @include('students.partials._error_summary')

    <!-- Section A: Pendidikan Sebelumnya -->
    <section class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
        <div class="mb-5 border-b border-slate-200 pb-3.5">
            <h2 class="text-base font-semibold text-slate-900">A. Pendidikan Sebelumnya (SD / MI)</h2>
            <p class="mt-0.5 text-xs text-slate-500">Riwayat sekolah dasar asal sebelum masuk ke SMPN 3 Cipatat.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="edu-tamatan" class="mb-1.5 block text-sm font-medium text-slate-800">Tamatan dari SD / MI</label>
                <input id="edu-tamatan" name="tamatan_sd_mi" type="text" value="{{ old('tamatan_sd_mi', $student->tamatan_sd_mi ?? '') }}" placeholder="Contoh: SDN 1 Cipatat" class="{{ $inputClass }}" />
                @error('tamatan_sd_mi') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="edu-tanggal-lulus" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal Lulus</label>
                <input id="edu-tanggal-lulus" name="tanggal_lulus_sd" type="date" min="2000-01-01" max="{{ now()->format('Y-m-d') }}" value="{{ old('tanggal_lulus_sd', $student->tanggal_lulus_sd?->format('Y-m-d') ?? '') }}" class="{{ $inputClass }}" />
                @error('tanggal_lulus_sd') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="edu-nomor-sttb" class="mb-1.5 block text-sm font-medium text-slate-800">Nomor STTB / Ijazah</label>
                <input id="edu-nomor-sttb" name="nomor_sttb" type="text" value="{{ old('nomor_sttb', $student->nomor_sttb ?? '') }}" placeholder="Contoh: DN-02/D-SD/26/0012345" class="{{ $inputClass }}" />
                @error('nomor_sttb') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="edu-lama-belajar" class="mb-1.5 block text-sm font-medium text-slate-800">Lama Belajar</label>
                <input id="edu-lama-belajar" name="lama_belajar" type="text" value="{{ old('lama_belajar', $student->lama_belajar ?? '') }}" placeholder="Contoh: 6 Tahun" class="{{ $inputClass }}" />
                @error('lama_belajar') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <!-- Section B: Pindahan -->
    <section class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
        <div class="mb-5 border-b border-slate-200 pb-3.5">
            <h2 class="text-base font-semibold text-slate-900">B. Keterangan Pindahan <span class="text-xs font-normal text-slate-500">(diisi jika siswa pindahan)</span></h2>
            <p class="mt-0.5 text-xs text-slate-500">Informasi sekolah sebelumnya bagi siswa pindahan dari SMP/MTs lain.</p>
        </div>

        <div class="grid grid-cols-1 gap-4">
            <div>
                <label for="edu-pindahan-dari" class="mb-1.5 block text-sm font-medium text-slate-800">Dari Sekolah</label>
                <input id="edu-pindahan-dari" name="pindahan_dari_sekolah" type="text" value="{{ old('pindahan_dari_sekolah', $student->pindahan_dari_sekolah ?? '') }}" placeholder="Kosongkan jika bukan siswa pindahan" class="{{ $inputClass }}" />
                @error('pindahan_dari_sekolah') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="edu-alasan-pindahan" class="mb-1.5 block text-sm font-medium text-slate-800">Alasan Pindah</label>
                <textarea id="edu-alasan-pindahan" name="alasan_pindahan" rows="2" placeholder="Alasan pindah sekolah (jika ada)" class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">{{ old('alasan_pindahan', $student->alasan_pindahan ?? '') }}</textarea>
                @error('alasan_pindahan') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <!-- Section C: Diterima di Sekolah Ini -->
    <section class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
        <div class="mb-5 border-b border-slate-200 pb-3.5">
            <h2 class="text-base font-semibold text-slate-900">C. Diterima di Sekolah Ini</h2>
            <p class="mt-0.5 text-xs text-slate-500">Penempatan kelas dan tanggal resmi diterima di SMPN 3 Cipatat.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="edu-kelas" class="mb-1.5 block text-sm font-medium text-slate-800">Diterima di Kelas</label>
                <select id="edu-kelas" name="kelas_id" class="{{ $inputClass }}">
                    <option value="">Pilih kelas</option>
                    @foreach ($kelasList ?? [] as $kelasItem)
                        <option value="{{ $kelasItem->id }}" @selected((string) old('kelas_id', $student->kelas_id ?? '') === (string) $kelasItem->id)>
                            {{ $kelasItem->nama_kelas }}{{ $kelasItem->tingkat ? ' (Tingkat '.$kelasItem->tingkat->kode_tingkat.')' : '' }}
                        </option>
                    @endforeach
                </select>
                @error('kelas_id') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="edu-tanggal-diterima" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal Diterima</label>
                <input id="edu-tanggal-diterima" name="tanggal_diterima" type="date" min="2010-01-01" max="{{ now()->addYear()->format('Y-m-d') }}" value="{{ old('tanggal_diterima', $student->tanggal_diterima?->format('Y-m-d') ?? '') }}" class="{{ $inputClass }}" />
                @error('tanggal_diterima') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <div class="flex flex-wrap items-center justify-end gap-2.5">
        <button
            type="submit"
            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
        >
            Simpan Riwayat Pendidikan
        </button>
    </div>
</div>
