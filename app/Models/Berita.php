<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Berita extends Model
{
    protected $table = 'berita';

    public const KATEGORI_BERITA = 'berita';

    public const KATEGORI_PENGUMUMAN = 'pengumuman';

    public const KATEGORI_OPTIONS = [
        self::KATEGORI_BERITA => 'Berita',
        self::KATEGORI_PENGUMUMAN => 'Pengumuman',
    ];

    protected $fillable = [
        'judul',
        'kategori',
        'ringkasan',
        'isi',
        'image_path',
        'tanggal_terbit',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_terbit' => 'date',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereDate('tanggal_terbit', '<=', now()->toDateString());
    }

    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('tanggal_terbit')->orderBy('sort_order')->orderByDesc('id');
    }

    public function imageUrl(): ?string
    {
        return $this->image_path
            ? asset('storage/'.ltrim($this->image_path, '/'))
            : null;
    }

    public function kategoriLabel(): string
    {
        return self::KATEGORI_OPTIONS[$this->kategori] ?? 'Berita';
    }
}
