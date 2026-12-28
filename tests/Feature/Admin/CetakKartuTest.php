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

        return Student::factory()->withNama('Siswa Kartu')->create([
            'nisn' => '1399999991',
            'kelas_id' => Kelas::where('nama_kelas', 'VII A')->firstOrFail()->id,
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '2011-05-12',
            'alamat' => 'Jl. Contoh No. 1',
        ]);
    }

    public function test_halaman_seleksi_menampilkan_kartu_rombel_dan_pengaturan(): void
    {
        $siswa = $this->siswa();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.cetak-kartu-masal.index'))
            ->assertOk()
            ->assertSee('Cetak Masal Kartu')
            ->assertSee('Pilih Rombongan Belajar');

        $this->actingAs($admin)
            ->get(route('admin.cetak-kartu-masal.index', ['kelas_ids' => [$siswa->kelas_id]]))
            ->assertOk()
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
        $kartu = app(KartuSiswaService::class)->buildCards(collect([$siswa]))->first();

        $this->assertSame('1399999991', $kartu['nisn']);
        $this->assertSame('Siswa Kartu', $kartu['nama']);
        $this->assertSame('2011-05-12', $kartu['password']);
        $this->assertSame('1399999991', $kartu['username']);
    }

    public function test_pratinjau_grid2x5_dan_grid3x4(): void
    {
        $siswa = $this->siswa();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.cetak-kartu-masal.preview', [
                'siswa_ids' => [$siswa->id], 'format' => 'both', 'layout' => 'grid2x5',
            ]))
            ->assertOk()
            ->assertSee('grid-2x5', false)
            ->assertSee('card-kts-id1-front', false);

        $this->actingAs($admin)
            ->get(route('admin.cetak-kartu-masal.preview', [
                'siswa_ids' => [$siswa->id], 'format' => 'both', 'layout' => 'grid3x4',
            ]))
            ->assertOk()
            ->assertSee('grid-3x4', false)
            ->assertSee('card-kts-front', false);
    }

    public function test_pratinjau_muat_alpine_lokal_dan_kontrol_sisi_serta_tata_letak(): void
    {
        $siswa = $this->siswa();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.cetak-kartu-masal.preview', [
                'siswa_ids' => [$siswa->id], 'format' => 'back', 'layout' => 'pair',
            ]))
            ->assertOk()
            ->assertSee('build/assets/app-', false)
            ->assertSee('Hanya Depan')
            ->assertSee('Depan & Belakang', false)
            ->assertSee('Hanya Belakang')
            ->assertSee("layout = 'grid2x5'", false)
            ->assertSee("layout = 'grid3x4'", false)
            ->assertSee("layout = 'pair'", false)
            ->assertDontSee('cdn.jsdelivr.net/npm/alpinejs', false)
            ->assertDontSee('cdn.tailwindcss.com', false);
    }

    public function test_ajax_kelas_dan_semua_siswa(): void
    {
        $siswa = $this->siswa();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.cetak-kartu-masal.siswa-by-kelas', $siswa->kelas_id))
            ->assertOk()
            ->assertJsonFragment(['nisn' => '1399999991']);

        $this->actingAs($admin)
            ->get(route('admin.cetak-kartu-masal.semua-siswa'))
            ->assertOk()
            ->assertSee('1399999991');
    }

    public function test_cetak_pdf_depan_dan_belakang(): void
    {
        $siswa = $this->siswa();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        foreach (['front', 'back'] as $format) {
            $this->actingAs($admin)
                ->get(route('admin.cetak-kartu-masal.cetak', [
                    'sumber' => KartuSiswaService::SUMBER_TERTENTU,
                    'siswa_ids' => [$siswa->id],
                    'password_mode' => KartuSiswaService::PASSWORD_TANGGAL_LAHIR,
                    'format' => $format,
                ]))
                ->assertOk()
                ->assertHeader('Content-Type', 'application/pdf');
        }
    }
}
