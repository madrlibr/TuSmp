<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\AbsensiMandiriGuruRequest;
use App\Services\Absensi\AbsensiMandiriGuruService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use InvalidArgumentException;

class AbsensiMandiriGuruController extends Controller
{
    public function __construct(
        private readonly AbsensiMandiriGuruService $service,
    ) {}

    /**
     * Show the teacher's self-attendance page and today's teaching slots.
     */
    public function index(): View
    {
        $waktu = Carbon::now('Asia/Jakarta');

        return view('absensi.guru.mandiri', $this->service->ringkasan(request()->user(), $waktu));
    }

    /**
     * Record self-declared sakit/izin for the whole day or a single slot.
     */
    public function store(AbsensiMandiriGuruRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $pesan = $this->service->catat(
                $request->user(),
                $validated['cakupan'],
                $validated['status'],
                isset($validated['jam_pelajaran_id']) ? (int) $validated['jam_pelajaran_id'] : null,
                $validated['alasan'],
                Carbon::now('Asia/Jakarta'),
            );
        } catch (InvalidArgumentException $exception) {
            return back()->with('toast_error', $exception->getMessage());
        }

        return back()->with('toast_success', $pesan);
    }
}
