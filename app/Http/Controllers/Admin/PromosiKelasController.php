<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
     * Show the automatic rolling promotion page per tingkat.
     */
    public function index(): View
    {
        return view('admin.naik_kelas.index', [
            'rows' => $this->service->tingkatRows(),
            'totalSiswaAktif' => Student::query()->count(),
            'tahunDefault' => (int) now()->year,
        ]);
    }

    /**
     * Execute the rolling promotion for the selected tingkat.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tingkat_ids' => ['required', 'array', 'min:1'],
            'tingkat_ids.*' => ['required', 'integer', 'distinct', 'exists:tingkat,id'],
            'tahun_lulus' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'tanggal_lulus' => ['nullable', 'date'],
        ], [
            'tingkat_ids.required' => 'Pilih minimal satu tingkat yang akan diproses.',
            'tingkat_ids.min' => 'Pilih minimal satu tingkat yang akan diproses.',
            'tingkat_ids.*.exists' => 'Tingkat yang dipilih tidak ditemukan.',
        ]);

        $tahunLulus = (int) ($validated['tahun_lulus'] ?? now()->year);
        $tanggalLulus = $validated['tanggal_lulus'] ?? null;

        try {
            $hasil = $this->service->promoteByTingkat($validated['tingkat_ids'], $tahunLulus, $tanggalLulus);
        } catch (ValidationException $exception) {
            return back()
                ->withInput()
                ->withErrors($exception->errors());
        }

        $bagian = [];
        if ($hasil['naik'] > 0) {
            $bagian[] = $hasil['naik'].' siswa naik kelas secara acak';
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
