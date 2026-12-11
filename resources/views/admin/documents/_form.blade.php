@php
    $isEdit = isset($document);
    $selectedRequiredValue = (string) old('is_required', $isEdit ? ($document->is_required ? '1' : '0') : '1');
    $currentMaxMb = old('max_size_mb', $isEdit ? rtrim(rtrim(number_format((float) $document->max_size_mb, 2, '.', ''), '0'), '.') : '2');
@endphp

<div class="space-y-4">
    <div>
        <label for="document-name" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Document</label>
        <input
            id="document-name"
            name="name"
            type="text"
            value="{{ old('name', $document->name ?? '') }}"
            required
            autofocus
            placeholder="Contoh: Kartu Keluarga (KK), KTP Orang Tua, Pas Foto 3x4"
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        />
        @error('name')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <span class="mb-1.5 block text-sm font-medium text-slate-800">Sifat Berkas</span>
            <div class="grid grid-cols-2 gap-2.5">
                <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm transition-colors has-[:checked]:border-blue-800 has-[:checked]:bg-blue-50/70 has-[:checked]:text-blue-900">
                    <input
                        type="radio"
                        name="is_required"
                        value="1"
                        @checked($selectedRequiredValue === '1')
                        class="border-slate-300 text-blue-800 focus:ring-blue-800"
                    />
                    <span>
                        <span class="block font-medium">Wajib</span>
                        <span class="block text-[11px] text-slate-500">Harus diunggah siswa</span>
                    </span>
                </label>

                <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm transition-colors has-[:checked]:border-blue-800 has-[:checked]:bg-blue-50/70 has-[:checked]:text-blue-900">
                    <input
                        type="radio"
                        name="is_required"
                        value="0"
                        @checked($selectedRequiredValue === '0')
                        class="border-slate-300 text-blue-800 focus:ring-blue-800"
                    />
                    <span>
                        <span class="block font-medium">Opsional</span>
                        <span class="block text-[11px] text-slate-500">Boleh dikosongkan</span>
                    </span>
                </label>
            </div>
            @error('is_required')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="document-max-size" class="mb-1.5 block text-sm font-medium text-slate-800">Batas Ukuran File (MB)</label>
            <div class="relative">
                <input
                    id="document-max-size"
                    name="max_size_mb"
                    type="number"
                    step="0.1"
                    min="0.1"
                    max="100"
                    value="{{ $currentMaxMb }}"
                    required
                    placeholder="2"
                    class="block h-10 w-full rounded-lg border-0 bg-slate-50 pl-3 pr-12 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800 tabular-nums"
                />
                <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-xs font-semibold text-slate-500">
                    MB
                </span>
            </div>
            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                <span class="text-[11px] text-slate-500">Preset:</span>
                @foreach ([1, 2, 5, 10] as $presetMb)
                    <button
                        type="button"
                        data-preset-mb="{{ $presetMb }}"
                        class="preset-mb-btn inline-flex h-6 cursor-pointer items-center rounded-md border border-slate-200 bg-white px-2 text-[11px] font-medium text-slate-700 transition-colors hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800"
                    >
                        {{ $presetMb }} MB
                    </button>
                @endforeach
            </div>
            @error('max_size_mb')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="document-description" class="mb-1.5 block text-sm font-medium text-slate-800">
            Keterangan / Petunjuk <span class="font-normal text-slate-500">(opsional)</span>
        </label>
        <textarea
            id="document-description"
            name="description"
            rows="3"
            maxlength="500"
            placeholder="Contoh: Unggah hasil scan berwarna format PDF atau JPG yang terbaca jelas."
            class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        >{{ old('description', $document->description ?? '') }}</textarea>
        @error('description')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    @if ($isEdit)
        <div class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs text-slate-600">
            Jumlah siswa yang sudah mengirim berkas ini:
            <span class="font-semibold text-slate-900">{{ $document->submissions_count ?? $document->submissions()->count() }} siswa</span>.
        </div>
    @endif

    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
        <a
            href="{{ route('admin.documents.index', $filters ?? []) }}"
            class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
        >
            Batal
        </a>
        <button
            type="submit"
            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
        >
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Document' }}
        </button>
    </div>
</div>

<script>
    document.querySelectorAll('.preset-mb-btn').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = document.getElementById('document-max-size');
            if (input) {
                input.value = button.getAttribute('data-preset-mb') || '2';
                input.focus();
            }
        });
    });
</script>
