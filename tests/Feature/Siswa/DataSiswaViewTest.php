<?php

namespace Tests\Feature\Siswa;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataSiswaViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_siswa_melihat_halaman_data_dalam_mode_view(): void
    {
        $user = User::factory()->withRole(User::ROLE_SISWA)->create(['name' => 'Siswa View']);
        Student::factory()->create([
            'user_id' => $user->id,
            'nisn' => '1699999991',
            'nama' => 'Siswa View',
            'nama_panggilan' => 'View',
        ]);

        $this->actingAs($user)
            ->get(route('siswa.data.show'))
            ->assertOk()
            ->assertSee('Data Diri Siswa')
            ->assertSee('Siswa View')
            ->assertSee('1699999991')
            ->assertSee('KELENGKAPAN DATA')
            ->assertSee('Cetak Biodata')
            ->assertSee('Edit Biodata')
            ->assertSee('Pribadi &amp; Alamat', false)
            ->assertSee('Akademik &amp; Asal', false);
    }

    public function test_template_biodata_dapat_dicetak(): void
    {
        $user = User::factory()->withRole(User::ROLE_SISWA)->create(['name' => 'Siswa Biodata']);
        Student::factory()->create([
            'user_id' => $user->id,
            'nisn' => '1799999991',
            'nama' => 'Siswa Biodata',
        ]);

        $this->actingAs($user)
            ->get(route('siswa.data.biodata'))
            ->assertOk()
            ->assertSee('Biodata Siswa')
            ->assertSee('Kelengkapan Dokumen')
            ->assertSee('1799999991');
    }

    public function test_halaman_edit_tetap_tersedia_dengan_sub_tab(): void
    {
        $user = User::factory()->withRole(User::ROLE_SISWA)->create();

        $this->actingAs($user)
            ->get(route('siswa.data.edit'))
            ->assertOk()
            ->assertSee('subTab', false)
            ->assertSee('B. Tempat Tinggal')
            ->assertSee('C. Kesehatan')
            ->assertSee('D. Bantuan &amp; Rekening', false);
    }
}
