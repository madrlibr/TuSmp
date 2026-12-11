<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentDocumentSubmission extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'student_document_id',
        'student_id',
        'user_id',
        'file_path',
        'original_name',
        'mime_type',
        'file_size_kb',
        'submitted_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'student_document_id' => 'integer',
            'student_id' => 'integer',
            'user_id' => 'integer',
            'file_size_kb' => 'integer',
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * Get the document definition for this submission.
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(StudentDocument::class, 'student_document_id');
    }

    /**
     * Get the student profile associated with this submission.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * Get the user account associated with this submission.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Determine whether the stored file is an image that can render inline.
     */
    public function isImage(): bool
    {
        return is_string($this->mime_type) && str_starts_with($this->mime_type, 'image/');
    }

    /**
     * Determine whether the stored file is a PDF document.
     */
    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf';
    }

    /**
     * Format file size cleanly in KB or MB.
     */
    public function formattedSize(): string
    {
        $kb = (int) ($this->file_size_kb ?? 0);

        if ($kb >= 1024) {
            return number_format($kb / 1024, 2).' MB';
        }

        return $kb.' KB';
    }
}
