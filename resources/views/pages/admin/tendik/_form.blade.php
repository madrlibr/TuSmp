@php
    $t = $tendik ?? null;
    $inputClass = 'block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800';
    $labelClass = 'mb-1.5 block text-sm font-medium text-slate-800';
@endphp

@if($errors->any())
    <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 p-4 text-rose-800" role="alert">
        <p class="text-xs font-bold">Terdapat kesalahan pada inputan form:</p>
        <ul class="mt-1.5 list-disc list-inside space-y-1 text-xs text-rose-700">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div x-data="{ activeTab: 'identitas' }" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    {{-- Tab Navigation --}}
    <div class="flex gap-1 overflow-x-auto border-b border-slate-200 bg-slate-50/75 px-4 pt-3">
        @foreach([
            'identitas' => '1. Identitas',
            'kontak' => '2. Alamat & Kontak',
            'kepegawaian' => '3. Kepegawaian & SK',
            'keluarga' => '4. Keluarga',
            'keahlian' => '5. Lisensi & Keahlian',
            'lainnya' => '6. Pajak, Bank & Koordinat',
        ] as $key => $label)
            <button
                type="button"
                @click="activeTab = '{{ $key }}'"
                :class="activeTab === '{{ $key }}' ? 'border-blue-800 bg-white font-semibold text-blue-800 shadow-sm' : 'border-transparent font-medium text-slate-600 hover:bg-white/60 hover:text-slate-900'"
                class="whitespace-nowrap rounded-t-md border-b-2 px-3.5 py-2.5 text-xs transition"
            >
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="p-5">
        {{-- TAB 1: IDENTITAS --}}
        <div x-show="activeTab === 'identitas'" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="sm:col-span-2">
                <label for="tendik-nama" class="{{ $labelClass }}">Nama <span class="text-rose-600">*</span></label>
                <input id="tendik-nama" type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $t?->nama_lengkap) }}" required class="{{ $inputClass }}">
                @error('nama_lengkap')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="tendik-jk" class="{{ $labelClass }}">Jenis Kelamin (JK) <span class="text-rose-600">*</span></label>
                <select id="tendik-jk" name="jenis_kelamin" required class="{{ $inputClass }}">
                    <option value="L" @selected(old('jenis_kelamin', $t?->jenis_kelamin ?? 'L') === 'L')>Laki-laki (L)</option>
                    <option value="P" @selected(old('jenis_kelamin', $t?->jenis_kelamin) === 'P')>Perempuan (P)</option>
                </select>
            </div>

            <div>
                <label for="tendik-nuptk" class="{{ $labelClass }}">NUPTK</label>
                <input id="tendik-nuptk" type="text" name="nuptk" value="{{ old('nuptk', $t?->nuptk) }}" class="{{ $inputClass }}">
                @error('nuptk')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="tendik-nip" class="{{ $labelClass }}">NIP</label>
                <input id="tendik-nip" type="text" name="nip" value="{{ old('nip', $t?->nip) }}" class="{{ $inputClass }}">
            </div>

            <div>
                <label for="tendik-nik" class="{{ $labelClass }}">NIK</label>
                <input id="tendik-nik" type="text" name="nik" value="{{ old('nik', $t?->nik) }}" class="{{ $inputClass }}">
            </div>

            <div>
                <label for="tendik-no-kk" class="{{ $labelClass }}">No KK</label>
                <input id="tendik-no-kk" type="text" name="no_kk" value="{{ old('no_kk', $t?->no_kk) }}" class="{{ $inputClass }}">
            </div>

            <div>
                <label for="tendik-tempat-lahir" class="{{ $labelClass }}">Tempat Lahir</label>
                <input id="tendik-tempat-lahir" type="text" name="tempat_lahir" value="{{ old('tempat_lahir', $t?->tempat_lahir) }}" class="{{ $inputClass }}">
            </div>

            <div>
                <label for="tendik-tanggal-lahir" class="{{ $labelClass }}">Tanggal Lahir</label>
                <input id="tendik-tanggal-lahir" type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', $t?->tanggal_lahir?->format('Y-m-d')) }}" class="{{ $inputClass }}">
            </div>

            <div>
                <label for="tendik-agama" class="{{ $labelClass }}">Agama</label>
                <select id="tendik-agama" name="agama_id" class="{{ $inputClass }}">
                    <option value="">-- Pilih Agama --</option>
                    @foreach($agamaList as $agama)
                        <option value="{{ $agama->id }}" @selected((string) old('agama_id', $t?->agama_id) === (string) $agama->id)>{{ $agama->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="tendik-kewarganegaraan" class="{{ $labelClass }}">Kewarganegaraan</label>
                <input id="tendik-kewarganegaraan" type="text" name="kewarganegaraan" value="{{ old('kewarganegaraan', $t?->kewarganegaraan ?? 'ID') }}" class="{{ $inputClass }}">
            </div>

            <div>
                <label for="tendik-foto" class="{{ $labelClass }}">Foto Profil</label>
                <input id="tendik-foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="block w-full rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-700 ring-1 ring-inset ring-slate-200">
                @if($t?->foto_url)
                    <label class="mt-1.5 inline-flex items-center gap-1.5 text-xs text-slate-600">
                        <input type="checkbox" name="hapus_foto" value="1" class="rounded border-slate-300 text-rose-600">
                        <span>Hapus foto saat ini</span>
                    </label>
                @endif
            </div>
        </div>

        {{-- TAB 2: ALAMAT & KONTAK --}}
        <div x-show="activeTab === 'kontak'" x-cloak class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="sm:col-span-2 lg:col-span-3">
                <label for="tendik-alamat" class="{{ $labelClass }}">Alamat Jalan</label>
                <textarea id="tendik-alamat" name="alamat_jalan" rows="2" class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">{{ old('alamat_jalan', $t?->alamat_jalan) }}</textarea>
            </div>
            <div>
                <label for="tendik-rt" class="{{ $labelClass }}">RT</label>
                <input id="tendik-rt" type="text" name="rt" value="{{ old('rt', $t?->rt) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-rw" class="{{ $labelClass }}">RW</label>
                <input id="tendik-rw" type="text" name="rw" value="{{ old('rw', $t?->rw) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-dusun" class="{{ $labelClass }}">Nama Dusun</label>
                <input id="tendik-dusun" type="text" name="nama_dusun" value="{{ old('nama_dusun', $t?->nama_dusun) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-desa" class="{{ $labelClass }}">Desa/Kelurahan</label>
                <input id="tendik-desa" type="text" name="desa_kelurahan" value="{{ old('desa_kelurahan', $t?->desa_kelurahan) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-kecamatan" class="{{ $labelClass }}">Kecamatan</label>
                <input id="tendik-kecamatan" type="text" name="kecamatan" value="{{ old('kecamatan', $t?->kecamatan) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-kode-pos" class="{{ $labelClass }}">Kode Pos</label>
                <input id="tendik-kode-pos" type="text" name="kode_pos" value="{{ old('kode_pos', $t?->kode_pos) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-telepon" class="{{ $labelClass }}">Telepon</label>
                <input id="tendik-telepon" type="text" name="telepon" value="{{ old('telepon', $t?->telepon) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-hp" class="{{ $labelClass }}">HP</label>
                <input id="tendik-hp" type="text" name="hp" value="{{ old('hp', $t?->hp) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-email" class="{{ $labelClass }}">Email</label>
                <input id="tendik-email" type="email" name="email" value="{{ old('email', $t?->email) }}" class="{{ $inputClass }}">
                @error('email')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- TAB 3: KEPEGAWAIAN & SK --}}
        <div x-show="activeTab === 'kepegawaian'" x-cloak class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label for="tendik-status-kepegawaian" class="{{ $labelClass }}">Status Kepegawaian</label>
                <input id="tendik-status-kepegawaian" type="text" name="status_kepegawaian" value="{{ old('status_kepegawaian', $t?->status_kepegawaian) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-jenis-ptk" class="{{ $labelClass }}">Jenis PTK</label>
                <input id="tendik-jenis-ptk" type="text" name="jenis_ptk" value="{{ old('jenis_ptk', $t?->jenis_ptk) }}" placeholder="Misal: Tenaga Administrasi Sekolah" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-tugas-tambahan" class="{{ $labelClass }}">Tugas Tambahan</label>
                <input id="tendik-tugas-tambahan" type="text" name="tugas_tambahan" value="{{ old('tugas_tambahan', $t?->tugas_tambahan) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-sk-cpns" class="{{ $labelClass }}">SK CPNS</label>
                <input id="tendik-sk-cpns" type="text" name="sk_cpns" value="{{ old('sk_cpns', $t?->sk_cpns) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-tanggal-cpns" class="{{ $labelClass }}">Tanggal CPNS</label>
                <input id="tendik-tanggal-cpns" type="date" name="tanggal_cpns" value="{{ old('tanggal_cpns', $t?->tanggal_cpns?->format('Y-m-d')) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-tmt-pns" class="{{ $labelClass }}">TMT PNS</label>
                <input id="tendik-tmt-pns" type="date" name="tmt_pns" value="{{ old('tmt_pns', $t?->tmt_pns?->format('Y-m-d')) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-sk-pengangkatan" class="{{ $labelClass }}">SK Pengangkatan</label>
                <input id="tendik-sk-pengangkatan" type="text" name="sk_pengangkatan" value="{{ old('sk_pengangkatan', $t?->sk_pengangkatan) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-tmt-pengangkatan" class="{{ $labelClass }}">TMT Pengangkatan</label>
                <input id="tendik-tmt-pengangkatan" type="date" name="tmt_pengangkatan" value="{{ old('tmt_pengangkatan', $t?->tmt_pengangkatan?->format('Y-m-d')) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-lembaga" class="{{ $labelClass }}">Lembaga Pengangkatan</label>
                <input id="tendik-lembaga" type="text" name="lembaga_pengangkatan" value="{{ old('lembaga_pengangkatan', $t?->lembaga_pengangkatan) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-pangkat" class="{{ $labelClass }}">Pangkat Golongan</label>
                <input id="tendik-pangkat" type="text" name="pangkat_golongan" value="{{ old('pangkat_golongan', $t?->pangkat_golongan) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-sumber-gaji" class="{{ $labelClass }}">Sumber Gaji</label>
                <input id="tendik-sumber-gaji" type="text" name="sumber_gaji" value="{{ old('sumber_gaji', $t?->sumber_gaji) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-nuks" class="{{ $labelClass }}">NUKS</label>
                <input id="tendik-nuks" type="text" name="nuks" value="{{ old('nuks', $t?->nuks) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-karpeg" class="{{ $labelClass }}">Karpeg</label>
                <input id="tendik-karpeg" type="text" name="karpeg" value="{{ old('karpeg', $t?->karpeg) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-karis" class="{{ $labelClass }}">Karis/Karsu</label>
                <input id="tendik-karis" type="text" name="karis_karsu" value="{{ old('karis_karsu', $t?->karis_karsu) }}" class="{{ $inputClass }}">
            </div>
            <div class="flex items-end pb-2">
                <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-slate-800">
                    <input type="hidden" name="status_aktif" value="0">
                    <input type="checkbox" name="status_aktif" value="1" @checked(old('status_aktif', $t?->status_aktif ?? true)) class="h-4 w-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800">
                    <span>Status Aktif</span>
                </label>
            </div>
        </div>

        {{-- TAB 4: KELUARGA --}}
        <div x-show="activeTab === 'keluarga'" x-cloak class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label for="tendik-ibu" class="{{ $labelClass }}">Nama Ibu Kandung</label>
                <input id="tendik-ibu" type="text" name="nama_ibu_kandung" value="{{ old('nama_ibu_kandung', $t?->nama_ibu_kandung) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-perkawinan" class="{{ $labelClass }}">Status Perkawinan</label>
                <input id="tendik-perkawinan" type="text" name="status_perkawinan" value="{{ old('status_perkawinan', $t?->status_perkawinan) }}" placeholder="Kawin / Belum Kawin / Janda/Duda" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-pasangan" class="{{ $labelClass }}">Nama Suami/Istri</label>
                <input id="tendik-pasangan" type="text" name="nama_suami_istri" value="{{ old('nama_suami_istri', $t?->nama_suami_istri) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-nip-pasangan" class="{{ $labelClass }}">NIP Suami/Istri</label>
                <input id="tendik-nip-pasangan" type="text" name="nip_suami_istri" value="{{ old('nip_suami_istri', $t?->nip_suami_istri) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-pekerjaan-pasangan" class="{{ $labelClass }}">Pekerjaan Suami/Istri</label>
                <input id="tendik-pekerjaan-pasangan" type="text" name="pekerjaan_suami_istri" value="{{ old('pekerjaan_suami_istri', $t?->pekerjaan_suami_istri) }}" class="{{ $inputClass }}">
            </div>
        </div>

        {{-- TAB 5: LISENSI & KEAHLIAN --}}
        <div x-show="activeTab === 'keahlian'" x-cloak class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach([
                'sudah_lisensi_kepala_sekolah' => 'Sudah Lisensi Kepala Sekolah',
                'pernah_diklat_kepengawasan' => 'Pernah Diklat Kepengawasan',
                'keahlian_braille' => 'Keahlian Braille',
                'keahlian_bahasa_isyarat' => 'Keahlian Bahasa Isyarat',
            ] as $field => $label)
                <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 bg-slate-50/70 p-3 text-sm text-slate-800 hover:bg-white">
                    <input type="hidden" name="{{ $field }}" value="0">
                    <input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $t?->{$field} ?? false)) class="h-4 w-4 rounded border-slate-300 text-blue-800 focus:ring-blue-800">
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>

        {{-- TAB 6: PAJAK, BANK & KOORDINAT --}}
        <div x-show="activeTab === 'lainnya'" x-cloak class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label for="tendik-npwp" class="{{ $labelClass }}">NPWP</label>
                <input id="tendik-npwp" type="text" name="npwp" value="{{ old('npwp', $t?->npwp) }}" class="{{ $inputClass }}">
            </div>
            <div class="sm:col-span-2">
                <label for="tendik-nama-wp" class="{{ $labelClass }}">Nama Wajib Pajak</label>
                <input id="tendik-nama-wp" type="text" name="nama_wajib_pajak" value="{{ old('nama_wajib_pajak', $t?->nama_wajib_pajak) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-bank" class="{{ $labelClass }}">Bank</label>
                <input id="tendik-bank" type="text" name="bank" value="{{ old('bank', $t?->bank) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-norek" class="{{ $labelClass }}">Nomor Rekening Bank</label>
                <input id="tendik-norek" type="text" name="nomor_rekening_bank" value="{{ old('nomor_rekening_bank', $t?->nomor_rekening_bank) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-rekening-nama" class="{{ $labelClass }}">Rekening Atas Nama</label>
                <input id="tendik-rekening-nama" type="text" name="rekening_atas_nama" value="{{ old('rekening_atas_nama', $t?->rekening_atas_nama) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-lintang" class="{{ $labelClass }}">Lintang</label>
                <input id="tendik-lintang" type="text" name="lintang" value="{{ old('lintang', $t?->lintang) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="tendik-bujur" class="{{ $labelClass }}">Bujur</label>
                <input id="tendik-bujur" type="text" name="bujur" value="{{ old('bujur', $t?->bujur) }}" class="{{ $inputClass }}">
            </div>
        </div>
    </div>

    {{-- Footer Form --}}
    <div class="flex justify-end gap-2.5 border-t border-slate-200 bg-slate-50/50 px-5 py-3.5">
        <a href="{{ route('admin.tendik.index') }}" class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            Batal
        </a>
        <button type="submit" class="inline-flex h-9 items-center rounded-lg bg-blue-800 px-4 text-xs font-semibold text-white hover:bg-blue-900">
            {{ $submitLabel ?? 'Simpan Data' }}
        </button>
    </div>
</div>
