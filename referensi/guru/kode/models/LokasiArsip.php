<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LokasiArsip extends Model
{
    use HasFactory;

    protected $table = 'lokasi_arsips';

    protected $fillable = [
        'kode_lokasi',
        'nama_lokasi',
        'gedung_ruang',
        'tipe_penyimpanan',
        'kategori',
        'baris_kolom',
        'kapasitas',
        'keterangan',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
        'kapasitas' => 'integer',
    ];

    public const TIPE_LIST = [
        'Lemari',
        'Rak',
        'Bantex',
        'Box File',
        'Filing Cabinet',
        'Lainnya',
    ];

    public const KATEGORI_LIST = [
        'Pegawai & Guru',
        'Siswa & Alumni',
        'Surat & Dokumen',
        'Keuangan & PPDB',
        'Umum',
    ];

    /**
     * Relationship: Guru yang ditempatkan di lokasi arsip ini.
     */
    public function gurus(): HasMany
    {
        return $this->hasMany(Guru::class, 'lokasi_arsip_id');
    }

    /**
     * Relationship: Berkas digital/dokumen fisik yang tersimpan di lokasi arsip ini.
     */
    public function dokumens(): HasMany
    {
        return $this->hasMany(PegawaiDokumen::class, 'lokasi_arsip_id');
    }

    /**
     * Scope: Filter lokasi aktif.
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', true);
    }

    /**
     * Scope: Pencarian kode, nama, ruangan, atau keterangan.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('kode_lokasi', 'like', "%{$term}%")
                ->orWhere('nama_lokasi', 'like', "%{$term}%")
                ->orWhere('gedung_ruang', 'like', "%{$term}%")
                ->orWhere('baris_kolom', 'like', "%{$term}%")
                ->orWhere('keterangan', 'like', "%{$term}%");
        });
    }

    /**
     * Accessor: Menghitung total arsip/berkas fisik yang tersimpan di lokasi ini.
     */
    public function getTotalBerkasAttribute(): int
    {
        $guruCount = Guru::where('lokasi_arsip_id', $this->id)
            ->orWhere(function ($q) {
                $q->whereNull('lokasi_arsip_id')
                    ->where(function ($sub) {
                        $sub->where('lokasi_arsip_fisik', $this->nama_lokasi)
                            ->orWhere('lokasi_arsip_fisik', $this->kode_lokasi);
                    });
            })->count();

        $dokumenCount = $this->dokumens()->count();

        return $guruCount + $dokumenCount;
    }

    /**
     * Accessor: Persentase kapasitas penggunaan ruang arsip (0-100%).
     */
    public function getPersentaseKapasitasAttribute(): int
    {
        if ($this->kapasitas <= 0) {
            return 0;
        }

        return (int) min(100, round(($this->total_berkas / $this->kapasitas) * 100));
    }

    /**
     * Accessor: Apakah lokasi arsip sudah mencapai batas kapasitasnya.
     */
    public function getIsPenuhAttribute(): bool
    {
        return $this->kapasitas > 0 && $this->total_berkas >= $this->kapasitas;
    }
}
