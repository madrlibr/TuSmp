<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class SchoolProfile extends Model
{
    protected $fillable = [
        'logo',
        'principal_name',
        'principal_title',
        'principal_photo',
        'welcome_message',
        'address',
        'phone',
        'email',
        'whatsapp',
        'operational_hours',
        'map_embed_url',
        'map_url',
        'tagline',
        'achievement_count',
        'instagram_url',
        'facebook_url',
        'youtube_url',
        'ppdb_url',
        'elearning_url',
    ];

    protected function casts(): array
    {
        return [
            'achievement_count' => 'integer',
        ];
    }

    /**
     * Get the single school profile record, if it has been configured.
     */
    public static function current(): ?self
    {
        return static::query()->first();
    }

    /**
     * Get the school address, falling back to the configured default.
     */
    public function displayAddress(): string
    {
        return filled($this->address)
            ? (string) $this->address
            : (string) config('school.address', 'Kecamatan Cipatat, Kabupaten Bandung Barat');
    }

    /**
     * Get a usable Google Maps embed URL.
     *
     * Accepts a pasted iframe snippet, an embed URL, or falls back to a
     * query-based embed generated from the school address.
     */
    public function mapsEmbedUrl(): string
    {
        $raw = trim((string) ($this->map_embed_url ?? ''));

        if ($raw !== '') {
            if (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $raw, $matches)) {
                return html_entity_decode($matches[1], ENT_QUOTES);
            }

            if (str_contains($raw, 'output=embed') || str_contains($raw, '/maps/embed')) {
                return $raw;
            }

            $query = parse_url($raw, PHP_URL_QUERY);

            if (is_string($query) && str_contains($query, 'q=')) {
                parse_str($query, $params);

                if (filled($params['q'] ?? null)) {
                    return 'https://www.google.com/maps?q='.urlencode((string) $params['q']).'&output=embed';
                }
            }
        }

        return 'https://www.google.com/maps?q='.urlencode($this->displayAddress()).'&output=embed';
    }

    /**
     * Get the "open in Google Maps" URL.
     */
    public function mapsUrl(): string
    {
        $raw = trim((string) ($this->map_url ?? ''));

        if ($raw !== '') {
            if (preg_match('/(?:href|src)=["\']([^"\']+)["\']/i', $raw, $matches)) {
                return html_entity_decode($matches[1], ENT_QUOTES);
            }

            return $raw;
        }

        return 'https://www.google.com/maps/search/?api=1&query='.urlencode($this->displayAddress());
    }

    /**
     * Get the WhatsApp click-to-chat URL, or null when not configured.
     */
    public function whatsappUrl(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) ($this->whatsapp ?? ''));

        if ($digits === '' || $digits === null) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
        }

        return 'https://wa.me/'.$digits;
    }

    /**
     * Get the public URL of the school logo.
     */
    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->logo
            ? asset('storage/'.ltrim($this->logo, '/'))
            : null);
    }

    /**
     * Get the logo as a base64 data URI for embedded PDF rendering.
     */
    public function logoDataUri(): ?string
    {
        if (! $this->logo || ! Storage::disk('public')->exists($this->logo)) {
            return null;
        }

        $path = Storage::disk('public')->path($this->logo);
        $mime = mime_content_type($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($path));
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
