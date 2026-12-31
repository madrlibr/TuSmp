@php
    $isEdit = isset($kategoriSurvey);
    $skalaValues = $isEdit ? $kategoriSurvey->skalaOptions() : \App\Models\KategoriSurvey::DEFAULT_SKALA;
@endphp

<div class="space-y-4">
    <div>
        <label for="kategori-survey-survey" class="mb-1.5 block text-sm font-medium text-slate-800">Data Survey</label>
        <select
            id="kategori-survey-survey"
            name="survey_id"
            required
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        >
            <option value="">-- Pilih Data Survey --</option>
            @foreach ($surveys as $surveyOption)
                <option value="{{ $surveyOption->id }}" @selected((string) old('survey_id', $kategoriSurvey->survey_id ?? '') === (string) $surveyOption->id)>
                    {{ $surveyOption->judul }}{{ $surveyOption->status === \App\Models\Survey::STATUS_NONAKTIF ? ' (Nonaktif)' : '' }}
                </option>
            @endforeach
        </select>
        @if ($surveys->isEmpty())
            <p class="mt-1.5 text-xs text-slate-500">
                Belum ada data survey. Silakan tambahkan terlebih dahulu di menu
                <a href="{{ route('admin.survey.create') }}" class="font-medium text-blue-800 underline underline-offset-2">Data Survey</a>.
            </p>
        @endif
        @error('survey_id')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="kategori-survey-nama" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Kategori</label>
        <input
            id="kategori-survey-nama"
            name="nama_kategori"
            type="text"
            maxlength="150"
            value="{{ old('nama_kategori', $kategoriSurvey->nama_kategori ?? '') }}"
            required
            placeholder="Contoh: Kecepatan Pelayanan"
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        />
        @error('nama_kategori')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="kategori-survey-deskripsi" class="mb-1.5 block text-sm font-medium text-slate-800">
            Deskripsi <span class="font-normal text-slate-500">(opsional)</span>
        </label>
        <textarea
            id="kategori-survey-deskripsi"
            name="deskripsi"
            rows="3"
            maxlength="1000"
            placeholder="Keterangan singkat kategori survey..."
            class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        >{{ old('deskripsi', $kategoriSurvey->deskripsi ?? '') }}</textarea>
        @error('deskripsi')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="border-t border-slate-200 pt-4">
        <div class="mb-3">
            <h2 class="text-sm font-semibold text-slate-900">Skala Emoji &amp; Nilai (1 - 4)</h2>
            <p class="mt-0.5 text-xs text-slate-500">Atur emoji dan keterangan untuk masing-masing nilai 1 sampai 4 pada kategori ini.</p>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            @foreach (\App\Models\KategoriSurvey::DEFAULT_SKALA as $nilai => $defaultItem)
                @php
                    $currentEmoji = old("skala_emoji.{$nilai}.emoji", $skalaValues[$nilai]['emoji'] ?? $defaultItem['emoji']);
                    $currentLabel = old("skala_emoji.{$nilai}.label", $skalaValues[$nilai]['label'] ?? $defaultItem['label']);
                @endphp
                <div class="flex items-center gap-2.5 rounded-lg bg-slate-50 p-3 ring-1 ring-inset ring-slate-200">
                    <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-white text-sm font-semibold text-blue-800 ring-1 ring-inset ring-blue-800/20 tabular-nums">
                        {{ $nilai }}
                    </span>

                    <div class="w-16 shrink-0">
                        <label for="skala-emoji-{{ $nilai }}" class="sr-only">Emoji nilai {{ $nilai }}</label>
                        <input
                            id="skala-emoji-{{ $nilai }}"
                            name="skala_emoji[{{ $nilai }}][emoji]"
                            type="text"
                            maxlength="16"
                            value="{{ $currentEmoji }}"
                            aria-label="Emoji nilai {{ $nilai }}"
                            class="block h-9 w-full rounded-lg border-0 bg-white px-2 text-center text-base text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        />
                    </div>

                    <div class="min-w-0 flex-1">
                        <label for="skala-label-{{ $nilai }}" class="sr-only">Label nilai {{ $nilai }}</label>
                        <input
                            id="skala-label-{{ $nilai }}"
                            name="skala_emoji[{{ $nilai }}][label]"
                            type="text"
                            maxlength="50"
                            value="{{ $currentLabel }}"
                            placeholder="{{ $defaultItem['label'] }}"
                            aria-label="Label nilai {{ $nilai }}"
                            class="block h-9 w-full rounded-lg border-0 bg-white px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        />
                    </div>
                </div>
            @endforeach
        </div>
        @error('skala_emoji.*')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
        <a
            href="{{ route('admin.kategori-survey.index', $filters ?? []) }}"
            class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
        >
            Batal
        </a>
        <button
            type="submit"
            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
        >
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Kategori' }}
        </button>
    </div>
</div>
