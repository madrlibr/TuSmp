<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarAbsensiTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_absensi_admin_mengikuti_pola_section_datar_dan_memuat_rekap_tendik(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $html = $this->actingAs($admin)
            ->get(route('admin.rekap.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('<span id="sidebar-absensi-section" class="block px-2.5 pb-1.5', $html);
        $this->assertStringContainsString('aria-labelledby="sidebar-absensi-section"', $html);
        $this->assertStringNotContainsString('data-menu="absensi" x-data="{ buka: true }"', $html);
        $this->assertStringNotContainsString('data-menu="rekapitulasi"', $html);
        $this->assertStringContainsString('Rekap Tendik', $html);
    }

    public function test_state_aktif_rekap_tidak_saling_tumpang_tindih(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $kasus = [
            [route('admin.rekap.index'), 'Rekap Absensi'],
            [route('admin.rekap.guru.index'), 'Rekap Guru'],
            [route('admin.rekap.tendik.index'), 'Rekap Tendik'],
        ];

        foreach ($kasus as [$url, $labelAktif]) {
            $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();

            foreach (['Rekap Absensi', 'Rekap Guru', 'Rekap Tendik'] as $label) {
                $aktif = $this->apakahMenuAktif($html, $label);

                $this->assertSame(
                    $label === $labelAktif,
                    $aktif,
                    "Menu {$label} seharusnya ".($label === $labelAktif ? 'aktif' : 'tidak aktif')." di {$url}"
                );
            }
        }
    }

    private function apakahMenuAktif(string $html, string $label): bool
    {
        foreach (preg_split('/<a\b/', $html) as $bagian) {
            $potongan = explode('</a>', $bagian, 2)[0];

            if (str_contains($potongan, 'aria-current="page"')
                && str_contains($potongan, '<span class="truncate">'.$label.'</span>')) {
                return true;
            }
        }

        return false;
    }
}
