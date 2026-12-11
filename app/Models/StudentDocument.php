<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentDocument extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'max_size_mb',
        'is_required',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_size_mb' => 'float',
            'is_required' => 'boolean',
        ];
    }

    /**
     * Get student submissions for this document requirement.
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(StudentDocumentSubmission::class, 'student_document_id');
    }

    /**
     * Format the maximum file size in MB cleanly without trailing decimal zeros.
     */
    public function formattedMaxSize(): string
    {
        $formatted = rtrim(rtrim(number_format((float) $this->max_size_mb, 2, '.', ''), '0'), '.');

        return $formatted.' MB';
    }
}
