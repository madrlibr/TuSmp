<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalPelajaran extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'jadwal_pelajaran';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'hari',
        'kelas_id',
        'jam_pelajaran_id',
        'mata_pelajaran_id',
        'guru_pengajar_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kelas_id' => 'integer',
            'jam_pelajaran_id' => 'integer',
            'mata_pelajaran_id' => 'integer',
            'guru_pengajar_id' => 'integer',
        ];
    }

    /**
     * Get the class for this timetable cell.
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    /**
     * Get the time slot for this timetable cell.
     */
    public function jamPelajaran(): BelongsTo
    {
        return $this->belongsTo(JamPelajaran::class, 'jam_pelajaran_id');
    }

    /**
     * Get the subject for this timetable cell.
     */
    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }

    /**
     * Get the assigned teacher mapping (kode guru) for this timetable cell.
     */
    public function guruPengajar(): BelongsTo
    {
        return $this->belongsTo(GuruPengajar::class, 'guru_pengajar_id');
    }

    /**
     * Scope a query to a specific day.
     */
    public function scopeUntukHari($query, string $hari)
    {
        return $query->where('hari', $hari);
    }
}
