<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class GaleriSekolah extends Model
{
    protected $table = 'galeri_sekolah';

    public const JENIS_FOTO = 'foto';

    public const JENIS_VIDEO = 'video';

    protected $fillable = [
        'judul',
        'jenis',
        'image_path',
        'video_url',
        'alt_text',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function imageUrl(): ?string
    {
        return $this->image_path
            ? asset('storage/'.ltrim($this->image_path, '/'))
            : null;
    }

    public function isVideo(): bool
    {
        return $this->jenis === self::JENIS_VIDEO;
    }

    /**
     * Extract a YouTube embed URL from watch/share/shorts/embed links.
     */
    public function youtubeEmbedUrl(): ?string
    {
        $raw = trim((string) ($this->video_url ?? ''));

        if ($raw === '') {
            return null;
        }

        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([\w-]{6,20})~', $raw, $matches)) {
            return 'https://www.youtube.com/embed/'.$matches[1];
        }

        return str_contains($raw, 'youtube.com/embed/') ? $raw : null;
    }
}
