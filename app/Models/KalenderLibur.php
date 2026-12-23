<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use InvalidArgumentException;

class KalenderLibur extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'kalender_libur';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tahun_ajaran_id',
        'jenis',
        'cakupan',
        'tipe',
        'tanggal_mulai',
        'tanggal_selesai',
        'target_tingkat_id',
        'target_kelas_id',
        'target_kelas_ids',
        'keterangan',
        'created_by',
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
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'target_tingkat_id' => 'integer',
            'target_kelas_id' => 'integer',
            'target_kelas_ids' => 'array',
            'created_by' => 'integer',
        ];
    }

    /**
     * Keep the target consistent with the cakupan on every write.
     */
    protected static function booted(): void
    {
        static::saving(function (self $libur): void {
            if ($libur->tanggal_selesai->lt($libur->tanggal_mulai)) {
                throw new InvalidArgumentException('Tanggal selesai tidak boleh sebelum tanggal mulai.');
            }

            if ($libur->jenis === 'satuan'
                && $libur->tanggal_selesai->toDateString() !== $libur->tanggal_mulai->toDateString()) {
                throw new InvalidArgumentException('Libur satuan harus memiliki tanggal mulai dan selesai yang sama.');
            }

            $adaKelas = $libur->target_kelas_id !== null || ! empty($libur->target_kelas_ids);

            $targetValid = match ($libur->cakupan) {
                'seluruh' => $libur->target_tingkat_id === null && ! $adaKelas,
                'tingkat' => $libur->target_tingkat_id !== null && ! $adaKelas,
                'kelas' => $libur->target_tingkat_id === null && $adaKelas,
                default => false,
            };

            if (! $targetValid) {
                throw new InvalidArgumentException('Target libur harus sesuai dengan cakupan (seluruh, tingkat, atau kelas).');
            }
        });
    }

    /**
     * Get the academic year this entry belongs to.
     */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    /**
     * Get the targeted tingkat, if any.
     */
    public function targetTingkat(): BelongsTo
    {
        return $this->belongsTo(Tingkat::class, 'target_tingkat_id');
    }

    /**
     * Get the targeted kelas (rombel), if any.
     */
    public function targetKelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'target_kelas_id');
    }

    /**
     * All targeted class IDs (multi-select with legacy single-field fallback).
     *
     * @return list<int>
     */
    public function daftarKelasIds(): array
    {
        return array_values(array_unique(array_filter(array_map(
            'intval',
            array_merge((array) ($this->target_kelas_ids ?? []), $this->target_kelas_id ? [$this->target_kelas_id] : [])
        ))));
    }

    /**
     * Get the special schedule attached to this entry.
     */
    public function jadwalKhusus(): HasOne
    {
        return $this->hasOne(JadwalKhusus::class, 'kalender_libur_id');
    }
}
