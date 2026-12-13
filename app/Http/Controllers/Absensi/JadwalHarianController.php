<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\JadwalHarianRequest;
use App\Models\JadwalHarian;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalHarianController extends Controller
{
    private const URUTAN_HARI = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];

    /**
     * Display the daily schedule for the selected academic year.
     */
    public function index(Request $request): View
    {
        $tahunAjarans = TahunAjaran::query()
            ->select(['id', 'nama'])
            ->orderByDesc('tanggal_mulai')
            ->get();

        $aktif = TahunAjaran::where('is_active', true)->value('id');

        $tahunAjaranId = (int) $request->query(
            'tahun_ajaran_id',
            (string) ($aktif ?? $tahunAjarans->first()?->id ?? 0)
        );

        $jadwalHarians = JadwalHarian::query()
            ->select(['id', 'tahun_ajaran_id', 'hari', 'jam_masuk', 'toleransi_terlambat', 'jam_auto_alpa', 'jam_mulai_pulang', 'durasi_pulang', 'is_libur'])
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->get()
            ->sortBy(fn (JadwalHarian $item): int => (int) array_search($item->hari, self::URUTAN_HARI, true));

        return view('absensi.admin.jadwal_harian.index', [
            'jadwalHarians' => $jadwalHarians,
            'tahunAjarans' => $tahunAjarans,
            'tahunAjaranId' => $tahunAjaranId,
        ]);
    }

    /**
     * Store a newly created daily schedule.
     */
    public function store(JadwalHarianRequest $request): RedirectResponse
    {
        JadwalHarian::create($request->validated());

        return redirect()
            ->route('admin.jadwal-harian.index', ['tahun_ajaran_id' => $request->input('tahun_ajaran_id')])
            ->with('toast_success', 'Jadwal harian berhasil ditambahkan.');
    }

    /**
     * Update the specified daily schedule.
     */
    public function update(JadwalHarianRequest $request, JadwalHarian $jadwalHarian): RedirectResponse
    {
        $jadwalHarian->update($request->validated());

        return redirect()
            ->route('admin.jadwal-harian.index', ['tahun_ajaran_id' => $request->input('tahun_ajaran_id')])
            ->with('toast_success', 'Jadwal harian berhasil diperbarui.');
    }

    /**
     * Remove the specified daily schedule.
     */
    public function destroy(JadwalHarian $jadwalHarian): RedirectResponse
    {
        $tahunAjaranId = $jadwalHarian->tahun_ajaran_id;
        $jadwalHarian->delete();

        return redirect()
            ->route('admin.jadwal-harian.index', ['tahun_ajaran_id' => $tahunAjaranId])
            ->with('toast_success', 'Jadwal harian berhasil dihapus.');
    }
}
