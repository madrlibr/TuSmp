<?php

namespace Tests\Feature\Admin;

use App\Models\KalenderLibur;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HariLiburApiTest extends TestCase
{
    use RefreshDatabase;

    private function palsukanApi(): void
    {
        Http::fake([
            '*' => Http::response([
                ['holiday_date' => '2026-01-1', 'holiday_name' => 'Tahun Baru Masehi', 'is_national_holiday' => true],
                ['holiday_date' => '2026-06-1', 'holiday_name' => 'Hari Raya Idul Fitri', 'is_national_holiday' => true],
                ['holiday_date' => '2026-06-1', 'holiday_name' => 'Hari Raya Idul Fitri', 'is_national_holiday' => true],
                ['holiday_date' => '2026-12-25', 'holiday_name' => 'Libur Daerah', 'is_national_holiday' => false],
            ]),
        ]);
    }

    public function test_pratinjau_libur_nasional_menormalisasi_tanggal_dan_duplikat(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $this->palsukanApi();

        $this->actingAs($admin)
            ->get(route('admin.kalender-libur.api', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Tarik Libur Nasional dari API')
            ->assertSee('01 Januari 2026')
            ->assertSee('01 Juni 2026')
            ->assertSee('2 hari libur nasional ditemukan')
            ->assertDontSee('Libur Daerah');
    }

    public function test_simpan_libur_terpilih_idempoten(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $this->palsukanApi();

        $data = [
            'tanggal' => ['2026-01-01', '2026-06-01'],
            'nama' => ['Tahun Baru Masehi', 'Hari Raya Idul Fitri'],
            'tipe' => ['libur_penuh', 'acara'],
        ];

        $this->actingAs($admin)
            ->post(route('admin.kalender-libur.api.store'), $data)
            ->assertSessionHas('toast_success');

        $this->assertSame(2, KalenderLibur::count());
        $this->assertSame(1, KalenderLibur::query()
            ->whereDate('tanggal_mulai', '2026-06-01')
            ->where('tipe', 'acara')
            ->where('cakupan', 'seluruh')
            ->count());

        $this->actingAs($admin)
            ->post(route('admin.kalender-libur.api.store'), $data)
            ->assertSessionHas('toast_success');

        $this->assertSame(2, KalenderLibur::count());
    }
}
