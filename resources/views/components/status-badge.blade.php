@props(['status'])

@php
    $warna = match (strtolower((string) $status)) {
        'hadir' => 'bg-emerald-50 text-emerald-800 ring-emerald-800/20',
        'terlambat' => 'bg-orange-50 text-orange-800 ring-orange-800/20',
        'sakit' => 'bg-amber-50 text-amber-800 ring-amber-800/20',
        'izin' => 'bg-blue-50 text-blue-800 ring-blue-800/20',
        'alpa' => 'bg-red-50 text-red-800 ring-red-800/20',
        default => 'bg-blue-50 text-blue-800 ring-blue-800/20',
    };
@endphp

<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $warna }}">{{ ucfirst((string) $status) }}</span>
