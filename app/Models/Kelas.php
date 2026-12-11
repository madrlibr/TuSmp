<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
