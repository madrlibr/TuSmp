<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tingkat extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'tingkat';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama_tingkat',
        'kode_tingkat',
    ];

    /**
     * Get the classes (rombongan belajar) belonging to this tingkat.
     */
    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class, 'tingkat_id');
    }
}
