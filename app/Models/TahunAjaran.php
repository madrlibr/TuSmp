<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TahunAjaran extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'tahun_ajaran';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'semester',
        'tanggal_mulai',
        'tanggal_selesai',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the daily schedules owned by this academic year.
     */
    public function jadwalHarian(): HasMany
    {
        return $this->hasMany(JadwalHarian::class, 'tahun_ajaran_id');
    }

    /**
     * Get the student enrollment history owned by this academic year.
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class, 'tahun_ajaran_id');
    }

    /**
     * Get the alumni records associated with this academic year.
     */
    public function alumni(): HasMany
    {
        return $this->hasMany(Alumni::class, 'tahun_ajaran_id');
    }

    /**
     * Resolve the only active academic year.
     */
    public static function active(): ?self
    {
        return static::query()
            ->where('is_active', true)
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Extract the start and end year from the academic year name or dates.
     *
     * @return array{0: int, 1: int}
     */
    public function academicYearRange(): array
    {
        $raw = (string) $this->nama;

        if (preg_match('/(\d{4})\s*\/\s*(\d{4})/', $raw, $matches) === 1) {
            return [(int) $matches[1], (int) $matches[2]];
        }

        if (preg_match('/(\d{4})\s*-\s*(\d{4})/', $raw, $matches) === 1) {
            return [(int) $matches[1], (int) $matches[2]];
        }

        $start = $this->tanggal_mulai
            ? (int) $this->tanggal_mulai->format('Y')
            : (int) now()->format('Y');

        return [$start, $start + 1];
    }

    public function academicYearStart(): int
    {
        return $this->academicYearRange()[0];
    }

    public function academicYearEnd(): int
    {
        return $this->academicYearRange()[1];
    }

    public function academicYearLabel(): string
    {
        [$start, $end] = $this->academicYearRange();

        return $start.'/'.$end;
    }
}
