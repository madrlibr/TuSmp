<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\AbsensiMandiriTendikRequest;
use App\Models\AbsensiTendik;
use App\Services\Absensi\AbsensiTendikService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use InvalidArgumentException;

class AbsensiMandiriTendikController extends Controller
{
    public function __construct(
        private readonly AbsensiTendikService $service,
    ) {}

    /**
     * Show the tendik's self-attendance status and recent records.
     */
    public function index(): View
    {
        $waktu = Carbon::now('Asia/Jakarta');
        $actor = request()->user();

        return view('absensi.tendik.mandiri', [
            'hariIni' => AbsensiTendik::query()
                ->with('ruangan:id,kode_ruangan,nama_ruangan')
                ->untukTanggal($waktu->toDateString())
                ->where('user_id', $actor->id)
                ->first(),
            'riwayat' => AbsensiTendik::query()
                ->with('ruangan:id,kode_ruangan,nama_ruangan')
                ->where('user_id', $actor->id)
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->limit(10)
                ->get(),
        ]);
    }

    /**
     * Record self-declared sakit/izin without a QR scan.
     */
    public function store(AbsensiMandiriTendikRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $waktu = Carbon::now('Asia/Jakarta');

        try {
            $this->service->catat(
                $request->user(),
                $validated['status'],
                AbsensiTendik::SUMBER_MANDIRI,
                $waktu,
                null,
                null,
                $validated['alasan'],
            );
        } catch (InvalidArgumentException $exception) {
            return back()->with('toast_error', $exception->getMessage());
        }

        $label = $validated['status'] === AbsensiTendik::STATUS_SAKIT ? 'Sakit' : 'Izin';

        return back()->with('toast_success', 'Absen '.$label.' berhasil dicatat dan tercatat di audit.');
    }
}
