<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\StudentDocumentSubmission;
use App\Models\User;
use App\Support\AvatarImageHelper;
use App\Support\StudentSpreadsheetHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentDataService
{
    public const DEFAULT_FALLBACK_PASSWORD = 'Password123';

    public static function loginEmailDomain(): string
    {
        return (string) config('school.email_domain', 'smpn3cipatat.sch.id');
    }

    public static function buildLoginEmail(string $nisn): string
    {
        return strtolower(trim($nisn)).'@'.self::loginEmailDomain();
    }

    public static function resolvePasswordFromBirthDate(mixed $birthDate): string
    {
        $minDate = '1995-01-01';
        $maxDate = now()->format('Y-m-d');

        if ($birthDate instanceof \DateTimeInterface) {
            $ymd = $birthDate->format('Y-m-d');

            return ($ymd >= $minDate && $ymd <= $maxDate)
                ? $birthDate->format('dmY')
                : self::DEFAULT_FALLBACK_PASSWORD;
        }

        if (! is_string($birthDate)) {
            return self::DEFAULT_FALLBACK_PASSWORD;
        }

        $trimmed = trim($birthDate);
        if ($trimmed === '') {
            return self::DEFAULT_FALLBACK_PASSWORD;
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'] as $format) {
            try {
                $parsed = Carbon::createFromFormat('!'.$format, $trimmed);
                if ($parsed !== false && $parsed->format($format) === $trimmed) {
                    $ymd = $parsed->format('Y-m-d');

                    return ($ymd >= $minDate && $ymd <= $maxDate)
                        ? $parsed->format('dmY')
                        : self::DEFAULT_FALLBACK_PASSWORD;
                }
            } catch (\Throwable) {
                // Try next format.
            }
        }

        return self::DEFAULT_FALLBACK_PASSWORD;
    }
    /**
     * Validate and save Halaman 1: Data Pribadi, Tempat Tinggal, Kesehatan, dan Bantuan KIP/PIP.
     *
     * @return array<string, mixed>
     */
    public function validateDataSection(Request $request, ?Student $student = null, bool $allowUserLink = false): array
    {
        $this->sanitizeRequestInputs(
            $request,
            ['nisn', 'nik', 'no_kk', 'rt', 'rw', 'kode_pos'],
            ['email']
        );

        $rules = [
            'nisn' => ['nullable', 'digits:10', Rule::unique('students', 'nisn')->ignore($student?->id)],
            'nik' => ['nullable', 'digits:16', Rule::unique('students', 'nik')->ignore($student?->id)],
            'no_kk' => ['nullable', 'digits:16'],
            'no_registrasi_akta_lahir' => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9.\-\/\s]+$/'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
            'nama' => ['required', 'string', 'min:2', 'max:150', 'regex:/^[\pL\pN\s.\'\-,()]+$/u'],
            'nama_panggilan' => ['nullable', 'string', 'max:80', 'regex:/^[\pL\pN\s.\'\-,()]+$/u'],
            'jenis_kelamin' => ['nullable', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'after_or_equal:1995-01-01', 'before_or_equal:today'],
            'agama' => ['nullable', Rule::in(Student::AGAMA_OPTIONS)],
            'kewarganegaraan' => ['nullable', 'string', 'max:60'],
            'anak_ke' => ['nullable', 'integer', 'min:1', 'max:20'],
            'jumlah_saudara_kandung' => ['nullable', 'integer', 'min:0', 'max:20'],
            'jumlah_saudara_tiri' => ['nullable', 'integer', 'min:0', 'max:20'],
            'jumlah_saudara_angkat' => ['nullable', 'integer', 'min:0', 'max:20'],
            'status_anak' => ['nullable', Rule::in(Student::STATUS_ANAK_OPTIONS)],
            'bahasa_sehari_hari' => ['nullable', 'string', 'max:80'],

            'alamat' => ['nullable', 'string', 'max:500'],
            'rt' => ['nullable', 'string', 'regex:/^[0-9]{1,3}$/'],
            'rw' => ['nullable', 'string', 'regex:/^[0-9]{1,3}$/'],
            'dusun' => ['nullable', 'string', 'max:100'],
            'kelurahan' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'digits:5'],
            'no_telepon' => ['nullable', 'string', 'min:8', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'tinggal_dengan' => ['nullable', Rule::in(Student::TINGGAL_DENGAN_OPTIONS)],
            'alat_transportasi' => ['nullable', Rule::in(Student::ALAT_TRANSPORTASI_OPTIONS)],
            'jarak_ke_sekolah_km' => ['nullable', 'numeric', 'min:0', 'max:200'],

            'golongan_darah' => ['nullable', Rule::in(Student::GOLONGAN_DARAH_OPTIONS)],
            'penyakit_pernah_diderita' => ['nullable', 'string', 'max:500'],
            'kelainan_jasmani' => ['nullable', 'string', 'max:500'],
            'tinggi_badan_cm' => ['nullable', 'numeric', 'min:70', 'max:230'],
            'berat_badan_kg' => ['nullable', 'numeric', 'min:15', 'max:200'],
            'lingkar_kepala_cm' => ['nullable', 'numeric', 'min:30', 'max:80'],

            'penerima_kip' => ['nullable', 'boolean'],
            'nomor_kip' => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9.\-\/\s]+$/'],
            'nama_di_kip' => ['nullable', 'string', 'max:150', 'regex:/^[\pL\pN\s.\'\-,()]+$/u'],
            'layak_pip' => ['nullable', 'boolean'],
            'alasan_layak_pip' => ['nullable', 'string', 'max:255'],
            'bank' => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9.\-\/\s&()]+$/'],
            'nomor_rekening_bank' => ['nullable', 'string', 'min:5', 'max:40', 'regex:/^[0-9\-\s]+$/'],
            'rekening_atas_nama' => ['nullable', 'string', 'max:150', 'regex:/^[\pL\pN\s.\'\-,()]+$/u'],
        ];

        if ($allowUserLink) {
            $rules['nisn'] = [
                'required',
                'digits:10',
                Rule::unique('students', 'nisn')->ignore($student?->id),
                function (string $attribute, mixed $value, \Closure $fail) use ($student): void {
                    $loginEmail = self::buildLoginEmail((string) $value);
                    $conflictUser = User::query()
                        ->where('email', $loginEmail)
                        ->when($student?->user_id, fn ($q) => $q->where('id', '!=', $student->user_id))
                        ->first();

                    if ($conflictUser && ($conflictUser->role !== User::ROLE_SISWA || $conflictUser->student()->withoutGlobalScopes()->exists())) {
                        $fail('Email login '.$loginEmail.' sudah digunakan oleh pengguna lain.');
                    }
                },
            ];
            $rules['nipd'] = ['nullable', 'string', 'min:4', 'max:30', 'regex:/^[A-Za-z0-9.\-\/]+$/', Rule::unique('students', 'nipd')->ignore($student?->id)];
            $rules['kelas_id'] = ['nullable', 'integer', 'exists:kelas,id'];
        }

        $validated = $request->validate($rules, $this->studentValidationMessages());

        unset($validated['avatar'], $validated['remove_avatar']);

        if (array_key_exists('nama', $validated)) {
            $validated['nama'] = trim((string) $validated['nama']);
        }

        $validated['penerima_kip'] = (bool) ($validated['penerima_kip'] ?? false);
        if (! $validated['penerima_kip']) {
            $validated['nomor_kip'] = null;
            $validated['nama_di_kip'] = null;
        }

        $validated['layak_pip'] = (bool) ($validated['layak_pip'] ?? false);
        if (! $validated['layak_pip']) {
            $validated['alasan_layak_pip'] = null;
        }

        if ($request->hasFile('avatar')) {
            if ($student?->avatar) {
                AvatarImageHelper::deleteAvatarWithThumb($student->avatar);
            }
            $validated['avatar'] = $request->file('avatar')->store('avatars/students', 'public');
            AvatarImageHelper::ensureThumbnail($validated['avatar']);
        } elseif ($student && $request->boolean('remove_avatar') && $student->avatar) {
            AvatarImageHelper::deleteAvatarWithThumb($student->avatar);
            $validated['avatar'] = null;
        }

        $statusAnak = $validated['status_anak'] ?? null;
        if (in_array($statusAnak, ['Yatim', 'Yatim Piatu'], true)) {
            $validated['ayah_status_hidup'] = 'Meninggal Dunia';
        }
        if (in_array($statusAnak, ['Piatu', 'Yatim Piatu'], true)) {
            $validated['ibu_status_hidup'] = 'Meninggal Dunia';
        }

        return $validated;
    }

    /**
     * Create a student profile along with its linked siswa user account.
     *
     * @param  array<string, mixed>  $validated
     */
    public function createStudentWithUser(array $validated): Student
    {
        return DB::transaction(function () use ($validated): Student {
            $nama = trim((string) ($validated['nama'] ?? ''));
            $nisn = trim((string) ($validated['nisn'] ?? ''));
            unset($validated['nama'], $validated['user_id']);

            $loginEmail = self::buildLoginEmail($nisn);
            $rawPassword = self::resolvePasswordFromBirthDate($validated['tanggal_lahir'] ?? null);

            $user = $this->upsertSiswaUser($loginEmail, $nama, $rawPassword);

            $validated['user_id'] = $user->id;
            $student = Student::create($validated);
            $student->setRelation('user', $user);

            return $student;
        });
    }

    /**
     * Update a student profile and synchronize its linked user record (name, email, role, password).
     *
     * @param  array<string, mixed>  $validated
     */
    public function updateStudentWithUser(Student $student, array $validated, bool $syncLoginCredentials = true): Student
    {
        return DB::transaction(function () use ($student, $validated, $syncLoginCredentials): Student {
            $nama = trim((string) ($validated['nama'] ?? $student->nama));
            unset($validated['nama'], $validated['user_id']);

            $user = $student->user;

            if ($syncLoginCredentials) {
                $nisn = trim((string) ($validated['nisn'] ?? $student->nisn ?? ''));
                $loginEmail = self::buildLoginEmail($nisn);
                $rawPassword = self::resolvePasswordFromBirthDate($validated['tanggal_lahir'] ?? null);

                if ($user) {
                    $user->update([
                        'name' => $nama,
                        'email' => $loginEmail,
                        'role' => User::ROLE_SISWA,
                        'password' => Hash::make($rawPassword),
                        'password_plain' => $rawPassword,
                    ]);
                } else {
                    $user = $this->upsertSiswaUser($loginEmail, $nama, $rawPassword);
                    $validated['user_id'] = $user->id;
                }
            } elseif ($user && $nama !== '') {
                $user->update(['name' => $nama]);
            }

            $student->update($validated);

            if ($user) {
                $student->setRelation('user', $user->fresh());
            }

            return $student;
        });
    }

    private function upsertSiswaUser(string $loginEmail, string $nama, string $rawPassword): User
    {
        $existingUnlinkedUser = User::query()
            ->where('email', $loginEmail)
            ->where('role', User::ROLE_SISWA)
            ->whereDoesntHave('student', fn ($query) => $query->withoutGlobalScopes())
            ->first();

        if ($existingUnlinkedUser) {
            $existingUnlinkedUser->update([
                'name' => $nama,
                'password' => Hash::make($rawPassword),
                'password_plain' => $rawPassword,
                'email_verified_at' => $existingUnlinkedUser->email_verified_at ?? now(),
            ]);

            return $existingUnlinkedUser;
        }

        return User::create([
            'name' => $nama,
            'email' => $loginEmail,
            'role' => User::ROLE_SISWA,
            'password' => Hash::make($rawPassword),
            'password_plain' => $rawPassword,
            'email_verified_at' => now(),
        ]);
    }

    /**
     * Validate and save Halaman 2: Keterangan Ayah Kandung, Ibu Kandung, dan Wali.
     *
     * @return array<string, mixed>
     */
    public function validateParentsSection(Request $request, ?Student $student = null): array
    {
        $this->sanitizeRequestInputs($request, ['ayah_nik', 'ibu_nik', 'wali_nik']);
        $maxYear = (int) now()->format('Y');

        $validated = $request->validate([
            'ayah_nama' => ['nullable', 'string', 'min:2', 'max:150', 'regex:/^[\pL\pN\s.\'\-,()]+$/u'],
            'ayah_nik' => ['nullable', 'digits:16'],
            'ayah_tempat_lahir' => ['nullable', 'string', 'max:100'],
            'ayah_tanggal_lahir' => ['nullable', 'date', 'after_or_equal:1930-01-01', 'before_or_equal:today'],
            'ayah_tahun_lahir' => ['nullable', 'integer', 'min:1930', 'max:'.$maxYear],
            'ayah_agama' => ['nullable', Rule::in(Student::AGAMA_OPTIONS)],
            'ayah_pendidikan' => ['nullable', Rule::in(Student::PENDIDIKAN_OPTIONS)],
            'ayah_pekerjaan' => ['nullable', 'string', 'max:100'],
            'ayah_penghasilan_per_bulan' => ['nullable', Rule::in(Student::PENGHASILAN_OPTIONS)],
            'ayah_alamat' => ['nullable', 'string', 'max:500'],
            'ayah_no_wa' => ['nullable', 'string', 'min:8', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'ayah_status_hidup' => ['nullable', Rule::in(Student::STATUS_HIDUP_OPTIONS)],
            'ayah_tahun_meninggal' => ['nullable', 'integer', 'min:1950', 'max:'.$maxYear],

            'ibu_nama' => ['nullable', 'string', 'min:2', 'max:150', 'regex:/^[\pL\pN\s.\'\-,()]+$/u'],
            'ibu_nik' => ['nullable', 'digits:16'],
            'ibu_tempat_lahir' => ['nullable', 'string', 'max:100'],
            'ibu_tanggal_lahir' => ['nullable', 'date', 'after_or_equal:1930-01-01', 'before_or_equal:today'],
            'ibu_tahun_lahir' => ['nullable', 'integer', 'min:1930', 'max:'.$maxYear],
            'ibu_agama' => ['nullable', Rule::in(Student::AGAMA_OPTIONS)],
            'ibu_pendidikan' => ['nullable', Rule::in(Student::PENDIDIKAN_OPTIONS)],
            'ibu_pekerjaan' => ['nullable', 'string', 'max:100'],
            'ibu_penghasilan_per_bulan' => ['nullable', Rule::in(Student::PENGHASILAN_OPTIONS)],
            'ibu_alamat' => ['nullable', 'string', 'max:500'],
            'ibu_no_wa' => ['nullable', 'string', 'min:8', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'ibu_status_hidup' => ['nullable', Rule::in(Student::STATUS_HIDUP_OPTIONS)],
            'ibu_tahun_meninggal' => ['nullable', 'integer', 'min:1950', 'max:'.$maxYear],

            'wali_nama' => ['nullable', 'string', 'min:2', 'max:150', 'regex:/^[\pL\pN\s.\'\-,()]+$/u'],
            'wali_nik' => ['nullable', 'digits:16'],
            'wali_tempat_lahir' => ['nullable', 'string', 'max:100'],
            'wali_tanggal_lahir' => ['nullable', 'date', 'after_or_equal:1930-01-01', 'before_or_equal:today'],
            'wali_tahun_lahir' => ['nullable', 'integer', 'min:1930', 'max:'.$maxYear],
            'wali_agama' => ['nullable', Rule::in(Student::AGAMA_OPTIONS)],
            'wali_kewarganegaraan' => ['nullable', 'string', 'max:60'],
            'wali_pendidikan' => ['nullable', Rule::in(Student::PENDIDIKAN_OPTIONS)],
            'wali_pekerjaan' => ['nullable', 'string', 'max:100'],
            'wali_penghasilan_per_bulan' => ['nullable', Rule::in(Student::PENGHASILAN_OPTIONS)],
            'wali_alamat' => ['nullable', 'string', 'max:500'],
            'wali_no_wa' => ['nullable', 'string', 'min:8', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
        ], $this->studentValidationMessages());

        foreach (['ayah', 'ibu', 'wali'] as $prefix) {
            if (! empty($validated[$prefix.'_tanggal_lahir']) && empty($validated[$prefix.'_tahun_lahir'])) {
                $validated[$prefix.'_tahun_lahir'] = (int) date('Y', strtotime((string) $validated[$prefix.'_tanggal_lahir']));
            }
        }

        if ($student?->isFatherStatusLocked()) {
            $validated['ayah_status_hidup'] = 'Meninggal Dunia';
        }
        if ($student?->isMotherStatusLocked()) {
            $validated['ibu_status_hidup'] = 'Meninggal Dunia';
        }

        if (($validated['ayah_status_hidup'] ?? null) !== 'Meninggal Dunia') {
            $validated['ayah_tahun_meninggal'] = null;
        }
        if (($validated['ibu_status_hidup'] ?? null) !== 'Meninggal Dunia') {
            $validated['ibu_tahun_meninggal'] = null;
        }

        return $validated;
    }

    /**
     * Generate a unique NIPD using format {2-digit year}{NPSN}{3-digit sequence}, e.g. 2601234001.
     */
    public function generateNipd(Student $student): string
    {
        return DB::transaction(function () use ($student): string {
            $year = now()->format('y');
            $npsn = (string) config('school.npsn', '01234');
            $prefix = $year.$npsn;
            $prefixLength = strlen($prefix);

            $existingNipds = Student::query()
                ->withoutGlobalScopes()
                ->where('nipd', 'like', $prefix.'%')
                ->lockForUpdate()
                ->pluck('nipd');

            $maxSequence = 0;
            foreach ($existingNipds as $nipd) {
                $suffix = substr((string) $nipd, $prefixLength);
                if ($suffix !== '' && ctype_digit($suffix)) {
                    $maxSequence = max($maxSequence, (int) $suffix);
                }
            }

            $nextSequence = $maxSequence + 1;
            do {
                $candidate = $prefix.str_pad((string) $nextSequence, 3, '0', STR_PAD_LEFT);
                $nextSequence++;
            } while (Student::query()->withoutGlobalScopes()->where('nipd', $candidate)->exists());

            $student->update(['nipd' => $candidate]);

            return $candidate;
        });
    }

    /**
     * Validate and save Halaman 3: Riwayat Pendidikan.
     *
     * @return array<string, mixed>
     */
    public function validateEducationSection(Request $request): array
    {
        $this->sanitizeRequestInputs($request);
        $maxReceivedDate = now()->addYear()->format('Y-m-d');

        return $request->validate([
            'tamatan_sd_mi' => ['nullable', 'string', 'max:150', 'regex:/^[\pL\pN\s.\'\-,()\/]+$/u'],
            'tanggal_lulus_sd' => ['nullable', 'date', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
            'nomor_sttb' => ['nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9.\-\/\s]+$/'],
            'lama_belajar' => ['nullable', 'string', 'max:40'],
            'pindahan_dari_sekolah' => ['nullable', 'string', 'max:150', 'regex:/^[\pL\pN\s.\'\-,()\/]+$/u'],
            'alasan_pindahan' => ['nullable', 'string', 'max:500'],
            'kelas_id' => ['nullable', 'integer', 'exists:kelas,id'],
            'tanggal_diterima' => ['nullable', 'date', 'after_or_equal:2010-01-01', 'before_or_equal:'.$maxReceivedDate],
        ], $this->studentValidationMessages());
    }

    /**
     * Validate and save Halaman 4: Kegemaran & Prestasi.
     *
     * @return array<string, mixed>
     */
    public function validateHobbiesSection(Request $request): array
    {
        $this->sanitizeRequestInputs($request);

        return $request->validate([
            'kegemaran_kesenian' => ['nullable', 'string', 'max:500'],
            'kegemaran_olahraga' => ['nullable', 'string', 'max:500'],
            'prestasi_1' => ['nullable', 'string', 'max:200'],
            'prestasi_2' => ['nullable', 'string', 'max:200'],
            'prestasi_3' => ['nullable', 'string', 'max:200'],
        ], $this->studentValidationMessages());
    }

    /**
     * Strip invisible control bytes and normalize spacing/identifiers on request inputs before validation.
     *
     * @param  list<string>  $digitFields
     * @param  list<string>  $lowerFields
     */
    private function sanitizeRequestInputs(Request $request, array $digitFields = [], array $lowerFields = []): void
    {
        $cleaned = [];
        foreach ($request->all() as $key => $value) {
            if (! is_string($value)) {
                continue;
            }

            // Remove ASCII control characters (except newlines/tabs) to neutralize null-byte or control injection.
            $sanitized = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
            $sanitized = trim($sanitized);

            if (in_array($key, $digitFields, true)) {
                $sanitized = preg_replace('/[\s\-]+/', '', $sanitized) ?? '';
            } elseif (in_array($key, $lowerFields, true)) {
                $sanitized = strtolower($sanitized);
            }

            $cleaned[$key] = $sanitized !== '' ? $sanitized : null;
        }

        if ($cleaned !== []) {
            $request->merge($cleaned);
        }
    }

    /**
     * Clear, user-friendly Indonesian validation messages for student biodata bounds and formats.
     *
     * @return array<string, string>
     */
    private function studentValidationMessages(): array
    {
        return [
            'nisn.required' => 'NISN wajib diisi.',
            'nisn.digits' => 'NISN harus terdiri dari tepat 10 digit angka.',
            'nisn.unique' => 'NISN sudah terdaftar pada siswa lain.',
            'nik.digits' => 'NIK siswa harus terdiri dari tepat 16 digit angka.',
            'nik.unique' => 'NIK sudah terdaftar pada siswa lain.',
            'no_kk.digits' => 'Nomor KK harus terdiri dari tepat 16 digit angka.',
            'no_registrasi_akta_lahir.regex' => 'No. Registrasi Akta Lahir hanya boleh berisi huruf, angka, titik, garis miring, atau tanda hubung.',
            'nipd.regex' => 'NIPD hanya boleh berisi huruf, angka, titik, tanda hubung, atau garis miring.',
            'nipd.unique' => 'NIPD sudah digunakan pada siswa lain.',
            'nama.min' => 'Nama lengkap minimal 2 karakter.',
            'nama.regex' => 'Nama lengkap mengandung karakter yang tidak diizinkan.',
            'nama_panggilan.regex' => 'Nama panggilan mengandung karakter yang tidak diizinkan.',
            'tanggal_lahir.after_or_equal' => 'Tanggal lahir siswa tidak wajar (minimal tahun 1995).',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'rt.regex' => 'RT harus berupa 1 sampai 3 digit angka.',
            'rw.regex' => 'RW harus berupa 1 sampai 3 digit angka.',
            'kode_pos.digits' => 'Kode Pos harus terdiri dari tepat 5 digit angka.',
            'no_telepon.regex' => 'Nomor Telepon / HP hanya boleh berisi angka, tanda +, -, spasi, atau tanda kurung (8–20 karakter).',
            'no_telepon.min' => 'Nomor Telepon / HP minimal 8 karakter.',
            'email.email' => 'Format alamat E-Mail tidak valid.',
            'jarak_ke_sekolah_km.max' => 'Jarak ke sekolah maksimal 200 km.',
            'tinggi_badan_cm.min' => 'Tinggi badan siswa SMP minimal 70 cm.',
            'tinggi_badan_cm.max' => 'Tinggi badan siswa maksimal 230 cm.',
            'berat_badan_kg.min' => 'Berat badan siswa minimal 15 kg.',
            'berat_badan_kg.max' => 'Berat badan siswa maksimal 200 kg.',
            'lingkar_kepala_cm.min' => 'Lingkar kepala minimal 30 cm.',
            'lingkar_kepala_cm.max' => 'Lingkar kepala maksimal 80 cm.',
            'nomor_rekening_bank.regex' => 'Nomor rekening bank hanya boleh berisi angka, spasi, atau tanda hubung (minimal 5 digit).',
            'ayah_nik.digits' => 'NIK Ayah harus terdiri dari tepat 16 digit angka.',
            'ibu_nik.digits' => 'NIK Ibu harus terdiri dari tepat 16 digit angka.',
            'wali_nik.digits' => 'NIK Wali harus terdiri dari tepat 16 digit angka.',
            'ayah_no_wa.regex' => 'Nomor WA Ayah tidak valid (8–20 karakter angka/simbol telepon).',
            'ibu_no_wa.regex' => 'Nomor WA Ibu tidak valid (8–20 karakter angka/simbol telepon).',
            'wali_no_wa.regex' => 'Nomor WA Wali tidak valid (8–20 karakter angka/simbol telepon).',
            'ayah_tahun_lahir.min' => 'Tahun lahir Ayah minimal 1930.',
            'ibu_tahun_lahir.min' => 'Tahun lahir Ibu minimal 1930.',
            'wali_tahun_lahir.min' => 'Tahun lahir Wali minimal 1930.',
            'tanggal_lulus_sd.after_or_equal' => 'Tanggal lulus SD/MI tidak wajar (minimal tahun 2000).',
            'tanggal_diterima.after_or_equal' => 'Tanggal diterima tidak wajar (minimal tahun 2010).',
        ];
    }

    /**
     * Load document types and the student's current submissions in two optimized queries.
     *
     * @return array{
     *     documentTypes: \Illuminate\Database\Eloquent\Collection<int, StudentDocument>,
     *     submissionsByDocId: \Illuminate\Support\Collection<int, StudentDocumentSubmission>,
     *     requiredTotal: int,
     *     requiredUploadedCount: int,
     *     totalUploadedCount: int,
     * }
     */
    public function documentWorkspaceData(Student $student): array
    {
        $documentTypes = StudentDocument::query()
            ->select(['id', 'name', 'description', 'max_size_mb', 'is_required'])
            ->orderByDesc('is_required')
            ->orderBy('name')
            ->get();

        $submissionsByDocId = StudentDocumentSubmission::query()
            ->where(function ($query) use ($student) {
                $query->where('student_id', $student->id);
                if ($student->user_id) {
                    $query->orWhere('user_id', $student->user_id);
                }
            })
            ->get()
            ->keyBy('student_document_id');

        $requiredDocs = $documentTypes->where('is_required', true);
        $requiredUploadedCount = $requiredDocs
            ->filter(fn (StudentDocument $doc) => $submissionsByDocId->has($doc->id))
            ->count();

        return [
            'documentTypes' => $documentTypes,
            'submissionsByDocId' => $submissionsByDocId,
            'requiredTotal' => $requiredDocs->count(),
            'requiredUploadedCount' => $requiredUploadedCount,
            'totalUploadedCount' => $submissionsByDocId->count(),
        ];
    }

    /**
     * Validate and store/replace a student document submission against its configured MB limit.
     */
    public function uploadDocument(Request $request, Student $student): StudentDocumentSubmission
    {
        $docSelection = $request->validate([
            'student_document_id' => ['required', 'integer', 'exists:student_documents,id'],
        ]);

        $documentType = StudentDocument::findOrFail($docSelection['student_document_id']);
        $maxKilobytes = max(1, (int) round((float) $documentType->max_size_mb * 1024));

        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:'.$maxKilobytes],
        ], [
            'file.required' => 'Silakan pilih file berkas terlebih dahulu.',
            'file.mimes' => 'Format file harus berupa PDF, JPG, JPEG, PNG, atau WebP.',
            'file.max' => 'Ukuran file melebihi batas maksimal '.$documentType->formattedMaxSize().' untuk berkas '.$documentType->name.'.',
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('file');

        $existing = StudentDocumentSubmission::query()
            ->where('student_document_id', $documentType->id)
            ->where(function ($query) use ($student) {
                $query->where('student_id', $student->id);
                if ($student->user_id) {
                    $query->orWhere('user_id', $student->user_id);
                }
            })
            ->first();

        if ($existing && $existing->file_path) {
            Storage::disk('local')->delete($existing->file_path);
        }

        $storedPath = $file->store('student-documents/'.$student->id, 'local');
        $sizeKb = max(1, (int) ceil(($file->getSize() ?? 0) / 1024));

        $payload = [
            'student_document_id' => $documentType->id,
            'student_id' => $student->id,
            'user_id' => $student->user_id,
            'file_path' => $storedPath,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType() ?: $file->getMimeType(),
            'file_size_kb' => $sizeKb,
            'submitted_at' => now(),
        ];

        if ($existing) {
            $existing->update($payload);

            return $existing;
        }

        return StudentDocumentSubmission::create($payload);
    }

    /**
     * Delete a student document submission and its stored file.
     */
    public function deleteSubmission(StudentDocumentSubmission $submission): void
    {
        if ($submission->file_path) {
            Storage::disk('local')->delete($submission->file_path);
        }

        $submission->delete();
    }

    /**
     * Delete all stored document files for a student prior to deleting the student record.
     */
    public function purgeStudentFiles(Student $student): void
    {
        if ($student->avatar) {
            AvatarImageHelper::deleteAvatarWithThumb($student->avatar);
        }

        $paths = $student->submissions()
            ->whereNotNull('file_path')
            ->pluck('file_path')
            ->all();

        if ($paths !== []) {
            Storage::disk('local')->delete($paths);
        }
    }

    /**
     * Delete all stored avatars and document files across all students in chunks.
     */
    public function purgeAllStudentFiles(): void
    {
        Student::query()
            ->whereNotNull('avatar')
            ->select(['id', 'avatar'])
            ->chunkById(200, function ($students) {
                foreach ($students as $student) {
                    AvatarImageHelper::deleteAvatarWithThumb($student->avatar);
                }
            });

        StudentDocumentSubmission::query()
            ->whereNotNull('student_id')
            ->whereNotNull('file_path')
            ->select(['id', 'file_path'])
            ->chunkById(200, function ($submissions) {
                $paths = $submissions->pluck('file_path')->all();
                if ($paths !== []) {
                    Storage::disk('local')->delete($paths);
                }
            });
    }

    /**
     * Stream an uploaded student document file for inline preview or download.
     */
    public function streamSubmissionFile(StudentDocumentSubmission $submission, bool $download = false): StreamedResponse
    {
        if (! $submission->file_path || ! Storage::disk('local')->exists($submission->file_path)) {
            abort(404, 'File berkas tidak ditemukan.');
        }

        $filename = $submission->original_name ?: basename($submission->file_path);
        $disposition = $download ? 'attachment' : 'inline';

        return Storage::disk('local')->response($submission->file_path, $filename, [
            'Content-Type' => $submission->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => $disposition.'; filename="'.addslashes($filename).'"',
        ]);
    }

    /**
     * Resolve or create the student profile linked to a logged-in siswa user.
     */
    public function resolveForUser(User $user): Student
    {
        $student = Student::query()->withoutGlobalScopes()->firstOrCreate(
            ['user_id' => $user->id],
            ['kewarganegaraan' => 'Indonesia']
        );
        $student->setRelation('user', $user);

        return $student;
    }

    /**
     * Stream and bulk-import students from XLSX or CSV in 250-row chunks (non-interactive fallback).
     *
     * @return array{
     *     created: int,
     *     updated: int,
     *     skipped: int,
     *     error_rows: list<array<string, mixed>>,
     *     warnings: list<string>
     * }
     */
    public function importStudents(string $filePath, string $extension, int $chunkSize = 250): array
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(120);
        }

        $baseTemplate = $this->buildImportBaseTemplate();
        $connection = DB::connection();
        $wasLogging = $connection->logging();
        $connection->disableQueryLog();

        $createdCount = 0;
        $skippedCount = 0;
        $errorRows = [];
        $warnings = [];

        try {
            DB::transaction(function () use ($filePath, $extension, $chunkSize, $baseTemplate, &$createdCount, &$skippedCount, &$errorRows, &$warnings) {
                $summary = $this->streamNormalizedChunks($filePath, $extension, $chunkSize, function (array $chunk) use ($baseTemplate, &$createdCount, &$skippedCount, &$errorRows) {
                    [$inserted, $skipped, $chunkErrors] = $this->flushNonInteractiveImportChunk($chunk, $baseTemplate);
                    $createdCount += $inserted;
                    $skippedCount += $skipped;
                    array_push($errorRows, ...$chunkErrors);
                });
                $errorRows = array_merge($summary['error_rows'], $errorRows);
                $warnings = $summary['warnings'];
            });
        } finally {
            if ($wasLogging) {
                $connection->enableQueryLog();
            }
        }

        return [
            'created' => $createdCount,
            'updated' => 0,
            'skipped' => $skippedCount,
            'error_rows' => $errorRows,
            'warnings' => $warnings,
        ];
    }

    /**
     * Parse and stage an uploaded XLSX/CSV file into disk chunks for real-time interactive AJAX import.
     *
     * @return array{
     *     token: string,
     *     total_rows: int,
     *     total_chunks: int,
     *     chunk_size: int,
     *     errors_count: int,
     *     error_rows: list<array<string, mixed>>,
     *     warnings: list<string>
     * }
     */
    public function prepareChunkedImport(string $filePath, string $extension, int $userId, int $chunkSize = 200): array
    {
        $this->pruneStaleImportJobs();

        $token = (string) Str::uuid();
        $baseDir = 'imports/students/'.$token;
        $disk = Storage::disk('local');
        $chunkIndex = 0;

        try {
            $summary = $this->streamNormalizedChunks($filePath, $extension, $chunkSize, function (array $chunk) use ($disk, $baseDir, &$chunkIndex) {
                $disk->put(
                    $baseDir.'/chunk_'.$chunkIndex.'.json',
                    json_encode($chunk, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                );
                $chunkIndex++;
            });

            if ($summary['total_valid'] > 0) {
                $disk->put(
                    $baseDir.'/manifest.json',
                    json_encode([
                        'user_id' => $userId,
                        'total_rows' => $summary['total_valid'],
                        'chunk_size' => $chunkSize,
                        'total_chunks' => $chunkIndex,
                        'offset' => 0,
                        'skip_all_duplicates' => false,
                        'skipped_count' => 0,
                        'success_rows' => [],
                        'error_rows' => $summary['error_rows'],
                        'created_at' => now()->timestamp,
                    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                );
            } else {
                $disk->deleteDirectory($baseDir);
            }
        } catch (\Throwable $e) {
            $disk->deleteDirectory($baseDir);
            throw $e;
        }

        return [
            'token' => $token,
            'total_rows' => $summary['total_valid'],
            'total_chunks' => $chunkIndex,
            'chunk_size' => $chunkSize,
            'errors_count' => count($summary['error_rows']),
            'error_rows' => $summary['error_rows'],
            'warnings' => $summary['warnings'],
        ];
    }

    /**
     * Process a batch of staged rows with live duplicate pause/skip/retry/cancel support.
     *
     * @return array<string, mixed>
     */
    public function processImportChunk(
        string $token,
        int $userId,
        string $resolution = 'none',
        bool $applyToAll = false
    ): array {
        if (! Str::isUuid($token)) {
            throw new InvalidArgumentException('Token sesi import tidak valid.');
        }

        if (! in_array($resolution, ['none', 'skip', 'retry', 'cancel'], true)) {
            throw new InvalidArgumentException('Aksi resolusi import tidak valid.');
        }

        $disk = Storage::disk('local');
        $baseDir = 'imports/students/'.$token;
        $manifestPath = $baseDir.'/manifest.json';

        if (! $disk->exists($manifestPath)) {
            throw new InvalidArgumentException('Sesi import tidak ditemukan atau sudah kedaluwarsa.');
        }

        $manifest = json_decode((string) $disk->get($manifestPath), true);
        if (! is_array($manifest) || (int) ($manifest['user_id'] ?? 0) !== $userId) {
            abort(403, 'Anda tidak memiliki izin untuk memproses sesi import ini.');
        }

        $totalRows = (int) ($manifest['total_rows'] ?? 0);
        $offset = (int) ($manifest['offset'] ?? 0);
        $chunkSize = max(1, (int) ($manifest['chunk_size'] ?? 200));
        $manifest['success_rows'] = is_array($manifest['success_rows'] ?? null) ? $manifest['success_rows'] : [];
        $manifest['error_rows'] = is_array($manifest['error_rows'] ?? null) ? $manifest['error_rows'] : [];
        $manifest['skipped_count'] = (int) ($manifest['skipped_count'] ?? 0);

        if ($resolution === 'cancel') {
            $successRows = $manifest['success_rows'];
            $errorRows = $manifest['error_rows'];
            $disk->deleteDirectory($baseDir);

            return [
                'status' => 'cancelled',
                'done' => true,
                'offset' => $offset,
                'total_rows' => $totalRows,
                'processed' => 0,
                'created' => 0,
                'created_total' => count($successRows),
                'skipped_total' => $manifest['skipped_count'],
                'errors_count' => count($errorRows),
                'success_rows' => $successRows,
                'error_rows' => $errorRows,
            ];
        }

        if ($offset >= $totalRows) {
            $successRows = $manifest['success_rows'];
            $errorRows = $manifest['error_rows'];
            $disk->deleteDirectory($baseDir);

            return [
                'status' => 'done',
                'done' => true,
                'offset' => $offset,
                'total_rows' => $totalRows,
                'processed' => 0,
                'created' => 0,
                'created_total' => count($successRows),
                'skipped_total' => $manifest['skipped_count'],
                'errors_count' => count($errorRows),
                'success_rows' => $successRows,
                'error_rows' => $errorRows,
            ];
        }

        $chunkIndex = intdiv($offset, $chunkSize);
        $startInChunk = $offset % $chunkSize;
        $chunkPath = $baseDir.'/chunk_'.$chunkIndex.'.json';

        if (! $disk->exists($chunkPath)) {
            throw new InvalidArgumentException('Batch data import tidak ditemukan atau sudah diproses.');
        }

        $chunk = json_decode((string) $disk->get($chunkPath), true);
        if (! is_array($chunk)) {
            throw new InvalidArgumentException('Format batch import tidak valid.');
        }

        $slice = array_slice($chunk, $startInChunk);
        $processedInCall = 0;

        if ($resolution === 'skip' && $slice !== []) {
            if ($applyToAll) {
                $manifest['skip_all_duplicates'] = true;
            }
            array_shift($slice);
            $manifest['skipped_count']++;
            $offset++;
            $processedInCall++;

            if ($slice === []) {
                $disk->delete($chunkPath);
                if ($offset >= $totalRows) {
                    $successRows = $manifest['success_rows'];
                    $errorRows = $manifest['error_rows'];
                    $disk->deleteDirectory($baseDir);

                    return [
                        'status' => 'done',
                        'done' => true,
                        'offset' => $offset,
                        'total_rows' => $totalRows,
                        'processed' => $processedInCall,
                        'created' => 0,
                        'created_total' => count($successRows),
                        'skipped_total' => $manifest['skipped_count'],
                        'errors_count' => count($errorRows),
                        'success_rows' => $successRows,
                        'error_rows' => $errorRows,
                    ];
                }

                $manifest['offset'] = $offset;
                $disk->put($manifestPath, json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

                return [
                    'status' => 'processing',
                    'done' => false,
                    'offset' => $offset,
                    'total_rows' => $totalRows,
                    'processed' => $processedInCall,
                    'created' => 0,
                    'created_total' => count($manifest['success_rows']),
                    'skipped_total' => $manifest['skipped_count'],
                    'errors_count' => count($manifest['error_rows']),
                ];
            }
        }

        [$existingByNisn, $existingByNik, $existingByNipd, $conflictingLoginEmails] = $this->lookupExistingStudentIdentifiers($slice);

        $baseTemplate = $this->buildImportBaseTemplate();
        $now = now()->format('Y-m-d H:i:s');
        $pendingInserts = [];
        $pendingKelasNames = [];
        $pendingSuccessRows = [];

        foreach ($slice as $item) {
            $payload = $item['payload'];
            $nisn = (string) $payload['nisn'];
            $nik = (string) $payload['nik'];
            $nipd = isset($payload['nipd']) && $payload['nipd'] !== '' ? (string) $payload['nipd'] : null;
            $loginEmail = self::buildLoginEmail($nisn);

            $conflicts = $this->detectStudentConflicts($nisn, $nik, $existingByNisn, $existingByNik);

            if ($conflicts !== []) {
                if (! empty($manifest['skip_all_duplicates'])) {
                    $manifest['skipped_count']++;
                    $offset++;
                    $processedInCall++;
                    continue;
                }

                if ($pendingInserts !== []) {
                    $this->commitImportInserts($pendingInserts, $pendingKelasNames);
                    $manifest['success_rows'] = array_merge($manifest['success_rows'], $pendingSuccessRows);
                }

                $manifest['offset'] = $offset;
                $disk->put($manifestPath, json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

                return [
                    'status' => 'duplicate',
                    'done' => false,
                    'offset' => $offset,
                    'total_rows' => $totalRows,
                    'processed' => $processedInCall,
                    'created' => count($pendingSuccessRows),
                    'created_total' => count($manifest['success_rows']),
                    'skipped_total' => $manifest['skipped_count'],
                    'errors_count' => count($manifest['error_rows']),
                    'duplicate' => [
                        'row_number' => $item['row_number'],
                        'incoming_nama' => $payload['nama'],
                        'incoming_nisn' => $nisn,
                        'incoming_nik' => $nik,
                        'incoming_tanggal_lahir' => $payload['tanggal_lahir'] ?? null,
                        'conflicts' => $conflicts,
                        'message' => $this->formatDuplicatePopupMessage($conflicts),
                    ],
                ];
            }

            if ($nipd !== null && isset($existingByNipd[$nipd])) {
                $manifest['error_rows'][] = [
                    'row_number' => $item['row_number'],
                    'nisn' => $nisn,
                    'nik' => $nik,
                    'nama' => $payload['nama'],
                    'tanggal_lahir' => $payload['tanggal_lahir'] ?? null,
                    'reason' => 'NIPD '.$nipd.' sudah terdaftar atas nama '.$existingByNipd[$nipd]['nama'],
                ];
                $offset++;
                $processedInCall++;
                continue;
            }

            if (isset($conflictingLoginEmails[$loginEmail])) {
                $manifest['error_rows'][] = [
                    'row_number' => $item['row_number'],
                    'nisn' => $nisn,
                    'nik' => $nik,
                    'nama' => $payload['nama'],
                    'tanggal_lahir' => $payload['tanggal_lahir'] ?? null,
                    'reason' => 'Email login '.$loginEmail.' sudah digunakan oleh pengguna lain ('.$conflictingLoginEmails[$loginEmail].')',
                ];
                $offset++;
                $processedInCall++;
                continue;
            }

            $pendingInserts[] = array_merge($baseTemplate, $payload, [
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $pendingKelasNames[] = (string) ($item['kelas_nama'] ?? '');
            $pendingSuccessRows[] = [
                'row_number' => $item['row_number'],
                'nisn' => $nisn,
                'nik' => $nik,
                'nama' => $payload['nama'],
                'tanggal_lahir' => $payload['tanggal_lahir'] ?? null,
                'kelas' => $item['kelas_nama'] ?? '',
            ];

            $existingByNisn[$nisn] = ['id' => 0, 'nama' => $payload['nama']];
            $existingByNik[$nik] = ['id' => 0, 'nama' => $payload['nama']];
            $conflictingLoginEmails[$loginEmail] = $payload['nama'];
            if ($nipd !== null) {
                $existingByNipd[$nipd] = ['id' => 0, 'nama' => $payload['nama']];
            }

            $offset++;
            $processedInCall++;
        }

        if ($pendingInserts !== []) {
            $this->commitImportInserts($pendingInserts, $pendingKelasNames);
            $manifest['success_rows'] = array_merge($manifest['success_rows'], $pendingSuccessRows);
        }

        $disk->delete($chunkPath);

        $isDone = $offset >= $totalRows;
        if ($isDone) {
            $successRows = $manifest['success_rows'];
            $errorRows = $manifest['error_rows'];
            $disk->deleteDirectory($baseDir);

            return [
                'status' => 'done',
                'done' => true,
                'offset' => $offset,
                'total_rows' => $totalRows,
                'processed' => $processedInCall,
                'created' => count($pendingSuccessRows),
                'created_total' => count($successRows),
                'skipped_total' => $manifest['skipped_count'],
                'errors_count' => count($errorRows),
                'success_rows' => $successRows,
                'error_rows' => $errorRows,
            ];
        }

        $manifest['offset'] = $offset;
        $disk->put($manifestPath, json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return [
            'status' => 'processing',
            'done' => false,
            'offset' => $offset,
            'total_rows' => $totalRows,
            'processed' => $processedInCall,
            'created' => count($pendingSuccessRows),
            'created_total' => count($manifest['success_rows']),
            'skipped_total' => $manifest['skipped_count'],
            'errors_count' => count($manifest['error_rows']),
        ];
    }

    /**
     * Stream, validate required columns (NISN, Nama, NIK, Tanggal Lahir), and pass row chunks to a callback.
     *
     * @param  callable(list<array<string, mixed>>): void  $onChunk
     * @return array{
     *     total_valid: int,
     *     skipped: int,
     *     error_rows: list<array<string, mixed>>,
     *     warnings: list<string>
     * }
     */
    private function streamNormalizedChunks(string $filePath, string $extension, int $chunkSize, callable $onChunk): array
    {
        $iterator = StudentSpreadsheetHelper::iterateRows($filePath, $extension);
        $headerRow = null;
        $headerMapping = [];
        $chunk = [];
        $rowNumber = 0;
        $hasDataRow = false;
        $totalValid = 0;
        $errorRows = [];
        $warnings = [];

        $requiredHeaders = [
            'nisn' => 'NISN (nisn)',
            'nama' => 'Nama (nama)',
            'nik' => 'NIK (nik)',
        ];

        $bestCandidateMapping = [];
        $awaitingSubHeaderCheck = false;

        foreach ($iterator as $row) {
            $rowNumber++;

            if ($headerRow === null) {
                $candidateMapping = StudentSpreadsheetHelper::resolveHeaderMapping($row);

                if (count($candidateMapping) > count($bestCandidateMapping)) {
                    $bestCandidateMapping = $candidateMapping;
                }

                // Auto-skip metadata preamble rows (e.g., "Daftar Peserta Didik", school name, address, download info)
                if (count($candidateMapping) >= 2) {
                    $headerRow = $row;
                    $headerMapping = $candidateMapping;

                    $missingHeaders = [];
                    foreach ($requiredHeaders as $reqKey => $reqLabel) {
                        if (! in_array($reqKey, $headerMapping, true)) {
                            $missingHeaders[] = $reqLabel;
                        }
                    }

                    if ($missingHeaders !== []) {
                        throw new InvalidArgumentException(
                            'Kolom wajib import tidak ditemukan pada baris header: '.implode(', ', $missingHeaders).'.'
                        );
                    }

                    $awaitingSubHeaderCheck = true;
                    continue;
                }

                if ($rowNumber >= 15) {
                    $missingHeaders = [];
                    foreach ($requiredHeaders as $reqKey => $reqLabel) {
                        if (! in_array($reqKey, $bestCandidateMapping, true)) {
                            $missingHeaders[] = $reqLabel;
                        }
                    }

                    throw new InvalidArgumentException(
                        'Kolom wajib import tidak ditemukan pada baris header: '.implode(', ', $missingHeaders).'.'
                    );
                }

                continue;
            }

            if ($awaitingSubHeaderCheck) {
                $awaitingSubHeaderCheck = false;
                if (StudentSpreadsheetHelper::isSubHeaderRow($headerRow, $row)) {
                    $headerMapping = StudentSpreadsheetHelper::resolveHeaderMapping($headerRow, $row);
                    continue;
                }
            }

            $hasDataRow = true;
            $payload = [];
            $rawFields = [
                'nisn' => '',
                'nik' => '',
                'nama' => '',
                'tanggal_lahir' => '',
            ];
            $kelasNamaMatched = '';
            $fallbackTelepon = '';

            foreach ($headerMapping as $colIndex => $fieldKey) {
                $rawValue = $row[$colIndex] ?? null;
                $rawTrimmed = trim((string) $rawValue);

                if (array_key_exists($fieldKey, $rawFields) && $rawFields[$fieldKey] === '') {
                    $rawFields[$fieldKey] = $rawTrimmed;
                }

                if ($fieldKey === '_telepon') {
                    if ($rawTrimmed !== '') {
                        $fallbackTelepon = $rawTrimmed;
                    }
                    continue;
                }

                if ($fieldKey === 'kelas') {
                    $cleanKelasName = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $rawTrimmed) ?? '';
                    $cleanKelasName = trim(preg_replace('/\s+/', ' ', $cleanKelasName) ?? '');
                    if ($cleanKelasName !== '') {
                        $kelasNamaMatched = mb_substr($cleanKelasName, 0, 100);
                    }
                    continue;
                }

                $normalized = StudentSpreadsheetHelper::normalizeFieldValue($fieldKey, $rawValue);
                if ($normalized !== null) {
                    $payload[$fieldKey] = $normalized;
                }
            }

            if (empty($payload['no_telepon']) && $fallbackTelepon !== '') {
                $payload['no_telepon'] = $fallbackTelepon;
            }

            $rowErrors = [];
            if (empty($payload['nisn'])) {
                $rowErrors[] = 'NISN wajib diisi';
            } elseif (! preg_match('/^[0-9]{10}$/', (string) $payload['nisn'])) {
                $rowErrors[] = 'Format NISN harus 10 digit angka';
            }

            if (empty($payload['nama'])) {
                $rowErrors[] = 'Nama Lengkap wajib diisi';
            } elseif (! preg_match('/^[\pL\pN\s.\'\-,()]{2,150}$/u', (string) $payload['nama'])) {
                $rowErrors[] = 'Nama mengandung karakter tidak valid atau terlalu pendek';
            }

            if (empty($payload['nik'])) {
                $rowErrors[] = 'NIK wajib diisi';
            } elseif (! preg_match('/^[0-9]{16}$/', (string) $payload['nik'])) {
                $rowErrors[] = 'Format NIK harus 16 digit angka';
            }

            if ($rawFields['tanggal_lahir'] === '' || empty($payload['tanggal_lahir'])) {
                $payload['tanggal_lahir'] = null;
            } else {
                $dob = (string) $payload['tanggal_lahir'];
                if ($dob < '1995-01-01' || $dob > now()->format('Y-m-d')) {
                    $payload['tanggal_lahir'] = null;
                }
            }

            if ($rowErrors !== []) {
                $errorMessage = implode('; ', $rowErrors);
                $errorRows[] = [
                    'row_number' => $rowNumber,
                    'nisn' => $rawFields['nisn'],
                    'nik' => $rawFields['nik'],
                    'nama' => $rawFields['nama'],
                    'tanggal_lahir' => $rawFields['tanggal_lahir'],
                    'reason' => $errorMessage,
                ];
                if (count($warnings) < 20) {
                    $warnings[] = 'Baris '.$rowNumber.': '.$errorMessage.'.';
                }
                continue;
            }

            $payload = $this->clampOptionalImportPayload($payload);

            if (in_array($payload['status_anak'] ?? null, ['Yatim', 'Yatim Piatu'], true)) {
                $payload['ayah_status_hidup'] = 'Meninggal Dunia';
            }
            if (in_array($payload['status_anak'] ?? null, ['Piatu', 'Yatim Piatu'], true)) {
                $payload['ibu_status_hidup'] = 'Meninggal Dunia';
            }

            $totalValid++;
            $chunk[] = [
                'row_number' => $rowNumber,
                'kelas_nama' => $kelasNamaMatched,
                'payload' => $payload,
            ];

            if (count($chunk) >= $chunkSize) {
                $onChunk($chunk);
                $chunk = [];
            }
        }

        if ($headerRow === null || ! $hasDataRow) {
            throw new InvalidArgumentException('File tidak berisi baris data siswa untuk diimpor.');
        }

        if ($chunk !== []) {
            $onChunk($chunk);
        }

        return [
            'total_valid' => $totalValid,
            'skipped' => count($errorRows),
            'error_rows' => $errorRows,
            'warnings' => $warnings,
        ];
    }

    /**
     * Query existing NISN, NIK, NIPD, and conflicting login emails for a batch of staged rows in minimal DB queries.
     *
     * @param  list<array<string, mixed>>  $slice
     * @return array{
     *     0: array<string, array{id: int, nama: string}>,
     *     1: array<string, array{id: int, nama: string}>,
     *     2: array<string, array{id: int, nama: string}>,
     *     3: array<string, string>
     * }
     */
    private function lookupExistingStudentIdentifiers(array $slice): array
    {
        $payloads = array_column($slice, 'payload');
        $nisns = array_values(array_unique(array_filter(array_column($payloads, 'nisn'))));
        $niks = array_values(array_unique(array_filter(array_column($payloads, 'nik'))));
        $nipds = array_values(array_unique(array_filter(array_column($payloads, 'nipd'))));

        $existingByNisn = [];
        $existingByNik = [];
        $existingByNipd = [];

        if ($nisns !== [] || $niks !== [] || $nipds !== []) {
            $existingRows = Student::query()
                ->withoutGlobalScopes()
                ->with('user:id,name')
                ->select(['id', 'user_id', 'nisn', 'nik', 'nipd'])
                ->where(function ($query) use ($nisns, $niks, $nipds) {
                    $hasClause = false;
                    if ($nisns !== []) {
                        $query->whereIn('nisn', $nisns);
                        $hasClause = true;
                    }
                    if ($niks !== []) {
                        $hasClause ? $query->orWhereIn('nik', $niks) : $query->whereIn('nik', $niks);
                        $hasClause = true;
                    }
                    if ($nipds !== []) {
                        $hasClause ? $query->orWhereIn('nipd', $nipds) : $query->whereIn('nipd', $nipds);
                    }
                })
                ->get();

            foreach ($existingRows as $existingRow) {
                $info = ['id' => (int) $existingRow->id, 'nama' => (string) ($existingRow->user?->name ?? '-')];
                if ($existingRow->nisn) {
                    $existingByNisn[(string) $existingRow->nisn] = $info;
                }
                if ($existingRow->nik) {
                    $existingByNik[(string) $existingRow->nik] = $info;
                }
                if ($existingRow->nipd) {
                    $existingByNipd[(string) $existingRow->nipd] = $info;
                }
            }
        }

        $conflictingLoginEmails = [];
        if ($nisns !== []) {
            $loginEmails = array_map(fn (string $nisn) => self::buildLoginEmail($nisn), $nisns);
            $existingUsers = User::query()
                ->with(['student' => fn ($query) => $query->withoutGlobalScopes()->select(['id', 'user_id'])])
                ->select(['id', 'name', 'email', 'role'])
                ->whereIn('email', $loginEmails)
                ->get();

            foreach ($existingUsers as $existingUser) {
                if ($existingUser->role !== User::ROLE_SISWA || $existingUser->student !== null) {
                    $conflictingLoginEmails[(string) $existingUser->email] = (string) $existingUser->name;
                }
            }
        }

        return [$existingByNisn, $existingByNik, $existingByNipd, $conflictingLoginEmails];
    }

    /**
     * Detect NISN/NIK duplicates against existing DB or earlier rows in the batch.
     *
     * @param  array<string, array{id: int, nama: string}>  $existingByNisn
     * @param  array<string, array{id: int, nama: string}>  $existingByNik
     * @return list<array{field: string, value: string, existing_nama: string}>
     */
    private function detectStudentConflicts(string $nisn, string $nik, array $existingByNisn, array $existingByNik): array
    {
        $conflicts = [];

        if (isset($existingByNisn[$nisn])) {
            $conflicts[] = [
                'field' => 'NISN',
                'value' => $nisn,
                'existing_nama' => $existingByNisn[$nisn]['nama'],
            ];
        }

        if (isset($existingByNik[$nik])) {
            $conflicts[] = [
                'field' => 'NIK',
                'value' => $nik,
                'existing_nama' => $existingByNik[$nik]['nama'],
            ];
        }

        return $conflicts;
    }

    /**
     * Format a clear Indonesian duplicate notification message naming existing NISN/NIK and student name.
     *
     * @param  list<array{field: string, value: string, existing_nama: string}>  $conflicts
     */
    private function formatDuplicatePopupMessage(array $conflicts): string
    {
        if (count($conflicts) === 1) {
            $c = $conflicts[0];

            return $c['field'].' dengan nomor '.$c['value'].' atas nama '.$c['existing_nama'].' sudah terdaftar di sistem.';
        }

        $parts = array_map(
            fn (array $c) => $c['field'].' dengan nomor '.$c['value'].' atas nama '.$c['existing_nama'],
            $conflicts
        );

        return implode(' dan ', $parts).' sudah terdaftar di sistem.';
    }

    /**
     * Resolve or auto-create missing Kelas (with tingkat_id left null) and persist student inserts inside one DB transaction.
     *
     * @param  list<array<string, mixed>>  $pendingInserts
     * @param  list<string>  $pendingKelasNames
     */
    private function commitImportInserts(array $pendingInserts, array $pendingKelasNames = []): void
    {
        $connection = DB::connection();
        $wasLogging = $connection->logging();
        $connection->disableQueryLog();

        try {
            DB::transaction(function () use ($pendingInserts, $pendingKelasNames) {
                $activeYear = app(\App\Services\Akademik\AcademicYearService::class)->active();

                $neededNames = array_values(array_unique(array_filter(
                    $pendingKelasNames,
                    fn (string $name) => $name !== ''
                )));

                $newlyCreatedCounts = [];

                if ($neededNames !== []) {
                    $kelasIdByLower = Kelas::query()
                        ->select(['id', 'nama_kelas'])
                        ->get()
                        ->mapWithKeys(fn (Kelas $kelas) => [strtolower(trim($kelas->nama_kelas)) => (int) $kelas->id])
                        ->all();

                    foreach ($pendingKelasNames as $idx => $kelasName) {
                        if ($kelasName === '' || ! isset($pendingInserts[$idx])) {
                            continue;
                        }

                        $lowerKey = strtolower($kelasName);
                        if (! isset($kelasIdByLower[$lowerKey])) {
                            $newKelas = Kelas::create([
                                'tingkat_id' => null,
                                'nama_kelas' => $kelasName,
                                'jumlah_siswa' => 0,
                            ]);
                            $kelasIdByLower[$lowerKey] = $newKelas->id;
                            $newlyCreatedCounts[$newKelas->id] = 0;
                        }

                        $resolvedKelasId = $kelasIdByLower[$lowerKey];
                        if (empty($pendingInserts[$idx]['kelas_id'])) {
                            $pendingInserts[$idx]['kelas_id'] = $resolvedKelasId;
                        }

                        if (isset($newlyCreatedCounts[$resolvedKelasId])) {
                            $newlyCreatedCounts[$resolvedKelasId]++;
                        }
                    }
                }

                $now = now()->format('Y-m-d H:i:s');
                $passwordHashCache = [];
                $userSpecsByEmail = [];
                $rowEmailMap = [];

                foreach ($pendingInserts as $idx => $insertRow) {
                    $nama = trim((string) ($insertRow['nama'] ?? ''));
                    $nisn = (string) ($insertRow['nisn'] ?? '');
                    $loginEmail = self::buildLoginEmail($nisn);
                    $rawPassword = self::resolvePasswordFromBirthDate($insertRow['tanggal_lahir'] ?? null);

                    if (! isset($passwordHashCache[$rawPassword])) {
                        $passwordHashCache[$rawPassword] = Hash::make($rawPassword);
                    }

                    unset($pendingInserts[$idx]['nama']);
                    $rowEmailMap[$idx] = $loginEmail;
                    $userSpecsByEmail[$loginEmail] = [
                        'name' => $nama,
                        'email' => $loginEmail,
                        'role' => User::ROLE_SISWA,
                        'password' => $passwordHashCache[$rawPassword],
                        'email_verified_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $emails = array_keys($userSpecsByEmail);
                $existingUsersByEmail = User::query()
                    ->whereIn('email', $emails)
                    ->get()
                    ->keyBy('email');

                $newUserRows = [];
                foreach ($userSpecsByEmail as $email => $userSpec) {
                    if ($existingUsersByEmail->has($email)) {
                        $existingUser = $existingUsersByEmail->get($email);
                        $existingUser->update([
                            'name' => $userSpec['name'],
                            'password' => $userSpec['password'],
                            'role' => User::ROLE_SISWA,
                            'email_verified_at' => $existingUser->email_verified_at ?? $now,
                        ]);
                    } else {
                        $newUserRows[] = $userSpec;
                    }
                }

                if ($newUserRows !== []) {
                    DB::table('users')->insert($newUserRows);
                }

                $userIdByEmail = DB::table('users')
                    ->whereIn('email', $emails)
                    ->pluck('id', 'email')
                    ->all();

                foreach ($rowEmailMap as $idx => $email) {
                    $pendingInserts[$idx]['user_id'] = (int) $userIdByEmail[$email];
                }

                if ($activeYear) {
                    foreach ($pendingInserts as $idx => $insertRow) {
                        $pendingInserts[$idx]['tahun_ajaran_id'] = $activeYear->id;
                    }
                }

                DB::table('students')->insert($pendingInserts);

                if ($activeYear) {
                    $insertedUserIds = array_values(array_unique(array_map(
                        fn (array $row) => (int) $row['user_id'],
                        $pendingInserts
                    )));

                    $insertedStudents = DB::table('students')
                        ->whereIn('user_id', $insertedUserIds)
                        ->get(['id', 'kelas_id']);

                    $enrollmentRows = [];

                    foreach ($insertedStudents as $insertedStudent) {
                        $enrollmentRows[] = [
                            'student_id' => $insertedStudent->id,
                            'tahun_ajaran_id' => $activeYear->id,
                            'kelas_id' => $insertedStudent->kelas_id,
                            'status' => 'aktif',
                            'tahun_lulus' => null,
                            'tanggal_lulus' => null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    foreach (array_chunk($enrollmentRows, 500) as $chunk) {
                        DB::table('student_enrollments')->insert($chunk);
                    }
                }

                foreach ($newlyCreatedCounts as $newKelasId => $studentCount) {
                    if ($studentCount > 0) {
                        DB::table('kelas')->where('id', $newKelasId)->increment('jumlah_siswa', $studentCount);
                    }
                }
            });
        } finally {
            if ($wasLogging) {
                $connection->enableQueryLog();
            }
        }
    }

    /**
     * Clamp/sanitize optional imported fields to database limits and realistic bounds so bulk insert never fails.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function clampOptionalImportPayload(array $payload): array
    {
        $maxYear = (int) now()->format('Y');

        foreach (['no_kk', 'ayah_nik', 'ibu_nik', 'wali_nik'] as $digit16Field) {
            if (isset($payload[$digit16Field])) {
                $digits = preg_replace('/[\s\-]+/', '', (string) $payload[$digit16Field]) ?? '';
                $payload[$digit16Field] = preg_match('/^[0-9]{16}$/', $digits) ? $digits : null;
            }
        }

        foreach (['ayah_tahun_lahir', 'ibu_tahun_lahir', 'wali_tahun_lahir'] as $yearField) {
            if (isset($payload[$yearField]) && ($payload[$yearField] < 1930 || $payload[$yearField] > $maxYear)) {
                $payload[$yearField] = null;
            }
        }

        foreach (['ayah', 'ibu', 'wali'] as $prefix) {
            if (! empty($payload[$prefix.'_tanggal_lahir']) && empty($payload[$prefix.'_tahun_lahir'])) {
                $payload[$prefix.'_tahun_lahir'] = (int) date('Y', strtotime((string) $payload[$prefix.'_tanggal_lahir']));
            }
        }

        if (isset($payload['kode_pos'])) {
            $kp = preg_replace('/\s+/', '', (string) $payload['kode_pos']) ?? '';
            $payload['kode_pos'] = preg_match('/^[0-9]{5}$/', $kp) ? $kp : null;
        }

        if (isset($payload['anak_ke']) && ($payload['anak_ke'] < 1 || $payload['anak_ke'] > 20)) {
            $payload['anak_ke'] = null;
        }
        foreach (['jumlah_saudara_kandung', 'jumlah_saudara_tiri', 'jumlah_saudara_angkat'] as $siblingField) {
            if (isset($payload[$siblingField]) && ($payload[$siblingField] < 0 || $payload[$siblingField] > 20)) {
                $payload[$siblingField] = 0;
            }
        }
        if (isset($payload['jarak_ke_sekolah_km']) && ($payload['jarak_ke_sekolah_km'] < 0 || $payload['jarak_ke_sekolah_km'] > 200)) {
            $payload['jarak_ke_sekolah_km'] = null;
        }
        if (isset($payload['tinggi_badan_cm']) && ($payload['tinggi_badan_cm'] < 70 || $payload['tinggi_badan_cm'] > 230)) {
            $payload['tinggi_badan_cm'] = null;
        }
        if (isset($payload['berat_badan_kg']) && ($payload['berat_badan_kg'] < 15 || $payload['berat_badan_kg'] > 200)) {
            $payload['berat_badan_kg'] = null;
        }
        if (isset($payload['lingkar_kepala_cm']) && ($payload['lingkar_kepala_cm'] < 30 || $payload['lingkar_kepala_cm'] > 80)) {
            $payload['lingkar_kepala_cm'] = null;
        }

        if (empty($payload['penerima_kip'])) {
            $payload['nomor_kip'] = null;
            $payload['nama_di_kip'] = null;
        }
        if (empty($payload['layak_pip'])) {
            $payload['alasan_layak_pip'] = null;
        }

        return $payload;
    }

    /**
     * Build the uniform column template for bulk DB insert.
     *
     * @return array<string, mixed>
     */
    private function buildImportBaseTemplate(): array
    {
        $importableColumns = array_values(array_diff(array_keys(StudentSpreadsheetHelper::COLUMNS), ['kelas', 'nama']));
        $importableColumns[] = 'kelas_id';
        $importableColumns[] = 'user_id';
        $baseTemplate = array_fill_keys($importableColumns, null);
        $baseTemplate['kewarganegaraan'] = 'Indonesia';
        $baseTemplate['jumlah_saudara_kandung'] = 0;
        $baseTemplate['jumlah_saudara_tiri'] = 0;
        $baseTemplate['jumlah_saudara_angkat'] = 0;
        $baseTemplate['penerima_kip'] = false;
        $baseTemplate['layak_pip'] = false;

        return $baseTemplate;
    }

    /**
     * Remove abandoned temporary import directories older than two hours.
     */
    private function pruneStaleImportJobs(): void
    {
        $disk = Storage::disk('local');
        if (! $disk->exists('imports/students')) {
            return;
        }

        $cutoff = now()->subHours(2)->timestamp;
        foreach ($disk->directories('imports/students') as $dir) {
            $manifestPath = $dir.'/manifest.json';
            $lastModified = $disk->exists($manifestPath)
                ? $disk->lastModified($manifestPath)
                : 0;

            if ($lastModified === 0 || $lastModified < $cutoff) {
                $disk->deleteDirectory($dir);
            }
        }
    }

    /**
     * Insert validated non-duplicate rows for synchronous form fallback import.
     *
     * @param  list<array<string, mixed>>  $chunk
     * @param  array<string, mixed>  $baseTemplate
     * @return array{0: int, 1: int, 2: list<array<string, mixed>>}
     */
    private function flushNonInteractiveImportChunk(array $chunk, array $baseTemplate): array
    {
        [$existingByNisn, $existingByNik, $existingByNipd, $conflictingLoginEmails] = $this->lookupExistingStudentIdentifiers($chunk);

        $now = now()->format('Y-m-d H:i:s');
        $pendingInserts = [];
        $pendingKelasNames = [];
        $skippedCount = 0;
        $chunkErrors = [];

        foreach ($chunk as $item) {
            $payload = $item['payload'];
            $nisn = (string) $payload['nisn'];
            $nik = (string) $payload['nik'];
            $nipd = isset($payload['nipd']) && $payload['nipd'] !== '' ? (string) $payload['nipd'] : null;
            $loginEmail = self::buildLoginEmail($nisn);

            $conflicts = $this->detectStudentConflicts($nisn, $nik, $existingByNisn, $existingByNik);
            if ($conflicts !== []) {
                $skippedCount++;
                $chunkErrors[] = [
                    'row_number' => $item['row_number'],
                    'nisn' => $nisn,
                    'nik' => $nik,
                    'nama' => $payload['nama'],
                    'tanggal_lahir' => $payload['tanggal_lahir'] ?? null,
                    'reason' => $this->formatDuplicatePopupMessage($conflicts),
                ];
                continue;
            }

            if ($nipd !== null && isset($existingByNipd[$nipd])) {
                $skippedCount++;
                $chunkErrors[] = [
                    'row_number' => $item['row_number'],
                    'nisn' => $nisn,
                    'nik' => $nik,
                    'nama' => $payload['nama'],
                    'tanggal_lahir' => $payload['tanggal_lahir'] ?? null,
                    'reason' => 'NIPD '.$nipd.' sudah terdaftar atas nama '.$existingByNipd[$nipd]['nama'],
                ];
                continue;
            }

            if (isset($conflictingLoginEmails[$loginEmail])) {
                $skippedCount++;
                $chunkErrors[] = [
                    'row_number' => $item['row_number'],
                    'nisn' => $nisn,
                    'nik' => $nik,
                    'nama' => $payload['nama'],
                    'tanggal_lahir' => $payload['tanggal_lahir'] ?? null,
                    'reason' => 'Email login '.$loginEmail.' sudah digunakan oleh pengguna lain ('.$conflictingLoginEmails[$loginEmail].')',
                ];
                continue;
            }

            $pendingInserts[] = array_merge($baseTemplate, $payload, [
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $pendingKelasNames[] = (string) ($item['kelas_nama'] ?? '');

            $existingByNisn[$nisn] = ['id' => 0, 'nama' => $payload['nama']];
            $existingByNik[$nik] = ['id' => 0, 'nama' => $payload['nama']];
            $conflictingLoginEmails[$loginEmail] = $payload['nama'];
            if ($nipd !== null) {
                $existingByNipd[$nipd] = ['id' => 0, 'nama' => $payload['nama']];
            }
        }

        $insertedCount = count($pendingInserts);
        if ($insertedCount > 0) {
            $this->commitImportInserts($pendingInserts, $pendingKelasNames);
        }

        return [$insertedCount, $skippedCount, $chunkErrors];
    }
}
