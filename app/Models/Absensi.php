<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class Absensi extends Model
{
    use HasFactory;

    public const MODE_MASUK = 'masuk';

    public const MODE_PULANG = 'pulang';

    public const STATUS_HADIR = 'hadir';

    public const STATUS_TERLAMBAT = 'terlambat';

    public const STATUS_SAKIT = 'sakit';

    public const STATUS_IZIN = 'izin';

    public const STATUS_ALPA = 'alpa';

    public const SUMBER_SCAN = 'scan';

    public const SUMBER_MANUAL = 'manual';

    public const SUMBER_KOREKSI = 'koreksi';

    public const SUMBER_SCHEDULER = 'scheduler';

    public const SUMBER_IMPORT = 'import';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'absensi';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tanggal',
        'student_id',
        'user_id',
        'mode',
        'waktu',
        'status',
        'sumber',
        'piket_override',
        'latitude',
        'longitude',
        'koordinat_manual',
        'keterangan',
        'created_by',
        'updated_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'waktu' => 'datetime',
            'student_id' => 'integer',
            'user_id' => 'integer',
            'piket_override' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'koordinat_manual' => 'boolean',
            'created_by' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    /**
     * Status allowed for teacher attendance rows (no late or absent status).
     *
     * @var list<string>
     */
    public const STATUS_GURU = [
        self::STATUS_HADIR,
        self::STATUS_SAKIT,
        self::STATUS_IZIN,
    ];

    /**
     * Keep the attendance target and teacher status rules consistent on every write.
     */
    protected static function booted(): void
    {
        static::saving(function (self $absensi): void {
            $untukSiswa = $absensi->student_id !== null;
            $untukGuru = $absensi->user_id !== null;

            if ($untukSiswa === $untukGuru) {
                throw new InvalidArgumentException('Absensi harus memiliki satu target, siswa atau guru.');
            }

            if ($untukGuru && ! in_array($absensi->status, self::STATUS_GURU, true)) {
                throw new InvalidArgumentException('Status guru hanya boleh hadir, sakit, atau izin.');
            }
        });
    }

    /**
     * Find the unique row for one person, date and mode.
     *
     * whereDate is required because SQLite stores date columns as datetimes.
     */
    public function scopeEntry(
        Builder $query,
        string $tanggal,
        string $mode,
        ?int $studentId,
        ?int $userId,
    ): Builder {
        $query->whereDate('tanggal', $tanggal)->where('mode', $mode);

        if ($studentId !== null) {
            $query->where('student_id', $studentId);
        } else {
            $query->where('user_id', $userId);
        }

        return $query;
    }

    /**
     * Get the student recorded in this attendance row.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * Get the teacher recorded in this attendance row.
     */
    public function guru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the correction audit trail for this attendance row.
     */
    public function koreksiLogs(): HasMany
    {
        return $this->hasMany(AbsensiKoreksiLog::class, 'absensi_id');
    }
}
