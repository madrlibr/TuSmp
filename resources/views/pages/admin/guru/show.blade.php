@extends('layouts.admin')

@section('content')
<div class="space-y-5 max-w-6xl mx-auto" x-data="{
    deleteModal: false,
    keluargaModal: false,
    pendidikanModal: false,
    jabatanModal: false,
    dokumenModal: false,
    fotoModal: false,
    fotoPreview: null,
    fotoError: null,

    openFotoModal() {
        this.fotoPreview = null;
        this.fotoError = null;
        this.fotoModal = true;
        const input = document.getElementById('guru-foto-input');
        if (input) input.value = '';
    },

    previewFoto(event) {
        const file = event.target.files[0];
        this.fotoError = null;
        if (!file) {
            this.fotoPreview = null;
            return;
        }

        if (!file.type.match(/^image\/(jpeg|png|webp|jpg)$/i)) {
            this.fotoError = 'Format file tidak didukung. Harap pilih gambar JPG, PNG, atau WEBP.';
            this.fotoPreview = null;
            event.target.value = '';
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            this.fotoError = 'Ukuran file foto terlalu besar. Maksimal 2MB.';
            this.fotoPreview = null;
            event.target.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = (e) => {
            this.fotoPreview = e.target.result;
        };
        reader.readAsDataURL(file);
    },

    confirmResetPassword(nama, tglLahir, url) {
        Swal.fire({
            title: 'Reset Password Akun Guru?',
            html: `Password login untuk <b>${nama}</b> akan di-reset menjadi format tanggal lahir:<br><span class='inline-block mt-2.5 font-mono text-xs px-3.5 py-1.5 bg-amber-50 text-amber-800 rounded-lg border border-amber-200 font-bold tracking-wider'>${tglLahir || '1990-01-01'}</span>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Reset Password',
            cancelButtonText: 'Batal',
            customClass: {
                popup: 'rounded-xl shadow-xl border border-slate-100 p-6',
                title: 'text-base font-bold text-slate-900',
                htmlContainer: 'text-xs text-slate-600',
                confirmButton: 'rounded-lg text-xs font-semibold px-4 py-2.5 shadow-sm',
                cancelButton: 'rounded-lg text-xs font-semibold px-4 py-2.5'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                this.submitPost(url);
            }
        });
    },

    confirmToggleStatus(nama, url) {
        Swal.fire({
            title: 'Ubah Status Guru?',
            text: `Apakah Anda yakin ingin mengubah status keaktifan '${nama}'?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Ubah Status',
            cancelButtonText: 'Batal',
            customClass: {
                popup: 'rounded-xl shadow-xl border border-slate-100 p-6',
                title: 'text-base font-bold text-slate-900',
                htmlContainer: 'text-xs text-slate-600',
                confirmButton: 'rounded-lg text-xs font-semibold px-4 py-2.5 shadow-sm',
                cancelButton: 'rounded-lg text-xs font-semibold px-4 py-2.5'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                this.submitPatch(url);
            }
        });
    },

    copyToClipboard(text, label) {
        if (!text || text === '-') return;
        navigator.clipboard.writeText(text).then(() => {
            if (typeof window.showToast === 'function') {
                window.showToast('success', `${label} berhasil disalin.`);
            } else if (typeof window.Swal === 'function') {
                window.Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: `${label} berhasil disalin.`,
                    showConfirmButton: false,
                    timer: 2000,
                });
            }
        });
    },

    confirmDeleteGuru() {
        const nama = @js($guru->nama_lengkap);
        const pesan = `Seluruh data buku induk, keluarga, riwayat jabatan, riwayat pendidikan, berkas digital, dan akun login milik ${nama} akan dihapus permanen.`;

        if (typeof window.Swal === 'function') {
            window.Swal.fire({
                title: 'Hapus Data Guru?',
                text: pesan,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Hapus Data',
                cancelButtonText: 'Batal',
                reverseButtons: true,
            }).then((result) => {
                if (result.isConfirmed) {
                    this.$refs.deleteGuruForm.submit();
                }
            });
        } else if (window.confirm(`Hapus data guru ${nama}?`)) {
            this.$refs.deleteGuruForm.submit();
        }
    },

    confirmDeleteFoto() {
        if (typeof window.Swal === 'function') {
            window.Swal.fire({
                title: 'Hapus Foto Profil?',
                text: 'Foto profil pegawai ini akan dihapus permanen.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Hapus Foto',
                cancelButtonText: 'Batal',
                reverseButtons: true,
            }).then((result) => {
                if (result.isConfirmed) {
                    this.$refs.deleteFotoForm.submit();
                }
            });
        } else if (window.confirm('Apakah Anda yakin ingin menghapus foto profil ini?')) {
            this.$refs.deleteFotoForm.submit();
        }
    },

    submitPatch(url) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = url;
        
        const csrfToken = document.querySelector('meta[name=csrf-token]').getAttribute('content');
        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = '_token';
        csrfInput.value = csrfToken;
        form.appendChild(csrfInput);

        const methodInput = document.createElement('input');
        methodInput.type = 'hidden';
        methodInput.name = '_method';
        methodInput.value = 'PATCH';
        form.appendChild(methodInput);

        document.body.appendChild(form);
        form.submit();
    },

    submitPost(url) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = url;
        
        const csrfToken = document.querySelector('meta[name=csrf-token]').getAttribute('content');
        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = '_token';
        csrfInput.value = csrfToken;
        form.appendChild(csrfInput);

        document.body.appendChild(form);
        form.submit();
    }
}">

    {{-- BREADCRUMB & TOP HEADER --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <nav class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-blue-600 transition flex items-center gap-1.5 font-medium">
                    <i class="fa-solid fa-house text-[10px] text-slate-400"></i>
                    <span>Dashboard</span>
                </a>
                <i class="fa-solid fa-chevron-right text-[8px] text-slate-300"></i>
                <a href="{{ route('admin.guru.index') }}" class="hover:text-blue-600 transition font-medium">Data Guru</a>
                <i class="fa-solid fa-chevron-right text-[8px] text-slate-300"></i>
                <span class="font-bold text-slate-800">Buku Induk & Berkas Pegawai</span>
            </nav>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">
                Buku Induk & Berkas Pegawai
            </h1>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <a
                href="{{ route('admin.guru.cetak-buku-induk', $guru) }}"
                target="_blank"
                class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 active:scale-95"
            >
                <i class="fa-solid fa-print text-xs text-slate-500"></i>
                <span>Cetak Buku Induk</span>
            </a>

            <a
                href="{{ route('admin.guru.edit', $guru) }}"
                class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700 active:scale-95"
            >
                <i class="fa-solid fa-user-pen text-xs"></i>
                <span>Edit Profil</span>
            </a>

            <a
                href="{{ route('admin.guru.index') }}"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition"
            >
                <i class="fa-solid fa-arrow-left text-xs"></i>
                <span>Kembali</span>
            </a>
        </div>
    </div>

    {{-- HERO PROFILE CARD --}}
    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="h-24 sm:h-28 bg-slate-800 relative">
            <div class="absolute top-3 right-4 flex items-center gap-2">
                @if($guru->status_aktif)
                    <span class="inline-flex items-center gap-1.5 rounded bg-emerald-500/20 px-2.5 py-0.5 text-xs font-semibold text-emerald-200 border border-emerald-400/30">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                        Aktif Bertugas
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 rounded bg-rose-500/20 px-2.5 py-0.5 text-xs font-semibold text-rose-200 border border-rose-400/30">
                        <span class="h-1.5 w-1.5 rounded-full bg-rose-400"></span>
                        Nonaktif
                    </span>
                @endif
            </div>
        </div>

        <div class="px-5 pb-5 pt-0">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 -mt-10 sm:-mt-12 mb-5">
                {{-- Left: Photo & Names --}}
                <div class="flex flex-col sm:flex-row sm:items-end gap-3.5">
                    <div class="relative h-20 w-20 sm:h-24 sm:w-24 shrink-0 overflow-hidden rounded-lg border-2 border-white bg-slate-100 shadow-sm group">
                        @if($guru->foto_url)
                            <img src="{{ $guru->foto_url }}" alt="{{ $guru->nama_lengkap }}" class="h-full w-full object-cover">
                        @else
                            <div class="flex h-full w-full items-center justify-center font-bold text-xl sm:text-2xl bg-slate-200 text-slate-600">
                                {{ strtoupper(substr($guru->nama_lengkap, 0, 2)) }}
                            </div>
                        @endif

                        {{-- Hover / Click overlay to change photo --}}
                        <button
                            type="button"
                            @click="openFotoModal()"
                            class="absolute inset-0 bg-slate-900/60 opacity-0 group-hover:opacity-100 flex flex-col items-center justify-center text-white transition duration-150 cursor-pointer text-center p-1"
                            title="Klik untuk ubah foto profil"
                        >
                            <i class="fa-solid fa-camera text-sm mb-0.5"></i>
                            <span class="text-[9px] font-semibold leading-tight">Ubah Foto</span>
                        </button>
                    </div>

                    <div class="space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="text-lg sm:text-xl font-bold text-slate-900 tracking-tight">
                                {{ $guru->nama_gelar }}
                            </h2>
                            <span class="text-xs text-slate-500">
                                ({{ $guru->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }})
                            </span>
                            <button
                                type="button"
                                @click="openFotoModal()"
                                class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-white px-2 py-0.5 text-[11px] font-semibold text-slate-700 shadow-sm hover:bg-slate-50 hover:text-blue-700 hover:border-blue-300 transition"
                            >
                                <i class="fa-solid fa-camera text-[10px] text-blue-600"></i>
                                <span>Ubah Foto</span>
                            </button>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap text-xs text-slate-600">
                            <span class="font-semibold text-slate-800">{{ $guru->jabatan }}</span>
                            <span>•</span>
                            <span class="font-medium text-slate-700">{{ $guru->status_kepegawaian }}</span>
                            @if($guru->pangkat_golongan)
                                <span>•</span>
                                <span class="font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-200">
                                    Gol. {{ $guru->pangkat_golongan }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Right Actions --}}
                <div class="flex items-center gap-2 flex-wrap pt-2 lg:pt-0">
                    <button
                        type="button"
                        @click="confirmResetPassword('{{ $guru->nama_lengkap }}', '{{ $guru->tanggal_lahir ? $guru->tanggal_lahir->format('Y-m-d') : '' }}', '{{ route('admin.guru.reset-password', $guru) }}')"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                        title="Reset password ke format tanggal lahir"
                    >
                        <i class="fa-solid fa-key text-xs text-amber-500"></i>
                        <span>Reset Sandi</span>
                    </button>

                    <button
                        type="button"
                        @click="confirmToggleStatus('{{ $guru->nama_lengkap }}', '{{ route('admin.guru.toggle-status', $guru) }}')"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        <i class="fa-solid fa-power-off text-xs {{ $guru->status_aktif ? 'text-rose-500' : 'text-emerald-500' }}"></i>
                        <span>{{ $guru->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                    </button>

                    <button
                        type="button"
                        @click="confirmDeleteGuru()"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition"
                    >
                        <i class="fa-solid fa-trash text-xs"></i>
                        <span>Hapus</span>
                    </button>
                </div>
            </div>

            {{-- Metric Strip --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-3 border-t border-slate-100 text-xs">
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">No. Induk</span>
                    <span class="font-bold text-slate-900 font-mono block mt-0.5 truncate">
                        {{ $guru->nip ?: ($guru->nuptk ? 'NUPTK: '.$guru->nuptk : ($guru->nip_yayasan ?: 'NIK: '.($guru->nik ?: '-'))) }}
                    </span>
                </div>

                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Pangkat & Golongan</span>
                    <span class="font-bold text-slate-900 block mt-0.5 truncate">
                        {{ $guru->pangkat_golongan ?: 'Non Golongan' }}
                        @if($guru->tmt_golongan)
                            <span class="text-[10px] text-slate-500 font-normal">({{ $guru->tmt_golongan->format('d/m/Y') }})</span>
                        @endif
                    </span>
                </div>

                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Masa Kerja</span>
                    <span class="font-bold text-slate-900 block mt-0.5 truncate">
                        {{ $guru->masa_kerja_tahun ?? 0 }} Thn {{ $guru->masa_kerja_bulan ?? 0 }} Bln
                    </span>
                </div>

                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Lokasi Arsip Fisik</span>
                    <span class="font-bold text-blue-700 font-mono block mt-0.5 truncate">
                        {{ $guru->lokasi_arsip_fisik ?: 'Belum diatur' }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- TAB NAVIGATION (REAL DEDICATED URL PAGES, LIGHTWEIGHT & OPTIMIZED) --}}
    <div class="border-b border-slate-200">
        <nav class="flex overflow-x-auto whitespace-nowrap gap-2" aria-label="Tabs">
            <a
                href="{{ route('admin.guru.show', $guru) }}"
                class="py-3 px-4 text-xs border-b-2 transition flex items-center gap-2 {{ $tab === 'ringkasan' ? 'border-blue-600 text-blue-600 font-bold' : 'border-transparent text-slate-600 hover:text-slate-900 font-medium' }}"
            >
                <i class="fa-solid fa-address-card text-xs"></i>
                <span>Ringkasan & Profil</span>
            </a>

            <a
                href="{{ route('admin.guru.keluarga', $guru) }}"
                class="py-3 px-4 text-xs border-b-2 transition flex items-center gap-2 {{ $tab === 'keluarga' ? 'border-blue-600 text-blue-600 font-bold' : 'border-transparent text-slate-600 hover:text-slate-900 font-medium' }}"
            >
                <i class="fa-solid fa-people-roof text-xs"></i>
                <span>Susunan Keluarga</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold {{ $tab === 'keluarga' ? 'bg-blue-100 text-blue-800' : 'bg-slate-100 text-slate-700' }}">{{ $guru->keluargas_count ?? ($guru->relationLoaded('keluargas') ? $guru->keluargas->count() : 0) }}</span>
            </a>

            <a
                href="{{ route('admin.guru.pendidikan', $guru) }}"
                class="py-3 px-4 text-xs border-b-2 transition flex items-center gap-2 {{ $tab === 'pendidikan' ? 'border-blue-600 text-blue-600 font-bold' : 'border-transparent text-slate-600 hover:text-slate-900 font-medium' }}"
            >
                <i class="fa-solid fa-graduation-cap text-xs"></i>
                <span>Riwayat Pendidikan</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold {{ $tab === 'pendidikan' ? 'bg-blue-100 text-blue-800' : 'bg-slate-100 text-slate-700' }}">{{ $guru->riwayat_pendidikans_count ?? ($guru->relationLoaded('riwayatPendidikans') ? $guru->riwayatPendidikans->count() : 0) }}</span>
            </a>

            <a
                href="{{ route('admin.guru.jabatan', $guru) }}"
                class="py-3 px-4 text-xs border-b-2 transition flex items-center gap-2 {{ $tab === 'jabatan' ? 'border-blue-600 text-blue-600 font-bold' : 'border-transparent text-slate-600 hover:text-slate-900 font-medium' }}"
            >
                <i class="fa-solid fa-award text-xs"></i>
                <span>Riwayat Jabatan & Pangkat</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold {{ $tab === 'jabatan' ? 'bg-blue-100 text-blue-800' : 'bg-slate-100 text-slate-700' }}">{{ $guru->riwayat_jabatans_count ?? ($guru->relationLoaded('riwayatJabatans') ? $guru->riwayatJabatans->count() : 0) }}</span>
            </a>

            <a
                href="{{ route('admin.guru.berkas', $guru) }}"
                class="py-3 px-4 text-xs border-b-2 transition flex items-center gap-2 {{ $tab === 'berkas' ? 'border-blue-600 text-blue-600 font-bold' : 'border-transparent text-slate-600 hover:text-slate-900 font-medium' }}"
            >
                <i class="fa-solid fa-folder-tree text-xs"></i>
                <span>Berkas Digital & Arsip</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold {{ $tab === 'berkas' ? 'bg-blue-100 text-blue-800' : 'bg-slate-100 text-slate-700' }}">{{ $guru->dokumens_count ?? ($guru->relationLoaded('dokumens') ? $guru->dokumens->count() : 0) }}</span>
            </a>
        </nav>
    </div>

    {{-- ========================================================================= --}}
    {{-- ACTIVE TAB CONTENT (DYNAMIC MODULAR PARTIAL)                              --}}
    {{-- ========================================================================= --}}
    @if($tab === 'keluarga')
        @include('pages.admin.guru.tabs.keluarga')
    @elseif($tab === 'pendidikan')
        @include('pages.admin.guru.tabs.pendidikan')
    @elseif($tab === 'jabatan')
        @include('pages.admin.guru.tabs.jabatan')
    @elseif($tab === 'berkas')
        @include('pages.admin.guru.tabs.berkas')
    @else
        @include('pages.admin.guru.tabs.ringkasan')
    @endif

    <form x-ref="deleteGuruForm" method="POST" action="{{ route('admin.guru.destroy', $guru) }}" class="hidden">
        @csrf
        @method('DELETE')
    </form>

    {{-- MODAL UBAH FOTO PROFIL GURU & PEGAWAI --}}
    <div
        x-show="fotoModal"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60"
        style="display: none;"
    >
        <div
            x-show="fotoModal"
            @click.outside="fotoModal = false"
            class="w-full max-w-md rounded-xl bg-white p-5 sm:p-6 shadow-xl border border-slate-200"
        >
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-700">
                        <i class="fa-solid fa-camera text-sm"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Ubah Foto Profil</h3>
                        <p class="text-[11px] text-slate-500">{{ $guru->nama_gelar }}</p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="fotoModal = false"
                    class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition"
                >
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <form
                method="POST"
                action="{{ route('admin.guru.foto.update', $guru) }}"
                enctype="multipart/form-data"
                class="mt-4 space-y-4"
            >
                @csrf

                {{-- Preview Area --}}
                <div class="flex flex-col items-center justify-center text-center">
                    <div class="relative h-28 w-28 overflow-hidden rounded-xl border-2 border-slate-200 bg-slate-50 shadow-inner flex items-center justify-center">
                        <template x-if="fotoPreview">
                            <img :src="fotoPreview" alt="Preview Foto" class="h-full w-full object-cover">
                        </template>
                        <template x-if="!fotoPreview">
                            @if($guru->foto_url)
                                <img src="{{ $guru->foto_url }}" alt="{{ $guru->nama_lengkap }}" class="h-full w-full object-cover">
                            @else
                                <div class="flex h-full w-full items-center justify-center font-bold text-2xl bg-slate-200 text-slate-600">
                                    {{ strtoupper(substr($guru->nama_lengkap, 0, 2)) }}
                                </div>
                            @endif
                        </template>
                    </div>
                    <span class="text-[11px] text-slate-500 mt-2 font-medium" x-text="fotoPreview ? 'Pratinjau foto baru terpilih' : 'Foto profil saat ini'"></span>
                </div>

                {{-- Alert Error jika file tidak valid --}}
                <div x-show="fotoError" class="p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-center gap-2">
                    <i class="fa-solid fa-circle-exclamation shrink-0"></i>
                    <span x-text="fotoError"></span>
                </div>

                {{-- File Input --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Pilih File Foto Baru
                    </label>
                    <input
                        type="file"
                        id="guru-foto-input"
                        name="foto"
                        accept="image/png,image/jpeg,image/jpg,image/webp"
                        @change="previewFoto($event)"
                        required
                        class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3 py-2 text-xs text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-blue-700 hover:file:bg-blue-100 cursor-pointer"
                    />
                    <p class="text-[10px] text-slate-400 mt-1">
                        Format: JPG, JPEG, PNG, WEBP. Maksimal ukuran 2MB.
                    </p>
                </div>

                <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                    <div>
                        @if($guru->foto)
                            <button
                                type="button"
                                @click="confirmDeleteFoto()"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50/70 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition"
                            >
                                <i class="fa-solid fa-trash-can text-xs"></i>
                                <span>Hapus Foto</span>
                            </button>
                        @endif
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="fotoModal = false"
                            class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="!fotoPreview"
                            :class="!fotoPreview ? 'opacity-50 cursor-not-allowed bg-slate-400' : 'bg-blue-700 hover:bg-blue-800'"
                            class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-xs font-semibold text-white transition shadow-sm"
                        >
                            <i class="fa-solid fa-cloud-arrow-up text-xs"></i>
                            <span>Simpan Foto</span>
                        </button>
                    </div>
                </div>
            </form>

            @if($guru->foto)
                <form
                    x-ref="deleteFotoForm"
                    method="POST"
                    action="{{ route('admin.guru.foto.destroy', $guru) }}"
                    class="hidden"
                >
                    @csrf
                    @method('DELETE')
                </form>
            @endif
        </div>
    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.location.hash) {
            const rawHash = window.location.hash.toLowerCase();
            const tab = rawHash.replace('#tab-', '').replace('#', '').trim();
            const tabUrls = {
                'keluarga': @js(route('admin.guru.keluarga', $guru)),
                'pendidikan': @js(route('admin.guru.pendidikan', $guru)),
                'jabatan': @js(route('admin.guru.jabatan', $guru)),
                'berkas': @js(route('admin.guru.berkas', $guru)),
                'ringkasan': @js(route('admin.guru.show', $guru)),
            };
            if (tabUrls[tab] && window.location.pathname !== new URL(tabUrls[tab], window.location.origin).pathname) {
                window.location.replace(tabUrls[tab]);
            }
        }

        const tabDeleteConfigs = [
            { selector: '.delete-pendidikan-guru-form', title: 'Hapus riwayat pendidikan?', prefix: 'Riwayat pendidikan ' },
            { selector: '.delete-keluarga-guru-form', title: 'Hapus anggota keluarga?', prefix: 'Data keluarga ' },
            { selector: '.delete-jabatan-guru-form', title: 'Hapus riwayat jabatan?', prefix: 'Riwayat jabatan ' },
            { selector: '.delete-dokumen-guru-form', title: 'Hapus berkas digital?', prefix: 'Berkas ' },
        ];

        tabDeleteConfigs.forEach(({ selector, title, prefix }) => {
            document.querySelectorAll(selector).forEach((form) => {
                form.addEventListener('submit', (event) => {
                    event.preventDefault();
                    const nama = form.getAttribute('data-nama') || 'data ini';

                    if (typeof window.Swal === 'function') {
                        window.Swal.fire({
                            title,
                            text: prefix + '"' + nama + '" akan dihapus permanen.',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#dc2626',
                            cancelButtonColor: '#64748b',
                            confirmButtonText: 'Ya, hapus',
                            cancelButtonText: 'Batal',
                            reverseButtons: true,
                        }).then((result) => {
                            if (result.isConfirmed) {
                                form.submit();
                            }
                        });
                    } else if (window.confirm(prefix + '"' + nama + '" akan dihapus. Lanjutkan?')) {
                        form.submit();
                    }
                });
            });
        });
    });
</script>
@endsection
