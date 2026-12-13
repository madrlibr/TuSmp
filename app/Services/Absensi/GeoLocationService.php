<?php

namespace App\Services\Absensi;

final class GeoLocationService
{
    private const EARTH_RADIUS_METERS = 6371000.0;

    /**
     * Great-circle distance between two coordinates in meters (haversine).
     */
    public function jarak(
        float $latitude1,
        float $longitude1,
        float $latitude2,
        float $longitude2,
    ): float {
        $lat1 = deg2rad($latitude1);
        $lat2 = deg2rad($latitude2);
        $deltaLat = deg2rad($latitude2 - $latitude1);
        $deltaLon = deg2rad($longitude2 - $longitude1);

        $a = sin($deltaLat / 2) ** 2
            + cos($lat1) * cos($lat2) * sin($deltaLon / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return self::EARTH_RADIUS_METERS * $c;
    }

    /**
     * Determine whether a scanned position is within the allowed radius.
     */
    public function dalamRadius(
        float $latitude,
        float $longitude,
        float $sekolahLatitude,
        float $sekolahLongitude,
        float $radiusMeter,
    ): bool {
        return $this->jarak($latitude, $longitude, $sekolahLatitude, $sekolahLongitude) <= $radiusMeter;
    }
}
