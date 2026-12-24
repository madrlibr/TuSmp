<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PegawaiKeluarga extends Model
{
    use HasFactory;

    protected $table = 'pegawai_keluargas';

    protected $fillable = [
        'guru_id',
        'hubungan',
        'nama',
        'nik',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'pekerjaan',
        'status_perkawinan',
        'dapat_tunjangan',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'dapat_tunjangan' => 'boolean',
    ];

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function getUsiaAttribute(): ?int
    {
        return $this->tanggal_lahir ? Carbon::parse($this->tanggal_lahir)->age : null;
    }
}
