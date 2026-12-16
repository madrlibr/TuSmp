<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbsensiImportLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'absensi_import_logs';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tahun_ajaran_id',
        'nama_file',
        'jumlah_baris',
        'jumlah_berhasil',
        'jumlah_gagal',
        'aktor_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tahun_ajaran_id' => 'integer',
            'jumlah_baris' => 'integer',
            'jumlah_berhasil' => 'integer',
            'jumlah_gagal' => 'integer',
            'aktor_id' => 'integer',
        ];
    }

    /**
     * Get the academic year scope used for the import.
     */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }
}
