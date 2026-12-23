<?php

namespace Tests\Feature\Admin;

use App\Models\JadwalHarian;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class JadwalHarianCrudTest extends TestCase
{
    use RefreshDatabase;

    private const HARI = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];

    private function tahunTanpaJadwal(): TahunAjaran
    {
        return TahunAjaran::create([
            'nama' => '2027/2028 - Ganjil',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2027-07-12',
            'tanggal_selesai' => '2027-12-18',
            'is_active' => false,
        ]);
    }

    public function test_guru_tidak_bisa_mengakses_halaman_jadwal_harian(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->get(route('admin.jadwal-harian.index'))
            ->assertForbidden();
    }

    public function test_admin_bisa_melihat_jadwal_tujuh_hari_dan_field_sesuai_kamus(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $this->seed();

        $this->actingAs($admin)
            ->get(route('admin.jadwal-harian.index'))
            ->assertOk()
            ->assertSee('Kelola Jadwal Harian')
            ->assertSee('Senin')
            ->assertSee('Minggu')
            ->assertSee('name="tahun_ajaran_id"', false)
            ->assertSee('name="jadwal[0][jam_masuk]"', false)
            ->assertSee('name="jadwal[0][toleransi_terlambat]"', false)
            ->assertSee('name="jadwal[0][jam_auto_alpa]"', false)
            ->assertSee('name="jadwal[0][jam_mulai_pulang]"', false)
            ->assertSee('name="jadwal[0][durasi_pulang]"', false)
            ->assertSee('name="jadwal[0][is_libur]"', false);
    }

    public function test_halaman_jadwal_membuat_tujuh_baris_untuk_tahun_ajaran_baru(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahun = $this->tahunTanpaJadwal();

        $response = $this->actingAs($admin)
            ->get(route('admin.jadwal-harian.index', ['tahun_ajaran_id' => $tahun->id]))
            ->assertOk()
            ->assertDontSee('Tambah Jadwal');

        foreach (self::HARI as $hari) {
            $response->assertSee(ucfirst($hari));
        }

        $this->assertSame(7, JadwalHarian::where('tahun_ajaran_id', $tahun->id)->count());
    }

    public function test_tidak_ada_rute_tambah_dan_hapus_jadwal(): void
    {
        $this->assertFalse(Route::has('admin.jadwal-harian.store'));
        $this->assertFalse(Route::has('admin.jadwal-harian.destroy'));
    }

    public function test_validasi_menolak_jam_auto_alpa_sebelum_batas_toleransi(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahun = $this->tahunTanpaJadwal();
        $jadwal = JadwalHarian::create([
            'tahun_ajaran_id' => $tahun->id,
            'hari' => 'selasa',
            'jam_masuk' => '07:00',
            'toleransi_terlambat' => 15,
            'jam_auto_alpa' => '07:45',
            'jam_mulai_pulang' => '15:00',
            'durasi_pulang' => 30,
            'is_libur' => false,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.jadwal-harian.update', $jadwal), [
                'tahun_ajaran_id' => $tahun->id,
                'hari' => 'selasa',
                'jam_masuk' => '07:00',
                'toleransi_terlambat' => 30,
                'jam_auto_alpa' => '07:20',
                'jam_mulai_pulang' => '15:00',
                'durasi_pulang' => 30,
            ])
            ->assertSessionHasErrors(['jam_auto_alpa']);
    }

    public function test_menyimpan_form_terkirim_dengan_notasi_bracket_php(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahun = $this->tahunTanpaJadwal();

        $this->actingAs($admin)
            ->get(route('admin.jadwal-harian.index', ['tahun_ajaran_id' => $tahun->id]));

        $jadwal = JadwalHarian::where('tahun_ajaran_id', $tahun->id)->orderBy('id')->get();
        $payload = ['_method' => 'PUT', 'tahun_ajaran_id' => $tahun->id];

        foreach ($jadwal as $index => $item) {
            $payload["jadwal[{$index}][id]"] = $item->id;
            $payload["jadwal[{$index}][jam_masuk]"] = '07:15';
            $payload["jadwal[{$index}][toleransi_terlambat]"] = 15;
            $payload["jadwal[{$index}][jam_auto_alpa]"] = '08:00';
            $payload["jadwal[{$index}][jam_mulai_pulang]"] = '15:00';
            $payload["jadwal[{$index}][durasi_pulang]"] = 30;
            $payload["jadwal[{$index}][is_libur]"] = 0;
        }

        parse_str(http_build_query($payload), $parsed);

        $this->actingAs($admin)
            ->put(route('admin.jadwal-harian.update-all'), $parsed)
            ->assertSessionHas('toast_success')
            ->assertSessionDoesntHaveErrors();

        $this->assertSame(7, JadwalHarian::where('tahun_ajaran_id', $tahun->id)->where('jam_masuk', '07:15')->count());
    }

    public function test_admin_bisa_menyimpan_tujuh_baris_sekaligus(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahun = $this->tahunTanpaJadwal();

        $this->actingAs($admin)
            ->get(route('admin.jadwal-harian.index', ['tahun_ajaran_id' => $tahun->id]))
            ->assertOk()
            ->assertSee('Simpan Jadwal')
            ->assertSee('Catatan')
            ->assertSee(':required="! libur[', false)
            ->assertSee('x-model="libur[', false);

        $jadwal = JadwalHarian::where('tahun_ajaran_id', $tahun->id)->orderBy('id')->get();
        $data = $jadwal->map(fn (JadwalHarian $item): array => [
            'id' => $item->id,
            'jam_masuk' => '06:45',
            'toleransi_terlambat' => 10,
            'jam_auto_alpa' => '07:15',
            'jam_mulai_pulang' => '14:00',
            'durasi_pulang' => 45,
            'is_libur' => 0,
            'catatan' => 'Catatan uji',
        ])->all();

        $this->actingAs($admin)
            ->put(route('admin.jadwal-harian.update-all'), [
                'tahun_ajaran_id' => $tahun->id,
                'jadwal' => $data,
            ])
            ->assertSessionHas('toast_success');

        $this->assertSame(7, JadwalHarian::where('tahun_ajaran_id', $tahun->id)
            ->where('jam_masuk', '06:45')
            ->where('catatan', 'Catatan uji')
            ->count());
    }

    public function test_admin_bisa_menyimpan_jadwal_dengan_hari_libur_dicentang(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahun = $this->tahunTanpaJadwal();

        $this->actingAs($admin)
            ->get(route('admin.jadwal-harian.index', ['tahun_ajaran_id' => $tahun->id]));

        $jadwal = JadwalHarian::where('tahun_ajaran_id', $tahun->id)->orderBy('id')->get();
        $data = $jadwal->map(fn (JadwalHarian $item): array => [
            'id' => $item->id,
            'jam_masuk' => $item->hari === 'selasa' ? '20:20' : '07:00',
            'toleransi_terlambat' => 15,
            'jam_auto_alpa' => $item->hari === 'selasa' ? '21:45' : '07:45',
            'jam_mulai_pulang' => $item->hari === 'selasa' ? '23:04' : '15:00',
            'durasi_pulang' => $item->hari === 'selasa' ? 5 : 30,
            'is_libur' => in_array($item->hari, ['sabtu', 'minggu'], true) ? 1 : 0,
            'catatan' => null,
        ])->all();

        $this->actingAs($admin)
            ->put(route('admin.jadwal-harian.update-all'), [
                'tahun_ajaran_id' => $tahun->id,
                'jadwal' => $data,
            ])
            ->assertSessionHas('toast_success');
    }

    public function test_jam_kosong_pada_hari_libur_tetap_bisa_disimpan(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahun = $this->tahunTanpaJadwal();

        $this->actingAs($admin)
            ->get(route('admin.jadwal-harian.index', ['tahun_ajaran_id' => $tahun->id]));

        $jadwal = JadwalHarian::where('tahun_ajaran_id', $tahun->id)->orderBy('id')->get();
        $data = $jadwal->map(function (JadwalHarian $item): array {
            $libur = $item->hari === 'minggu';

            return [
                'id' => $item->id,
                'jam_masuk' => $libur ? '' : '07:00',
                'toleransi_terlambat' => 15,
                'jam_auto_alpa' => $libur ? '' : '07:45',
                'jam_mulai_pulang' => $libur ? '' : '15:00',
                'durasi_pulang' => 30,
                'is_libur' => $libur ? 1 : 0,
                'catatan' => null,
            ];
        })->all();

        $this->actingAs($admin)
            ->put(route('admin.jadwal-harian.update-all'), [
                'tahun_ajaran_id' => $tahun->id,
                'jadwal' => $data,
            ])
            ->assertSessionHas('toast_success')
            ->assertSessionDoesntHaveErrors();
    }

    public function test_admin_bisa_mengubah_jadwal_harian(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahun = $this->tahunTanpaJadwal();
        $jadwal = JadwalHarian::create([
            'tahun_ajaran_id' => $tahun->id,
            'hari' => 'kamis',
            'jam_masuk' => '07:00',
            'toleransi_terlambat' => 15,
            'jam_auto_alpa' => '07:45',
            'jam_mulai_pulang' => '15:00',
            'durasi_pulang' => 30,
            'is_libur' => false,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.jadwal-harian.update', $jadwal), [
                'tahun_ajaran_id' => $tahun->id,
                'hari' => 'kamis',
                'jam_masuk' => '06:30',
                'toleransi_terlambat' => 15,
                'jam_auto_alpa' => '07:15',
                'jam_mulai_pulang' => '10:00',
                'durasi_pulang' => 15,
                'is_libur' => 0,
            ])
            ->assertRedirect(route('admin.jadwal-harian.index', ['tahun_ajaran_id' => $tahun->id]))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('jadwal_harian', [
            'id' => $jadwal->id,
            'jam_masuk' => '06:30',
            'jam_mulai_pulang' => '10:00',
            'durasi_pulang' => 15,
        ]);
    }
}
