<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolProfile extends Model
{
    protected $fillable = [
        'principal_name',
        'principal_title',
        'principal_photo',
        'welcome_message',
    ];

    /**
     * Get the single school profile record, if it has been configured.
     */
    public static function current(): ?self
    {
        return static::query()->first();
    }

    /**
     * Get the public URL of the principal photo.
     */
    public function principalPhotoUrl(): ?string
    {
        return $this->principal_photo
            ? asset('storage/'.ltrim($this->principal_photo, '/'))
            : null;
    }
}
