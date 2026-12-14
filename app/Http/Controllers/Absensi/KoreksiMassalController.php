<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\KoreksiMassalRequest;
use App\Models\Kelas;
use App\Models\Tingkat;
use App\Services\Absensi\KoreksiMassalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class KoreksiMassalController extends Controller
{
    public function __construct(
        private readonly KoreksiMassalService $service,
    ) {}

    /**
     * Show the mass correction form.
     */
    public function index(): View
    {
        return view('absensi.admin.koreksi_massal', [
            'tingkats' => Tingkat::query()->select(['id', 'kode_tingkat', 'nama_tingkat'])->orderBy('kode_tingkat')->get(),
            'kelas' => Kelas::query()->select(['id', 'nama_kelas', 'tingkat_id'])->orderBy('nama_kelas')->get(),
        ]);
    }

    /**
     * Return the number of rows matching the filters.
     */
    public function preview(KoreksiMassalRequest $request): JsonResponse
    {
        return response()->json([
            'jumlah' => $this->service->pratinjau($this->filters($request)),
        ]);
    }

    /**
     * Apply the correction in a transaction with per-row audit.
     */
    public function apply(KoreksiMassalRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $jumlah = $this->service->terapkan(
            $this->filters($request),
            $validated['status_baru'],
            $validated['alasan'],
            $request->user()->id
        );

        return back()->with('toast_success', $jumlah.' catatan absensi berhasil dikoreksi.');
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(KoreksiMassalRequest $request): array
    {
        return $request->only([
            'kelas_id',
            'tingkat_id',
            'tanggal_mulai',
            'tanggal_selesai',
            'status',
        ]);
    }
}
