<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Ruangan extends Model
{
    protected $table = 'ruangans';

    protected $fillable = [
        'kode_ruangan',
        'nama_ruangan',
        'qr_token',
        'keterangan',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
        ];
    }

    /**
     * Assign a unique QR token to newly created rooms.
     */
    protected static function booted(): void
    {
        static::creating(function (self $ruangan): void {
            if (! filled($ruangan->qr_token)) {
                $ruangan->qr_token = static::generateQrToken();
            }
        });
    }

    /**
     * Generate a unique random token used in room QR payloads.
     */
    public static function generateQrToken(): string
    {
        do {
            $token = Str::random(16);
        } while (static::query()->where('qr_token', $token)->exists());

        return $token;
    }

    /**
     * Get the canonical QR payload posted in this room.
     */
    public function qrRuanganPayload(): ?string
    {
        return filled($this->qr_token) ? 'R:'.$this->qr_token : null;
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_aktif', true);
    }
}
