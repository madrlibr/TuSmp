<x-app-layout>
    <x-slot name="breadcrumb">Riwayat Koreksi</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Riwayat Koreksi</h1>
            <p class="mt-1 text-sm text-slate-600">Catatan perubahan status dan waktu absensi Anda.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-3xl space-y-4">
        <nav class="flex flex-wrap gap-2" aria-label="Navigasi portal siswa">
            <a href="{{ route('siswa.absensi') }}" class="inline-flex h-11 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Absensi</a>
            <a href="{{ route('siswa.absensi.riwayat') }}" aria-current="page" class="inline-flex h-11 items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white">Riwayat Koreksi</a>
            <a href="{{ route('siswa.data.edit') }}" class="inline-flex h-11 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Data Diri</a>
        </nav>

        <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm whitespace-nowrap">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-3">Waktu dicatat</th>
                            <th scope="col" class="px-4 py-3">Field</th>
                            <th scope="col" class="px-4 py-3">Dari</th>
                            <th scope="col" class="px-4 py-3">Menjadi</th>
                            <th scope="col" class="px-4 py-3">Alasan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($logs as $log)
                            <tr>
                                <td class="px-4 py-3 text-slate-600">{{ $log->created_at?->translatedFormat('d F Y H:i') }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $log->field_diubah }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $log->nilai_lama ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $log->nilai_baru ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $log->alasan }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada riwayat koreksi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 sm:px-5">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
