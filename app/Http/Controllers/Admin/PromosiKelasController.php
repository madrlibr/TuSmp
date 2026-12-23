<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Akademik\AcademicYearService;
use App\Services\Akademik\PromosiKelasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PromosiKelasController extends Controller
{
    public function __construct(
        private readonly PromosiKelasService $service,
        private readonly AcademicYearService $academicYear,
    ) {}

    /**
     * Show the automatic rolling promotion page per tingkat.
     */
    public function index(): View
    {
        $activeYear = $this->academicYear->active();

        return view('admin.naik_kelas.index', [
            'rows' => $this->service->tingkatRows($activeYear),
            'totalSiswaAktif' => $this->academicYear->activeStudentCount(),
            'activeYear' => $activeYear,
            'nextYearLabel' => $activeYear ? $this->academicYear->nextYearLabel($activeYear) : null,
            'tahunDefault' => $activeYear ? $activeYear->academicYearEnd() : (int) now()->year,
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

        $activeYear = $this->academicYear->active();
        $tahunLulus = (int) ($validated['tahun_lulus'] ?? $activeYear?->academicYearEnd() ?? now()->year);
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

        if (! empty($hasil['tahun_ajaran'])) {
            $pesan .= ' Tahun ajaran aktif sekarang '.$hasil['tahun_ajaran'].'.';
        }

        return redirect()
            ->route('admin.naik-kelas.index')
            ->with('toast_success', $pesan);
    }
}
