<?php

namespace Tests\Feature\Admin;

use App\Models\Absensi;
use App\Models\Alumni;
use App\Models\Kelas;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromosiKelasTest extends TestCase
{
    use RefreshDatabase;

    private function kelas(string $nama): Kelas
    {
        return Kelas::query()->where('nama_kelas', $nama)->firstOrFail();
    }

    public function test_guru_tidak_bisa_mengakses_naik_kelas_dan_alumni(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)->get(route('admin.naik-kelas.index'))->assertForbidden();
        $this->actingAs($guru)->post(route('admin.naik-kelas.store'), [])->assertForbidden();
        $this->actingAs($guru)->get(route('admin.alumni.index'))->assertForbidden();
    }

    public function test_admin_bisa_melihat_halaman_naik_kelas(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.naik-kelas.index'))
            ->assertOk()
            ->assertSee('Naik Kelas')
            ->assertSee('VII A')
            ->assertSee('VIII A')
            ->assertSee('IX A')
            ->assertSee('Alumni (Lulus)')
            ->assertSee('name="tujuan['.$this->kelas('VII A')->id.']"', false);
    }

    public function test_siswa_kelas_7_naik_ke_kelas_8_dan_kelas_8_naik_ke_kelas_9(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $siswa7 = Student::factory()->withNama('Siswa Tujuh')->create([
            'nisn' => '1711111111',
            'kelas_id' => $this->kelas('VII A')->id,
        ]);
        $siswa8 = Student::factory()->withNama('Siswa Delapan')->create([
            'nisn' => '1811111111',
            'kelas_id' => $this->kelas('VIII A')->id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.naik-kelas.store'), [
                'tujuan' => [
                    $this->kelas('VII A')->id => $this->kelas('VIII A')->id,
                    $this->kelas('VIII A')->id => $this->kelas('IX A')->id,
                ],
                'tahun_lulus' => 2027,
            ])
            ->assertRedirect(route('admin.naik-kelas.index'))
            ->assertSessionHas('toast_success');

        $this->assertSame($this->kelas('VIII A')->id, $siswa7->refresh()->kelas_id);
        $this->assertSame($this->kelas('IX A')->id, $siswa8->refresh()->kelas_id);
        $this->assertSame(2, Student::query()->where('kelas_id', $this->kelas('VIII A')->id)->count());
        $this->assertSame(1, Student::query()->where('kelas_id', $this->kelas('IX A')->id)->count());
        $this->assertSame(2, $this->kelas('VIII A')->refresh()->jumlah_siswa);
        $this->assertDatabaseCount('alumni', 0);
    }

    public function test_siswa_kelas_9_naik_kelas_menjadi_alumni_dan_tidak_bisa_absensi(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $siswa9 = Student::factory()->withNama('Siswa Sembilan')->create([
            'nisn' => '1911111111',
            'kelas_id' => $this->kelas('IX A')->id,
        ]);
        $userId = $siswa9->user_id;

        $this->actingAs($admin)
            ->post(route('admin.naik-kelas.store'), [
                'tujuan' => [
                    $this->kelas('IX A')->id => 'alumni',
                ],
                'tahun_lulus' => 2027,
                'tanggal_lulus' => '2027-06-20',
            ])
            ->assertRedirect(route('admin.naik-kelas.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseMissing('students', ['id' => $siswa9->id]);
        $this->assertDatabaseMissing('users', ['id' => $userId]);
        $this->assertDatabaseCount('students', 1);
        $this->assertDatabaseHas('alumni', [
            'nama' => 'Siswa Sembilan',
            'nisn' => '1911111111',
            'kelas_terakhir' => 'IX A',
            'tahun_lulus' => 2027,
        ]);

        $alumni = Alumni::query()->where('nisn', '1911111111')->firstOrFail();
        $this->assertSame('Siswa Sembilan', $alumni->data['nama'] ?? null);

        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertDontSee('Siswa Sembilan')
            ->assertDontSee('1911111111');

        $this->actingAs($admin)
            ->get(route('admin.alumni.index'))
            ->assertOk()
            ->assertSee('Siswa Sembilan')
            ->assertSee('1911111111');

        $this->actingAs($admin)
            ->get(route('admin.alumni.show', $alumni))
            ->assertOk()
            ->assertSee('Siswa Sembilan')
            ->assertSee('IX A');

        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->post(route('absensi.scan.store'), [
                'jenis' => 'siswa',
                'kode_qr' => 'S:1911111111',
                'mode' => Absensi::MODE_MASUK,
                'latitude' => -6.8312345,
                'longitude' => 107.4212345,
            ])
            ->assertSessionHas('toast_error', 'Siswa sudah lulus (alumni) dan tidak dapat melakukan absensi lagi.');

        $this->assertDatabaseCount('absensi', 0);
    }

    public function test_tujuan_naik_kelas_harus_satu_tingkat_di_atasnya(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $siswa7 = Student::factory()->withNama('Siswa Tujuh')->create([
            'nisn' => '1711111112',
            'kelas_id' => $this->kelas('VII A')->id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.naik-kelas.store'), [
                'tujuan' => [
                    $this->kelas('VII A')->id => $this->kelas('IX A')->id,
                ],
                'tahun_lulus' => 2027,
            ])
            ->assertSessionHasErrors();

        $this->assertSame($this->kelas('VII A')->id, $siswa7->refresh()->kelas_id);

        $this->actingAs($admin)
            ->post(route('admin.naik-kelas.store'), [
                'tujuan' => [
                    $this->kelas('VII A')->id => 'alumni',
                ],
                'tahun_lulus' => 2027,
            ])
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('students', ['id' => $siswa7->id]);
    }
}
