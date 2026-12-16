<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalKhusus extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'jadwal_khusus';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'kalender_libur_id',
        'jam_masuk',
        'toleransi_terlambat',
        'jam_auto_alpa',
        'jam_mulai_pulang',
        'durasi_pulang',
        'is_libur',
        'keterangan',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kalender_libur_id' => 'integer',
            'toleransi_terlambat' => 'integer',
            'durasi_pulang' => 'integer',
            'is_libur' => 'boolean',
        ];
    }

    protected function jamMasuk(): Attribute
    {
        return Attribute::get(fn (?string $value) => $value !== null ? substr($value, 0, 5) : null);
    }

    protected function jamAutoAlpa(): Attribute
    {
        return Attribute::get(fn (?string $value) => $value !== null ? substr($value, 0, 5) : null);
    }

    protected function jamMulaiPulang(): Attribute
    {
        return Attribute::get(fn (?string $value) => $value !== null ? substr($value, 0, 5) : null);
    }

    /**
     * Get the calendar entry this special schedule belongs to.
     */
    public function kalenderLibur(): BelongsTo
    {
        return $this->belongsTo(KalenderLibur::class, 'kalender_libur_id');
    }
}
