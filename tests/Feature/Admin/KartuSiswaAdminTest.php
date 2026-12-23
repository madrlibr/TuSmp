<?php

namespace Tests\Feature\Admin;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KartuSiswaAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bisa_melihat_kartu_siswa_dari_kelola_data_siswa(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $siswa = Student::factory()->create([
            'nisn' => '1899999991',
            'nama' => 'Siswa Kartu Admin',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee(route('admin.students.kartu', $siswa), false);

        $this->actingAs($admin)
            ->get(route('admin.students.kartu', $siswa))
            ->assertOk()
            ->assertSee('Kartu Tanda Siswa')
            ->assertSee('Siswa Kartu Admin')
            ->assertSee('1899999991')
            ->assertSee('Cetak Kartu')
            ->assertSee('<svg', false);
    }
}
