@extends('layouts.admin')

@section('content')
<div class="mx-auto max-w-5xl space-y-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <nav class="mb-1 flex items-center gap-2 text-xs text-slate-500">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-blue-800">Dashboard</a>
                <span>/</span>
                <a href="{{ route('admin.tendik.index') }}" class="hover:text-blue-800">Data Tendik</a>
                <span>/</span>
                <span class="font-semibold text-slate-800">Detail Tendik</span>
            </nav>
            <h1 class="text-lg font-bold tracking-tight text-slate-900 md:text-xl">{{ $tendik->nama_lengkap }}</h1>
            <p class="text-xs text-slate-500">{{ $tendik->jenis_ptk ?: 'Tenaga Kependidikan' }} &middot; {{ $tendik->status_kepegawaian ?: '-' }}</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('admin.tendik.edit', $tendik) }}" class="inline-flex h-9 items-center rounded-md bg-blue-800 px-3.5 text-xs font-semibold text-white hover:bg-blue-900">
                Edit Data
            </a>
            <a href="{{ route('admin.tendik.index') }}" class="inline-flex h-9 items-center rounded-md border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Kembali
            </a>
        </div>
    </div>

    @php
        $sections = [
            'Identitas Diri' => [
                'Nama' => $tendik->nama_lengkap,
                'NUPTK' => $tendik->nuptk,
                'JK' => $tendik->jenis_kelamin === 'P' ? 'Perempuan (P)' : 'Laki-laki (L)',
                'Tempat Lahir' => $tendik->tempat_lahir,
                'Tanggal Lahir' => $tendik->tanggal_lahir?->format('Y-m-d'),
                'NIP' => $tendik->nip,
                'NIK' => $tendik->nik,
                'No KK' => $tendik->no_kk,
                'Agama' => $tendik->agama?->nama,
                'Kewarganegaraan' => $tendik->kewarganegaraan,
            ],
            'Alamat & Kontak' => [
                'Alamat Jalan' => $tendik->alamat_jalan,
                'RT' => $tendik->rt,
                'RW' => $tendik->rw,
                'Nama Dusun' => $tendik->nama_dusun,
                'Desa/Kelurahan' => $tendik->desa_kelurahan,
                'Kecamatan' => $tendik->kecamatan,
                'Kode Pos' => $tendik->kode_pos,
                'Telepon' => $tendik->telepon,
                'HP' => $tendik->hp,
                'Email' => $tendik->email,
            ],
            'Kepegawaian & SK' => [
                'Status Kepegawaian' => $tendik->status_kepegawaian,
                'Jenis PTK' => $tendik->jenis_ptk,
                'Tugas Tambahan' => $tendik->tugas_tambahan,
                'SK CPNS' => $tendik->sk_cpns,
                'Tanggal CPNS' => $tendik->tanggal_cpns?->format('Y-m-d'),
                'SK Pengangkatan' => $tendik->sk_pengangkatan,
                'TMT Pengangkatan' => $tendik->tmt_pengangkatan?->format('Y-m-d'),
                'Lembaga Pengangkatan' => $tendik->lembaga_pengangkatan,
                'Pangkat Golongan' => $tendik->pangkat_golongan,
                'Sumber Gaji' => $tendik->sumber_gaji,
                'TMT PNS' => $tendik->tmt_pns?->format('Y-m-d'),
                'Karpeg' => $tendik->karpeg,
                'Karis/Karsu' => $tendik->karis_karsu,
                'NUKS' => $tendik->nuks,
            ],
            'Keluarga' => [
                'Nama Ibu Kandung' => $tendik->nama_ibu_kandung,
                'Status Perkawinan' => $tendik->status_perkawinan,
                'Nama Suami/Istri' => $tendik->nama_suami_istri,
                'NIP Suami/Istri' => $tendik->nip_suami_istri,
                'Pekerjaan Suami/Istri' => $tendik->pekerjaan_suami_istri,
            ],
            'Lisensi & Keahlian' => [
                'Sudah Lisensi Kepala Sekolah' => $tendik->sudah_lisensi_kepala_sekolah ? 'Ya' : 'Tidak',
                'Pernah Diklat Kepengawasan' => $tendik->pernah_diklat_kepengawasan ? 'Ya' : 'Tidak',
                'Keahlian Braille' => $tendik->keahlian_braille ? 'Ya' : 'Tidak',
                'Keahlian Bahasa Isyarat' => $tendik->keahlian_bahasa_isyarat ? 'Ya' : 'Tidak',
            ],
            'Pajak, Bank & Koordinat' => [
                'NPWP' => $tendik->npwp,
                'Nama Wajib Pajak' => $tendik->nama_wajib_pajak,
                'Bank' => $tendik->bank,
                'Nomor Rekening Bank' => $tendik->nomor_rekening_bank,
                'Rekening Atas Nama' => $tendik->rekening_atas_nama,
                'Lintang' => $tendik->lintang,
                'Bujur' => $tendik->bujur,
            ],
        ];
    @endphp

    @foreach($sections as $title => $fields)
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 bg-slate-50 px-5 py-3">
                <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-700">{{ $title }}</h2>
            </div>
            <dl class="grid grid-cols-1 gap-x-6 gap-y-3 p-5 text-xs sm:grid-cols-2 lg:grid-cols-3">
                @foreach($fields as $label => $value)
                    <div>
                        <dt class="text-[11px] font-medium text-slate-500">{{ $label }}</dt>
                        <dd class="mt-0.5 font-medium text-slate-900">{{ $value !== null && $value !== '' ? $value : '-' }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    @endforeach
</div>
@endsection
