<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PegawaiDokumen extends Model
{
    use HasFactory;

    protected $table = 'pegawai_dokumens';

    protected $fillable = [
        'guru_id',
        'kategori_dokumen',
        'nama_dokumen',
        'nomor_dokumen',
        'tanggal_terbit',
        'file_path',
        'file_nama_asli',
        'file_size',
        'file_ext',
        'lokasi_fisik',
        'lokasi_arsip_id',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_terbit' => 'date',
        'file_size' => 'integer',
    ];

    protected $appends = [
        'file_url',
        'is_image',
        'is_pdf',
        'kategori_label',
        'formatted_file_size',
    ];

    public const KATEGORI_OPTIONS = [
        'sk_pengangkatan' => 'SK Pengangkatan Awal / Berkala',
        'karpeg' => 'Kartu Pegawai (Karpeg)',
        'karis_karsu' => 'Kartu Istri / Suami (Karis/Karsu)',
        'taspen' => 'Kartu Taspen',
        'bpjs' => 'Kartu BPJS Kesehatan / Ketenagakerjaan',
        'serdik' => 'Sertifikat Pendidik (Serdik)',
        'ijazah' => 'Ijazah Pendidikan',
        'transkrip' => 'Transkrip Nilai Akademik',
        'ktp' => 'KTP / Identitas',
        'kk' => 'Kartu Keluarga (KK)',
        'npwp' => 'Kartu NPWP',
        'sertifikat_diklat' => 'Sertifikat Pelatihan / Diklat',
        'lainnya' => 'Dokumen Lainnya',
    ];

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function lokasiArsip(): BelongsTo
    {
        return $this->belongsTo(LokasiArsip::class, 'lokasi_arsip_id');
    }

    public function berkasGuru(): BelongsTo
    {
        return $this->belongsTo(BerkasGuru::class, 'kategori_dokumen', 'kode');
    }

    public function getFileUrlAttribute(): ?string
    {
        if (! $this->file_path) {
            return null;
        }

        if (str_starts_with($this->file_path, 'http://') || str_starts_with($this->file_path, 'https://')) {
            return $this->file_path;
        }

        return asset('storage/'.$this->file_path);
    }

    public function getIsImageAttribute(): bool
    {
        return in_array(strtolower($this->file_ext ?? ''), ['jpg', 'jpeg', 'png', 'webp', 'gif']);
    }

    public function getIsPdfAttribute(): bool
    {
        return strtolower($this->file_ext ?? '') === 'pdf';
    }

    public function getKategoriLabelAttribute(): string
    {
        $berkas = BerkasGuru::where('kode', $this->kategori_dokumen)->first();
        if ($berkas) {
            return $berkas->nama_berkas;
        }

        return self::KATEGORI_OPTIONS[$this->kategori_dokumen] ?? ucwords(str_replace('_', ' ', $this->kategori_dokumen));
    }

    public function getFormattedFileSizeAttribute(): string
    {
        if (! $this->file_size) {
            return '-';
        }

        if ($this->file_size >= 1048576) {
            return number_format($this->file_size / 1048576, 2).' MB';
        }

        if ($this->file_size >= 1024) {
            return number_format($this->file_size / 1024, 1).' KB';
        }

        return $this->file_size.' B';
    }
}
