<?php

namespace Tests\Feature\Admin;

use App\Models\Kelas;
use App\Models\Student;
use App\Models\User;
use App\Services\Absensi\KartuSiswaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CetakKartuTest extends TestCase
{
    use RefreshDatabase;

    private function siswa(): Student
    {
        $this->seed();

        return Student::factory()->create([
            'nisn' => '1399999991',
            'nama' => 'Siswa Kartu',
            'kelas_id' => Kelas::where('nama_kelas', 'VII A')->firstOrFail()->id,
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '2011-05-12',
            'alamat' => 'Jl. Contoh No. 1',
        ]);
    }

    public function test_halaman_cetak_kartu_memiliki_filter_dan_multi_select(): void
    {
        $siswa = $this->siswa();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.cetak-kartu.index'))
            ->assertOk()
            ->assertSee('Cetak Kartu Siswa')
            ->assertSee('name="tingkat_id"', false)
            ->assertSee('name="kelas_id"', false)
            ->assertSee('name="siswa_ids[]"', false)
            ->assertSee($siswa->nisn);
    }

    public function test_qr_memakai_format_s_nisn_dan_svg(): void
    {
        $service = app(KartuSiswaService::class);

        $this->assertSame('S:0135482910', $service->qrPayload('0135482910'));
        $this->assertStringContainsString('<svg', $service->qrCodeSvg('0135482910'));
    }

    public function test_kartu_memiliki_kredensial_dan_data_belakang(): void
    {
        $siswa = $this->siswa();
        $service = app(KartuSiswaService::class);

        $kartu = $service->buildCards(collect([$siswa]))->first();

        $this->assertSame('1399999991', $kartu['nisn']);
        $this->assertSame('Siswa Kartu', $kartu['nama']);
        $this->assertSame('2011-05-12', $kartu['password']);
        $this->assertSame('S:1399999991', $kartu['qr_payload']);
        $this->assertStringContainsString('Bandung', $kartu['ttl']);
    }

    public function test_pdf_kartu_dapat_diunduh(): void
    {
        $siswa = $this->siswa();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.cetak-kartu.pdf', ['siswa_ids' => [$siswa->id]]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }
}
