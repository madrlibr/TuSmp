<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\Tingkat;
use App\Services\Absensi\RekapService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RekapController extends Controller
{
    public function __construct(
        private readonly RekapService $rekapService,
    ) {}

    /**
     * Display the attendance recap with filters.
     */
    public function index(Request $request): View
    {
        $filters = $request->only([
            'tahun_ajaran_id',
            'semester',
            'tingkat_id',
            'kelas_id',
            'tanggal_mulai',
            'tanggal_selesai',
            'status',
        ]);

        return view('absensi.admin.rekap', [
            'rekap' => $this->rekapService->ringkasan($filters),
            'filters' => $filters,
            'tahunAjarans' => TahunAjaran::query()->select(['id', 'nama'])->orderByDesc('tanggal_mulai')->get(),
            'tingkats' => Tingkat::query()->select(['id', 'kode_tingkat', 'nama_tingkat'])->orderBy('kode_tingkat')->get(),
            'kelas' => Kelas::query()->select(['id', 'nama_kelas', 'tingkat_id'])->orderBy('nama_kelas')->get(),
        ]);
    }
}
