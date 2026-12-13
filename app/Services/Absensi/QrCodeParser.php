<?php

namespace App\Services\Absensi;

use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

final class QrCodeParser
{
    /**
     * Extract a NISN from a QR payload.
     *
     * The canonical form is `S:<NISN>`. Legacy card URLs are matched with the
     * configurable patterns in config/absensi.php, each using a named `nisn` group.
     *
     * @throws InvalidArgumentException when the payload cannot be recognized
     */
    public function parse(string $payload): string
    {
        $payload = trim($payload);

        if (preg_match('/^S:(\d+)$/', $payload, $matches) === 1) {
            return $matches[1];
        }

        foreach ((array) config('absensi.qr_legacy_patterns', []) as $pattern) {
            if (! is_string($pattern)) {
                continue;
            }

            if (@preg_match($pattern, $payload, $matches) === 1
                && isset($matches['nisn'])
                && $matches['nisn'] !== '') {
                return (string) $matches['nisn'];
            }
        }

        Log::warning('Format QR absensi tidak dikenali.', ['payload' => $payload]);

        throw new InvalidArgumentException('Format QR tidak dikenali. Lapor ke piket.');
    }

    /**
     * Extract a user id from a teacher card QR with the `G:<user_id>` format.
     *
     * @throws InvalidArgumentException when the payload is not a teacher QR
     */
    public function parseGuru(string $payload): int
    {
        $payload = trim($payload);

        if (preg_match('/^G:(\d+)$/', $payload, $matches) === 1) {
            return (int) $matches[1];
        }

        Log::warning('Format QR guru tidak dikenali.', ['payload' => $payload]);

        throw new InvalidArgumentException('Format QR tidak dikenali. Lapor ke piket.');
    }
}
