<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BerkasGuru extends Model
{
    use HasFactory;

    protected $table = 'berkas_gurus';

    protected $fillable = [
        'kode',
        'nama_berkas',
        'kategori',
        'keterangan',
        'format_diizinkan',
        'max_size_mb',
        'wajib',
        'status',
        'urutan',
    ];

    protected $casts = [
        'wajib' => 'boolean',
        'status' => 'boolean',
        'max_size_mb' => 'integer',
        'urutan' => 'integer',
    ];

    public const KATEGORI_LIST = [
        'Identitas Diri',
        'Kepegawaian & SK',
        'Kualifikasi & Ijazah',
        'Kesejahteraan & Asuransi',
        'Sertifikasi & Pelatihan',
        'Lainnya',
    ];

    /**
     * Relationship: Berkas digital yang diunggah dengan kategori/kode ini.
     */
    public function dokumens(): HasMany
    {
        return $this->hasMany(PegawaiDokumen::class, 'kategori_dokumen', 'kode');
    }

    /**
     * Scope: Filter jenis berkas yang aktif.
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', true);
    }

    /**
     * Scope: Filter jenis berkas yang wajib.
     */
    public function scopeWajib(Builder $query): Builder
    {
        return $query->where('wajib', true);
    }

    /**
     * Scope: Pencarian kode, nama, kategori, atau keterangan.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('kode', 'like', "%{$term}%")
                ->orWhere('nama_berkas', 'like', "%{$term}%")
                ->orWhere('kategori', 'like', "%{$term}%")
                ->orWhere('keterangan', 'like', "%{$term}%");
        });
    }

    /**
     * Accessor: Jumlah berkas digital yang sudah diunggah untuk jenis ini.
     */
    public function getTotalDiunggahAttribute(): int
    {
        return $this->dokumens()->count();
    }

    /**
     * Accessor: Jumlah pegawai yang sudah memiliki minimal 1 berkas jenis ini.
     */
    public function getTotalPegawaiMemilikiAttribute(): int
    {
        return $this->dokumens()->distinct('guru_id')->count('guru_id');
    }
}
