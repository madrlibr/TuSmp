<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbsensiTendikLog extends Model
{
    public $timestamps = false;

    protected $table = 'absensi_tendik_logs';

    protected $fillable = [
        'absensi_tendik_id',
        'field_diubah',
        'nilai_lama',
        'nilai_baru',
        'alasan',
        'aktor_id',
    ];

    protected function casts(): array
    {
        return [
            'absensi_tendik_id' => 'integer',
            'aktor_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function absensiTendik(): BelongsTo
    {
        return $this->belongsTo(AbsensiTendik::class, 'absensi_tendik_id');
    }
}
