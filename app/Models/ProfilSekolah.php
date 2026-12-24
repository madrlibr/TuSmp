<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * Adapter nama/atribut profil sekolah untuk modul kepegawaian (master tunggal SchoolProfile).
 */
class ProfilSekolah extends SchoolProfile
{
    protected $table = 'school_profiles';

    protected function namaSekolah(): Attribute
    {
        return Attribute::get(fn (): string => (string) config('school.name'));
    }

    protected function alamatLengkap(): Attribute
    {
        return Attribute::get(fn (): string => (string) config('school.address'));
    }

    protected function alamat(): Attribute
    {
        return Attribute::get(fn (): string => (string) config('school.address'));
    }

    protected function npsn(): Attribute
    {
        return Attribute::get(fn (): string => (string) config('school.npsn'));
    }

    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => null);
    }

    protected function website(): Attribute
    {
        return Attribute::get(fn (): string => (string) config('app.url'));
    }
}
