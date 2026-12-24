<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PegawaiRiwayatJabatan extends Model
{
    use HasFactory;

    protected $table = 'pegawai_riwayat_jabatans';

    protected $fillable = [
        'guru_id',
        'jenis',
        'nama_jabatan_pangkat',
        'golongan_ruang',
        'no_sk',
        'tanggal_sk',
        'tmt',
        'pejabat_penetap',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_sk' => 'date',
        'tmt' => 'date',
    ];

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }
}
