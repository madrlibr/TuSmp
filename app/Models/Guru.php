<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Guru extends Model
{
    use HasFactory;

    protected $table = 'gurus';

    protected $fillable = [
        'user_id',
        'nama_lengkap',
        'nik',
        'nuptk',
        'nip',
        'nip_yayasan',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'agama_id',
        'status_perkawinan',
        'nomor_kk',
        'foto',
        'telepon',
        'email',
        'alamat',
        'provinsi',
        'kabupaten',
        'kecamatan',
        'desa',
        'rt',
        'rw',
        'kode_pos',
        'status_kepegawaian',
        'jabatan',
        'pangkat_golongan',
        'tmt_golongan',
        'tmt_jabatan',
        'masa_kerja_tahun',
        'masa_kerja_bulan',
        'karpeg',
        'karis_karsu',
        'nomor_taspen',
        'nomor_bpjs',
        'nomor_serdik',
        'nomor_npwp',
        'lokasi_arsip_fisik',
        'lokasi_arsip_id',
        'no_sk_pengangkatan',
        'tanggal_sk',
        'tmt_kerja',
        'status_aktif',
        'unit_kerja',
        'pendidikan_terakhir',
        'jurusan_prodi',
        'nama_institusi',
        'tahun_lulus',
        'gelar',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'tanggal_sk' => 'date',
        'tmt_kerja' => 'date',
        'tmt_golongan' => 'date',
        'tmt_jabatan' => 'date',
        'masa_kerja_tahun' => 'integer',
        'masa_kerja_bulan' => 'integer',
        'status_aktif' => 'boolean',
    ];

    /**
     * Gunakan NIP Yayasan sebagai route key untuk URL (fallback ke id jika kosong).
     */
    public function getRouteKey()
    {
        return ! empty($this->nip_yayasan) ? (string) $this->nip_yayasan : (string) $this->id;
    }

    /**
     * Cari guru berdasarkan NIP Yayasan atau ID.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        return $this->where('nip_yayasan', $value)
            ->orWhere('id', $value)
            ->first() ?? abort(404, 'Data guru tidak ditemukan.');
    }

    /**
     * Relationship: User account
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relationship: Agama
     */
    public function agama()
    {
        return $this->belongsTo(Agama::class, 'agama_id');
    }

    /**
     * Relationship: Kelas Wali
     */
    public function kelasWali()
    {
        return $this->belongsToMany(Kelas::class, 'riwayat_wali_kelas', 'guru_id', 'kelas_id')
            ->wherePivot('status', 'aktif')
            ->withPivot(['tahun_ajaran_id', 'tanggal_mulai', 'status']);
    }

    /**
     * Relationship: Susunan Keluarga Pegawai (Buku Induk)
     */
    public function keluargas()
    {
        return $this->hasMany(PegawaiKeluarga::class, 'guru_id')->orderBy('id', 'asc');
    }

    /**
     * Relationship: Riwayat Jenjang Pendidikan Pegawai (Buku Induk)
     */
    public function riwayatPendidikans()
    {
        return $this->hasMany(PegawaiRiwayatPendidikan::class, 'guru_id')->orderBy('tahun_lulus', 'asc');
    }

    /**
     * Relationship: Riwayat Jabatan / Kepangkatan (Buku Induk & DUK)
     */
    public function riwayatJabatans()
    {
        return $this->hasMany(PegawaiRiwayatJabatan::class, 'guru_id')->orderBy('tmt', 'desc');
    }

    /**
     * Relationship: Berkas & Arsip Dokumen Digital (File Perorangan)
     */
    public function dokumens()
    {
        return $this->hasMany(PegawaiDokumen::class, 'guru_id')->orderBy('id', 'desc');
    }

    /**
     * Accessor: Full Name with Title
     */
    public function getNamaGelarAttribute(): string
    {
        if ($this->gelar) {
            return $this->nama_lengkap.', '.$this->gelar;
        }

        return $this->nama_lengkap;
    }

    /**
     * Accessor: Masa Kerja Terformat
     */
    public function getMasaKerjaFormattedAttribute(): string
    {
        $tahun = (int) ($this->masa_kerja_tahun ?? 0);
        $bulan = (int) ($this->masa_kerja_bulan ?? 0);

        if ($tahun === 0 && $bulan === 0) {
            return '-';
        }

        return "{$tahun} Thn {$bulan} Bln";
    }

    /**
     * Accessor: Status Kelengkapan Dokumen Pegawai
     */
    public function getKelengkapanDokumenAttribute(): array
    {
        $uploaded = $this->dokumens->pluck('kategori_dokumen')->unique()->toArray();
        $required = BerkasGuru::where('status', true)->where('wajib', true)->pluck('kode')->toArray();
        if (empty($required)) {
            $required = ['sk_pengangkatan', 'ktp', 'kk', 'ijazah', 'npwp'];
        }
        $coreMissing = array_diff($required, $uploaded);

        return [
            'total_uploaded' => count($this->dokumens),
            'unique_categories' => count($uploaded),
            'is_core_complete' => empty($coreMissing),
            'missing_core' => array_values($coreMissing),
        ];
    }

    /**
     * Accessor: Photo URL
     */
    public function getFotoUrlAttribute(): ?string
    {
        if ($this->foto && Storage::disk('public')->exists($this->foto)) {
            return asset('storage/'.$this->foto);
        }

        return null;
    }

    /**
     * Relasi ke rombel/kelas yang diampu sebagai wali kelas
     */
    public function assignedKelas(): HasMany
    {
        return $this->hasMany(Kelas::class, 'guru_id');
    }

    /**
     * Scope: Aktif
     */
    public function scopeAktif($query)
    {
        return $query->where('status_aktif', true);
    }

    /**
     * Relationship: Lokasi Arsip Fisik Terdaftar.
     */
    public function lokasiArsip(): BelongsTo
    {
        return $this->belongsTo(LokasiArsip::class, 'lokasi_arsip_id');
    }

    /**
     * Scope: Urutkan Sesuai Hirarki Resmi Daftar Urut Kepangkatan (DUK)
     * Kriteria Berurutan:
     * 1. Pangkat / Golongan Ruang (IV/e tertinggi s.d. I/a terendah)
     * 2. TMT Golongan (paling awal / terlama di golongan tsb)
     * 3. TMT Jabatan / TMT Kerja
     * 4. Masa Kerja Total (tahun & bulan terbanyak)
     * 5. Jenjang Pendidikan Formal & Tahun Lulus
     * 6. Tanggal Lahir (usia lebih tua / lebih senior)
     */
    public function scopeOrderByDuk($query)
    {
        return $query
            ->orderByRaw("
                CASE 
                    WHEN pangkat_golongan LIKE '%IV/e%' THEN 17
                    WHEN pangkat_golongan LIKE '%IV/d%' THEN 16
                    WHEN pangkat_golongan LIKE '%IV/c%' THEN 15
                    WHEN pangkat_golongan LIKE '%IV/b%' THEN 14
                    WHEN pangkat_golongan LIKE '%IV/a%' THEN 13
                    WHEN pangkat_golongan LIKE '%III/d%' THEN 12
                    WHEN pangkat_golongan LIKE '%III/c%' THEN 11
                    WHEN pangkat_golongan LIKE '%III/b%' THEN 10
                    WHEN pangkat_golongan LIKE '%III/a%' THEN 9
                    WHEN pangkat_golongan LIKE '%II/d%' THEN 8
                    WHEN pangkat_golongan LIKE '%II/c%' THEN 7
                    WHEN pangkat_golongan LIKE '%II/b%' THEN 6
                    WHEN pangkat_golongan LIKE '%II/a%' THEN 5
                    WHEN pangkat_golongan LIKE '%I/d%' THEN 4
                    WHEN pangkat_golongan LIKE '%I/c%' THEN 3
                    WHEN pangkat_golongan LIKE '%I/b%' THEN 2
                    WHEN pangkat_golongan LIKE '%I/a%' THEN 1
                    ELSE 0
                END DESC
            ")
            ->orderByRaw("CASE WHEN tmt_golongan IS NOT NULL THEN tmt_golongan ELSE '9999-12-31' END ASC")
            ->orderByRaw("CASE WHEN tmt_kerja IS NOT NULL THEN tmt_kerja ELSE '9999-12-31' END ASC")
            ->orderByRaw('(COALESCE(masa_kerja_tahun, 0) * 12 + COALESCE(masa_kerja_bulan, 0)) DESC')
            ->orderByRaw("
                CASE
                    WHEN pendidikan_terakhir LIKE '%S3%' THEN 6
                    WHEN pendidikan_terakhir LIKE '%S2%' THEN 5
                    WHEN pendidikan_terakhir LIKE '%S1%' OR pendidikan_terakhir LIKE '%D4%' THEN 4
                    WHEN pendidikan_terakhir LIKE '%D3%' THEN 3
                    WHEN pendidikan_terakhir LIKE '%D2%' OR pendidikan_terakhir LIKE '%D1%' THEN 2
                    ELSE 1
                END DESC
            ")
            ->orderByRaw("CASE WHEN tanggal_lahir IS NOT NULL THEN tanggal_lahir ELSE '9999-12-31' END ASC");
    }
}
