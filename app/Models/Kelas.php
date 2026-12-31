<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Kelas extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'kelas';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tingkat_id',
        'nama_kelas',
        'qr_token',
        'jumlah_siswa',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tingkat_id' => 'integer',
            'jumlah_siswa' => 'integer',
        ];
    }

    /**
     * Assign a unique QR token to newly created classes.
     */
    protected static function booted(): void
    {
        static::creating(function (self $kelas): void {
            if (! filled($kelas->qr_token)) {
                $kelas->qr_token = static::generateQrToken();
            }
        });
    }

    /**
     * Generate a unique random token used in class QR payloads.
     */
    public static function generateQrToken(): string
    {
        do {
            $token = Str::random(16);
        } while (static::query()->where('qr_token', $token)->exists());

        return $token;
    }

    /**
     * Get the canonical QR payload pasted in this classroom.
     */
    public function qrKelasPayload(): ?string
    {
        return filled($this->qr_token) ? 'K:'.$this->qr_token : null;
    }

    /**
     * Get the tingkat that owns this kelas.
     */
    public function tingkat(): BelongsTo
    {
        return $this->belongsTo(Tingkat::class, 'tingkat_id');
    }

    /**
     * Get the students enrolled in this kelas.
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'kelas_id');
    }

    /**
     * Get the wali kelas assignments for this kelas.
     */
    public function waliKelas(): HasMany
    {
        return $this->hasMany(WaliKelas::class, 'kelas_id');
    }
}
