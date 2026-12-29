<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbsensiGuruSlotLog extends Model
{
    public $timestamps = false;

    protected $table = 'absensi_guru_slot_logs';

    protected $fillable = [
        'slot_id',
        'field_diubah',
        'nilai_lama',
        'nilai_baru',
        'alasan',
        'aktor_id',
    ];

    protected function casts(): array
    {
        return [
            'slot_id' => 'integer',
            'aktor_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(AbsensiGuruSlot::class, 'slot_id');
    }
}
