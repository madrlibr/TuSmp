@php
    $isEdit = isset($pertanyaanSurvey);
    $selectedStatus = old('status', $isEdit ? $pertanyaanSurvey->status : \App\Models\PertanyaanSurvey::STATUS_AKTIF);
@endphp

<div class="space-y-4">
    <div>
        <label for="pertanyaan-survey-kategori" class="mb-1.5 block text-sm font-medium text-slate-800">Kategori Survey</label>
        <select
            id="pertanyaan-survey-kategori"
            name="kategori_survey_id"
            required
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        >
            <option value="">-- Pilih Kategori Survey --</option>
            @foreach ($kategoris as $kategoriOption)
                <option value="{{ $kategoriOption->id }}" @selected((string) old('kategori_survey_id', $pertanyaanSurvey->kategori_survey_id ?? '') === (string) $kategoriOption->id)>
                    {{ $kategoriOption->nama_kategori }}{{ $kategoriOption->survey ? ' — '.$kategoriOption->survey->judul : '' }}
                </option>
            @endforeach
        </select>
        @if ($kategoris->isEmpty())
            <p class="mt-1.5 text-xs text-slate-500">
                Belum ada kategori survey. Silakan buat terlebih dahulu di menu
                <a href="{{ route('admin.kategori-survey.create') }}" class="font-medium text-blue-800 underline underline-offset-2">Kategori Survey</a>.
            </p>
        @endif
        @error('kategori_survey_id')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="pertanyaan-survey-teks" class="mb-1.5 block text-sm font-medium text-slate-800">Pertanyaan</label>
        <textarea
            id="pertanyaan-survey-teks"
            name="pertanyaan"
            rows="3"
            maxlength="1000"
            required
            placeholder="Contoh: Siswa hadir tepat waktu dan mematuhi tata tertib sekolah."
            class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        >{{ old('pertanyaan', $pertanyaanSurvey->pertanyaan ?? '') }}</textarea>
        @error('pertanyaan')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="pertanyaan-survey-urutan" class="mb-1.5 block text-sm font-medium text-slate-800">Urutan</label>
            <input
                id="pertanyaan-survey-urutan"
                name="urutan"
                type="number"
                min="1"
                max="1000"
                step="1"
                value="{{ old('urutan', $pertanyaanSurvey->urutan ?? 1) }}"
                required
                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800 tabular-nums"
            />
            @error('urutan')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="pertanyaan-survey-status" class="mb-1.5 block text-sm font-medium text-slate-800">Status</label>
            <select
                id="pertanyaan-survey-status"
                name="status"
                required
                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
            >
                @foreach (\App\Models\PertanyaanSurvey::STATUS_OPTIONS as $value => $label)
                    <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('status')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
        <a
            href="{{ route('admin.pertanyaan-survey.index', $filters ?? []) }}"
            class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
        >
            Batal
        </a>
        <button
            type="submit"
            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
        >
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pertanyaan' }}
        </button>
    </div>
</div>
