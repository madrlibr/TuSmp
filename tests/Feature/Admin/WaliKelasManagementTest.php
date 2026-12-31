<?php

namespace Tests\Feature\Admin;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\Tingkat;
use App\Models\User;
use App\Models\WaliKelas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaliKelasManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_wali_kelas_index_with_nip(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tingkat = Tingkat::factory()->create(['kode_tingkat' => 'VII', 'nama_tingkat' => 'Kelas 7']);
        $kelas = Kelas::factory()->create(['tingkat_id' => $tingkat->id, 'nama_kelas' => 'VII A']);
        $guru = Guru::create([
            'nama_lengkap' => 'Budi Santoso',
            'gelar' => 'S.Pd.',
            'nip' => '198501012010011001',
            'status_aktif' => true,
        ]);

        WaliKelas::create([
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'status' => WaliKelas::STATUS_AKTIF,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.wali-kelas.index'));

        $response->assertOk()
            ->assertSee('Kelola Wali Kelas')
            ->assertSee('Wali Kelas')
            ->assertSee('Budi Santoso, S.Pd.')
            ->assertSee('198501012010011001')
            ->assertSee('VII A');
    }

    public function test_admin_can_search_wali_kelas_by_nip(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $kelasA = Kelas::factory()->create(['nama_kelas' => 'VII A']);
        $kelasB = Kelas::factory()->create(['nama_kelas' => 'VII B']);

        $guruA = Guru::create([
            'nama_lengkap' => 'Guru Pertama',
            'nip' => '199001012015011001',
            'status_aktif' => true,
        ]);
        $guruB = Guru::create([
            'nama_lengkap' => 'Guru Kedua',
            'nip' => '199202022016022002',
            'status_aktif' => true,
        ]);

        WaliKelas::create(['guru_id' => $guruA->id, 'kelas_id' => $kelasA->id, 'status' => WaliKelas::STATUS_AKTIF]);
        WaliKelas::create(['guru_id' => $guruB->id, 'kelas_id' => $kelasB->id, 'status' => WaliKelas::STATUS_AKTIF]);

        $response = $this->actingAs($admin)->get(route('admin.wali-kelas.index', ['search' => '199202022016022002']));

        $response->assertOk()
            ->assertSee('Guru Kedua')
            ->assertDontSee('Guru Pertama');
    }

    public function test_admin_can_create_update_and_delete_wali_kelas(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahunAjaran = TahunAjaran::create([
            'nama' => '2026/2027',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
            'is_active' => true,
        ]);
        $kelasA = Kelas::factory()->create(['nama_kelas' => 'VIII A']);
        $kelasB = Kelas::factory()->create(['nama_kelas' => 'VIII B']);
        $guru = Guru::create([
            'nama_lengkap' => 'Siti Aminah',
            'nip' => '198803032012032003',
            'status_aktif' => true,
        ]);

        $storeResponse = $this->actingAs($admin)->post(route('admin.wali-kelas.store'), [
            'guru_id' => $guru->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'status' => WaliKelas::STATUS_AKTIF,
            'keterangan' => 'SK 2026',
        ]);

        $storeResponse->assertRedirect(route('admin.wali-kelas.index'))
            ->assertSessionHas('toast_success');

        $waliKelas = WaliKelas::query()->firstOrFail();
        $this->assertDatabaseHas('riwayat_wali_kelas', [
            'id' => $waliKelas->id,
            'guru_id' => $guru->id,
            'kelas_id' => $kelasA->id,
            'status' => WaliKelas::STATUS_AKTIF,
        ]);

        $updateResponse = $this->actingAs($admin)->put(route('admin.wali-kelas.update', $waliKelas), [
            'guru_id' => $guru->id,
            'kelas_id' => $kelasB->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'status' => WaliKelas::STATUS_NONAKTIF,
            'keterangan' => 'Mutasi',
        ]);

        $updateResponse->assertRedirect(route('admin.wali-kelas.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('riwayat_wali_kelas', [
            'id' => $waliKelas->id,
            'kelas_id' => $kelasB->id,
            'status' => WaliKelas::STATUS_NONAKTIF,
        ]);

        $deleteResponse = $this->actingAs($admin)->delete(route('admin.wali-kelas.destroy', $waliKelas));

        $deleteResponse->assertRedirect(route('admin.wali-kelas.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseMissing('riwayat_wali_kelas', [
            'id' => $waliKelas->id,
        ]);
    }

    public function test_admin_cannot_assign_two_active_wali_kelas_to_same_class_and_year(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $tahunAjaran = TahunAjaran::create([
            'nama' => '2026/2027',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
            'is_active' => true,
        ]);
        $kelas = Kelas::factory()->create(['nama_kelas' => 'IX A']);
        $guruA = Guru::create(['nama_lengkap' => 'Guru A', 'status_aktif' => true]);
        $guruB = Guru::create(['nama_lengkap' => 'Guru B', 'status_aktif' => true]);

        WaliKelas::create([
            'guru_id' => $guruA->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'status' => WaliKelas::STATUS_AKTIF,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('admin.wali-kelas.create'))
            ->post(route('admin.wali-kelas.store'), [
                'guru_id' => $guruB->id,
                'kelas_id' => $kelas->id,
                'tahun_ajaran_id' => $tahunAjaran->id,
                'status' => WaliKelas::STATUS_AKTIF,
            ]);

        $response->assertRedirect(route('admin.wali-kelas.create'))
            ->assertSessionHasErrors('kelas_id');
    }

    public function test_non_admin_cannot_access_wali_kelas_module(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->get(route('admin.wali-kelas.index'))
            ->assertForbidden();
    }
}
