<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Helper untuk query nama siswa yang kini diambil dari users.name via user_id.
 */
final class StudentNameQuery
{
    /**
     * Urutkan query siswa berdasarkan nama pada tabel users.
     */
    public static function orderByNama(Builder $query, string $arah = 'asc'): Builder
    {
        $arah = strtolower($arah) === 'desc' ? 'desc' : 'asc';

        return $query->orderByRaw('(select `name` from `users` where `users`.`id` = `students`.`user_id`) '.$arah);
    }

    /**
     * Cari nama siswa pada tabel users.
     */
    public static function whereNamaLike(Builder $query, string $cari): Builder
    {
        return $query->whereHas('user', fn (Builder $user): Builder => $user->where('name', 'like', '%'.$cari.'%'));
    }
}
