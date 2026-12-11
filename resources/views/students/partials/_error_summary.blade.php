@if ($errors->any())
    <div
        role="alert"
        class="rounded-xl border border-red-200 bg-red-50/90 px-4 py-3.5 text-xs text-red-900 shadow-xs"
    >
        <div class="flex items-start gap-2.5">
            <svg class="mt-0.5 size-4 shrink-0 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10" />
                <path d="M12 8v4" />
                <path d="M12 16h.01" />
            </svg>
            <div class="min-w-0">
                <p class="font-semibold text-red-950">Terdapat {{ $errors->count() }} isian yang perlu diperbaiki sebelum menyimpan:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-4 text-red-800">
                    @foreach ($errors->all() as $errorMessage)
                        <li>{{ $errorMessage }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endif
