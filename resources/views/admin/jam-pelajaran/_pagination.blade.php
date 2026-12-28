@if ($jamPelajaranList->hasPages() || $jamPelajaranList->total() > 0)
    <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
        <p class="text-xs text-slate-500 tabular-nums">
            @if ($jamPelajaranList->total() > 0)
                Menampilkan <span class="font-medium text-slate-800">{{ $jamPelajaranList->firstItem() }}</span>-<span class="font-medium text-slate-800">{{ $jamPelajaranList->lastItem() }}</span> dari <span class="font-medium text-slate-800">{{ $jamPelajaranList->total() }}</span> jam pelajaran
            @else
                0 jam pelajaran
            @endif
        </p>
        <div>
            {{ $jamPelajaranList->links() }}
        </div>
    </div>
@endif
