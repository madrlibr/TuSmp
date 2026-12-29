@props(['active' => 'lokasi'])

@php
    $user = auth()->user();
    $tabs = array_values(array_filter([
        ['key' => 'lokasi', 'label' => 'Lokasi Sekolah', 'route' => 'admin.pengaturan-lokasi.index', 'modul' => 'pengaturan_lokasi'],
        ['key' => 'jadwal', 'label' => 'Jadwal Harian', 'route' => 'admin.jadwal-harian.index', 'modul' => 'jadwal_harian'],
        ['key' => 'libur', 'label' => 'Kalender Libur', 'route' => 'admin.kalender-libur.index', 'modul' => 'kalender_libur'],
    ], fn (array $tab) => $user && $user->canAksesModul($tab['modul'], 'view')));
@endphp

<nav aria-label="Pengaturan absensi" class="border-b border-slate-200">
    <ul class="-mb-px flex flex-wrap gap-1 sm:gap-3" aria-label="Bagian pengaturan absensi">
        @foreach ($tabs as $tab)
            <li>
                <a
                    href="{{ route($tab['route']) }}"
                    @if ($active === $tab['key']) aria-current="page" @endif
                    class="inline-flex min-h-11 items-center border-b-2 px-2.5 text-sm font-medium transition-colors duration-150 sm:px-3.5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800 aria-[current=page]:border-blue-800 aria-[current=page]:text-blue-800 not-aria-[current=page]:border-transparent not-aria-[current=page]:text-slate-600 not-aria-[current=page]:hover:border-slate-300 not-aria-[current=page]:hover:text-slate-900"
                >
                    {{ $tab['label'] }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
