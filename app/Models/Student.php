<?php

namespace App\Models;

use App\Support\AvatarImageHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory;

    public const AGAMA_OPTIONS = [
        'Islam',
        'Kristen Protestan',
        'Katolik',
        'Hindu',
        'Buddha',
        'Konghucu',
        'Lainnya',
    ];

    public const STATUS_ANAK_OPTIONS = [
        'Anak Kandung',
        'Yatim',
        'Piatu',
        'Yatim Piatu',
    ];

    public const ALAT_TRANSPORTASI_OPTIONS = [
        'Jalan Kaki',
        'Sepeda',
        'Sepeda Motor',
        'Angkutan Umum',
        'Mobil Pribadi',
        'Antar Jemput Sekolah',
        'Ojek',
        'Lainnya',
    ];

    public const TINGGAL_DENGAN_OPTIONS = [
        'Orang Tua',
        'Saudara',
        'Di Asrama',
        'Di Kost',
    ];

    public const GOLONGAN_DARAH_OPTIONS = [
        'A',
        'B',
        'AB',
        'O',
        'Belum Diketahui',
    ];

    public const STATUS_HIDUP_OPTIONS = [
        'Masih Hidup',
        'Meninggal Dunia',
    ];

    public const PENGHASILAN_OPTIONS = [
        '<500 rb',
        '500 rb–1 jt',
        '1 jt–2 jt',
        '2 jt–3,5 jt',
        '>3,5 jt',
    ];

    public const PENDIDIKAN_OPTIONS = [
        'Tidak Sekolah',
        'SD / Sederajat',
        'SMP / Sederajat',
        'SMA / SMK / Sederajat',
        'D1 / D2 / D3',
        'D4 / S1',
        'S2',
        'S3',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'kelas_id',
        'tahun_ajaran_id',
        'nisn',
        'nik',
        'no_kk',
        'no_registrasi_akta_lahir',
        'nipd',
        'avatar',
        'nama_panggilan',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'agama',
        'kewarganegaraan',
        'anak_ke',
        'jumlah_saudara_kandung',
        'jumlah_saudara_tiri',
        'jumlah_saudara_angkat',
        'status_anak',
        'bahasa_sehari_hari',
        'alamat',
        'rt',
        'rw',
        'dusun',
        'kelurahan',
        'kecamatan',
        'kode_pos',
        'no_telepon',
        'email',
        'tinggal_dengan',
        'alat_transportasi',
        'jarak_ke_sekolah_km',
        'golongan_darah',
        'penyakit_pernah_diderita',
        'kelainan_jasmani',
        'tinggi_badan_cm',
        'berat_badan_kg',
        'lingkar_kepala_cm',
        'tamatan_sd_mi',
        'tanggal_lulus_sd',
        'nomor_sttb',
        'lama_belajar',
        'pindahan_dari_sekolah',
        'alasan_pindahan',
        'tanggal_diterima',
        'penerima_kip',
        'nomor_kip',
        'nama_di_kip',
        'layak_pip',
        'alasan_layak_pip',
        'bank',
        'nomor_rekening_bank',
        'rekening_atas_nama',
        'ayah_nama',
        'ayah_nik',
        'ayah_tempat_lahir',
        'ayah_tanggal_lahir',
        'ayah_tahun_lahir',
        'ayah_agama',
        'ayah_pendidikan',
        'ayah_pekerjaan',
        'ayah_penghasilan_per_bulan',
        'ayah_alamat',
        'ayah_no_wa',
        'ayah_status_hidup',
        'ayah_tahun_meninggal',
        'ibu_nama',
        'ibu_nik',
        'ibu_tempat_lahir',
        'ibu_tanggal_lahir',
        'ibu_tahun_lahir',
        'ibu_agama',
        'ibu_pendidikan',
        'ibu_pekerjaan',
        'ibu_penghasilan_per_bulan',
        'ibu_alamat',
        'ibu_no_wa',
        'ibu_status_hidup',
        'ibu_tahun_meninggal',
        'wali_nama',
        'wali_nik',
        'wali_tempat_lahir',
        'wali_tanggal_lahir',
        'wali_tahun_lahir',
        'wali_agama',
        'wali_kewarganegaraan',
        'wali_pendidikan',
        'wali_pekerjaan',
        'wali_penghasilan_per_bulan',
        'wali_alamat',
        'wali_no_wa',
        'kegemaran_kesenian',
        'kegemaran_olahraga',
        'prestasi_1',
        'prestasi_2',
        'prestasi_3',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'kelas_id' => 'integer',
            'tahun_ajaran_id' => 'integer',
            'tanggal_lahir' => 'date',
            'tanggal_lulus_sd' => 'date',
            'tanggal_diterima' => 'date',
            'ayah_tanggal_lahir' => 'date',
            'ibu_tanggal_lahir' => 'date',
            'wali_tanggal_lahir' => 'date',
            'anak_ke' => 'integer',
            'jumlah_saudara_kandung' => 'integer',
            'jumlah_saudara_tiri' => 'integer',
            'jumlah_saudara_angkat' => 'integer',
            'jarak_ke_sekolah_km' => 'float',
            'tinggi_badan_cm' => 'float',
            'berat_badan_kg' => 'float',
            'lingkar_kepala_cm' => 'float',
            'ayah_tahun_lahir' => 'integer',
            'ibu_tahun_lahir' => 'integer',
            'wali_tahun_lahir' => 'integer',
            'ayah_tahun_meninggal' => 'integer',
            'ibu_tahun_meninggal' => 'integer',
            'penerima_kip' => 'boolean',
            'layak_pip' => 'boolean',
        ];
    }

    /**
     * Limit student queries to those actively enrolled in the active academic
     * year. When no academic year is active the legacy unscoped behaviour is
     * preserved.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('active_tahun_ajaran', function (Builder $builder): void {
            $activeId = TahunAjaran::active()?->id;

            if (! $activeId) {
                return;
            }

            $builder->whereExists(function ($query) use ($activeId): void {
                $query->selectRaw('1')
                    ->from('student_enrollments')
                    ->whereColumn('student_enrollments.student_id', 'students.id')
                    ->where('student_enrollments.tahun_ajaran_id', $activeId)
                    ->where('student_enrollments.status', StudentEnrollment::STATUS_AKTIF);
            });
        });

        static::created(function (Student $student): void {
            $activeYear = TahunAjaran::active();

            if (! $activeYear) {
                return;
            }

            StudentEnrollment::query()->updateOrCreate(
                [
                    'student_id' => $student->id,
                    'tahun_ajaran_id' => $activeYear->id,
                ],
                [
                    'kelas_id' => $student->kelas_id,
                    'status' => StudentEnrollment::STATUS_AKTIF,
                    'tahun_lulus' => null,
                    'tanggal_lulus' => null,
                ]
            );

            if ((int) $student->tahun_ajaran_id !== (int) $activeYear->id) {
                static::query()
                    ->withoutGlobalScopes()
                    ->whereKey($student->id)
                    ->update(['tahun_ajaran_id' => $activeYear->id]);

                $student->tahun_ajaran_id = $activeYear->id;
            }
        });

        static::updated(function (Student $student): void {
            if (! $student->wasChanged('kelas_id')) {
                return;
            }

            $activeYear = TahunAjaran::active();

            if (! $activeYear) {
                return;
            }

            $enrollment = StudentEnrollment::query()
                ->where('student_id', $student->id)
                ->where('tahun_ajaran_id', $activeYear->id)
                ->where('status', StudentEnrollment::STATUS_AKTIF)
                ->first();

            if ($enrollment) {
                $enrollment->update(['kelas_id' => $student->kelas_id]);
                app(\App\Services\Akademik\AcademicYearService::class)->syncKelasCounts();
            }
        });

        static::deleted(function (Student $student): void {
            StudentEnrollment::query()
                ->where('student_id', $student->id)
                ->delete();

            if (! $student->user_id) {
                return;
            }

            $user = User::query()
                ->where('id', $student->user_id)
                ->where('role', User::ROLE_SISWA)
                ->first();

            if ($user) {
                AvatarImageHelper::deleteAvatarWithThumb($user->avatar);
                $user->delete();
            }
        });
    }

    /**
     * Resolve the student's full name from the linked users record via user_id.
     */
    protected function nama(): Attribute
    {
        return Attribute::make(
            get: fn (): string => (string) ($this->user?->name ?? ''),
        );
    }

    /**
     * Get the user account associated with this student, if any.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the class (kelas) the student is assigned to.
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    /**
     * Get the active academic year projected onto this student.
     */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    /**
     * Get the complete academic-year enrollment history for this student.
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class, 'student_id');
    }

    /**
     * Get the attendance records for this student.
     */
    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class);
    }

    /**
     * Get document submissions uploaded by or for this student.
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(StudentDocumentSubmission::class, 'student_id');
    }

    /**
     * Get a readable gender label.
     */
    public function jenisKelaminLabel(): string
    {
        return match ($this->jenis_kelamin) {
            'L' => 'Laki-laki',
            'P' => 'Perempuan',
            default => '-',
        };
    }

    /**
     * Get the public URL of the student's uploaded profile photo, if any.
     */
    public function avatarUrl(): ?string
    {
        return $this->avatar ? asset('storage/'.ltrim($this->avatar, '/')) : null;
    }

    /**
     * Get the optimized thumbnail URL for list rendering.
     */
    public function avatarThumbUrl(): ?string
    {
        if (! $this->avatar) {
            return null;
        }

        $thumbPath = AvatarImageHelper::resolveThumbPath($this->avatar);

        return asset('storage/'.ltrim($thumbPath, '/'));
    }

    /**
     * Get two-character uppercase initials for fallback avatar badges.
     */
    public function initials(): string
    {
        return strtoupper(mb_substr($this->nama, 0, 2));
    }

    /**
     * Determine whether the father's living status must be locked to Meninggal Dunia.
     */
    public function isFatherStatusLocked(): bool
    {
        return in_array($this->status_anak, ['Yatim', 'Yatim Piatu'], true);
    }

    /**
     * Determine whether the mother's living status must be locked to Meninggal Dunia.
     */
    public function isMotherStatusLocked(): bool
    {
        return in_array($this->status_anak, ['Piatu', 'Yatim Piatu'], true);
    }

    /**
     * Format place and date of birth cleanly.
     */
    public function ttlLabel(): string
    {
        $tempat = $this->tempat_lahir ?: '';
        $tanggal = $this->tanggal_lahir?->format('d M Y') ?: '';

        if ($tempat !== '' && $tanggal !== '') {
            return $tempat.', '.$tanggal;
        }

        return $tempat !== '' ? $tempat : ($tanggal !== '' ? $tanggal : '-');
    }
}
