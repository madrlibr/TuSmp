<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\JadwalHarianRequest;
use App\Models\JadwalHarian;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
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
            ->select(['id', 'tahun_ajaran_id', 'hari', 'jam_masuk', 'toleransi_terlambat', 'jam_auto_alpa', 'jam_mulai_pulang', 'durasi_pulang', 'is_libur', 'catatan'])
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->get()
            ->sortBy(fn (JadwalHarian $item): int => (int) array_search($item->hari, self::URUTAN_HARI, true))
            ->values();

        return view('absensi.admin.jadwal_harian.index', [
            'jadwalHarians' => $jadwalHarians,
            'tahunAjarans' => $tahunAjarans,
            'tahunAjaranId' => $tahunAjaranId,
        ]);
    }

    /**
     * Save all seven fixed daily rows at once from the inline table.
     */
    public function updateAll(Request $request): RedirectResponse
    {
        $tahunAjaranId = (int) $request->input('tahun_ajaran_id');

        $validator = Validator::make($request->all(), [
            'tahun_ajaran_id' => ['required', 'integer', 'exists:tahun_ajaran,id'],
            'jadwal' => ['required', 'array', 'size:7'],
            'jadwal.*.id' => ['required', 'integer', 'exists:jadwal_harian,id'],
            'jadwal.*.jam_masuk' => ['required', 'date_format:H:i'],
            'jadwal.*.toleransi_terlambat' => ['required', 'integer', 'min:0'],
            'jadwal.*.jam_auto_alpa' => ['required', 'date_format:H:i'],
            'jadwal.*.jam_mulai_pulang' => ['required', 'date_format:H:i'],
            'jadwal.*.durasi_pulang' => ['required', 'integer', 'min:0'],
            'jadwal.*.is_libur' => ['nullable', 'boolean'],
            'jadwal.*.catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $validator->after(function ($validator) use ($request): void {
            foreach ((array) $request->input('jadwal', []) as $kunci => $baris) {
                if (! is_array($baris) || empty($baris['jam_masuk']) || empty($baris['jam_auto_alpa']) || ! isset($baris['toleransi_terlambat'])) {
                    continue;
                }

                $batas = Carbon::parse($baris['jam_masuk'])->addMinutes((int) $baris['toleransi_terlambat']);

                if (Carbon::parse($baris['jam_auto_alpa'])->lessThan($batas)) {
                    $validator->errors()->add(
                        "jadwal.{$kunci}.jam_auto_alpa",
                        'Jam auto alpa harus lebih besar atau sama dengan jam masuk ditambah toleransi.'
                    );
                }
            }
        });

        $validated = $validator->validate();

        foreach ($validated['jadwal'] as $baris) {
            $jadwal = JadwalHarian::where('id', $baris['id'])
                ->where('tahun_ajaran_id', $tahunAjaranId)
                ->firstOrFail();

            $jadwal->update([
                'jam_masuk' => $baris['jam_masuk'],
                'toleransi_terlambat' => $baris['toleransi_terlambat'],
                'jam_auto_alpa' => $baris['jam_auto_alpa'],
                'jam_mulai_pulang' => $baris['jam_mulai_pulang'],
                'durasi_pulang' => $baris['durasi_pulang'],
                'is_libur' => (bool) ($baris['is_libur'] ?? false),
                'catatan' => $baris['catatan'] ?? null,
            ]);
        }

        return redirect()
            ->route('admin.jadwal-harian.index', ['tahun_ajaran_id' => $tahunAjaranId])
            ->with('toast_success', 'Jadwal harian berhasil disimpan.');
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
