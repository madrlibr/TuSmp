<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PertanyaanSurvey extends Model
{
    public const STATUS_AKTIF = 'aktif';

    public const STATUS_NONAKTIF = 'nonaktif';

    public const STATUS_OPTIONS = [
        self::STATUS_AKTIF => 'Aktif',
        self::STATUS_NONAKTIF => 'Nonaktif',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'pertanyaan_surveys';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'kategori_survey_id',
        'pertanyaan',
        'urutan',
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
            'kategori_survey_id' => 'integer',
            'urutan' => 'integer',
        ];
    }

    /**
     * Get the survey category that owns this question.
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriSurvey::class, 'kategori_survey_id');
    }

    /**
     * Scope query to active questions only.
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_AKTIF);
    }

    /**
     * Get a human-readable status label.
     */
    public function statusLabel(): string
    {
        return self::STATUS_OPTIONS[$this->status] ?? ucfirst((string) $this->status);
    }
}
