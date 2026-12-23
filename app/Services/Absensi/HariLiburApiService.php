<?php

namespace App\Services\Absensi;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Ambil & normalisasi daftar hari libur nasional dari API publik
 * https://api-harilibur.netlify.app/
 *
 * Respons API: [{ holiday_date: '2026-06-1', holiday_name: '...', is_national_holiday: true }, ...]
 * - tanggal tidak selalu zero-padded → dinormalisasi ke Y-m-d
 * - duplikat tanggal digabung namanya
 * - hanya libur nasional (is_national_holiday = true) yang dipakai
 */
final class HariLiburApiService
{
    /**
     * @return array<int, array{tanggal: string, nama: string}>
     */
    public static function fetch(int $year): array
    {
        $response = Http::timeout((int) config('hari_libur.timeout', 15))
            ->retry(2, 300)
            ->acceptJson()
            ->get((string) config('hari_libur.url'), ['year' => $year]);

        $response->throw();

        $json = $response->json();

        if (! is_array($json)) {
            throw new RuntimeException('Format respons API hari libur tidak dikenal.');
        }

        $items = [];
        $seen = [];

        foreach ($json as $row) {
            if (! is_array($row) || empty($row['is_national_holiday'])) {
                continue;
            }

            $raw = trim((string) ($row['holiday_date'] ?? ''));
            $nama = trim((string) ($row['holiday_name'] ?? ''));

            if ($raw === '' || $nama === '') {
                continue;
            }

            $tanggal = self::normalizeDate($raw);

            if ($tanggal === null || substr($tanggal, 0, 4) !== (string) $year) {
                continue;
            }

            if (isset($seen[$tanggal])) {
                if (! str_contains($seen[$tanggal], $nama)) {
                    $seen[$tanggal] .= ', '.$nama;

                    foreach ($items as &$item) {
                        if ($item['tanggal'] === $tanggal) {
                            $item['nama'] = $seen[$tanggal];
                            break;
                        }
                    }
                    unset($item);
                }

                continue;
            }

            $seen[$tanggal] = $nama;
            $items[] = ['tanggal' => $tanggal, 'nama' => $nama];
        }

        usort($items, fn (array $a, array $b): int => strcmp($a['tanggal'], $b['tanggal']));

        return $items;
    }

    private static function normalizeDate(string $raw): ?string
    {
        $parts = explode('-', $raw);

        if (count($parts) !== 3) {
            return null;
        }

        [$year, $month, $day] = array_map('intval', $parts);
        $date = Carbon::createFromFormat('!Y-n-j', "{$year}-{$month}-{$day}");

        if (! $date
            || (int) $date->format('Y') !== $year
            || (int) $date->format('n') !== $month
            || (int) $date->format('j') !== $day) {
            return null;
        }

        return $date->toDateString();
    }
}
