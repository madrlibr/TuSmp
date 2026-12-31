<?php

namespace Tests\Feature\Admin;

use App\Models\Ruangan;
use App\Models\User;
use App\Services\Absensi\QrCodeParser;
use Database\Seeders\RuanganDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class RuanganQrTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_membuat_ruangan_demo_dengan_token_qr_unik(): void
    {
        $this->seed(RuanganDemoSeeder::class);

        $ruangans = Ruangan::query()->get();
        $this->assertGreaterThanOrEqual(5, $ruangans->count());
        $this->assertTrue($ruangans->every(fn (Ruangan $r): bool => filled($r->qr_token) && $r->status_aktif));
        $this->assertSame($ruangans->count(), $ruangans->pluck('qr_token')->unique()->count());
        $this->assertStringStartsWith('R:', $ruangans->first()->qrRuanganPayload());
    }

    public function test_parser_menerima_payload_ruangan_dan_menolak_format_lain(): void
    {
        $parser = app(QrCodeParser::class);

        $this->assertSame('AbCd1234EfGh5678', $parser->parseRuangan(' R:AbCd1234EfGh5678 '));

        foreach (['S:0135482910', 'K:AbCd1234EfGh5678', 'G:1', 'R:abc', 'R:invalid!'] as $payload) {
            try {
                $parser->parseRuangan($payload);
                $this->fail('Seharusnya menolak payload: '.$payload);
            } catch (InvalidArgumentException $exception) {
                $this->assertSame('Format QR ruangan tidak dikenali. Lapor ke piket.', $exception->getMessage());
            }
        }
    }

    public function test_admin_bisa_crud_melihat_cetak_dan_reset_qr_ruangan(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->post(route('admin.ruangan.store'), [
                'kode_ruangan' => 'TU-01',
                'nama_ruangan' => 'Ruang Tata Usaha',
                'keterangan' => 'Lantai 1',
                'status_aktif' => '1',
            ])
            ->assertRedirect(route('admin.ruangan.index'))
            ->assertSessionHas('toast_success');

        $ruangan = Ruangan::where('kode_ruangan', 'TU-01')->firstOrFail();
        $tokenLama = $ruangan->qr_token;

        $this->actingAs($admin)
            ->get(route('admin.ruangan.qr', $ruangan))
            ->assertOk()
            ->assertSee('Ruang Tata Usaha')
            ->assertSee('R:'.$tokenLama)
            ->assertSee('data:image/svg+xml;base64,', false);

        $pdf = $this->actingAs($admin)->get(route('admin.ruangan.qr.pdf', $ruangan));
        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $this->actingAs($admin)
            ->post(route('admin.ruangan.qr.reset', $ruangan))
            ->assertRedirect(route('admin.ruangan.qr', $ruangan))
            ->assertSessionHas('toast_success', 'QR ruangan berhasil diperbarui. QR lama tidak lagi berlaku.');

        $this->assertNotSame($tokenLama, $ruangan->fresh()->qr_token);

        $this->actingAs($admin)
            ->put(route('admin.ruangan.update', $ruangan), [
                'kode_ruangan' => 'TU-01',
                'nama_ruangan' => 'Ruang TU Utama',
                'status_aktif' => '1',
            ])
            ->assertSessionHas('toast_success');

        $this->assertSame('Ruang TU Utama', $ruangan->fresh()->nama_ruangan);
    }

    public function test_guru_tidak_bisa_mengakses_modul_ruangan(): void
    {
        $this->seed(RuanganDemoSeeder::class);
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();
        $ruangan = Ruangan::firstOrFail();

        $this->actingAs($guru)->get(route('admin.ruangan.index'))->assertForbidden();
        $this->actingAs($guru)->get(route('admin.ruangan.qr', $ruangan))->assertForbidden();
    }
}
