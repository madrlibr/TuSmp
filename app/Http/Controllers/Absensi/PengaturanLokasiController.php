<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\PengaturanLokasiRequest;
use App\Models\PengaturanAbsensi;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PengaturanLokasiController extends Controller
{
    /**
     * Show the school location and scan radius settings.
     */
    public function index(): View
    {
        return view('absensi.admin.pengaturan_lokasi.index', [
            'pengaturan' => PengaturanAbsensi::current(),
        ]);
    }

    /**
     * Persist the school location and scan radius.
     */
    public function update(PengaturanLokasiRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        PengaturanAbsensi::query()->updateOrCreate(
            [],
            [
                'sekolah_latitude' => $validated['sekolah_latitude'],
                'sekolah_longitude' => $validated['sekolah_longitude'],
                'radius_izin_scan' => $validated['radius_izin_scan'],
                'updated_by' => $request->user()->id,
            ]
        );

        return redirect()
            ->route('admin.pengaturan-lokasi.index')
            ->with('toast_success', 'Pengaturan lokasi sekolah berhasil disimpan.');
    }
}
