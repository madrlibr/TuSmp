<?php

namespace Tests\Unit\Absensi;

use App\Services\Absensi\GeoLocationService;
use App\Services\Absensi\QrCodeParser;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Tests\TestCase;

class QrDanGeoTest extends TestCase
{
    public function test_parser_menerima_format_s_nisn(): void
    {
        $parser = app(QrCodeParser::class);

        $this->assertSame('0135482910', $parser->parse('S:0135482910'));
        $this->assertSame('0135482910', $parser->parse('  S:0135482910  '));
    }

    public function test_parser_memakai_pola_legacy_dari_config(): void
    {
        config()->set('absensi.qr_legacy_patterns', [
            '/kartu\?nisn=(?P<nisn>\d{10})/',
        ]);

        $parser = app(QrCodeParser::class);

        $this->assertSame(
            '0135482910',
            $parser->parse('https://sekolah.example/kartu?nisn=0135482910')
        );
    }

    public function test_pola_legacy_invalid_tidak_mengganggu_parser(): void
    {
        config()->set('absensi.qr_legacy_patterns', ['/[invalid/']);

        $parser = app(QrCodeParser::class);

        $this->assertSame('0135482910', $parser->parse('S:0135482910'));
    }

    public function test_parser_menolak_format_tidak_dikenali_dan_mencatat_log(): void
    {
        Log::spy();

        $parser = app(QrCodeParser::class);

        try {
            $parser->parse('CARD-12345');
            $this->fail('Format tidak dikenali seharusnya ditolak.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('Format QR tidak dikenali. Lapor ke piket.', $exception->getMessage());
        }

        Log::shouldHaveReceived('warning')->once();
    }

    public function test_parser_guru_menerima_format_g_id(): void
    {
        $parser = app(QrCodeParser::class);

        $this->assertSame(12, $parser->parseGuru('G:12'));
        $this->assertSame(12, $parser->parseGuru('  G:12  '));
    }

    public function test_parser_guru_menolak_format_lain(): void
    {
        $parser = app(QrCodeParser::class);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Format QR tidak dikenali. Lapor ke piket.');

        $parser->parseGuru('S:0135482910');
    }

    public function test_haversine_menghitung_jarak_dalam_meter(): void
    {
        $geo = app(GeoLocationService::class);

        $this->assertSame(0.0, round($geo->jarak(-6.8312345, 107.4212345, -6.8312345, 107.4212345), 1));
        $this->assertEqualsWithDelta(111194.9, $geo->jarak(0.0, 0.0, 0.0, 1.0), 5.0);
    }

    public function test_dalam_radius_menggunakan_batas_inklusif(): void
    {
        $geo = app(GeoLocationService::class);
        $latSekolah = -6.8312345;
        $lonSekolah = 107.4212345;

        $this->assertTrue($geo->dalamRadius($latSekolah + 0.0004, $lonSekolah, $latSekolah, $lonSekolah, 100));
        $this->assertFalse($geo->dalamRadius($latSekolah + 0.002, $lonSekolah, $latSekolah, $lonSekolah, 100));
        $this->assertTrue($geo->dalamRadius($latSekolah, $lonSekolah, $latSekolah, $lonSekolah, 100));
    }
}
