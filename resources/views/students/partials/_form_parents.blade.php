@php
    $inputClass = 'block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800';
    $fatherLocked = $student->isFatherStatusLocked();
    $motherLocked = $student->isMotherStatusLocked();
    $ayahStatus = $fatherLocked ? 'Meninggal Dunia' : old('ayah_status_hidup', $student->ayah_status_hidup ?? 'Masih Hidup');
    $ibuStatus = $motherLocked ? 'Meninggal Dunia' : old('ibu_status_hidup', $student->ibu_status_hidup ?? 'Masih Hidup');
@endphp

<div class="space-y-6">
    @include('students.partials._error_summary')

    @if ($fatherLocked || $motherLocked)
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
            Status anak siswa tercatat sebagai <strong>{{ $student->status_anak }}</strong>.
            Status hidup {{ $fatherLocked && $motherLocked ? 'Ayah dan Ibu Kandung' : ($fatherLocked ? 'Ayah Kandung' : 'Ibu Kandung') }}
            otomatis terkunci pada <strong>Meninggal Dunia</strong>, namun data identitas dan keterangan lainnya tetap dapat diisi atau diperbarui.
        </div>
    @endif

    <!-- Section A: Keterangan Tentang Ayah Kandung -->
    <section
        x-data="{ statusHidup: @js($ayahStatus) }"
        class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6"
    >
        <div class="mb-5 border-b border-slate-200 pb-3.5">
            <h2 class="text-base font-semibold text-slate-900">A. Keterangan Tentang Ayah Kandung</h2>
            <p class="mt-0.5 text-xs text-slate-500">Data identitas, pendidikan, pekerjaan, penghasilan, dan kontak ayah kandung.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label for="ayah-nama" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Ayah Kandung</label>
                <input id="ayah-nama" name="ayah_nama" type="text" maxlength="150" value="{{ old('ayah_nama', $student->ayah_nama ?? '') }}" placeholder="Nama lengkap ayah" class="{{ $inputClass }}" />
                @error('ayah_nama') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ayah-nik" class="mb-1.5 flex items-center justify-between text-sm font-medium text-slate-800">
                    <span>NIK Ayah</span>
                    <span class="text-[11px] font-normal text-slate-400">16 digit</span>
                </label>
                <input id="ayah-nik" name="ayah_nik" type="text" inputmode="numeric" maxlength="16" data-digits-limit="16" value="{{ old('ayah_nik', $student->ayah_nik ?? '') }}" placeholder="Contoh: 321701..." class="{{ $inputClass }} tabular-nums" />
                @error('ayah_nik') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ayah-tempat-lahir" class="mb-1.5 block text-sm font-medium text-slate-800">Tempat Lahir</label>
                <input id="ayah-tempat-lahir" name="ayah_tempat_lahir" type="text" maxlength="100" value="{{ old('ayah_tempat_lahir', $student->ayah_tempat_lahir ?? '') }}" placeholder="Kota/Kabupaten" class="{{ $inputClass }}" />
                @error('ayah_tempat_lahir') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div class="col-span-2">
                    <label for="ayah-tanggal-lahir" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal Lahir</label>
                    <input id="ayah-tanggal-lahir" name="ayah_tanggal_lahir" type="date" min="1930-01-01" max="{{ now()->format('Y-m-d') }}" data-sync-year-target="ayah-tahun-lahir" value="{{ old('ayah_tanggal_lahir', $student->ayah_tanggal_lahir?->format('Y-m-d') ?? '') }}" class="{{ $inputClass }}" />
                    @error('ayah_tanggal_lahir') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="ayah-tahun-lahir" class="mb-1.5 block text-sm font-medium text-slate-800">Thn Lahir</label>
                    <input id="ayah-tahun-lahir" name="ayah_tahun_lahir" type="number" min="1930" max="{{ now()->format('Y') }}" value="{{ old('ayah_tahun_lahir', $student->ayah_tahun_lahir ?? '') }}" placeholder="1980" class="{{ $inputClass }} tabular-nums" />
                    @error('ayah_tahun_lahir') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="ayah-agama" class="mb-1.5 block text-sm font-medium text-slate-800">Agama</label>
                <select id="ayah-agama" name="ayah_agama" class="{{ $inputClass }}">
                    <option value="">Pilih agama</option>
                    @foreach (\App\Models\Student::AGAMA_OPTIONS as $agama)
                        <option value="{{ $agama }}" @selected(old('ayah_agama', $student->ayah_agama ?? '') === $agama)>{{ $agama }}</option>
                    @endforeach
                </select>
                @error('ayah_agama') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ayah-pendidikan" class="mb-1.5 block text-sm font-medium text-slate-800">Pendidikan</label>
                <select id="ayah-pendidikan" name="ayah_pendidikan" class="{{ $inputClass }}">
                    <option value="">Pilih pendidikan terakhir</option>
                    @foreach (\App\Models\Student::PENDIDIKAN_OPTIONS as $pendidikan)
                        <option value="{{ $pendidikan }}" @selected(old('ayah_pendidikan', $student->ayah_pendidikan ?? '') === $pendidikan)>{{ $pendidikan }}</option>
                    @endforeach
                </select>
                @error('ayah_pendidikan') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ayah-pekerjaan" class="mb-1.5 block text-sm font-medium text-slate-800">Pekerjaan</label>
                <input id="ayah-pekerjaan" name="ayah_pekerjaan" type="text" value="{{ old('ayah_pekerjaan', $student->ayah_pekerjaan ?? '') }}" placeholder="Contoh: Wiraswasta / Karyawan" class="{{ $inputClass }}" />
                @error('ayah_pekerjaan') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ayah-penghasilan" class="mb-1.5 block text-sm font-medium text-slate-800">Penghasilan per Bulan</label>
                <select id="ayah-penghasilan" name="ayah_penghasilan_per_bulan" class="{{ $inputClass }}">
                    <option value="">Pilih rentang penghasilan</option>
                    @foreach (\App\Models\Student::PENGHASILAN_OPTIONS as $penghasilan)
                        <option value="{{ $penghasilan }}" @selected(old('ayah_penghasilan_per_bulan', $student->ayah_penghasilan_per_bulan ?? '') === $penghasilan)>{{ $penghasilan }}</option>
                    @endforeach
                </select>
                @error('ayah_penghasilan_per_bulan') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ayah-no-wa" class="mb-1.5 block text-sm font-medium text-slate-800">Nomor WA / HP</label>
                <input id="ayah-no-wa" name="ayah_no_wa" type="text" value="{{ old('ayah_no_wa', $student->ayah_no_wa ?? '') }}" placeholder="08xxxxxxxxxx" class="{{ $inputClass }} tabular-nums" />
                @error('ayah_no_wa') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ayah-status-hidup" class="mb-1.5 block text-sm font-medium text-slate-800">
                    Status
                    @if ($fatherLocked)
                        <span class="ms-1 inline-flex items-center rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">Terkunci</span>
                    @endif
                </label>
                @if ($fatherLocked)
                    <input type="hidden" name="ayah_status_hidup" value="Meninggal Dunia" />
                    <select id="ayah-status-hidup" disabled class="block h-10 w-full cursor-not-allowed rounded-lg border-0 bg-slate-100 px-3 text-sm text-slate-600 ring-1 ring-inset ring-slate-200">
                        <option value="Meninggal Dunia" selected>Meninggal Dunia</option>
                    </select>
                    <p class="mt-1 text-[11px] text-amber-700">Terkunci otomatis karena status anak: {{ $student->status_anak }}.</p>
                @else
                    <select id="ayah-status-hidup" name="ayah_status_hidup" x-model="statusHidup" class="{{ $inputClass }}">
                        @foreach (\App\Models\Student::STATUS_HIDUP_OPTIONS as $statusOpt)
                            <option value="{{ $statusOpt }}">{{ $statusOpt }}</option>
                        @endforeach
                    </select>
                @endif
                @error('ayah_status_hidup') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div x-show="statusHidup === 'Meninggal Dunia'" x-cloak>
                <label for="ayah-tahun-meninggal" class="mb-1.5 block text-sm font-medium text-slate-800">Meninggal Dunia Tahun</label>
                <input id="ayah-tahun-meninggal" name="ayah_tahun_meninggal" type="number" min="1940" max="{{ now()->format('Y') }}" value="{{ old('ayah_tahun_meninggal', $student->ayah_tahun_meninggal ?? '') }}" placeholder="Contoh: 2020" class="{{ $inputClass }} tabular-nums" />
                @error('ayah_tahun_meninggal') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2 lg:col-span-3">
                <label for="ayah-alamat" class="mb-1.5 block text-sm font-medium text-slate-800">Alamat Rumah Ayah</label>
                <textarea id="ayah-alamat" name="ayah_alamat" rows="2" placeholder="Alamat tempat tinggal ayah saat ini" class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">{{ old('ayah_alamat', $student->ayah_alamat ?? '') }}</textarea>
                @error('ayah_alamat') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <!-- Section B: Keterangan Tentang Ibu Kandung -->
    <section
        x-data="{ statusHidup: @js($ibuStatus) }"
        class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6"
    >
        <div class="mb-5 border-b border-slate-200 pb-3.5">
            <h2 class="text-base font-semibold text-slate-900">B. Keterangan Tentang Ibu Kandung</h2>
            <p class="mt-0.5 text-xs text-slate-500">Data identitas, pendidikan, pekerjaan, penghasilan, dan kontak ibu kandung.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label for="ibu-nama" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Ibu Kandung</label>
                <input id="ibu-nama" name="ibu_nama" type="text" maxlength="150" value="{{ old('ibu_nama', $student->ibu_nama ?? '') }}" placeholder="Nama lengkap ibu" class="{{ $inputClass }}" />
                @error('ibu_nama') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ibu-nik" class="mb-1.5 flex items-center justify-between text-sm font-medium text-slate-800">
                    <span>NIK Ibu</span>
                    <span class="text-[11px] font-normal text-slate-400">16 digit</span>
                </label>
                <input id="ibu-nik" name="ibu_nik" type="text" inputmode="numeric" maxlength="16" data-digits-limit="16" value="{{ old('ibu_nik', $student->ibu_nik ?? '') }}" placeholder="Contoh: 321701..." class="{{ $inputClass }} tabular-nums" />
                @error('ibu_nik') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ibu-tempat-lahir" class="mb-1.5 block text-sm font-medium text-slate-800">Tempat Lahir</label>
                <input id="ibu-tempat-lahir" name="ibu_tempat_lahir" type="text" maxlength="100" value="{{ old('ibu_tempat_lahir', $student->ibu_tempat_lahir ?? '') }}" placeholder="Kota/Kabupaten" class="{{ $inputClass }}" />
                @error('ibu_tempat_lahir') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div class="col-span-2">
                    <label for="ibu-tanggal-lahir" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal Lahir</label>
                    <input id="ibu-tanggal-lahir" name="ibu_tanggal_lahir" type="date" min="1930-01-01" max="{{ now()->format('Y-m-d') }}" data-sync-year-target="ibu-tahun-lahir" value="{{ old('ibu_tanggal_lahir', $student->ibu_tanggal_lahir?->format('Y-m-d') ?? '') }}" class="{{ $inputClass }}" />
                    @error('ibu_tanggal_lahir') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="ibu-tahun-lahir" class="mb-1.5 block text-sm font-medium text-slate-800">Thn Lahir</label>
                    <input id="ibu-tahun-lahir" name="ibu_tahun_lahir" type="number" min="1930" max="{{ now()->format('Y') }}" value="{{ old('ibu_tahun_lahir', $student->ibu_tahun_lahir ?? '') }}" placeholder="1983" class="{{ $inputClass }} tabular-nums" />
                    @error('ibu_tahun_lahir') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="ibu-agama" class="mb-1.5 block text-sm font-medium text-slate-800">Agama</label>
                <select id="ibu-agama" name="ibu_agama" class="{{ $inputClass }}">
                    <option value="">Pilih agama</option>
                    @foreach (\App\Models\Student::AGAMA_OPTIONS as $agama)
                        <option value="{{ $agama }}" @selected(old('ibu_agama', $student->ibu_agama ?? '') === $agama)>{{ $agama }}</option>
                    @endforeach
                </select>
                @error('ibu_agama') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ibu-pendidikan" class="mb-1.5 block text-sm font-medium text-slate-800">Pendidikan</label>
                <select id="ibu-pendidikan" name="ibu_pendidikan" class="{{ $inputClass }}">
                    <option value="">Pilih pendidikan terakhir</option>
                    @foreach (\App\Models\Student::PENDIDIKAN_OPTIONS as $pendidikan)
                        <option value="{{ $pendidikan }}" @selected(old('ibu_pendidikan', $student->ibu_pendidikan ?? '') === $pendidikan)>{{ $pendidikan }}</option>
                    @endforeach
                </select>
                @error('ibu_pendidikan') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ibu-pekerjaan" class="mb-1.5 block text-sm font-medium text-slate-800">Pekerjaan</label>
                <input id="ibu-pekerjaan" name="ibu_pekerjaan" type="text" value="{{ old('ibu_pekerjaan', $student->ibu_pekerjaan ?? '') }}" placeholder="Contoh: Ibu Rumah Tangga / Guru" class="{{ $inputClass }}" />
                @error('ibu_pekerjaan') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ibu-penghasilan" class="mb-1.5 block text-sm font-medium text-slate-800">Penghasilan per Bulan</label>
                <select id="ibu-penghasilan" name="ibu_penghasilan_per_bulan" class="{{ $inputClass }}">
                    <option value="">Pilih rentang penghasilan</option>
                    @foreach (\App\Models\Student::PENGHASILAN_OPTIONS as $penghasilan)
                        <option value="{{ $penghasilan }}" @selected(old('ibu_penghasilan_per_bulan', $student->ibu_penghasilan_per_bulan ?? '') === $penghasilan)>{{ $penghasilan }}</option>
                    @endforeach
                </select>
                @error('ibu_penghasilan_per_bulan') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ibu-no-wa" class="mb-1.5 block text-sm font-medium text-slate-800">Nomor WA / HP</label>
                <input id="ibu-no-wa" name="ibu_no_wa" type="text" value="{{ old('ibu_no_wa', $student->ibu_no_wa ?? '') }}" placeholder="08xxxxxxxxxx" class="{{ $inputClass }} tabular-nums" />
                @error('ibu_no_wa') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ibu-status-hidup" class="mb-1.5 block text-sm font-medium text-slate-800">
                    Status
                    @if ($motherLocked)
                        <span class="ms-1 inline-flex items-center rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">Terkunci</span>
                    @endif
                </label>
                @if ($motherLocked)
                    <input type="hidden" name="ibu_status_hidup" value="Meninggal Dunia" />
                    <select id="ibu-status-hidup" disabled class="block h-10 w-full cursor-not-allowed rounded-lg border-0 bg-slate-100 px-3 text-sm text-slate-600 ring-1 ring-inset ring-slate-200">
                        <option value="Meninggal Dunia" selected>Meninggal Dunia</option>
                    </select>
                    <p class="mt-1 text-[11px] text-amber-700">Terkunci otomatis karena status anak: {{ $student->status_anak }}.</p>
                @else
                    <select id="ibu-status-hidup" name="ibu_status_hidup" x-model="statusHidup" class="{{ $inputClass }}">
                        @foreach (\App\Models\Student::STATUS_HIDUP_OPTIONS as $statusOpt)
                            <option value="{{ $statusOpt }}">{{ $statusOpt }}</option>
                        @endforeach
                    </select>
                @endif
                @error('ibu_status_hidup') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div x-show="statusHidup === 'Meninggal Dunia'" x-cloak>
                <label for="ibu-tahun-meninggal" class="mb-1.5 block text-sm font-medium text-slate-800">Meninggal Dunia Tahun</label>
                <input id="ibu-tahun-meninggal" name="ibu_tahun_meninggal" type="number" min="1940" max="{{ now()->format('Y') }}" value="{{ old('ibu_tahun_meninggal', $student->ibu_tahun_meninggal ?? '') }}" placeholder="Contoh: 2020" class="{{ $inputClass }} tabular-nums" />
                @error('ibu_tahun_meninggal') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2 lg:col-span-3">
                <label for="ibu-alamat" class="mb-1.5 block text-sm font-medium text-slate-800">Alamat Rumah Ibu</label>
                <textarea id="ibu-alamat" name="ibu_alamat" rows="2" placeholder="Alamat tempat tinggal ibu saat ini" class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">{{ old('ibu_alamat', $student->ibu_alamat ?? '') }}</textarea>
                @error('ibu_alamat') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <!-- Section C: Keterangan Tentang Wali -->
    <section class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80 sm:p-6">
        <div class="mb-5 border-b border-slate-200 pb-3.5">
            <h2 class="text-base font-semibold text-slate-900">C. Keterangan Tentang Wali <span class="text-xs font-normal text-slate-500">(isi jika tinggal bersama wali)</span></h2>
            <p class="mt-0.5 text-xs text-slate-500">Data identitas, kewarganegaraan, pendidikan, pekerjaan, dan kontak wali siswa.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label for="wali-nama" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Wali</label>
                <input id="wali-nama" name="wali_nama" type="text" maxlength="150" value="{{ old('wali_nama', $student->wali_nama ?? '') }}" placeholder="Nama lengkap wali" class="{{ $inputClass }}" />
                @error('wali_nama') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="wali-nik" class="mb-1.5 flex items-center justify-between text-sm font-medium text-slate-800">
                    <span>NIK Wali</span>
                    <span class="text-[11px] font-normal text-slate-400">16 digit</span>
                </label>
                <input id="wali-nik" name="wali_nik" type="text" inputmode="numeric" maxlength="16" data-digits-limit="16" value="{{ old('wali_nik', $student->wali_nik ?? '') }}" placeholder="Contoh: 321701..." class="{{ $inputClass }} tabular-nums" />
                @error('wali_nik') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="wali-tempat-lahir" class="mb-1.5 block text-sm font-medium text-slate-800">Tempat Lahir</label>
                <input id="wali-tempat-lahir" name="wali_tempat_lahir" type="text" maxlength="100" value="{{ old('wali_tempat_lahir', $student->wali_tempat_lahir ?? '') }}" placeholder="Kota/Kabupaten" class="{{ $inputClass }}" />
                @error('wali_tempat_lahir') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div class="col-span-2">
                    <label for="wali-tanggal-lahir" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal Lahir</label>
                    <input id="wali-tanggal-lahir" name="wali_tanggal_lahir" type="date" min="1930-01-01" max="{{ now()->format('Y-m-d') }}" data-sync-year-target="wali-tahun-lahir" value="{{ old('wali_tanggal_lahir', $student->wali_tanggal_lahir?->format('Y-m-d') ?? '') }}" class="{{ $inputClass }}" />
                    @error('wali_tanggal_lahir') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="wali-tahun-lahir" class="mb-1.5 block text-sm font-medium text-slate-800">Thn Lahir</label>
                    <input id="wali-tahun-lahir" name="wali_tahun_lahir" type="number" min="1930" max="{{ now()->format('Y') }}" value="{{ old('wali_tahun_lahir', $student->wali_tahun_lahir ?? '') }}" placeholder="1980" class="{{ $inputClass }} tabular-nums" />
                    @error('wali_tahun_lahir') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="wali-agama" class="mb-1.5 block text-sm font-medium text-slate-800">Agama</label>
                <select id="wali-agama" name="wali_agama" class="{{ $inputClass }}">
                    <option value="">Pilih agama</option>
                    @foreach (\App\Models\Student::AGAMA_OPTIONS as $agama)
                        <option value="{{ $agama }}" @selected(old('wali_agama', $student->wali_agama ?? '') === $agama)>{{ $agama }}</option>
                    @endforeach
                </select>
                @error('wali_agama') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="wali-kewarganegaraan" class="mb-1.5 block text-sm font-medium text-slate-800">Kewarganegaraan</label>
                <input id="wali-kewarganegaraan" name="wali_kewarganegaraan" type="text" value="{{ old('wali_kewarganegaraan', $student->wali_kewarganegaraan ?? '') }}" placeholder="Indonesia" class="{{ $inputClass }}" />
                @error('wali_kewarganegaraan') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="wali-pendidikan" class="mb-1.5 block text-sm font-medium text-slate-800">Pendidikan</label>
                <select id="wali-pendidikan" name="wali_pendidikan" class="{{ $inputClass }}">
                    <option value="">Pilih pendidikan terakhir</option>
                    @foreach (\App\Models\Student::PENDIDIKAN_OPTIONS as $pendidikan)
                        <option value="{{ $pendidikan }}" @selected(old('wali_pendidikan', $student->wali_pendidikan ?? '') === $pendidikan)>{{ $pendidikan }}</option>
                    @endforeach
                </select>
                @error('wali_pendidikan') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="wali-pekerjaan" class="mb-1.5 block text-sm font-medium text-slate-800">Pekerjaan</label>
                <input id="wali-pekerjaan" name="wali_pekerjaan" type="text" value="{{ old('wali_pekerjaan', $student->wali_pekerjaan ?? '') }}" placeholder="Pekerjaan wali" class="{{ $inputClass }}" />
                @error('wali_pekerjaan') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="wali-penghasilan" class="mb-1.5 block text-sm font-medium text-slate-800">Penghasilan per Bulan</label>
                <select id="wali-penghasilan" name="wali_penghasilan_per_bulan" class="{{ $inputClass }}">
                    <option value="">Pilih rentang penghasilan</option>
                    @foreach (\App\Models\Student::PENGHASILAN_OPTIONS as $penghasilan)
                        <option value="{{ $penghasilan }}" @selected(old('wali_penghasilan_per_bulan', $student->wali_penghasilan_per_bulan ?? '') === $penghasilan)>{{ $penghasilan }}</option>
                    @endforeach
                </select>
                @error('wali_penghasilan_per_bulan') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="wali-no-wa" class="mb-1.5 block text-sm font-medium text-slate-800">Nomor WA / HP</label>
                <input id="wali-no-wa" name="wali_no_wa" type="text" value="{{ old('wali_no_wa', $student->wali_no_wa ?? '') }}" placeholder="08xxxxxxxxxx" class="{{ $inputClass }} tabular-nums" />
                @error('wali_no_wa') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2 lg:col-span-3">
                <label for="wali-alamat" class="mb-1.5 block text-sm font-medium text-slate-800">Alamat Rumah Wali</label>
                <textarea id="wali-alamat" name="wali_alamat" rows="2" placeholder="Alamat tempat tinggal wali saat ini" class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">{{ old('wali_alamat', $student->wali_alamat ?? '') }}</textarea>
                @error('wali_alamat') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <div class="flex flex-wrap items-center justify-end gap-2.5">
        <button
            type="submit"
            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
        >
            Simpan Data Orang Tua &amp; Wali
        </button>
    </div>
</div>

<script>
    (function () {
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

        document.querySelectorAll('input[data-sync-year-target]').forEach(function (dateEl) {
            const targetId = dateEl.getAttribute('data-sync-year-target');
            const yearInput = targetId ? document.getElementById(targetId) : null;
            dateEl.addEventListener('change', function () {
                if (yearInput && !yearInput.value && dateEl.value && dateEl.value.length >= 4) {
                    yearInput.value = dateEl.value.slice(0, 4);
                }
            });
        });

        const parentForm = document.getElementById('ayah-nama')?.closest('form');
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
