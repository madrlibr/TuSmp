<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriSurvey extends Model
{
    /**
     * Default 1-4 emoji and label scale.
     *
     * @var array<int, array{emoji: string, label: string}>
     */
    public const DEFAULT_SKALA = [
        1 => ['emoji' => '😞', 'label' => 'Sangat Buruk'],
        2 => ['emoji' => '😐', 'label' => 'Buruk'],
        3 => ['emoji' => '😊', 'label' => 'Baik'],
        4 => ['emoji' => '🌟', 'label' => 'Sangat Baik'],
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'kategori_surveys';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'survey_id',
        'nama_kategori',
        'deskripsi',
        'skala_emoji',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'survey_id' => 'integer',
            'skala_emoji' => 'array',
        ];
    }

    /**
     * Get the survey that owns this category.
     */
    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class, 'survey_id');
    }

    /**
     * Get the questions belonging to this category.
     */
    public function pertanyaans(): HasMany
    {
        return $this->hasMany(PertanyaanSurvey::class, 'kategori_survey_id');
    }

    /**
     * Return the normalized 1-4 emoji scale merged with defaults.
     *
     * @return array<int, array{emoji: string, label: string}>
     */
    public function skalaOptions(): array
    {
        $saved = is_array($this->skala_emoji) ? $this->skala_emoji : [];
        $result = [];

        foreach (self::DEFAULT_SKALA as $nilai => $default) {
            $entry = $saved[$nilai] ?? $saved[(string) $nilai] ?? [];
            $emoji = trim((string) ($entry['emoji'] ?? ''));
            $label = trim((string) ($entry['label'] ?? ''));

            $result[$nilai] = [
                'emoji' => $emoji !== '' ? $emoji : $default['emoji'],
                'label' => $label !== '' ? $label : $default['label'],
            ];
        }

        return $result;
    }
}
