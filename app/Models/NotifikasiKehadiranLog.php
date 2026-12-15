<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotifikasiKehadiranLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'notifikasi_kehadiran_logs';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'email',
        'jumlah_alpa',
        'jumlah_terlambat',
        'rentang_mulai',
        'rentang_selesai',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'student_id' => 'integer',
            'jumlah_alpa' => 'integer',
            'jumlah_terlambat' => 'integer',
            'rentang_mulai' => 'date',
            'rentang_selesai' => 'date',
        ];
    }

    /**
     * Get the student notified.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
