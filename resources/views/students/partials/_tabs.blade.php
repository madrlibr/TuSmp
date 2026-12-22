@php
    $isAdminContext = ($portalMode ?? 'admin') === 'admin';
    $filterParams = $filters ?? [];

    $tabs = [
        [
            'key' => 'data',
            'label' => 'Data Siswa',
            'subtitle' => 'Pribadi, Alamat & Kesehatan',
            'href' => $isAdminContext
                ? route('admin.students.edit', array_merge(['student' => $student], $filterParams))
                : route('siswa.data.show'),
        ],
        [
            'key' => 'parents',
            'label' => 'Orang Tua & Wali',
            'subtitle' => 'Ayah, Ibu & Wali',
            'href' => $isAdminContext
                ? route('admin.students.parents', array_merge(['student' => $student], $filterParams))
                : route('siswa.data.parents'),
        ],
        [
            'key' => 'education',
            'label' => 'Riwayat Pendidikan',
            'subtitle' => 'SD/MI, Pindahan & Kelas',
            'href' => $isAdminContext
                ? route('admin.students.education', array_merge(['student' => $student], $filterParams))
                : route('siswa.data.education'),
        ],
        [
            'key' => 'hobbies',
            'label' => 'Kegemaran & Prestasi',
            'subtitle' => 'Minat Bakat & Kejuaraan',
            'href' => $isAdminContext
                ? route('admin.students.hobbies', array_merge(['student' => $student], $filterParams))
                : route('siswa.data.hobbies'),
        ],
        [
            'key' => 'documents',
            'label' => 'Berkas Siswa',
            'subtitle' => 'Upload & Preview Dokumen',
            'href' => $isAdminContext
                ? route('admin.students.documents', array_merge(['student' => $student], $filterParams))
                : route('siswa.berkas.index'),
        ],
    ];
@endphp

<nav aria-label="Navigasi Halaman Data Siswa" class="mb-4 overflow-x-auto rounded-xl bg-white p-1.5 shadow-xs ring-1 ring-slate-200/80">
    <div class="grid min-w-[640px] grid-cols-5 gap-1.5">
        @foreach ($tabs as $index => $tab)
            @php
                $isActive = ($activeTab ?? '') === $tab['key'];
            @endphp
            <a
                href="{{ $tab['href'] }}"
                @if ($isActive) aria-current="page" @endif
                class="flex items-start gap-2.5 rounded-lg px-3 py-2.5 text-left transition-colors duration-150 {{ $isActive ? 'bg-blue-800 text-white shadow-xs' : 'text-slate-700 hover:bg-slate-50 hover:text-blue-800' }}"
            >
                <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold tabular-nums {{ $isActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                    {{ $index + 1 }}
                </span>
                <span class="min-w-0">
                    <span class="block truncate text-xs font-semibold sm:text-sm">{{ $tab['label'] }}</span>
                    <span class="block truncate text-[11px] {{ $isActive ? 'text-blue-100' : 'text-slate-500' }}">{{ $tab['subtitle'] }}</span>
                </span>
            </a>
        @endforeach
    </div>
</nav>
