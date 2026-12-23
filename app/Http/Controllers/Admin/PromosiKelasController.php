<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Student;
use App\Services\Akademik\PromosiKelasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PromosiKelasController extends Controller
{
    public function __construct(private readonly PromosiKelasService $service) {}

    /**
     * Show the class promotion mapping page.
     */
    public function index(): View
    {
        return view('admin.naik_kelas.index', [
            'rows' => $this->service->mappingRows(),
            'totalSiswaAktif' => Student::query()->count(),
            'tahunDefault' => (int) now()->year,
        ]);
    }

    /**
     * Execute the promotion for every mapped class.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tujuan' => ['required', 'array', 'min:1'],
            'tujuan.*' => ['required'],
            'tahun_lulus' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'tanggal_lulus' => ['nullable', 'date'],
        ], [
            'tujuan.required' => 'Pilih tujuan naik kelas terlebih dahulu.',
            'tujuan.*.required' => 'Tujuan naik kelas untuk setiap kelas wajib dipilih.',
        ]);

        $tahunLulus = (int) ($validated['tahun_lulus'] ?? now()->year);
        $tanggalLulus = $validated['tanggal_lulus'] ?? null;

        try {
            $hasil = $this->service->promote($validated['tujuan'], $tahunLulus, $tanggalLulus);
        } catch (ValidationException $exception) {
            return back()
                ->withInput()
                ->withErrors($exception->errors());
        }

        $bagian = [];
        if ($hasil['naik'] > 0) {
            $bagian[] = $hasil['naik'].' siswa naik kelas';
        }
        if ($hasil['alumni'] > 0) {
            $bagian[] = $hasil['alumni'].' siswa menjadi alumni';
        }

        $pesan = $bagian === []
            ? 'Tidak ada siswa yang diproses.'
            : 'Naik kelas selesai: '.implode(' dan ', $bagian).'.';

        return redirect()
            ->route('admin.naik-kelas.index')
            ->with('toast_success', $pesan);
    }
}
