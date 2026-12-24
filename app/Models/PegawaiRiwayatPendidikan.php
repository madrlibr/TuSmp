<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PegawaiRiwayatPendidikan extends Model
{
    use HasFactory;

    protected $table = 'pegawai_riwayat_pendidikans';

    protected $fillable = [
        'guru_id',
        'jenjang',
        'nama_institusi',
        'jurusan_prodi',
        'tahun_masuk',
        'tahun_lulus',
        'nomor_ijazah',
        'gelar',
        'keterangan',
    ];

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }
}
