<?php

namespace Tests\Feature\Admin;

use App\Models\Kelas;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentNamaQueryTest extends TestCase
{
    use RefreshDatabase;

    public function test_query_absensi_tidak_lagi_mengakses_kolom_nama_pada_tabel_students(): void
    {
        $this->seed();
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        Student::factory()->withNama('Siswa Cek Query')->create([
            'nisn' => '1999999991',
            'kelas_id' => Kelas::where('nama_kelas', 'VII A')->firstOrFail()->id,
        ]);

        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->actingAs($admin)->get(route('absensi.manual'))->assertOk();
        $this->actingAs($admin)->get(route('admin.rekap.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.rekap.preview', ['periode' => 'bulan', 'bulan' => '2026-12']))->assertOk();
        $this->actingAs($admin)->get(route('admin.rekap.guru.preview'))->assertOk();
        $this->actingAs($admin)->get(route('admin.cetak-kartu-masal.index'))->assertOk();

        $sql = collect(DB::getQueryLog())->pluck('query')->implode("\n");

        $this->assertDoesNotMatchRegularExpression('/order\s+by\s+["`]?nama["`]?\b/i', $sql, 'Tidak boleh ada order by kolom nama');
        $this->assertDoesNotMatchRegularExpression('/select\s+["`]?id["`]?,\s*["`]?nama["`]?,\s*["`]?nisn["`]?/i', $sql, 'Tidak boleh ada select kolom nama pada students');

        DB::disableQueryLog();
    }
}
