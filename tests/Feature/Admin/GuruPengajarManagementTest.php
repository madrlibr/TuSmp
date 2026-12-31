<?php

namespace Tests\Feature\Admin;

use App\Models\Guru;
use App\Models\GuruPengajar;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruPengajarManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->withRole(User::ROLE_ADMIN)->create();
    }

    private function createGuru(string $nama = 'Budi Santoso', ?string $gelar = 'S.Pd.'): Guru
    {
        return Guru::create([
            'nama_lengkap' => $nama,
            'gelar' => $gelar,
            'jenis_kelamin' => 'L',
            'status_kepegawaian' => 'PNS',
            'jabatan' => 'Guru Pengajar',
            'pendidikan_terakhir' => 'S1',
            'status_aktif' => true,
        ]);
    }

    private function createMapel(string $kode = 'MTK', string $nama = 'Matematika'): MataPelajaran
    {
        return MataPelajaran::create([
            'kode_pelajaran' => $kode,
            'nama_mata_pelajaran' => $nama,
            'status' => MataPelajaran::STATUS_AKTIF,
        ]);
    }

    public function test_admin_dapat_melihat_halaman_index_guru_pengajar(): void
    {
        $admin = $this->admin();
        $guru = $this->createGuru('Ahmad Fauzi', 'M.Pd.');
        $mapel = $this->createMapel('IPA', 'Ilmu Pengetahuan Alam');

        GuruPengajar::create([
            'kode_guru' => 'GR-01',
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.guru-pengajar.index'))
            ->assertOk()
            ->assertSee('Guru Pengajar')
            ->assertSee('Kode Guru')
            ->assertSee('Nama Guru')
            ->assertSee('Kode Mapel')
            ->assertSee('Nama Mata Pelajaran')
            ->assertSee('GR-01')
            ->assertSee('Ahmad Fauzi, M.Pd.')
            ->assertSee('IPA')
            ->assertSee('Ilmu Pengetahuan Alam');
    }

    public function test_admin_dapat_menambah_mengubah_dan_menghapus_guru_pengajar(): void
    {
        $admin = $this->admin();
        $guru1 = $this->createGuru('Siti Aminah', 'S.Pd.');
        $guru2 = $this->createGuru('Dedi Kurniawan', 'M.Pd.');
        $mapel1 = $this->createMapel('BIND', 'Bahasa Indonesia');
        $mapel2 = $this->createMapel('BING', 'Bahasa Inggris');

        // Create
        $this->actingAs($admin)
            ->get(route('admin.guru-pengajar.create'))
            ->assertOk()
            ->assertSee('Tambah Guru Pengajar');

        $this->actingAs($admin)
            ->post(route('admin.guru-pengajar.store'), [
                'kode_guru' => 'gr-02',
                'guru_id' => $guru1->id,
                'mata_pelajaran_id' => $mapel1->id,
            ])
            ->assertRedirect(route('admin.guru-pengajar.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('guru_pengajar', [
            'kode_guru' => 'GR-02',
            'guru_id' => $guru1->id,
            'mata_pelajaran_id' => $mapel1->id,
        ]);

        $entry = GuruPengajar::where('kode_guru', 'GR-02')->firstOrFail();

        // Duplicate kode_guru rejected
        $this->actingAs($admin)
            ->post(route('admin.guru-pengajar.store'), [
                'kode_guru' => 'GR-02',
                'guru_id' => $guru2->id,
                'mata_pelajaran_id' => $mapel2->id,
            ])
            ->assertSessionHasErrors('kode_guru');

        // Edit & Update
        $this->actingAs($admin)
            ->get(route('admin.guru-pengajar.edit', $entry))
            ->assertOk()
            ->assertSee('GR-02');

        $this->actingAs($admin)
            ->put(route('admin.guru-pengajar.update', $entry), [
                'kode_guru' => 'gr-03',
                'guru_id' => $guru2->id,
                'mata_pelajaran_id' => $mapel2->id,
            ])
            ->assertRedirect(route('admin.guru-pengajar.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('guru_pengajar', [
            'id' => $entry->id,
            'kode_guru' => 'GR-03',
            'guru_id' => $guru2->id,
            'mata_pelajaran_id' => $mapel2->id,
        ]);

        // Search
        $this->actingAs($admin)
            ->get(route('admin.guru-pengajar.index', ['search' => 'BING']))
            ->assertOk()
            ->assertSee('GR-03')
            ->assertSee('Dedi Kurniawan, M.Pd.');

        // Delete
        $this->actingAs($admin)
            ->delete(route('admin.guru-pengajar.destroy', $entry))
            ->assertRedirect(route('admin.guru-pengajar.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseMissing('guru_pengajar', [
            'id' => $entry->id,
        ]);
    }

    public function test_role_siswa_tidak_dapat_mengakses_guru_pengajar(): void
    {
        $siswa = User::factory()->withRole(User::ROLE_SISWA)->create();

        $this->actingAs($siswa)
            ->get(route('admin.guru-pengajar.index'))
            ->assertForbidden();
    }
}
