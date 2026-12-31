<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JamPelajaran extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'jam_pelajaran';

    public const TIPE_PELAJARAN = 'pelajaran';

    public const TIPE_ISTIRAHAT = 'istirahat';

    public const TIPE_OPTIONS = [
        self::TIPE_PELAJARAN => 'Pelajaran',
        self::TIPE_ISTIRAHAT => 'Istirahat',
    ];

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_NONAKTIF = 'nonaktif';

    public const STATUS_OPTIONS = [
        self::STATUS_AKTIF => 'Aktif',
        self::STATUS_NONAKTIF => 'Nonaktif',
    ];

    public const HARI_ORDER = [
        'senin',
        'selasa',
        'rabu',
        'kamis',
        'jumat',
        'sabtu',
        'minggu',
    ];

    public const HARI_OPTIONS = [
        'senin' => 'Senin',
        'selasa' => 'Selasa',
        'rabu' => 'Rabu',
        'kamis' => 'Kamis',
        'jumat' => 'Jumat',
        'sabtu' => 'Sabtu',
        'minggu' => 'Minggu',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'urutan',
        'nama_kegiatan',
        'tipe',
        'jam_mulai',
        'jam_selesai',
        'kbm_menit',
        'hari',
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
            'urutan' => 'integer',
            'kbm_menit' => 'integer',
            'hari' => 'array',
        ];
    }

    /**
     * Format jam_mulai as HH:MM for display and form inputs.
     */
    protected function jamMulai(): Attribute
    {
        return Attribute::get(fn (?string $value): ?string => $value !== null ? substr($value, 0, 5) : null);
    }

    /**
     * Format jam_selesai as HH:MM for display and form inputs.
     */
    protected function jamSelesai(): Attribute
    {
        return Attribute::get(fn (?string $value): ?string => $value !== null ? substr($value, 0, 5) : null);
    }

    /**
     * Get the ordered list of valid day keys for this schedule entry.
     *
     * @return list<string>
     */
    public function hariList(): array
    {
        $raw = $this->hari;

        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [$raw];
        }

        $days = array_map(static fn ($day): string => strtolower(trim((string) $day)), (array) $raw);

        return array_values(array_filter(
            self::HARI_ORDER,
            static fn (string $day): bool => in_array($day, $days, true)
        ));
    }

    /**
     * Human readable label for hari berlaku.
     */
    public function hariLabel(): string
    {
        $days = $this->hariList();

        if ($days === []) {
            return '-';
        }

        if ($days === ['senin', 'selasa', 'rabu', 'kamis', 'jumat']) {
            return 'Semua Hari (Senin - Jumat)';
        }

        if ($days === self::HARI_ORDER) {
            return 'Setiap Hari';
        }

        if ($days === ['sabtu', 'minggu']) {
            return 'Akhir Pekan (Sabtu - Minggu)';
        }

        return implode(', ', array_map(
            static fn (string $day): string => self::HARI_OPTIONS[$day] ?? ucfirst($day),
            $days
        ));
    }

    /**
     * Readable tipe label.
     */
    public function tipeLabel(): string
    {
        return self::TIPE_OPTIONS[$this->tipe] ?? ucfirst((string) $this->tipe);
    }

    /**
     * Readable status label.
     */
    public function statusLabel(): string
    {
        return self::STATUS_OPTIONS[$this->status] ?? ucfirst((string) $this->status);
    }

    /**
     * Normalize kbm_menit from tipe and time range whenever the model is saved.
     */
    protected static function booted(): void
    {
        static::saving(function (JamPelajaran $jamPelajaran): void {
            $jamPelajaran->kbm_menit = self::hitungKbmMenit(
                (string) $jamPelajaran->tipe,
                $jamPelajaran->jam_mulai,
                $jamPelajaran->jam_selesai
            );
        });
    }

    /**
     * Calculate KBM duration in minutes from the time range; break slots are always zero.
     */
    public static function hitungKbmMenit(string $tipe, ?string $jamMulai, ?string $jamSelesai): int
    {
        if ($tipe === self::TIPE_ISTIRAHAT) {
            return 0;
        }

        $start = self::timeToMinutes($jamMulai);
        $end = self::timeToMinutes($jamSelesai);

        if ($start === null || $end === null) {
            return 0;
        }

        return max(0, $end - $start);
    }

    /**
     * Duration of the time slot in minutes.
     */
    public function durasiSlotMenit(): int
    {
        $start = self::timeToMinutes($this->jam_mulai);
        $end = self::timeToMinutes($this->jam_selesai);

        if ($start === null || $end === null) {
            return 0;
        }

        return max(0, $end - $start);
    }

    /**
     * Formatted duration of the time slot, for example "45 Menit" or "1 Jam 30 Menit".
     */
    public function durasiSlotLabel(): string
    {
        return self::formatMenit($this->durasiSlotMenit());
    }

    /**
     * Formatted KBM duration label.
     */
    public function kbmLabel(): string
    {
        return self::formatMenit((int) $this->kbm_menit);
    }

    /**
     * Short KBM badge label shown under the time slot.
     */
    public function kbmBadgeLabel(): string
    {
        if ($this->tipe === self::TIPE_ISTIRAHAT) {
            return '0m KBM (istirahat)';
        }

        $minutes = (int) $this->kbm_menit;

        return ($minutes > 0 ? '+' : '').$minutes.'m KBM';
    }

    /**
     * Get the timetable cells using this time slot.
     */
    public function jadwalPelajaran(): HasMany
    {
        return $this->hasMany(JadwalPelajaran::class, 'jam_pelajaran_id');
    }

    /**
     * Convert a HH:MM(:SS) string into minutes since midnight.
     */
    private static function timeToMinutes(?string $time): ?int
    {
        if ($time === null || $time === '') {
            return null;
        }

        $parts = explode(':', substr($time, 0, 5));
        if (count($parts) !== 2 || ! ctype_digit($parts[0]) || ! ctype_digit($parts[1])) {
            return null;
        }

        return ((int) $parts[0] * 60) + (int) $parts[1];
    }

    /**
     * Format a minute count into Indonesian hour/minute text.
     */
    public static function formatMenit(int $minutes): string
    {
        $minutes = max(0, $minutes);
        $hours = intdiv($minutes, 60);
        $remaining = $minutes % 60;

        if ($hours > 0 && $remaining > 0) {
            return $hours.' Jam '.$remaining.' Menit';
        }

        if ($hours > 0) {
            return $hours.' Jam';
        }

        return $remaining.' Menit';
    }
}
