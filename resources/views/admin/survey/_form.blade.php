@php
    $isEdit = isset($survey);
    $selectedStatus = old('status', $isEdit ? $survey->status : \App\Models\Survey::STATUS_AKTIF);
@endphp

<div class="space-y-4">
    <div>
        <label for="survey-judul" class="mb-1.5 block text-sm font-medium text-slate-800">Judul Survey</label>
        <input
            id="survey-judul"
            name="judul"
            type="text"
            maxlength="150"
            value="{{ old('judul', $survey->judul ?? '') }}"
            required
            autofocus
            placeholder="Contoh: Survey Kepuasan Pelayanan TU"
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        />
        @error('judul')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="survey-deskripsi" class="mb-1.5 block text-sm font-medium text-slate-800">
            Deskripsi <span class="font-normal text-slate-500">(opsional)</span>
        </label>
        <textarea
            id="survey-deskripsi"
            name="deskripsi"
            rows="3"
            maxlength="1000"
            placeholder="Penjelasan singkat mengenai tujuan survey..."
            class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        >{{ old('deskripsi', $survey->deskripsi ?? '') }}</textarea>
        @error('deskripsi')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="survey-status" class="mb-1.5 block text-sm font-medium text-slate-800">Status</label>
        <select
            id="survey-status"
            name="status"
            required
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        >
            @foreach (\App\Models\Survey::STATUS_OPTIONS as $value => $label)
                <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('status')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
        <a
            href="{{ route('admin.survey.index', $filters ?? []) }}"
            class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
        >
            Batal
        </a>
        <button
            type="submit"
            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
        >
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Survey' }}
        </button>
    </div>
</div>
