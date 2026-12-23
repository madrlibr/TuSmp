<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\KalenderLiburRequest;
use App\Models\KalenderLibur;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\Tingkat;
use App\Services\Absensi\HariLiburApiService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KalenderLiburController extends Controller
{
    private const OVERRIDE_FIELDS = [
        'jam_masuk',
        'toleransi_terlambat',
        'jam_auto_alpa',
        'jam_mulai_pulang',
        'durasi_pulang',
        'is_libur',
    ];

    /**
     * Display the holiday and school-event calendar.
     */
    public function index(Request $request): View
    {
        $tahunAjarans = TahunAjaran::query()
            ->select(['id', 'nama'])
            ->orderByDesc('tanggal_mulai')
            ->get();

        $tahunAjaranId = trim((string) $request->query('tahun_ajaran_id', ''));

        $kalenderLiburs = KalenderLibur::query()
            ->with([
                'targetTingkat:id,nama_tingkat,kode_tingkat',
                'targetKelas:id,nama_kelas',
                'jadwalKhusus',
            ])
            ->when($tahunAjaranId !== '', fn ($query) => $query->where('tahun_ajaran_id', (int) $tahunAjaranId))
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $bulan = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('bulan', ''))
            ? (string) $request->query('bulan')
            : Carbon::now('Asia/Jakarta')->format('Y-m');

        $awalBulan = Carbon::parse($bulan.'-01');
        $akhirBulan = $awalBulan->copy()->endOfMonth();

        $entriBulan = KalenderLibur::query()
            ->select(['id', 'tahun_ajaran_id', 'jenis', 'tipe', 'tanggal_mulai', 'tanggal_selesai', 'keterangan', 'cakupan', 'target_tingkat_id', 'target_kelas_id'])
            ->with('jadwalKhusus')
            ->whereDate('tanggal_mulai', '<=', $akhirBulan->toDateString())
            ->whereDate('tanggal_selesai', '>=', $awalBulan->toDateString())
            ->orderBy('tanggal_mulai')
            ->get();

        return view('absensi.admin.kalender_libur.index', [
            'kalenderLiburs' => $kalenderLiburs,
            'tahunAjarans' => $tahunAjarans,
            'tahunAjaranId' => $tahunAjaranId,
            'tingkats' => Tingkat::query()->select(['id', 'nama_tingkat', 'kode_tingkat'])->orderBy('kode_tingkat')->get(),
            'kelas' => Kelas::query()->select(['id', 'nama_kelas', 'tingkat_id'])->orderBy('nama_kelas')->get(),
            'kelasById' => Kelas::query()->pluck('nama_kelas', 'id'),
            'bulan' => $bulan,
            'labelBulan' => $awalBulan->translatedFormat('F Y'),
            'jumlahHari' => $awalBulan->daysInMonth,
            'offsetHari' => ((int) $awalBulan->format('N') + 6) % 7,
            'entriBulan' => $entriBulan,
            'bulanSebelumnya' => $awalBulan->copy()->subMonth()->format('Y-m'),
            'bulanBerikutnya' => $awalBulan->copy()->addMonth()->format('Y-m'),
        ]);
    }

    /**
     * Preview national holidays fetched from the public API.
     */
    public function api(Request $request): View
    {
        $tahun = max(2020, min(2035, (int) $request->query('tahun', Carbon::now('Asia/Jakarta')->year)));
        $items = [];
        $error = null;

        try {
            $items = HariLiburApiService::fetch($tahun);
        } catch (\Throwable $exception) {
            $error = 'Gagal mengambil data dari API: '.$exception->getMessage();
        }

        $sudahAda = KalenderLibur::query()
            ->whereYear('tanggal_mulai', $tahun)
            ->pluck('tanggal_mulai')
            ->map(fn ($tanggal): string => $tanggal->toDateString())
            ->all();

        return view('absensi.admin.kalender_libur.api', [
            'tahun' => $tahun,
            'items' => $items,
            'sudahAda' => $sudahAda,
            'error' => $error,
        ]);
    }

    /**
     * Save selected national holidays into the school calendar.
     */
    public function simpanApi(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'array', 'min:1'],
            'tanggal.*' => ['required', 'date'],
            'nama' => ['required', 'array'],
            'nama.*' => ['required', 'string', 'max:500'],
            'tipe' => ['required', 'array'],
            'tipe.*' => ['required', 'in:libur_penuh,acara'],
        ]);

        $sudahAda = KalenderLibur::query()
            ->where(function ($query) use ($validated): void {
                foreach ($validated['tanggal'] as $tanggal) {
                    $query->orWhereDate('tanggal_mulai', $tanggal);
                }
            })
            ->pluck('tanggal_mulai')
            ->map(fn ($tanggal): string => $tanggal->toDateString())
            ->all();

        $tersimpan = 0;

        foreach ($validated['tanggal'] as $indeks => $tanggal) {
            if (in_array($tanggal, $sudahAda, true) || empty($validated['nama'][$indeks])) {
                continue;
            }

            KalenderLibur::create([
                'jenis' => 'satuan',
                'cakupan' => 'seluruh',
                'tipe' => $validated['tipe'][$indeks] ?? 'libur_penuh',
                'tanggal_mulai' => $tanggal,
                'tanggal_selesai' => $tanggal,
                'keterangan' => $validated['nama'][$indeks],
                'created_by' => $request->user()->id,
            ]);

            $sudahAda[] = $tanggal;
            $tersimpan++;
        }

        return redirect()
            ->route('admin.kalender-libur.index')
            ->with('toast_success', $tersimpan.' hari libur nasional berhasil ditambahkan.');
    }

    /**
     * Store a new calendar entry and its optional special schedule.
     */
    public function store(KalenderLiburRequest $request): RedirectResponse
    {
        $data = $this->normalisasiTarget($request->validated());
        $data['created_by'] = $request->user()->id;

        $kalenderLibur = KalenderLibur::create($data);
        $override = $this->overrideData($request);

        if ($kalenderLibur->tipe === 'acara' && $this->punyaOverride($override)) {
            $kalenderLibur->jadwalKhusus()->create($override);
        }

        return redirect()
            ->route('admin.kalender-libur.index')
            ->with('toast_success', 'Entri kalender berhasil ditambahkan.');
    }

    /**
     * Update a calendar entry and sync its special schedule.
     */
    public function update(KalenderLiburRequest $request, KalenderLibur $kalenderLibur): RedirectResponse
    {
        $kalenderLibur->update($this->normalisasiTarget($request->validated()));

        $override = $this->overrideData($request);

        if ($kalenderLibur->tipe === 'acara' && $this->punyaOverride($override)) {
            $kalenderLibur->jadwalKhusus()->updateOrCreate(
                ['kalender_libur_id' => $kalenderLibur->id],
                $override
            );
        } else {
            $kalenderLibur->jadwalKhusus()->delete();
        }

        return redirect()
            ->route('admin.kalender-libur.index')
            ->with('toast_success', 'Entri kalender berhasil diperbarui.');
    }

    /**
     * Remove multiple selected calendar entries with their special schedules.
     */
    public function hapusBanyak(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:kalender_libur,id'],
        ]);

        $kalenderLiburs = KalenderLibur::whereIn('id', $validated['ids'])->get();

        foreach ($kalenderLiburs as $kalenderLibur) {
            $kalenderLibur->jadwalKhusus()->delete();
            $kalenderLibur->delete();
        }

        return redirect()
            ->route('admin.kalender-libur.index')
            ->with('toast_success', $kalenderLiburs->count().' hari libur berhasil dihapus.');
    }

    /**
     * Remove a calendar entry together with its special schedule.
     */
    public function destroy(KalenderLibur $kalenderLibur): RedirectResponse
    {
        $kalenderLibur->delete();

        return redirect()
            ->route('admin.kalender-libur.index')
            ->with('toast_success', 'Entri kalender berhasil dihapus.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalisasiTarget(array $data): array
    {
        if (($data['cakupan'] ?? '') === 'kelas') {
            $ids = array_values(array_unique(array_filter(array_map(
                'intval',
                array_merge(
                    (array) ($data['target_kelas_ids'] ?? []),
                    ! empty($data['target_kelas_id']) ? [$data['target_kelas_id']] : []
                )
            ))));
            $data['target_kelas_ids'] = $ids;
            $data['target_kelas_id'] = $ids[0] ?? null;
        } else {
            $data['target_kelas_ids'] = null;
            $data['target_kelas_id'] = null;
        }

        return $data;
    }

    /**
     * Build the full override map so cleared fields are stored as null.
     *
     * @return array<string, mixed>
     */
    private function overrideData(Request $request): array
    {
        $data = [];

        foreach (self::OVERRIDE_FIELDS as $field) {
            $value = $request->input($field);
            $data[$field] = ($value === null || $value === '') ? null : $value;
        }

        if ($data['is_libur'] !== null) {
            $data['is_libur'] = filter_var($data['is_libur'], FILTER_VALIDATE_BOOLEAN);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $override
     */
    private function punyaOverride(array $override): bool
    {
        foreach ($override as $field => $value) {
            if ($field === 'is_libur') {
                continue;
            }

            if ($value !== null) {
                return true;
            }
        }

        return (bool) $override['is_libur'];
    }
}
