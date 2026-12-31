<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurveyResponse extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'survey_responses';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'survey_id',
        'kategori_survey_id',
        'pertanyaan_survey_id',
        'student_id',
        'tanggal',
        'nilai',
        'durasi_detik',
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
            'kategori_survey_id' => 'integer',
            'pertanyaan_survey_id' => 'integer',
            'student_id' => 'integer',
            'tanggal' => 'date',
            'nilai' => 'integer',
            'durasi_detik' => 'integer',
        ];
    }

    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class, 'survey_id');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriSurvey::class, 'kategori_survey_id');
    }

    public function pertanyaan(): BelongsTo
    {
        return $this->belongsTo(PertanyaanSurvey::class, 'pertanyaan_survey_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
