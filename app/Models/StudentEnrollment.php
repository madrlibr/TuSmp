<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentEnrollment extends Model
{
    public const STATUS_AKTIF = 'aktif';

    public const STATUS_ALUMNI = 'alumni';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'student_enrollments';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'tahun_ajaran_id',
        'kelas_id',
        'status',
        'tahun_lulus',
        'tanggal_lulus',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'student_id' => 'integer',
            'tahun_ajaran_id' => 'integer',
            'kelas_id' => 'integer',
            'tahun_lulus' => 'integer',
            'tanggal_lulus' => 'date',
        ];
    }

    /**
     * Get the student that owns this enrollment history row.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutGlobalScopes();
    }

    /**
     * Get the academic year of this enrollment.
     */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    /**
     * Get the class placement for this enrollment.
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    /**
     * Determine whether the student was still active in this academic year.
     */
    public function isAktif(): bool
    {
        return $this->status === self::STATUS_AKTIF;
    }
}
