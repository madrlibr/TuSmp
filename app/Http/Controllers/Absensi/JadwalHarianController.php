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

    private const JAM_DEFAULT = [
        'jam_masuk' => '07:00',
        'toleransi_terlambat' => 15,
        'jam_auto_alpa' => '07:45',
        'jam_mulai_pulang' => '15:00',
        'durasi_pulang' => 30,
        'is_libur' => false,
    ];

    /**
     * Display the seven fixed daily schedule rows for the selected academic year.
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

        if ($tahunAjaranId > 0) {
            foreach (self::URUTAN_HARI as $hari) {
                JadwalHarian::query()->firstOrCreate(
                    ['tahun_ajaran_id' => $tahunAjaranId, 'hari' => $hari],
                    self::JAM_DEFAULT
                );
            }
        }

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
     * Update the specified daily schedule. Adding and deleting rows is not allowed:
     * every academic year always has exactly seven fixed days.
     */
    public function update(JadwalHarianRequest $request, JadwalHarian $jadwalHarian): RedirectResponse
    {
        $jadwalHarian->update($request->validated());

        return redirect()
            ->route('admin.jadwal-harian.index', ['tahun_ajaran_id' => $request->input('tahun_ajaran_id')])
            ->with('toast_success', 'Jadwal harian berhasil diperbarui.');
    }
}
