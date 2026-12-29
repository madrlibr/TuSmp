@php
    $isCreate = ! isset($student);
    $showAdminLinks = $showAdminLinks ?? false;
    $canGenerateNipd = ($canGenerateNipd ?? false) && ! $isCreate && blank($student->nipd ?? null);
    $currentAvatarUrl = ! $isCreate ? $student->avatarUrl() : null;
    $inputClass = 'block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800';
@endphp

<div class="space-y-6" x-data="{ subTab: 'pribadi' }">
    @include('students.partials._error_summary')

    <div class="no-scrollbar flex gap-1 overflow-x-auto border-b border-slate-200 pb-2" role="tablist" aria-label="Bagian data siswa">
        @foreach ([
            ['pribadi', 'A. Data Pribadi'],
            ['tinggal', 'B. Tempat Tinggal'],
            ['kesehatan', 'C. Kesehatan'],
            ['bantuan', 'D. Bantuan & Rekening'],
        ] as [$kunciTab, $labelTab])
            <button
                type="button"
                @click="subTab = @js($kunciTab)"
                :aria-selected="subTab === @js($kunciTab)"
                :class="subTab === @js($kunciTab) ? 'border-blue-800 bg-blue-50 text-blue-800' : 'border-transparent text-slate-500 hover:bg-slate-50 hover:text-slate-800'"
                class="min-h-11 shrink-0 cursor-pointer rounded-lg border-b-2 px-3.5 text-sm font-medium transition-colors duration-150 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-800"
                role="tab"
            >
                {{ $labelTab }}
            </button>
        @endforeach
    </div>

    <!-- Section 1: Keterangan Pribadi Siswa -->
    <section x-show="subTab === 'pribadi'" x-cloak x-transition.opacity.duration.150ms class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
        <div class="mb-5 border-b border-slate-200 pb-3.5">
            <h2 class="text-base font-semibold text-slate-900">A. Keterangan Pribadi Siswa</h2>
            <p class="mt-0.5 text-xs text-slate-500">Foto profil, nomor induk (NISN/NIPD), dan identitas lengkap peserta didik sesuai dokumen resmi.</p>
        </div>

        <!-- Foto Profil -->
        <div class="mb-6 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
            <x-avatar-upload
                input-id="student-avatar"
                label="Foto Profil Siswa"
                :is-edit="! $isCreate"
                :current-avatar-url="$currentAvatarUrl"
                :fallback-initials="! $isCreate ? $student->initials() : 'SW'"
                no-photo-message="Pilih gambar terlebih dahulu."
                helper-text="Format yang didukung: JPG, PNG, atau WebP. Klik gambar profil untuk menyesuaikan posisi &amp; ukuran gambar."
            />
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label for="student-nisn" class="mb-1.5 flex items-center justify-between text-sm font-medium text-slate-800">
                    <span>NISN @if ($showAdminLinks)<span class="text-red-600">*</span>@endif</span>
                    <span class="text-[11px] font-normal text-slate-400">10 digit</span>
                </label>
                <input
                    id="student-nisn"
                    name="nisn"
                    type="text"
                    inputmode="numeric"
                    maxlength="10"
                    data-digits-limit="10"
                    value="{{ old('nisn', $student->nisn ?? '') }}"
                    @if ($showAdminLinks) required @endif
                    placeholder="Contoh: 0135482910"
                    class="{{ $inputClass }} tabular-nums"
                />
                @error('nisn')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-nik" class="mb-1.5 flex items-center justify-between text-sm font-medium text-slate-800">
                    <span>NIK</span>
                    <span class="text-[11px] font-normal text-slate-400">16 digit</span>
                </label>
                <input
                    id="student-nik"
                    name="nik"
                    type="text"
                    inputmode="numeric"
                    maxlength="16"
                    data-digits-limit="16"
                    value="{{ old('nik', $student->nik ?? '') }}"
                    placeholder="Contoh: 3217011405130001"
                    class="{{ $inputClass }} tabular-nums"
                />
                @error('nik')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-no-kk" class="mb-1.5 flex items-center justify-between text-sm font-medium text-slate-800">
                    <span>Nomor KK</span>
                    <span class="text-[11px] font-normal text-slate-400">16 digit</span>
                </label>
                <input
                    id="student-no-kk"
                    name="no_kk"
                    type="text"
                    inputmode="numeric"
                    maxlength="16"
                    data-digits-limit="16"
                    value="{{ old('no_kk', $student->no_kk ?? '') }}"
                    placeholder="Contoh: 3217011001100001"
                    class="{{ $inputClass }} tabular-nums"
                />
                @error('no_kk')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-akta" class="mb-1.5 block text-sm font-medium text-slate-800">No. Registrasi Akta Lahir</label>
                <input
                    id="student-akta"
                    name="no_registrasi_akta_lahir"
                    type="text"
                    maxlength="60"
                    value="{{ old('no_registrasi_akta_lahir', $student->no_registrasi_akta_lahir ?? '') }}"
                    placeholder="Contoh: 3217-LT-14052013-0001"
                    class="{{ $inputClass }} tabular-nums"
                />
                @error('no_registrasi_akta_lahir')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2 lg:col-span-2">
                <label for="student-nipd" class="mb-1.5 block text-sm font-medium text-slate-800">
                    NIPD
                    @if (! $showAdminLinks)
                        <span class="font-normal text-slate-500">(diatur oleh Admin / TU)</span>
                    @endif
                </label>
                <div class="flex items-center gap-2">
                    <input
                        id="student-nipd"
                        name="nipd"
                        type="text"
                        value="{{ old('nipd', $student->nipd ?? '') }}"
                        @unless ($showAdminLinks) readonly @endunless
                        placeholder="{{ $showAdminLinks ? 'Contoh: '.now()->format('y').config('school.npsn', '01234').'001' : 'Belum digenerate' }}"
                        class="{{ $showAdminLinks ? $inputClass : 'block h-10 w-full rounded-lg border-0 bg-slate-100 px-3 text-sm text-slate-600 ring-1 ring-inset ring-slate-200' }} tabular-nums"
                    />
                    @if ($canGenerateNipd)
                        <button
                            type="button"
                            id="generate-nipd-btn"
                            data-student-name="{{ $student->nama }}"
                            class="inline-flex h-10 shrink-0 cursor-pointer items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3.5 text-xs font-semibold text-blue-800 transition-colors hover:bg-blue-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <svg id="generate-nipd-icon" class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v3" /><path d="M12 18v3" /><path d="m4.93 4.93 2.12 2.12" /><path d="m16.95 16.95 2.12 2.12" /><path d="M3 12h3" /><path d="M18 12h3" /><path d="m4.93 19.07 2.12-2.12" /><path d="m16.95 7.05 2.12-2.12" /></svg>
                            <svg id="generate-nipd-spinner" class="hidden size-3.5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4z"></path>
                            </svg>
                            <span id="generate-nipd-label">Generate NIPD</span>
                        </button>
                    @endif
                </div>
                @if ($canGenerateNipd)
                    <p class="mt-1 text-[11px] text-slate-500">Format otomatis: Tahun ({{ now()->format('y') }}) + NPSN ({{ config('school.npsn', '01234') }}) + Nomor Urut (contoh: {{ now()->format('y').config('school.npsn', '01234') }}001).</p>
                @endif
                @error('nipd')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="student-nama" class="mb-1.5 block text-sm font-medium text-slate-800">
                    Nama Lengkap <span class="text-red-600">*</span>
                </label>
                <input
                    id="student-nama"
                    name="nama"
                    type="text"
                    value="{{ old('nama', $student->nama ?? '') }}"
                    required
                    autofocus
                    placeholder="Nama lengkap sesuai akta/ijazah"
                    class="{{ $inputClass }}"
                />
                @error('nama')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-nama-panggilan" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Panggilan</label>
                <input
                    id="student-nama-panggilan"
                    name="nama_panggilan"
                    type="text"
                    value="{{ old('nama_panggilan', $student->nama_panggilan ?? '') }}"
                    placeholder="Nama panggilan sehari-hari"
                    class="{{ $inputClass }}"
                />
                @error('nama_panggilan')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-jenis-kelamin" class="mb-1.5 block text-sm font-medium text-slate-800">Jenis Kelamin</label>
                <select id="student-jenis-kelamin" name="jenis_kelamin" class="{{ $inputClass }}">
                    <option value="">Pilih jenis kelamin</option>
                    <option value="L" @selected(old('jenis_kelamin', $student->jenis_kelamin ?? '') === 'L')>Laki-laki</option>
                    <option value="P" @selected(old('jenis_kelamin', $student->jenis_kelamin ?? '') === 'P')>Perempuan</option>
                </select>
                @error('jenis_kelamin')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-tempat-lahir" class="mb-1.5 block text-sm font-medium text-slate-800">Tempat Lahir</label>
                <input
                    id="student-tempat-lahir"
                    name="tempat_lahir"
                    type="text"
                    value="{{ old('tempat_lahir', $student->tempat_lahir ?? '') }}"
                    placeholder="Kota/Kabupaten kelahiran"
                    class="{{ $inputClass }}"
                />
                @error('tempat_lahir')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-tanggal-lahir" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal Lahir</label>
                <input
                    id="student-tanggal-lahir"
                    name="tanggal_lahir"
                    type="date"
                    min="1995-01-01"
                    max="{{ now()->format('Y-m-d') }}"
                    value="{{ old('tanggal_lahir', isset($student) && $student->tanggal_lahir ? $student->tanggal_lahir->format('Y-m-d') : '') }}"
                    class="{{ $inputClass }}"
                />
                @error('tanggal_lahir')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-agama" class="mb-1.5 block text-sm font-medium text-slate-800">Agama</label>
                <select id="student-agama" name="agama" class="{{ $inputClass }}">
                    <option value="">Pilih agama</option>
                    @foreach (\App\Models\Student::AGAMA_OPTIONS as $agama)
                        <option value="{{ $agama }}" @selected(old('agama', $student->agama ?? '') === $agama)>{{ $agama }}</option>
                    @endforeach
                </select>
                @error('agama')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-kewarganegaraan" class="mb-1.5 block text-sm font-medium text-slate-800">Kewarganegaraan</label>
                <input
                    id="student-kewarganegaraan"
                    name="kewarganegaraan"
                    type="text"
                    value="{{ old('kewarganegaraan', $student->kewarganegaraan ?? 'Indonesia') }}"
                    placeholder="Indonesia"
                    class="{{ $inputClass }}"
                />
                @error('kewarganegaraan')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-bahasa" class="mb-1.5 block text-sm font-medium text-slate-800">Bahasa Sehari-hari</label>
                <input
                    id="student-bahasa"
                    name="bahasa_sehari_hari"
                    type="text"
                    value="{{ old('bahasa_sehari_hari', $student->bahasa_sehari_hari ?? '') }}"
                    placeholder="Contoh: Indonesia / Sunda"
                    class="{{ $inputClass }}"
                />
                @error('bahasa_sehari_hari')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-status-anak" class="mb-1.5 block text-sm font-medium text-slate-800">Status Anak</label>
                <select id="student-status-anak" name="status_anak" class="{{ $inputClass }}">
                    <option value="">Pilih status anak</option>
                    @foreach (\App\Models\Student::STATUS_ANAK_OPTIONS as $statusAnak)
                        <option value="{{ $statusAnak }}" @selected(old('status_anak', $student->status_anak ?? '') === $statusAnak)>{{ $statusAnak }}</option>
                    @endforeach
                </select>
                @error('status_anak')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2 lg:col-span-2">
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div>
                        <label for="student-anak-ke" class="mb-1.5 block text-sm font-medium text-slate-800">Anak Ke-</label>
                        <input
                            id="student-anak-ke"
                            name="anak_ke"
                            type="number"
                            min="1"
                            max="30"
                            value="{{ old('anak_ke', $student->anak_ke ?? '') }}"
                            placeholder="1"
                            class="{{ $inputClass }} tabular-nums"
                        />
                        @error('anak_ke')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="student-sdr-kandung" class="mb-1.5 block text-sm font-medium text-slate-800">Sdr. Kandung</label>
                        <input
                            id="student-sdr-kandung"
                            name="jumlah_saudara_kandung"
                            type="number"
                            min="0"
                            max="30"
                            value="{{ old('jumlah_saudara_kandung', $student->jumlah_saudara_kandung ?? 0) }}"
                            class="{{ $inputClass }} tabular-nums"
                        />
                        @error('jumlah_saudara_kandung')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="student-sdr-tiri" class="mb-1.5 block text-sm font-medium text-slate-800">Sdr. Tiri</label>
                        <input
                            id="student-sdr-tiri"
                            name="jumlah_saudara_tiri"
                            type="number"
                            min="0"
                            max="30"
                            value="{{ old('jumlah_saudara_tiri', $student->jumlah_saudara_tiri ?? 0) }}"
                            class="{{ $inputClass }} tabular-nums"
                        />
                        @error('jumlah_saudara_tiri')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="student-sdr-angkat" class="mb-1.5 block text-sm font-medium text-slate-800">Sdr. Angkat</label>
                        <input
                            id="student-sdr-angkat"
                            name="jumlah_saudara_angkat"
                            type="number"
                            min="0"
                            max="30"
                            value="{{ old('jumlah_saudara_angkat', $student->jumlah_saudara_angkat ?? 0) }}"
                            class="{{ $inputClass }} tabular-nums"
                        />
                        @error('jumlah_saudara_angkat')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            @if ($showAdminLinks)
                <div>
                    <label for="student-kelas" class="mb-1.5 block text-sm font-medium text-slate-800">Kelas Saat Ini</label>
                    <select id="student-kelas" name="kelas_id" class="{{ $inputClass }}">
                        <option value="">Belum ditetapkan</option>
                        @foreach ($kelasList ?? [] as $kelasItem)
                            <option value="{{ $kelasItem->id }}" @selected((string) old('kelas_id', $student->kelas_id ?? '') === (string) $kelasItem->id)>
                                {{ $kelasItem->nama_kelas }}{{ $kelasItem->tingkat ? ' (Tingkat '.$kelasItem->tingkat->kode_tingkat.')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('kelas_id')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    @php
                        $loginDomain = \App\Services\StudentDataService::loginEmailDomain();
                        $resolvedLoginEmail = ! $isCreate
                            ? ($student->user?->email ?? (filled($student->nisn) ? strtolower($student->nisn).'@'.$loginDomain : '-'))
                            : '{NISN}@'.$loginDomain;
                    @endphp
                    <label class="mb-1.5 block text-sm font-medium text-slate-800">
                        Akun Login Siswa <span class="font-normal text-slate-500">(otomatis terhubung ke tabel users)</span>
                    </label>
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-blue-200/80 bg-blue-50/70 px-3.5 py-2 text-xs text-slate-700">
                        <div class="space-y-0.5">
                            <div>
                                <span class="font-medium text-slate-600">Email Login:</span>
                                <code class="ml-1 rounded bg-white px-1.5 py-0.5 font-semibold text-blue-900 ring-1 ring-blue-200">{{ $resolvedLoginEmail }}</code>
                            </div>
                            <div class="text-[11px] text-slate-500">
                                Password otomatis dari tanggal lahir format <code class="font-semibold text-slate-700">DDMMYYYY</code> (atau <code class="font-semibold text-slate-700">Password123</code> jika tanggal lahir kosong).
                            </div>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-blue-800 px-2.5 py-0.5 text-[11px] font-semibold text-white">
                            Role: {{ ! $isCreate ? ($student->user?->roleLabel() ?? 'Siswa') : 'Siswa' }}
                        </span>
                    </div>
                </div>
            @endif
        </div>
    </section>

    <!-- Section 2: Keterangan Tempat Tinggal -->
    <section x-show="subTab === 'tinggal'" x-cloak x-transition.opacity.duration.150ms class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
        <div class="mb-5 border-b border-slate-200 pb-3.5">
            <h2 class="text-base font-semibold text-slate-900">B. Keterangan Tempat Tinggal</h2>
            <p class="mt-0.5 text-xs text-slate-500">Alamat domisili saat ini, nomor telepon aktif, dan jarak tempuh ke sekolah.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="sm:col-span-2 lg:col-span-3">
                <label for="student-alamat" class="mb-1.5 block text-sm font-medium text-slate-800">Alamat Tempat Tinggal</label>
                <textarea
                    id="student-alamat"
                    name="alamat"
                    rows="2"
                    placeholder="Jalan / Kampung, RT/RW, Desa, Kecamatan, Kabupaten"
                    class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                >{{ old('alamat', $student->alamat ?? '') }}</textarea>
                @error('alamat')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="student-rt" class="mb-1.5 block text-sm font-medium text-slate-800">RT</label>
                    <input
                        id="student-rt"
                        name="rt"
                        type="text"
                        inputmode="numeric"
                        maxlength="3"
                        data-digits-limit="3"
                        value="{{ old('rt', $student->rt ?? '') }}"
                        placeholder="001"
                        class="{{ $inputClass }} tabular-nums"
                    />
                    @error('rt')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="student-rw" class="mb-1.5 block text-sm font-medium text-slate-800">RW</label>
                    <input
                        id="student-rw"
                        name="rw"
                        type="text"
                        inputmode="numeric"
                        maxlength="3"
                        data-digits-limit="3"
                        value="{{ old('rw', $student->rw ?? '') }}"
                        placeholder="002"
                        class="{{ $inputClass }} tabular-nums"
                    />
                    @error('rw')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="student-dusun" class="mb-1.5 block text-sm font-medium text-slate-800">Dusun</label>
                <input
                    id="student-dusun"
                    name="dusun"
                    type="text"
                    value="{{ old('dusun', $student->dusun ?? '') }}"
                    placeholder="Nama dusun / kampung"
                    class="{{ $inputClass }}"
                />
                @error('dusun')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-kelurahan" class="mb-1.5 block text-sm font-medium text-slate-800">Kelurahan / Desa</label>
                <input
                    id="student-kelurahan"
                    name="kelurahan"
                    type="text"
                    value="{{ old('kelurahan', $student->kelurahan ?? '') }}"
                    placeholder="Nama kelurahan / desa"
                    class="{{ $inputClass }}"
                />
                @error('kelurahan')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-kecamatan" class="mb-1.5 block text-sm font-medium text-slate-800">Kecamatan</label>
                <input
                    id="student-kecamatan"
                    name="kecamatan"
                    type="text"
                    value="{{ old('kecamatan', $student->kecamatan ?? '') }}"
                    placeholder="Nama kecamatan"
                    class="{{ $inputClass }}"
                />
                @error('kecamatan')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-kode-pos" class="mb-1.5 block text-sm font-medium text-slate-800">Kode Pos</label>
                <input
                    id="student-kode-pos"
                    name="kode_pos"
                    type="text"
                    inputmode="numeric"
                    maxlength="5"
                    data-digits-limit="5"
                    value="{{ old('kode_pos', $student->kode_pos ?? '') }}"
                    placeholder="40554"
                    class="{{ $inputClass }} tabular-nums"
                />
                @error('kode_pos')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-no-telepon" class="mb-1.5 block text-sm font-medium text-slate-800">Nomor Telepon / HP</label>
                <input
                    id="student-no-telepon"
                    name="no_telepon"
                    type="tel"
                    maxlength="20"
                    value="{{ old('no_telepon', $student->no_telepon ?? '') }}"
                    placeholder="08xxxxxxxxxx"
                    class="{{ $inputClass }} tabular-nums"
                />
                @error('no_telepon')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-email" class="mb-1.5 block text-sm font-medium text-slate-800">E-Mail Siswa</label>
                <input
                    id="student-email"
                    name="email"
                    type="email"
                    maxlength="150"
                    value="{{ old('email', $student->email ?? '') }}"
                    placeholder="nama@email.com"
                    class="{{ $inputClass }}"
                />
                @error('email')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-tinggal-dengan" class="mb-1.5 block text-sm font-medium text-slate-800">Tinggal Dengan</label>
                <select id="student-tinggal-dengan" name="tinggal_dengan" class="{{ $inputClass }}">
                    <option value="">Pilih tempat tinggal</option>
                    @foreach (\App\Models\Student::TINGGAL_DENGAN_OPTIONS as $tinggalOpt)
                        <option value="{{ $tinggalOpt }}" @selected(old('tinggal_dengan', $student->tinggal_dengan ?? '') === $tinggalOpt)>{{ $tinggalOpt }}</option>
                    @endforeach
                </select>
                @error('tinggal_dengan')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-transportasi" class="mb-1.5 block text-sm font-medium text-slate-800">Alat Transportasi</label>
                <select id="student-transportasi" name="alat_transportasi" class="{{ $inputClass }}">
                    <option value="">Pilih alat transportasi</option>
                    @foreach (\App\Models\Student::ALAT_TRANSPORTASI_OPTIONS as $transportOpt)
                        <option value="{{ $transportOpt }}" @selected(old('alat_transportasi', $student->alat_transportasi ?? '') === $transportOpt)>{{ $transportOpt }}</option>
                    @endforeach
                </select>
                @error('alat_transportasi')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-jarak" class="mb-1.5 block text-sm font-medium text-slate-800">Jarak ke Sekolah</label>
                <div class="relative">
                    <input
                        id="student-jarak"
                        name="jarak_ke_sekolah_km"
                        type="number"
                        step="0.1"
                        min="0"
                        max="200"
                        value="{{ old('jarak_ke_sekolah_km', $student->jarak_ke_sekolah_km ?? '') }}"
                        placeholder="0.0"
                        class="{{ $inputClass }} pr-11 tabular-nums"
                    />
                    <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-xs font-semibold text-slate-500">km</span>
                </div>
                @error('jarak_ke_sekolah_km')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </section>

    <!-- Section 3: Keterangan Kesehatan -->
    <section x-show="subTab === 'kesehatan'" x-cloak x-transition.opacity.duration.150ms class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
        <div class="mb-5 border-b border-slate-200 pb-3.5">
            <h2 class="text-base font-semibold text-slate-900">C. Keterangan Kesehatan</h2>
            <p class="mt-0.5 text-xs text-slate-500">Informasi golongan darah, ukuran fisik, dan riwayat kesehatan siswa.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="student-gol-darah" class="mb-1.5 block text-sm font-medium text-slate-800">Golongan Darah</label>
                <select id="student-gol-darah" name="golongan_darah" class="{{ $inputClass }}">
                    <option value="">Pilih golongan darah</option>
                    @foreach (\App\Models\Student::GOLONGAN_DARAH_OPTIONS as $golDarah)
                        <option value="{{ $golDarah }}" @selected(old('golongan_darah', $student->golongan_darah ?? '') === $golDarah)>{{ $golDarah }}</option>
                    @endforeach
                </select>
                @error('golongan_darah')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-tinggi" class="mb-1.5 block text-sm font-medium text-slate-800">Tinggi Badan</label>
                <div class="relative">
                    <input
                        id="student-tinggi"
                        name="tinggi_badan_cm"
                        type="number"
                        step="0.1"
                        min="70"
                        max="230"
                        value="{{ old('tinggi_badan_cm', $student->tinggi_badan_cm ?? '') }}"
                        placeholder="150"
                        class="{{ $inputClass }} pr-11 tabular-nums"
                    />
                    <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-xs font-semibold text-slate-500">cm</span>
                </div>
                @error('tinggi_badan_cm')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-berat" class="mb-1.5 block text-sm font-medium text-slate-800">Berat Badan</label>
                <div class="relative">
                    <input
                        id="student-berat"
                        name="berat_badan_kg"
                        type="number"
                        step="0.1"
                        min="15"
                        max="200"
                        value="{{ old('berat_badan_kg', $student->berat_badan_kg ?? '') }}"
                        placeholder="45"
                        class="{{ $inputClass }} pr-11 tabular-nums"
                    />
                    <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-xs font-semibold text-slate-500">kg</span>
                </div>
                @error('berat_badan_kg')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-lingkar-kepala" class="mb-1.5 block text-sm font-medium text-slate-800">Lingkar Kepala</label>
                <div class="relative">
                    <input
                        id="student-lingkar-kepala"
                        name="lingkar_kepala_cm"
                        type="number"
                        step="0.1"
                        min="30"
                        max="80"
                        value="{{ old('lingkar_kepala_cm', $student->lingkar_kepala_cm ?? '') }}"
                        placeholder="54"
                        class="{{ $inputClass }} pr-11 tabular-nums"
                    />
                    <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-xs font-semibold text-slate-500">cm</span>
                </div>
                @error('lingkar_kepala_cm')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="student-penyakit" class="mb-1.5 block text-sm font-medium text-slate-800">Penyakit yang Pernah Diderita</label>
                <textarea
                    id="student-penyakit"
                    name="penyakit_pernah_diderita"
                    rows="2"
                    placeholder="Kosongkan atau tulis 'Tidak ada' jika tidak pernah menderita penyakit khusus"
                    class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                >{{ old('penyakit_pernah_diderita', $student->penyakit_pernah_diderita ?? '') }}</textarea>
                @error('penyakit_pernah_diderita')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="student-kelainan" class="mb-1.5 block text-sm font-medium text-slate-800">Kelainan Jasmani</label>
                <textarea
                    id="student-kelainan"
                    name="kelainan_jasmani"
                    rows="2"
                    placeholder="Kosongkan atau tulis 'Tidak ada' jika tidak ada"
                    class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                >{{ old('kelainan_jasmani', $student->kelainan_jasmani ?? '') }}</textarea>
                @error('kelainan_jasmani')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </section>

    <!-- Section 4: Program Bantuan (KIP / PIP) & Rekening Penyaluran -->
    @php
        $penerimaKipVal = (string) old('penerima_kip', ($student->penerima_kip ?? false) ? '1' : '0');
        $layakPipVal = (string) old('layak_pip', ($student->layak_pip ?? false) ? '1' : '0');
    @endphp
    <section
        x-show="subTab === 'bantuan'"
        x-cloak
        x-transition.opacity.duration.150ms
        x-data="{ penerimaKip: @js($penerimaKipVal), layakPip: @js($layakPipVal) }"
        class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6"
    >
        <div class="mb-5 border-b border-slate-200 pb-3.5">
            <h2 class="text-base font-semibold text-slate-900">D. Program Bantuan (KIP / PIP) &amp; Rekening Bank</h2>
            <p class="mt-0.5 text-xs text-slate-500">Informasi penerima Kartu Indonesia Pintar (KIP), kelayakan Program Indonesia Pintar (PIP), dan rekening penyaluran.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label for="student-penerima-kip" class="mb-1.5 block text-sm font-medium text-slate-800">Penerima KIP</label>
                <select id="student-penerima-kip" name="penerima_kip" x-model="penerimaKip" class="{{ $inputClass }}">
                    <option value="0">Tidak</option>
                    <option value="1">Ya</option>
                </select>
                @error('penerima_kip')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div x-show="penerimaKip === '1'" x-cloak>
                <label for="student-nomor-kip" class="mb-1.5 block text-sm font-medium text-slate-800">Nomor KIP</label>
                <input
                    id="student-nomor-kip"
                    name="nomor_kip"
                    type="text"
                    maxlength="30"
                    value="{{ old('nomor_kip', $student->nomor_kip ?? '') }}"
                    placeholder="Nomor kartu KIP"
                    class="{{ $inputClass }} tabular-nums"
                />
                @error('nomor_kip')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div x-show="penerimaKip === '1'" x-cloak>
                <label for="student-nama-kip" class="mb-1.5 block text-sm font-medium text-slate-800">Nama di KIP</label>
                <input
                    id="student-nama-kip"
                    name="nama_di_kip"
                    type="text"
                    maxlength="150"
                    value="{{ old('nama_di_kip', $student->nama_di_kip ?? '') }}"
                    placeholder="Nama tertera pada KIP"
                    class="{{ $inputClass }}"
                />
                @error('nama_di_kip')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-layak-pip" class="mb-1.5 block text-sm font-medium text-slate-800">Layak PIP (Usulan Sekolah)</label>
                <select id="student-layak-pip" name="layak_pip" x-model="layakPip" class="{{ $inputClass }}">
                    <option value="0">Tidak</option>
                    <option value="1">Ya</option>
                </select>
                @error('layak_pip')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div x-show="layakPip === '1'" x-cloak class="sm:col-span-2">
                <label for="student-alasan-pip" class="mb-1.5 block text-sm font-medium text-slate-800">Alasan Layak PIP</label>
                <input
                    id="student-alasan-pip"
                    name="alasan_layak_pip"
                    type="text"
                    maxlength="255"
                    value="{{ old('alasan_layak_pip', $student->alasan_layak_pip ?? '') }}"
                    placeholder="Contoh: Pemegang PKH / KKS / Yatim Piatu / Miskin"
                    class="{{ $inputClass }}"
                />
                @error('alasan_layak_pip')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-4 border-t border-slate-100 pt-4 sm:grid-cols-3">
            <div>
                <label for="student-bank" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Bank</label>
                <input
                    id="student-bank"
                    name="bank"
                    type="text"
                    maxlength="60"
                    value="{{ old('bank', $student->bank ?? '') }}"
                    placeholder="Contoh: BRI / BNI / BJB"
                    class="{{ $inputClass }}"
                />
                @error('bank')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-no-rekening" class="mb-1.5 block text-sm font-medium text-slate-800">Nomor Rekening Bank</label>
                <input
                    id="student-no-rekening"
                    name="nomor_rekening_bank"
                    type="text"
                    inputmode="numeric"
                    maxlength="40"
                    value="{{ old('nomor_rekening_bank', $student->nomor_rekening_bank ?? '') }}"
                    placeholder="Nomor rekening penyaluran"
                    class="{{ $inputClass }} tabular-nums"
                />
                @error('nomor_rekening_bank')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="student-rekening-atas-nama" class="mb-1.5 block text-sm font-medium text-slate-800">Rekening Atas Nama</label>
                <input
                    id="student-rekening-atas-nama"
                    name="rekening_atas_nama"
                    type="text"
                    maxlength="150"
                    value="{{ old('rekening_atas_nama', $student->rekening_atas_nama ?? '') }}"
                    placeholder="Nama pemilik rekening"
                    class="{{ $inputClass }}"
                />
                @error('rekening_atas_nama')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </section>

    <div class="flex flex-wrap items-center justify-end gap-2.5">
        @if (isset($backUrl))
            <a
                href="{{ $backUrl }}"
                class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
            >
                Kembali
            </a>
        @endif
        <button
            type="submit"
            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
        >
            {{ $isCreate ? 'Simpan & Lanjut Lengkapi Data' : 'Simpan Data Siswa' }}
        </button>
    </div>
</div>

<script>
    (function () {
        const generateBtn = document.getElementById('generate-nipd-btn');
        const generateIcon = document.getElementById('generate-nipd-icon');
        const generateSpinner = document.getElementById('generate-nipd-spinner');
        const generateLabel = document.getElementById('generate-nipd-label');
        let isGenerating = false;

        function getGenerateForm() {
            return document.getElementById('generate-nipd-form');
        }

        function startGenerating() {
            const generateForm = getGenerateForm();
            if (!generateForm || !generateBtn || isGenerating) {
                return;
            }
            isGenerating = true;
            generateBtn.disabled = true;
            generateBtn.setAttribute('aria-busy', 'true');
            generateBtn.classList.add('pointer-events-none', 'cursor-not-allowed', 'opacity-60');
            generateIcon?.classList.add('hidden');
            generateSpinner?.classList.remove('hidden');
            if (generateLabel) {
                generateLabel.textContent = 'Generating...';
            }
            generateForm.submit();
        }

        generateBtn?.addEventListener('click', function () {
            if (!getGenerateForm() || isGenerating || generateBtn.disabled) {
                return;
            }
            const studentName = generateBtn.getAttribute('data-student-name') || 'siswa ini';

            if (typeof window.Swal === 'function') {
                window.Swal.fire({
                    title: 'Generate NIPD?',
                    text: 'Apakah Anda yakin ingin generate NIPD pada siswa ' + studentName + '?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#1e40af',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, Generate',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                }).then(function (result) {
                    if (result.isConfirmed) {
                        startGenerating();
                    }
                });
            } else if (window.confirm('Apakah Anda yakin ingin generate NIPD pada siswa ' + studentName + '?')) {
                startGenerating();
            }
        });

        // Client-side UX: strip non-digits on strict numeric identity fields & prevent double submit
        document.querySelectorAll('input[data-digits-limit]').forEach(function (inputEl) {
            const maxLen = Number(inputEl.getAttribute('data-digits-limit') || 0);
            inputEl.addEventListener('input', function () {
                let digits = inputEl.value.replace(/\D+/g, '');
                if (maxLen > 0 && digits.length > maxLen) {
                    digits = digits.slice(0, maxLen);
                }
                if (inputEl.value !== digits) {
                    inputEl.value = digits;
                }
            });
        });

        const parentForm = document.getElementById('student-nama')?.closest('form');
        parentForm?.addEventListener('submit', function () {
            const submitButton = parentForm.querySelector('button[type="submit"]');
            if (submitButton && !submitButton.disabled) {
                submitButton.disabled = true;
                submitButton.classList.add('opacity-70', 'cursor-not-allowed');
                submitButton.textContent = 'Menyimpan...';
            }
        });
    })();
</script>
