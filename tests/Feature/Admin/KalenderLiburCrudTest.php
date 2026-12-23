<?php

namespace Tests\Feature\Admin;

use App\Models\JadwalKhusus;
use App\Models\KalenderLibur;
use App\Models\Kelas;
use App\Models\Tingkat;
use App\Models\User;
use App\Services\Absensi\JadwalResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class KalenderLiburCrudTest extends TestCase
{
    use RefreshDatabase;

    private function dataDasar(array $tambahan = []): array
    {
        return array_merge([
            'tahun_ajaran_id' => null,
            'jenis' => 'satuan',
            'cakupan' => 'seluruh',
            'tipe' => 'libur_penuh',
            'tanggal_mulai' => '2026-12-24',
            'tanggal_selesai' => '2026-12-24',
            'keterangan' => 'Libur Natal',
        ], $tambahan);
    }

    public function test_guru_tidak_bisa_mengakses_halaman_kalender_libur(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->get(route('admin.kalender-libur.index'))
            ->assertForbidden();
    }

    public function test_admin_bisa_melihat_daftar_dan_field_sesuai_kamus(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        KalenderLibur::create($this->dataDasar());

        $this->actingAs($admin)
            ->get(route('admin.kalender-libur.index'))
            ->assertOk()
            ->assertSee('Kelola Kalender Libur')
            ->assertSee('Libur Natal')
            ->assertSee('name="jenis"', false)
            ->assertSee('name="cakupan"', false)
            ->assertSee('name="tipe"', false)
            ->assertSee('name="tanggal_mulai"', false)
            ->assertSee('name="tanggal_selesai"', false)
            ->assertSee('name="target_tingkat_id"', false)
            ->assertSee('Berlaku untuk Kelas')
            ->assertSee('name="jam_mulai_pulang"', false);
    }

    public function test_halaman_kalender_memiliki_tampilan_bulanan(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.kalender-libur.index', ['bulan' => '2026-12']))
            ->assertOk()
            ->assertSee('Kalender Bulanan')
            ->assertSee('Desember 2026')
            ->assertSee('name="bulan"', false);
    }

    public function test_admin_bisa_menambah_libur_penuh_seluruh_sekolah(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->post(route('admin.kalender-libur.store'), $this->dataDasar())
            ->assertRedirect(route('admin.kalender-libur.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('kalender_libur', [
            'jenis' => 'satuan',
            'cakupan' => 'seluruh',
            'tipe' => 'libur_penuh',
            'created_by' => $admin->id,
        ]);
        $this->assertSame(0, JadwalKhusus::count());
    }

    public function test_libur_bisa_multi_select_beberapa_kelas(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $kelasA = Kelas::factory()->create(['nama_kelas' => 'VII A']);
        $kelasB = Kelas::factory()->create(['nama_kelas' => 'VII B']);

        $this->actingAs($admin)
            ->get(route('admin.kalender-libur.index'))
            ->assertOk()
            ->assertSee('name="target_kelas_ids[]"', false)
            ->assertSee('Berlaku untuk Kelas');

        $this->actingAs($admin)
            ->post(route('admin.kalender-libur.store'), [
                'jenis' => 'satuan',
                'cakupan' => 'kelas',
                'tipe' => 'libur_penuh',
                'tanggal_mulai' => '2026-12-20',
                'tanggal_selesai' => '2026-12-20',
                'target_kelas_ids' => [$kelasA->id, $kelasB->id],
                'keterangan' => 'Libur dua rombel',
            ])
            ->assertSessionHas('toast_success');

        $libur = KalenderLibur::firstOrFail();

        $this->assertSame([$kelasA->id, $kelasB->id], $libur->daftarKelasIds());

        $resolver = app(JadwalResolver::class);
        $waktu = Carbon::parse('2026-12-20 07:00:00', 'Asia/Jakarta');

        $this->assertTrue($resolver->resolve($waktu, $kelasA->id, $kelasA->tingkat_id)->is_libur);
        $this->assertTrue($resolver->resolve($waktu, $kelasB->id, $kelasB->tingkat_id)->is_libur);
    }

    public function test_admin_bisa_menambah_acara_dengan_jadwal_khusus(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->post(route('admin.kalender-libur.store'), $this->dataDasar([
                'jenis' => 'rentang',
                'tipe' => 'acara',
                'tanggal_mulai' => '2026-12-12',
                'tanggal_selesai' => '2026-12-14',
                'keterangan' => 'Ujian tengah semester',
                'jam_mulai_pulang' => '10:00',
                'durasi_pulang' => 15,
            ]))
            ->assertSessionHas('toast_success');

        $acara = KalenderLibur::firstOrFail();
        $override = JadwalKhusus::firstOrFail();

        $this->assertSame($acara->id, $override->kalender_libur_id);
        $this->assertSame('10:00', $override->jam_mulai_pulang);
        $this->assertSame(15, $override->durasi_pulang);
        $this->assertNull($override->jam_masuk);
    }

    public function test_validasi_memaksa_target_sesuai_cakupan(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->post(route('admin.kalender-libur.store'), $this->dataDasar([
                'cakupan' => 'tingkat',
                'tipe' => 'acara',
            ]))
            ->assertSessionHasErrors(['target_tingkat_id']);

        $tingkat = Tingkat::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.kalender-libur.store'), $this->dataDasar([
                'cakupan' => 'tingkat',
                'tipe' => 'acara',
                'target_tingkat_id' => $tingkat->id,
            ]))
            ->assertSessionHas('toast_success');
    }

    public function test_validasi_menolak_satuan_dengan_tanggal_berbeda(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->post(route('admin.kalender-libur.store'), $this->dataDasar([
                'tanggal_selesai' => '2026-12-25',
            ]))
            ->assertSessionHasErrors(['tanggal_selesai']);
    }

    public function test_jadwal_khusus_ditolak_untuk_libur_penuh(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->post(route('admin.kalender-libur.store'), $this->dataDasar([
                'jam_mulai_pulang' => '10:00',
            ]))
            ->assertSessionHasErrors(['tipe']);
    }

    public function test_admin_bisa_mengubah_entri_dan_jadwal_khususnya(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $kelas = Kelas::factory()->create();
        $libur = KalenderLibur::create($this->dataDasar([
            'cakupan' => 'kelas',
            'tipe' => 'acara',
            'target_kelas_id' => $kelas->id,
        ]));
        JadwalKhusus::create([
            'kalender_libur_id' => $libur->id,
            'jam_mulai_pulang' => '10:00',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.kalender-libur.update', $libur), $this->dataDasar([
                'cakupan' => 'kelas',
                'tipe' => 'acara',
                'target_kelas_id' => $kelas->id,
                'keterangan' => 'Ujian ulang',
                'jam_mulai_pulang' => '09:00',
                'durasi_pulang' => 20,
            ]))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('kalender_libur', ['id' => $libur->id, 'keterangan' => 'Ujian ulang']);
        $this->assertSame('09:00', $libur->jadwalKhusus()->firstOrFail()->jam_mulai_pulang);
        $this->assertSame(1, JadwalKhusus::count());
    }

    public function test_admin_bisa_pilih_semua_dan_hapus_banyak_hari_libur(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $a = KalenderLibur::create($this->dataDasar());
        $b = KalenderLibur::create(array_merge($this->dataDasar(), ['keterangan' => 'Libur Kedua', 'tanggal_mulai' => '2026-12-25', 'tanggal_selesai' => '2026-12-25']));

        $this->actingAs($admin)
            ->get(route('admin.kalender-libur.index'))
            ->assertOk()
            ->assertSee('Pilih Semua')
            ->assertSee('Hapus Terpilih')
            ->assertSee('name="ids[]"', false);

        $this->actingAs($admin)
            ->post(route('admin.kalender-libur.hapus-banyak'), ['ids' => [$a->id, $b->id]])
            ->assertSessionHas('toast_success');

        $this->assertSame(0, KalenderLibur::count());
    }

    public function test_admin_bisa_menghapus_entri_beserta_jadwal_khususnya(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $libur = KalenderLibur::create($this->dataDasar(['tipe' => 'acara']));
        JadwalKhusus::create([
            'kalender_libur_id' => $libur->id,
            'jam_mulai_pulang' => '10:00',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.kalender-libur.destroy', $libur))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseMissing('kalender_libur', ['id' => $libur->id]);
        $this->assertSame(0, JadwalKhusus::count());
    }
}
