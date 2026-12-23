<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\KoreksiMassalRequest;
use App\Models\Absensi;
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
        $filters = $this->filters($request);
        $baris = $this->service->pratinjauBaris($filters);

        return response()->json([
            'jumlah' => $this->service->pratinjau($filters),
            'baris' => $baris->map(fn (Absensi $item): array => [
                'id' => $item->id,
                'tanggal' => $item->tanggal->translatedFormat('d F Y'),
                'nama' => $item->student?->nama ?? '-',
                'nisn' => $item->student?->nisn ?? '-',
                'kelas' => $item->student?->kelas?->nama_kelas ?? '-',
                'status' => $item->status,
                'mode' => $item->mode,
                'waktu' => $item->waktu?->format('H:i') ?? '-',
            ])->all(),
        ]);
    }

    /**
     * Apply the correction in a transaction with per-row audit.
     */
    public function apply(KoreksiMassalRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if (! empty($validated['ids'])) {
            $jumlah = $this->service->terapkanIds(
                array_map('intval', $validated['ids']),
                $validated['status_baru'],
                $validated['alasan'],
                $request->user()->id
            );
        } else {
            $jumlah = $this->service->terapkan(
                $this->filters($request),
                $validated['status_baru'],
                $validated['alasan'],
                $request->user()->id
            );
        }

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
            'mode',
        ]);
    }
}
