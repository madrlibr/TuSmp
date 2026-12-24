@extends('layouts.admin')

@section('content')
<div class="space-y-4 max-w-5xl mx-auto" x-data="{
    activeTab: 'identitas'
}">

    {{-- BREADCRUMB & HEADER --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <nav class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-blue-700 transition">Dashboard</a>
                <i class="fa-solid fa-chevron-right text-[10px] text-slate-400"></i>
                <a href="{{ route('admin.guru.index') }}" class="hover:text-blue-700 transition">Data Guru</a>
                <i class="fa-solid fa-chevron-right text-[10px] text-slate-400"></i>
                <span class="font-semibold text-slate-800">Edit Data</span>
            </nav>
            <h1 class="text-lg font-bold tracking-tight text-slate-900 md:text-xl flex items-center gap-2">
                <span>Edit Data: {{ $guru->nama_gelar }}</span>
            </h1>
        </div>

        <div class="flex items-center gap-2">
            <a
                href="{{ route('admin.guru.show', $guru) }}"
                class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
            >
                <i class="fa-solid fa-eye text-xs text-blue-600"></i>
                <span>Lihat Profil</span>
            </a>
            <a
                href="{{ route('admin.guru.index') }}"
                class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
            >
                <i class="fa-solid fa-arrow-left text-xs"></i>
                <span>Kembali</span>
            </a>
        </div>
    </div>

    {{-- ALERT ERROR --}}
    @if(session('error') || $errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50/90 p-4 text-rose-800 shadow-sm">
            <div class="flex items-start gap-3">
                <i class="fa-solid fa-circle-exclamation text-rose-500 text-base mt-0.5 shrink-0"></i>
                <div>
                    <h4 class="font-bold text-xs md:text-sm">{{ session('error') ?? 'Terdapat kesalahan pada inputan form:' }}</h4>
                    @if($errors->any())
                        <ul class="list-disc list-inside mt-1.5 space-y-1 text-xs text-rose-700">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- FORM CONTAINER --}}
    <div class="rounded-lg border border-slate-200 bg-white shadow-sm overflow-hidden">
        
        {{-- TAB NAVIGATION --}}
        <div class="flex border-b border-slate-200 bg-slate-50/75 px-4 pt-3 gap-1 overflow-x-auto custom-scrollbar">
            <button
                type="button"
                @click="activeTab = 'identitas'"
                :class="activeTab === 'identitas' ? 'border-blue-600 text-blue-600 bg-white font-semibold shadow-sm' : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-white/50 font-medium'"
                class="flex items-center gap-2 rounded-t-md border-b-2 px-4 py-2.5 text-xs transition whitespace-nowrap"
            >
                <i class="fa-solid fa-id-card text-xs"></i>
                <span>1. Identitas Diri</span>
            </button>

            <button
                type="button"
                @click="activeTab = 'kontak'"
                :class="activeTab === 'kontak' ? 'border-blue-600 text-blue-600 bg-white font-semibold shadow-sm' : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-white/50 font-medium'"
                class="flex items-center gap-2 rounded-t-md border-b-2 px-4 py-2.5 text-xs transition whitespace-nowrap"
            >
                <i class="fa-solid fa-address-book text-xs"></i>
                <span>2. Kontak & Domisili</span>
            </button>

            <button
                type="button"
                @click="activeTab = 'kepegawaian'"
                :class="activeTab === 'kepegawaian' ? 'border-blue-600 text-blue-600 bg-white font-semibold shadow-sm' : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-white/50 font-medium'"
                class="flex items-center gap-2 rounded-t-md border-b-2 px-4 py-2.5 text-xs transition whitespace-nowrap"
            >
                <i class="fa-solid fa-briefcase text-xs"></i>
                <span>3. Data Kepegawaian</span>
            </button>

            <button
                type="button"
                @click="activeTab = 'pendidikan'"
                :class="activeTab === 'pendidikan' ? 'border-blue-600 text-blue-600 bg-white font-semibold shadow-sm' : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-white/50 font-medium'"
                class="flex items-center gap-2 rounded-t-md border-b-2 px-4 py-2.5 text-xs transition whitespace-nowrap"
            >
                <i class="fa-solid fa-graduation-cap text-xs"></i>
                <span>4. Pendidikan & Gelar</span>
            </button>
        </div>

        {{-- FORM BODY --}}
        <form method="POST" action="{{ route('admin.guru.update', $guru) }}" enctype="multipart/form-data" class="p-5 sm:p-7 space-y-6">
            @csrf
            @method('PUT')

            {{-- 1. IDENTITAS DIRI --}}
            <div x-show="activeTab === 'identitas'" class="space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    {{-- Nama Lengkap --}}
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Nama Lengkap <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            name="nama_lengkap"
                            value="{{ old('nama_lengkap', $guru->nama_lengkap) }}"
                            required
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- NIK --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">NIK (KTP)</label>
                        <input
                            type="text"
                            name="nik"
                            maxlength="16"
                            value="{{ old('nik', $guru->nik) }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- NUPTK --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">NUPTK</label>
                        <input
                            type="text"
                            name="nuptk"
                            value="{{ old('nuptk', $guru->nuptk) }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- NIP --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">NIP PNS / ASN</label>
                        <input
                            type="text"
                            name="nip"
                            value="{{ old('nip', $guru->nip) }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- NIP Yayasan --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">NIP Yayasan</label>
                        <input
                            type="text"
                            name="nip_yayasan"
                            value="{{ old('nip_yayasan', $guru->nip_yayasan) }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Tempat Lahir --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Tempat Lahir</label>
                        <input
                            type="text"
                            name="tempat_lahir"
                            value="{{ old('tempat_lahir', $guru->tempat_lahir) }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Tanggal Lahir --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Tanggal Lahir <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="date"
                            name="tanggal_lahir"
                            value="{{ old('tanggal_lahir', $guru->tanggal_lahir ? $guru->tanggal_lahir->format('Y-m-d') : '') }}"
                            required
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Jenis Kelamin --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Jenis Kelamin <span class="text-rose-500">*</span>
                        </label>
                        <div class="flex items-center gap-5 pt-1.5">
                            <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                                <input type="radio" name="jenis_kelamin" value="L" {{ old('jenis_kelamin', $guru->jenis_kelamin) === 'L' ? 'checked' : '' }} class="text-amber-500 focus:ring-amber-400">
                                <span>Laki-laki</span>
                            </label>
                            <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                                <input type="radio" name="jenis_kelamin" value="P" {{ old('jenis_kelamin', $guru->jenis_kelamin) === 'P' ? 'checked' : '' }} class="text-amber-500 focus:ring-amber-400">
                                <span>Perempuan</span>
                            </label>
                        </div>
                    </div>

                    {{-- Agama --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Agama</label>
                        <select
                            name="agama_id"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        >
                            <option value="">-- Pilih Agama --</option>
                            @foreach($agamaList as $ag)
                                <option value="{{ $ag->id }}" {{ old('agama_id', $guru->agama_id) == $ag->id ? 'selected' : '' }}>{{ $ag->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Status Perkawinan --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Status Perkawinan</label>
                        <select
                            name="status_perkawinan"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        >
                            <option value="Belum Menikah" {{ old('status_perkawinan', $guru->status_perkawinan) === 'Belum Menikah' ? 'selected' : '' }}>Belum Menikah</option>
                            <option value="Menikah" {{ old('status_perkawinan', $guru->status_perkawinan) === 'Menikah' ? 'selected' : '' }}>Menikah</option>
                            <option value="Cerai Hidup" {{ old('status_perkawinan', $guru->status_perkawinan) === 'Cerai Hidup' ? 'selected' : '' }}>Cerai Hidup</option>
                            <option value="Cerai Mati" {{ old('status_perkawinan', $guru->status_perkawinan) === 'Cerai Mati' ? 'selected' : '' }}>Cerai Mati</option>
                        </select>
                    </div>

                    {{-- Nomor KK --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Nomor Kartu Keluarga (KK)</label>
                        <input
                            type="text"
                            name="nomor_kk"
                            maxlength="16"
                            value="{{ old('nomor_kk', $guru->nomor_kk) }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Foto Profil --}}
                    <div class="sm:col-span-2" x-data="{
                        photoPreview: null,
                        removePhoto: false,
                        previewFile(event) {
                            const file = event.target.files[0];
                            if (file) {
                                this.removePhoto = false;
                                const reader = new FileReader();
                                reader.onload = (e) => { this.photoPreview = e.target.result; };
                                reader.readAsDataURL(file);
                            } else {
                                this.photoPreview = null;
                            }
                        }
                    }">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Foto Profil</label>
                        <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-3.5 rounded-lg border border-slate-200 bg-slate-50/50">
                            {{-- Preview Box --}}
                            <div class="h-16 w-16 shrink-0 overflow-hidden rounded-md border border-slate-300 bg-white shadow-sm flex items-center justify-center">
                                <template x-if="photoPreview">
                                    <img :src="photoPreview" alt="Pratinjau Foto" class="h-full w-full object-cover">
                                </template>
                                <template x-if="!photoPreview && !removePhoto">
                                    @if($guru->foto_url)
                                        <img src="{{ $guru->foto_url }}" alt="{{ $guru->nama_lengkap }}" class="h-full w-full object-cover">
                                    @else
                                        <div class="flex h-full w-full items-center justify-center font-bold text-sm bg-slate-200 text-slate-600">
                                            {{ strtoupper(substr($guru->nama_lengkap, 0, 2)) }}
                                        </div>
                                    @endif
                                </template>
                                <template x-if="removePhoto && !photoPreview">
                                    <div class="flex flex-col items-center justify-center text-rose-500 text-center p-1">
                                        <i class="fa-solid fa-trash-can text-sm"></i>
                                        <span class="text-[8px] font-bold mt-0.5">Dihapus</span>
                                    </div>
                                </template>
                            </div>

                            <div class="flex-1 space-y-2">
                                <input
                                    type="file"
                                    name="foto"
                                    accept="image/png,image/jpeg,image/jpg,image/webp"
                                    @change="previewFile($event)"
                                    class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-amber-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-amber-700 hover:file:bg-amber-100 cursor-pointer"
                                />
                                <div class="flex items-center justify-between flex-wrap gap-2 text-[11px] text-slate-500">
                                    <span>Pilih gambar JPG, PNG, atau WEBP (Maksimal 2MB).</span>
                                    @if($guru->foto)
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer text-rose-600 hover:text-rose-700 font-semibold select-none">
                                            <input
                                                type="checkbox"
                                                name="hapus_foto"
                                                value="1"
                                                x-model="removePhoto"
                                                class="rounded border-slate-300 text-rose-600 focus:ring-rose-500"
                                            />
                                            <span>Hapus foto saat ini</span>
                                        </label>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. KONTAK & DOMISILI --}}
            <div x-show="activeTab === 'kontak'" class="space-y-4" style="display: none;">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    {{-- Telepon --}}
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Nomor HP / WhatsApp</label>
                        <input
                            type="text"
                            name="telepon"
                            value="{{ old('telepon', $guru->telepon) }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Alamat --}}
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Alamat Lengkap</label>
                        <textarea
                            name="alamat"
                            rows="3"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        >{{ old('alamat', $guru->alamat) }}</textarea>
                    </div>

                    {{-- Provinsi --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Provinsi</label>
                        <input
                            type="text"
                            name="provinsi"
                            value="{{ old('provinsi', $guru->provinsi) }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Kabupaten --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Kabupaten / Kota</label>
                        <input
                            type="text"
                            name="kabupaten"
                            value="{{ old('kabupaten', $guru->kabupaten) }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Kecamatan --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Kecamatan</label>
                        <input
                            type="text"
                            name="kecamatan"
                            value="{{ old('kecamatan', $guru->kecamatan) }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Desa --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Desa / Kelurahan</label>
                        <input
                            type="text"
                            name="desa"
                            value="{{ old('desa', $guru->desa) }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- RT / RW --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">RT / RW</label>
                        <div class="grid grid-cols-2 gap-2">
                            <input
                                type="text"
                                name="rt"
                                value="{{ old('rt', $guru->rt) }}"
                                placeholder="RT"
                                class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                            />
                            <input
                                type="text"
                                name="rw"
                                value="{{ old('rw', $guru->rw) }}"
                                placeholder="RW"
                                class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                            />
                        </div>
                    </div>

                    {{-- Kode Pos --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Kode Pos</label>
                        <input
                            type="text"
                            name="kode_pos"
                            value="{{ old('kode_pos', $guru->kode_pos) }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>
                </div>
            </div>

            {{-- 3. DATA KEPEGAWAIAN --}}
            <div x-show="activeTab === 'kepegawaian'" class="space-y-4" style="display: none;">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    {{-- Status Kepegawaian --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Status Kepegawaian <span class="text-rose-500">*</span>
                        </label>
                        <select
                            name="status_kepegawaian"
                            required
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        >
                            <option value="Tetap Yayasan" {{ old('status_kepegawaian', $guru->status_kepegawaian) === 'Tetap Yayasan' ? 'selected' : '' }}>Tetap Yayasan (GTY / PTY)</option>
                            <option value="PNS" {{ old('status_kepegawaian', $guru->status_kepegawaian) === 'PNS' ? 'selected' : '' }}>PNS (Pegawai Negeri Sipil)</option>
                            <option value="PPPK" {{ old('status_kepegawaian', $guru->status_kepegawaian) === 'PPPK' ? 'selected' : '' }}>PPPK</option>
                            <option value="Tidak Tetap" {{ old('status_kepegawaian', $guru->status_kepegawaian) === 'Tidak Tetap' ? 'selected' : '' }}>Tidak Tetap (GTT / PTT)</option>
                            <option value="Honorer" {{ old('status_kepegawaian', $guru->status_kepegawaian) === 'Honorer' ? 'selected' : '' }}>Honorer</option>
                            <option value="Kontrak" {{ old('status_kepegawaian', $guru->status_kepegawaian) === 'Kontrak' ? 'selected' : '' }}>Kontrak</option>
                            <option value="PNS DPK" {{ old('status_kepegawaian', $guru->status_kepegawaian) === 'PNS DPK' ? 'selected' : '' }}>PNS DPK</option>
                        </select>
                    </div>

                    {{-- Jabatan --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Jabatan <span class="text-rose-500">*</span>
                        </label>
                        <select
                            name="jabatan"
                            required
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        >
                            <option value="Guru Pengajar" {{ old('jabatan', $guru->jabatan) === 'Guru Pengajar' ? 'selected' : '' }}>Guru Pengajar</option>
                            <option value="Kepala Sekolah" {{ old('jabatan', $guru->jabatan) === 'Kepala Sekolah' ? 'selected' : '' }}>Kepala Sekolah</option>
                            <option value="Wakil Kepala Sekolah" {{ old('jabatan', $guru->jabatan) === 'Wakil Kepala Sekolah' ? 'selected' : '' }}>Wakil Kepala Sekolah</option>
                            <option value="TU" {{ old('jabatan', $guru->jabatan) === 'TU' ? 'selected' : '' }}>Tata Usaha (TU)</option>
                            <option value="Petugas" {{ old('jabatan', $guru->jabatan) === 'Petugas' ? 'selected' : '' }}>Petugas</option>
                            <option value="Operator Sekolah" {{ old('jabatan', $guru->jabatan) === 'Operator Sekolah' ? 'selected' : '' }}>Operator Sekolah (OPS)</option>
                        </select>
                    </div>

                    {{-- Pangkat / Golongan Ruang --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Pangkat / Golongan Ruang</label>
                        <select
                            name="pangkat_golongan"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        >
                            <option value="">- Non Golongan / Bukan PNS -</option>
                            <optgroup label="Golongan IV (Pembina)">
                                <option value="IV/e" {{ old('pangkat_golongan', $guru->pangkat_golongan) === 'IV/e' ? 'selected' : '' }}>IV/e - Pembina Utama</option>
                                <option value="IV/d" {{ old('pangkat_golongan', $guru->pangkat_golongan) === 'IV/d' ? 'selected' : '' }}>IV/d - Pembina Utama Madya</option>
                                <option value="IV/c" {{ old('pangkat_golongan', $guru->pangkat_golongan) === 'IV/c' ? 'selected' : '' }}>IV/c - Pembina Utama Muda</option>
                                <option value="IV/b" {{ old('pangkat_golongan', $guru->pangkat_golongan) === 'IV/b' ? 'selected' : '' }}>IV/b - Pembina Tingkat I</option>
                                <option value="IV/a" {{ old('pangkat_golongan', $guru->pangkat_golongan) === 'IV/a' ? 'selected' : '' }}>IV/a - Pembina</option>
                            </optgroup>
                            <optgroup label="Golongan III (Penata)">
                                <option value="III/d" {{ old('pangkat_golongan', $guru->pangkat_golongan) === 'III/d' ? 'selected' : '' }}>III/d - Penata Tingkat I</option>
                                <option value="III/c" {{ old('pangkat_golongan', $guru->pangkat_golongan) === 'III/c' ? 'selected' : '' }}>III/c - Penata</option>
                                <option value="III/b" {{ old('pangkat_golongan', $guru->pangkat_golongan) === 'III/b' ? 'selected' : '' }}>III/b - Penata Muda Tingkat I</option>
                                <option value="III/a" {{ old('pangkat_golongan', $guru->pangkat_golongan) === 'III/a' ? 'selected' : '' }}>III/a - Penata Muda</option>
                            </optgroup>
                            <optgroup label="Golongan II (Pengatur)">
                                <option value="II/d" {{ old('pangkat_golongan', $guru->pangkat_golongan) === 'II/d' ? 'selected' : '' }}>II/d - Pengatur Tingkat I</option>
                                <option value="II/c" {{ old('pangkat_golongan', $guru->pangkat_golongan) === 'II/c' ? 'selected' : '' }}>II/c - Pengatur</option>
                                <option value="II/b" {{ old('pangkat_golongan', $guru->pangkat_golongan) === 'II/b' ? 'selected' : '' }}>II/b - Pengatur Muda Tingkat I</option>
                                <option value="II/a" {{ old('pangkat_golongan', $guru->pangkat_golongan) === 'II/a' ? 'selected' : '' }}>II/a - Pengatur Muda</option>
                            </optgroup>
                            <optgroup label="Golongan I (Juru)">
                                <option value="I/d" {{ old('pangkat_golongan', $guru->pangkat_golongan) === 'I/d' ? 'selected' : '' }}>I/d - Juru Tingkat I</option>
                                <option value="I/c" {{ old('pangkat_golongan', $guru->pangkat_golongan) === 'I/c' ? 'selected' : '' }}>I/c - Juru</option>
                                <option value="I/b" {{ old('pangkat_golongan', $guru->pangkat_golongan) === 'I/b' ? 'selected' : '' }}>I/b - Juru Muda Tingkat I</option>
                                <option value="I/a" {{ old('pangkat_golongan', $guru->pangkat_golongan) === 'I/a' ? 'selected' : '' }}>I/a - Juru Muda</option>
                            </optgroup>
                        </select>
                    </div>

                    {{-- TMT Golongan --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">TMT Golongan Ruang</label>
                        <input
                            type="date"
                            name="tmt_golongan"
                            value="{{ old('tmt_golongan', $guru->tmt_golongan ? $guru->tmt_golongan->format('Y-m-d') : '') }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Masa Kerja Tahun & Bulan --}}
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Masa Kerja (Tahun)</label>
                            <input
                                type="number"
                                name="masa_kerja_tahun"
                                min="0"
                                max="60"
                                value="{{ old('masa_kerja_tahun', $guru->masa_kerja_tahun ?? 0) }}"
                                class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Masa Kerja (Bulan)</label>
                            <input
                                type="number"
                                name="masa_kerja_bulan"
                                min="0"
                                max="11"
                                value="{{ old('masa_kerja_bulan', $guru->masa_kerja_bulan ?? 0) }}"
                                class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                            />
                        </div>
                    </div>

                    {{-- TMT Jabatan --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">TMT Jabatan</label>
                        <input
                            type="date"
                            name="tmt_jabatan"
                            value="{{ old('tmt_jabatan', $guru->tmt_jabatan ? $guru->tmt_jabatan->format('Y-m-d') : '') }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Nomor SK --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Nomor SK Pengangkatan</label>
                        <input
                            type="text"
                            name="no_sk_pengangkatan"
                            value="{{ old('no_sk_pengangkatan', $guru->no_sk_pengangkatan) }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Tanggal SK --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Tanggal SK</label>
                        <input
                            type="date"
                            name="tanggal_sk"
                            value="{{ old('tanggal_sk', $guru->tanggal_sk ? $guru->tanggal_sk->format('Y-m-d') : '') }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- TMT Kerja --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">TMT Mulai Bekerja</label>
                        <input
                            type="date"
                            name="tmt_kerja"
                            value="{{ old('tmt_kerja', $guru->tmt_kerja ? $guru->tmt_kerja->format('Y-m-d') : '') }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Unit Kerja --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Unit Kerja</label>
                        <input
                            type="text"
                            name="unit_kerja"
                            value="{{ old('unit_kerja', $guru->unit_kerja) }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Nomor Kartu Pegawai (Karpeg) --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Kartu Pegawai (Karpeg)</label>
                        <input
                            type="text"
                            name="karpeg"
                            value="{{ old('karpeg', $guru->karpeg) }}"
                            placeholder="Nomor Karpeg"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 font-mono transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Karis / Karsu --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Kartu Istri / Suami (Karis / Karsu)</label>
                        <input
                            type="text"
                            name="karis_karsu"
                            value="{{ old('karis_karsu', $guru->karis_karsu) }}"
                            placeholder="Nomor Karis / Karsu"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 font-mono transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Nomor Taspen --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Nomor Kartu Taspen</label>
                        <input
                            type="text"
                            name="nomor_taspen"
                            value="{{ old('nomor_taspen', $guru->nomor_taspen) }}"
                            placeholder="Nomor Taspen"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 font-mono transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Nomor BPJS --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Nomor Kartu BPJS</label>
                        <input
                            type="text"
                            name="nomor_bpjs"
                            value="{{ old('nomor_bpjs', $guru->nomor_bpjs) }}"
                            placeholder="Nomor BPJS"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 font-mono transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Nomor Sertifikat Pendidik (Serdik) --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Nomor Sertifikat Pendidik (Serdik)</label>
                        <input
                            type="text"
                            name="nomor_serdik"
                            value="{{ old('nomor_serdik', $guru->nomor_serdik) }}"
                            placeholder="Nomor registrasi Serdik"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 font-mono transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Nomor NPWP --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Nomor NPWP</label>
                        <input
                            type="text"
                            name="nomor_npwp"
                            value="{{ old('nomor_npwp', $guru->nomor_npwp) }}"
                            placeholder="Nomor Pokok Wajib Pajak"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 font-mono transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Lokasi Arsip Fisik --}}
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-blue-900 mb-1.5">Lokasi Penyimpanan Arsip Fisik (Lemari / Rak / Bantex)</label>
                        <input
                            type="text"
                            name="lokasi_arsip_fisik"
                            value="{{ old('lokasi_arsip_fisik', $guru->lokasi_arsip_fisik) }}"
                            placeholder="Contoh: Bantex 02 / Lemari A / Rak 3"
                            class="w-full rounded-md border border-blue-200 bg-blue-50/30 px-3 py-2 text-xs text-slate-800 font-mono transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Status Aktif --}}
                    <div class="sm:col-span-2">
                        <label class="flex items-center gap-2 cursor-pointer pt-1">
                            <input type="checkbox" name="status_aktif" value="1" {{ old('status_aktif', $guru->status_aktif) ? 'checked' : '' }} class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            <span class="text-xs font-semibold text-slate-800">Status Pegawai Aktif</span>
                        </label>
                    </div>
                </div>
            </div>

            {{-- 4. PENDIDIKAN --}}
            <div x-show="activeTab === 'pendidikan'" class="space-y-4" style="display: none;">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    {{-- Pendidikan Terakhir --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Pendidikan Terakhir <span class="text-rose-500">*</span>
                        </label>
                        <select
                            name="pendidikan_terakhir"
                            required
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        >
                            <option value="S1" {{ old('pendidikan_terakhir', $guru->pendidikan_terakhir) === 'S1' ? 'selected' : '' }}>S1 (Sarjana)</option>
                            <option value="S2" {{ old('pendidikan_terakhir', $guru->pendidikan_terakhir) === 'S2' ? 'selected' : '' }}>S2 (Magister)</option>
                            <option value="S3" {{ old('pendidikan_terakhir', $guru->pendidikan_terakhir) === 'S3' ? 'selected' : '' }}>S3 (Doktor)</option>
                            <option value="D4" {{ old('pendidikan_terakhir', $guru->pendidikan_terakhir) === 'D4' ? 'selected' : '' }}>D4 (Diploma 4)</option>
                            <option value="D3" {{ old('pendidikan_terakhir', $guru->pendidikan_terakhir) === 'D3' ? 'selected' : '' }}>D3 (Diploma 3)</option>
                            <option value="SMA/SMK" {{ old('pendidikan_terakhir', $guru->pendidikan_terakhir) === 'SMA/SMK' ? 'selected' : '' }}>SMA / SMK / MA</option>
                            <option value="SMP" {{ old('pendidikan_terakhir', $guru->pendidikan_terakhir) === 'SMP' ? 'selected' : '' }}>SMP / MTs</option>
                        </select>
                    </div>

                    {{-- Jurusan / Prodi --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Jurusan / Program Studi</label>
                        <input
                            type="text"
                            name="jurusan_prodi"
                            value="{{ old('jurusan_prodi', $guru->jurusan_prodi) }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Nama Institusi --}}
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Perguruan Tinggi / Sekolah</label>
                        <input
                            type="text"
                            name="nama_institusi"
                            value="{{ old('nama_institusi', $guru->nama_institusi) }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Tahun Lulus --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Tahun Lulus</label>
                        <input
                            type="text"
                            name="tahun_lulus"
                            maxlength="4"
                            value="{{ old('tahun_lulus', $guru->tahun_lulus) }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    {{-- Gelar --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Gelar Akademik</label>
                        <input
                            type="text"
                            name="gelar"
                            value="{{ old('gelar', $guru->gelar) }}"
                            class="w-full rounded-md border border-slate-200 px-3 py-2 text-xs text-slate-800 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        />
                    </div>
                </div>
            </div>

            {{-- FORM FOOTER ACTIONS --}}
            <div class="flex items-center justify-between border-t border-slate-200 pt-5">
                <div>
                    <button
                        type="button"
                        x-show="activeTab !== 'identitas'"
                        @click="activeTab = activeTab === 'kontak' ? 'identitas' : (activeTab === 'kepegawaian' ? 'kontak' : 'kepegawaian')"
                        class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        <i class="fa-solid fa-chevron-left text-[10px]"></i>
                        <span>Sebelumnya</span>
                    </button>
                </div>

                <div class="flex items-center gap-2">
                    <a
                        href="{{ route('admin.guru.index') }}"
                        class="rounded-md border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition"
                    >
                        Batal
                    </a>

                    <button
                        type="button"
                        x-show="activeTab !== 'pendidikan'"
                        @click="activeTab = activeTab === 'identitas' ? 'kontak' : (activeTab === 'kontak' ? 'kepegawaian' : 'pendidikan')"
                        class="inline-flex items-center gap-1.5 rounded-md bg-slate-800 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-900 transition"
                    >
                        <span>Lanjut Bagian Berikutnya</span>
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                    </button>

                    <button
                        type="submit"
                        class="inline-flex items-center gap-1.5 rounded-md bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-blue-700 transition"
                    >
                        <i class="fa-solid fa-check text-xs"></i>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </div>

        </form>
    </div>

</div>
@endsection
