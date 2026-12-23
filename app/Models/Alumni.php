<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Alumni extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'alumni';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'user_id',
        'tahun_ajaran_id',
        'nama',
        'nisn',
        'nik',
        'nipd',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'no_telepon',
        'email',
        'kelas_terakhir',
        'tingkat_terakhir',
        'tahun_lulus',
        'tanggal_lulus',
        'data',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_lulus' => 'date',
            'tahun_lulus' => 'integer',
            'tahun_ajaran_id' => 'integer',
            'data' => 'array',
        ];
    }

    /**
     * Get the academic year in which this alumnus graduated.
     */
    public function tahunAjaran(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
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
     * Format place and date of birth cleanly.
     */
    public function ttlLabel(): string
    {
        $tempat = $this->tempat_lahir ?: '';
        $tanggal = $this->tanggal_lahir?->format('d M Y') ?: '';

        return trim($tempat.($tempat !== '' && $tanggal !== '' ? ', ' : '').$tanggal) ?: '-';
    }

    /**
     * Get two-character uppercase initials for fallback avatar badges.
     */
    public function initials(): string
    {
        return strtoupper(mb_substr((string) $this->nama, 0, 2));
    }
}
