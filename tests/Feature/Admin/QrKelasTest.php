<?php

namespace Tests\Feature\Admin;

use App\Models\Kelas;
use App\Models\User;
use App\Services\Absensi\QrCodeParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class QrKelasTest extends TestCase
{
    use RefreshDatabase;

    public function test_setiap_kelas_mendapat_token_qr_unik_secara_otomatis(): void
    {
        $this->seed();
        $kelasList = Kelas::query()->get();

        $this->assertGreaterThan(1, $kelasList->count());
        $this->assertTrue($kelasList->every(fn (Kelas $k): bool => is_string($k->qr_token) && strlen($k->qr_token) >= 12));
        $this->assertSame($kelasList->count(), $kelasList->pluck('qr_token')->unique()->count());
        $this->assertStringStartsWith('K:', $kelasList->first()->qrKelasPayload());
    }

    public function test_parser_menerima_payload_qr_kelas_dan_menolak_format_lain(): void
    {
        $parser = app(QrCodeParser::class);

        $this->assertSame('AbCd1234EfGh5678', $parser->parseKelas(' K:AbCd1234EfGh5678 '));

        foreach (['S:0135482910', 'G:1', 'K:abc', 'K:invalid!', 'X:AbCd1234EfGh5678'] as $payload) {
            try {
                $parser->parseKelas($payload);
                $this->fail('Seharusnya menolak payload: '.$payload);
            } catch (InvalidArgumentException $exception) {
                $this->assertSame('Format QR kelas tidak dikenali. Lapor ke piket.', $exception->getMessage());
            }
        }
    }

    public function test_admin_bisa_melihat_dan_reset_qr_kelas(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $kelas = Kelas::query()->firstOrFail();
        $tokenLama = $kelas->qr_token;

        $this->actingAs($admin)
            ->get(route('admin.kelas.qr', $kelas))
            ->assertOk()
            ->assertSee($kelas->nama_kelas)
            ->assertSee('data:image/svg+xml;base64,', false)
            ->assertSee('K:'.$tokenLama)
            ->assertSee('@media print', false)
            ->assertSee('class="no-print', false)
            ->assertSee(route('admin.kelas.qr.pdf', $kelas), false)
            ->assertDontSee('window.print()', false)
            ->assertDontSee('id="tu-sidebar"', false)
            ->assertDontSee('Cari menu');

        $pdf = $this->actingAs($admin)->get(route('admin.kelas.qr.pdf', $kelas));
        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $this->actingAs($admin)
            ->post(route('admin.kelas.qr.reset', $kelas))
            ->assertRedirect(route('admin.kelas.qr', $kelas))
            ->assertSessionHas('toast_success', 'QR kelas berhasil diperbarui. QR lama tidak lagi berlaku.');

        $this->assertNotSame($tokenLama, $kelas->fresh()->qr_token);
    }

    public function test_guru_tidak_bisa_mengakses_halaman_qr_kelas(): void
    {
        $this->seed();
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();
        $kelas = Kelas::query()->firstOrFail();

        $this->actingAs($guru)
            ->get(route('admin.kelas.qr', $kelas))
            ->assertForbidden();
    }
}
