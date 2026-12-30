<?php

namespace Tests\Feature\Admin;

use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\MataPelajaran;
use App\Models\User;
use Database\Seeders\GuruDemoSeeder;
use Database\Seeders\JadwalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_membuat_tujuh_guru_terhubung_ke_akun_mata_pelajaran_dan_jadwal(): void
    {
        $this->seed();
        $this->seed(GuruDemoSeeder::class);
        $this->seed(JadwalDemoSeeder::class);

        $this->assertSame(7, Guru::query()->count());
        $this->assertSame(7, Guru::query()->whereNotNull('user_id')->count());
        $this->assertSame(7, User::query()->where('role', User::ROLE_GURU)
            ->whereIn('email', ['guru1@tusmp.sch.id', 'guru2@tusmp.sch.id', 'guru3@tusmp.sch.id', 'guru4@tusmp.sch.id', 'guru5@tusmp.sch.id', 'guru6@tusmp.sch.id', 'guru7@tusmp.sch.id'])
            ->count());

        $guruIds = Guru::query()->pluck('id')->all();
        $this->assertTrue(MataPelajaran::query()->whereNull('guru_id')->doesntExist());
        $this->assertTrue(MataPelajaran::query()->whereIn('guru_id', $guruIds)->count() >= 7);

        $jadwalTerhubung = JadwalPelajaran::query()
            ->whereHas('mataPelajaran', fn ($query) => $query->whereIn('guru_id', $guruIds))
            ->count();
        $this->assertGreaterThan(0, $jadwalTerhubung);
        $this->assertSame(JadwalPelajaran::query()->count(), $jadwalTerhubung);

        // Idempoten saat dijalankan ulang.
        $this->seed(GuruDemoSeeder::class);
        $this->assertSame(7, Guru::query()->count());
    }

    public function test_seeder_dapat_dijalankan_sebelum_jadwal_demo_seeder(): void
    {
        $this->seed();
        $this->seed(GuruDemoSeeder::class);
        $this->seed(JadwalDemoSeeder::class);

        $this->assertSame(7, Guru::query()->count());
        $this->assertTrue(MataPelajaran::query()->whereNull('guru_id')->doesntExist());
    }
}
