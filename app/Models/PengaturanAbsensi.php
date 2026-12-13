<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PengaturanAbsensi extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'pengaturan_absensi';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'sekolah_latitude',
        'sekolah_longitude',
        'radius_izin_scan',
        'updated_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sekolah_latitude' => 'float',
            'sekolah_longitude' => 'float',
            'radius_izin_scan' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    /**
     * Get the single application-wide attendance setting row.
     */
    public static function current(): ?self
    {
        return static::first();
    }
}
