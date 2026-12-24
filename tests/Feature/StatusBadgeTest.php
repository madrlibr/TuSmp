<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class StatusBadgeTest extends TestCase
{
    public function test_warna_badge_status_sesuai_ketentuan(): void
    {
        $warna = [
            'hadir' => 'bg-emerald-50 text-emerald-800',
            'terlambat' => 'bg-orange-50 text-orange-800',
            'sakit' => 'bg-amber-50 text-amber-800',
            'izin' => 'bg-blue-50 text-blue-800',
            'alpa' => 'bg-red-50 text-red-800',
        ];

        foreach ($warna as $status => $kelas) {
            $html = Blade::render('<x-status-badge :status="$status" />', ['status' => $status]);

            $this->assertStringContainsString($kelas, $html);
            $this->assertStringContainsString(ucfirst($status), $html);
        }
    }
}
