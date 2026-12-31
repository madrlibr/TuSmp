<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class AbsensiTendik extends Model
{
    public const STATUS_HADIR = 'hadir';

    public const STATUS_SAKIT = 'sakit';

    public const STATUS_IZIN = 'izin';

    public const STATUS_OPTIONS = [
        self::STATUS_HADIR => 'Hadir',
        self::STATUS_SAKIT => 'Sakit',
        self::STATUS_IZIN => 'Izin',
    ];

    public const SUMBER_SCAN = 'scan';

    public const SUMBER_MANDIRI = 'mandiri';

    public const SUMBER_MANUAL = 'manual';

    public const SUMBER_KOREKSI = 'koreksi';

    protected $table = 'absensi_tendiks';

    protected $fillable = [
        'tanggal',
        'user_id',
        'tendik_id',
        'ruangan_id',
        'waktu',
        'status',
        'sumber',
        'latitude',
        'longitude',
        'koordinat_manual',
        'alasan_koordinat',
        'alasan',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'user_id' => 'integer',
            'tendik_id' => 'integer',
            'ruangan_id' => 'integer',
            'waktu' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'koordinat_manual' => 'boolean',
            'created_by' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    /**
     * Keep tendik attendance statuses consistent on every write.
     */
    protected static function booted(): void
    {
        static::saving(function (self $absensi): void {
            if (! array_key_exists($absensi->status, self::STATUS_OPTIONS)) {
                throw new InvalidArgumentException('Status absensi tendik hanya boleh hadir, sakit, atau izin.');
            }
        });
    }

    public function scopeUntukTanggal(Builder $query, string $tanggal): Builder
    {
        return $query->whereDate('tanggal', $tanggal);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tendik(): BelongsTo
    {
        return $this->belongsTo(Tendik::class, 'tendik_id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }

    public function koreksiLogs(): HasMany
    {
        return $this->hasMany(AbsensiTendikLog::class, 'absensi_tendik_id');
    }
}
