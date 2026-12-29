<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class AbsensiGuruSlot extends Model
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

    protected $table = 'absensi_guru_slots';

    protected $fillable = [
        'tanggal',
        'user_id',
        'guru_id',
        'kelas_id',
        'mata_pelajaran_id',
        'jam_pelajaran_id',
        'jam_mulai',
        'jam_selesai',
        'status',
        'sumber',
        'waktu_masuk',
        'waktu_selesai',
        'latitude_masuk',
        'longitude_masuk',
        'latitude_selesai',
        'longitude_selesai',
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
            'guru_id' => 'integer',
            'kelas_id' => 'integer',
            'mata_pelajaran_id' => 'integer',
            'jam_pelajaran_id' => 'integer',
            'waktu_masuk' => 'datetime',
            'waktu_selesai' => 'datetime',
            'latitude_masuk' => 'float',
            'longitude_masuk' => 'float',
            'latitude_selesai' => 'float',
            'longitude_selesai' => 'float',
            'koordinat_manual' => 'boolean',
            'created_by' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    /**
     * Keep teacher slot statuses consistent on every write.
     */
    protected static function booted(): void
    {
        static::saving(function (self $slot): void {
            if (! array_key_exists($slot->status, self::STATUS_OPTIONS)) {
                throw new InvalidArgumentException('Status slot guru hanya boleh hadir, sakit, atau izin.');
            }

            if ($slot->waktu_selesai !== null && $slot->waktu_masuk === null) {
                throw new InvalidArgumentException('Waktu selesai tidak boleh diisi sebelum waktu masuk.');
            }
        });
    }

    /**
     * Whether the teaching slot has both scans recorded.
     */
    public function isLengkap(): bool
    {
        return $this->status === self::STATUS_HADIR
            && $this->waktu_masuk !== null
            && $this->waktu_selesai !== null;
    }

    public function scopeUntukTanggal(Builder $query, string $tanggal): Builder
    {
        return $query->whereDate('tanggal', $tanggal);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }

    public function jamPelajaran(): BelongsTo
    {
        return $this->belongsTo(JamPelajaran::class, 'jam_pelajaran_id');
    }

    public function koreksiLogs(): HasMany
    {
        return $this->hasMany(AbsensiGuruSlotLog::class, 'slot_id');
    }
}
