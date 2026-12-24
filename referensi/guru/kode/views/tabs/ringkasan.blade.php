{{-- TAB CONTENT 1: RINGKASAN & PROFIL --}}
<div class="space-y-5">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        {{-- Identitas Diri --}}
        <div class="rounded-lg border border-slate-200 bg-white p-5 space-y-4">
            <div class="border-b border-slate-100 pb-2.5">
                <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">1. Data Identitas Pribadi</h3>
            </div>

            <div class="space-y-2 text-xs">
                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-100">
                    <span class="text-slate-500">Nama Lengkap & Gelar</span>
                    <span class="font-bold text-slate-900">{{ $guru->nama_gelar }}</span>
                </div>

                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-100">
                    <span class="text-slate-500">NIK (KTP)</span>
                    <span class="font-mono font-bold text-slate-900">{{ $guru->nik ?: '-' }}</span>
                </div>

                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-100">
                    <span class="text-slate-500">Nomor Kartu Keluarga (KK)</span>
                    <span class="font-mono font-bold text-slate-900">{{ $guru->nomor_kk ?: '-' }}</span>
                </div>

                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-100">
                    <span class="text-slate-500">Tempat, Tanggal Lahir</span>
                    <span class="font-semibold text-slate-900">
                        {{ $guru->tempat_lahir ?: '-' }}, {{ $guru->tanggal_lahir ? $guru->tanggal_lahir->translatedFormat('d F Y') : '-' }} ({{ $guru->tanggal_lahir ? $guru->tanggal_lahir->age . ' Thn' : '-' }})
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div class="p-2 rounded bg-slate-50 border border-slate-100">
                        <span class="text-[10px] text-slate-400 uppercase font-bold block">Jenis Kelamin</span>
                        <span class="font-semibold text-slate-800">{{ $guru->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</span>
                    </div>
                    <div class="p-2 rounded bg-slate-50 border border-slate-100">
                        <span class="text-[10px] text-slate-400 uppercase font-bold block">Agama</span>
                        <span class="font-semibold text-slate-800">{{ $guru->agama->nama ?? '-' }}</span>
                    </div>
                </div>

                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-100">
                    <span class="text-slate-500">Status Perkawinan</span>
                    <span class="font-semibold text-slate-800">{{ $guru->status_perkawinan ?: '-' }}</span>
                </div>
            </div>
        </div>

        {{-- Kontak & Alamat --}}
        <div class="rounded-lg border border-slate-200 bg-white p-5 space-y-4">
            <div class="border-b border-slate-100 pb-2.5">
                <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">2. Kontak & Alamat Domisili</h3>
            </div>

            <div class="space-y-2 text-xs">
                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-100">
                    <span class="text-slate-500">Nomor Telepon / HP</span>
                    <span class="font-mono font-bold text-slate-900">{{ $guru->telepon ?: '-' }}</span>
                </div>

                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-100">
                    <span class="text-slate-500">Email Utama</span>
                    <span class="font-mono font-bold text-blue-600">{{ $guru->email ?: ($guru->user->email ?? '-') }}</span>
                </div>

                <div class="p-2 rounded bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[10px] text-slate-400 uppercase font-bold block">Alamat Domisili</span>
                    <p class="font-medium text-slate-800 leading-relaxed">
                        {{ $guru->alamat ?: 'Alamat belum diisi' }}
                        @if($guru->rt || $guru->rw) RT {{ $guru->rt ?? '0' }}/RW {{ $guru->rw ?? '0' }} @endif
                        @if($guru->desa) Kel/Desa {{ $guru->desa }}, @endif
                        @if($guru->kecamatan) Kec. {{ $guru->kecamatan }}, @endif
                        @if($guru->kabupaten) {{ $guru->kabupaten }}, @endif
                        @if($guru->provinsi) Prov. {{ $guru->provinsi }} @endif
                        @if($guru->kode_pos) ({{ $guru->kode_pos }}) @endif
                    </p>
                </div>
            </div>
        </div>

        {{-- Kepegawaian & Kepangkatan Kedinasan --}}
        <div class="rounded-lg border border-slate-200 bg-white p-5 space-y-4">
            <div class="border-b border-slate-100 pb-2.5">
                <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">3. Kepegawaian & Kepangkatan</h3>
            </div>

            <div class="space-y-2 text-xs">
                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-100">
                    <span class="text-slate-500">Status Kepegawaian</span>
                    <span class="font-bold text-slate-900">{{ $guru->status_kepegawaian }}</span>
                </div>

                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-100">
                    <span class="text-slate-500">Jabatan & Unit Kerja</span>
                    <span class="font-semibold text-slate-900">{{ $guru->jabatan }} ({{ $guru->unit_kerja ?: 'Unit Utama' }})</span>
                </div>

                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-100">
                    <span class="text-slate-500">Pangkat / Golongan Ruang</span>
                    <span class="font-bold text-blue-700">{{ $guru->pangkat_golongan ?: '-' }} {{ $guru->tmt_golongan ? '(TMT: '.$guru->tmt_golongan->format('d/m/Y').')' : '' }}</span>
                </div>

                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-100">
                    <span class="text-slate-500">Masa Kerja Kedinasan</span>
                    <span class="font-bold text-slate-900">{{ $guru->masa_kerja_tahun ?? 0 }} Tahun {{ $guru->masa_kerja_bulan ?? 0 }} Bulan</span>
                </div>

                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-100">
                    <span class="text-slate-500">SK Pengangkatan</span>
                    <span class="font-mono text-slate-900">{{ $guru->no_sk_pengangkatan ?: '-' }} {{ $guru->tanggal_sk ? '('.$guru->tanggal_sk->format('d/m/Y').')' : '' }}</span>
                </div>

                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-100">
                    <span class="text-slate-500">TMT Bekerja</span>
                    <span class="font-semibold text-slate-900">{{ $guru->tmt_kerja ? $guru->tmt_kerja->translatedFormat('d F Y') : '-' }}</span>
                </div>
            </div>
        </div>

        {{-- Kartu & Nomor Berkas Kedinasan --}}
        <div class="rounded-lg border border-slate-200 bg-white p-5 space-y-4">
            <div class="border-b border-slate-100 pb-2.5">
                <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">4. Nomor Dokumen & Arsip Fisik</h3>
            </div>

            <div class="space-y-2 text-xs">
                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-100">
                    <span class="text-slate-500">Kartu Pegawai (Karpeg)</span>
                    <span class="font-mono font-bold text-slate-900">{{ $guru->karpeg ?: '-' }}</span>
                </div>

                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-100">
                    <span class="text-slate-500">Karis / Karsu</span>
                    <span class="font-mono font-bold text-slate-900">{{ $guru->karis_karsu ?: '-' }}</span>
                </div>

                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-100">
                    <span class="text-slate-500">Nomor Kartu Taspen</span>
                    <span class="font-mono font-bold text-slate-900">{{ $guru->nomor_taspen ?: '-' }}</span>
                </div>

                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-100">
                    <span class="text-slate-500">Nomor Kartu BPJS</span>
                    <span class="font-mono font-bold text-slate-900">{{ $guru->nomor_bpjs ?: '-' }}</span>
                </div>

                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-100">
                    <span class="text-slate-500">Sertifikat Pendidik (Serdik)</span>
                    <span class="font-mono font-bold text-slate-900">{{ $guru->nomor_serdik ?: '-' }}</span>
                </div>

                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-100">
                    <span class="text-slate-500">NPWP</span>
                    <span class="font-mono font-bold text-slate-900">{{ $guru->nomor_npwp ?: '-' }}</span>
                </div>

                <div class="flex items-center justify-between p-2 rounded bg-blue-50/50 border border-blue-200">
                    <span class="text-blue-900 font-semibold">Lokasi Arsip Fisik (Lemari/Bantex)</span>
                    <span class="font-mono font-bold text-blue-700">{{ $guru->lokasi_arsip_fisik ?: 'Belum diatur' }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Penugasan Wali Kelas --}}
    @if($guru->kelasWali && $guru->kelasWali->count() > 0)
        <div class="rounded-lg border border-slate-200 bg-white p-5 space-y-3">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Penugasan Wali Kelas</h3>
                <a href="{{ route('admin.wali-kelas.index') }}" class="text-xs text-blue-600 hover:underline">Kelola Penetapan</a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                @foreach($guru->kelasWali as $kw)
                    <div class="p-3 rounded-lg border border-slate-200 bg-slate-50 text-xs">
                        <span class="font-bold text-slate-900 block">{{ $kw->nama_kelas }}</span>
                        <span class="text-slate-500 text-[11px] block mt-0.5">{{ $kw->kejuruan->nama ?? 'Umum' }} • {{ $kw->kapasitas }} Siswa</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
