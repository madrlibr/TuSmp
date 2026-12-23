<x-app-layout>
    <x-slot name="breadcrumb">Detail Alumni</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-amber-100 text-sm font-bold text-amber-800">{{ $alumni->initials() }}</span>
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $alumni->nama }}</h1>
                    <p class="mt-0.5 text-sm text-slate-600">
                        Alumni {{ $alumni->kelas_terakhir ?: '-' }} · Lulus {{ $alumni->tahun_lulus }}
                        @if ($alumni->tanggal_lulus)
                            ({{ $alumni->tanggal_lulus->translatedFormat('d F Y') }})
                        @endif
                    </p>
                </div>
            </div>
            <a
                href="{{ route('admin.alumni.index') }}"
                class="inline-flex h-11 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                <span>Kembali</span>
            </a>
        </div>
    </x-slot>

    <div class="space-y-4">
        <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
            <h2 class="text-base font-semibold text-slate-900">Identitas Alumni</h2>
            <dl class="mt-4 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                @php
                    $identitas = [
                        'Nama Lengkap' => $alumni->nama,
                        'NISN' => $alumni->nisn,
                        'NIK' => $alumni->nik,
                        'NIPD' => $alumni->nipd,
                        'Jenis Kelamin' => $alumni->jenisKelaminLabel(),
                        'Tempat, Tanggal Lahir' => $alumni->ttlLabel(),
                        'Kelas Terakhir' => $alumni->kelas_terakhir,
                        'Tingkat Terakhir' => $alumni->tingkat_terakhir,
                        'Tahun Lulus' => $alumni->tahun_lulus,
                        'Tanggal Lulus' => $alumni->tanggal_lulus?->translatedFormat('d F Y'),
                        'No. Telepon' => $alumni->no_telepon,
                        'Email' => $alumni->email,
                    ];
                @endphp
                @foreach ($identitas as $label => $nilai)
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ filled($nilai) ? $nilai : '-' }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
            <h2 class="text-base font-semibold text-slate-900">Data Terakhir Sebelum Lulus</h2>
            <dl class="mt-4 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                @php
                    $tambahan = [
                        'Nama Panggilan' => $data['nama_panggilan'] ?? null,
                        'Agama' => $data['agama'] ?? null,
                        'Kewarganegaraan' => $data['kewarganegaraan'] ?? null,
                        'Alamat' => $data['alamat'] ?? null,
                        'Nama Ayah' => $data['ayah_nama'] ?? null,
                        'Nama Ibu' => $data['ibu_nama'] ?? null,
                        'Nama Wali' => $data['wali_nama'] ?? null,
                        'No. WA Ayah' => $data['ayah_no_wa'] ?? null,
                        'No. WA Ibu' => $data['ibu_no_wa'] ?? null,
                        'Penerima KIP' => array_key_exists('penerima_kip', $data) ? ($data['penerima_kip'] ? 'Ya' : 'Tidak') : null,
                        'Nomor KIP' => $data['nomor_kip'] ?? null,
                        'Tamatan SD/MI' => $data['tamatan_sd_mi'] ?? null,
                    ];
                @endphp
                @foreach ($tambahan as $label => $nilai)
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ filled($nilai) ? $nilai : '-' }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </div>
</x-app-layout>
