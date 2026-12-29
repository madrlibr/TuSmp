<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MataPelajaran extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'mata_pelajaran';

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_NONAKTIF = 'nonaktif';

    public const STATUS_OPTIONS = [
        self::STATUS_AKTIF => 'Aktif',
        self::STATUS_NONAKTIF => 'Nonaktif',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'kode_pelajaran',
        'nama_mata_pelajaran',
        'guru_id',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'guru_id' => 'integer',
        ];
    }

    /**
     * Get the teacher assigned to this subject.
     */
    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    /**
     * Get the timetable entries using this subject.
     */
    public function jadwalPelajaran(): HasMany
    {
        return $this->hasMany(JadwalPelajaran::class, 'mata_pelajaran_id');
    }

    /**
     * Scope a query to only include active subjects.
     */
    public function scopeAktif($query)
    {
        return $query->where('status', self::STATUS_AKTIF);
    }

    /**
     * Human-readable status label.
     */
    public function statusLabel(): string
    {
        return self::STATUS_OPTIONS[$this->status] ?? ucfirst((string) $this->status);
    }

    /**
     * Compact label used in the timetable grid and exports.
     */
    public function labelJadwal(): string
    {
        $kode = trim((string) $this->kode_pelajaran);
        $nama = trim((string) $this->nama_mata_pelajaran);

        if ($kode !== '' && $nama !== '') {
            return $kode.' - '.$nama;
        }

        return $kode !== '' ? $kode : $nama;
    }
}
