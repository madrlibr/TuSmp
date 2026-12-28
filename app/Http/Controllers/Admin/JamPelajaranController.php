<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JamPelajaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JamPelajaranController extends Controller
{
    /**
     * Whitelisted sortable columns mapped to their database column names.
     *
     * @var array<string, string>
     */
    private const SORTABLE_COLUMNS = [
        'urutan' => 'urutan',
        'nama_kegiatan' => 'nama_kegiatan',
        'tipe' => 'tipe',
        'jam_mulai' => 'jam_mulai',
        'status' => 'status',
    ];

    /**
     * Display a paginated, searchable, filterable, and sortable list of jam pelajaran.
     */
    public function index(Request $request): View
    {
        return view('admin.jam-pelajaran.index', $this->buildListData($request));
    }

    /**
     * Return the jam pelajaran table rows and pagination as JSON for in-page updates.
     */
    public function data(Request $request): JsonResponse
    {
        return $this->listJsonResponse($request);
    }

    /**
     * Build the JSON payload for the list table without reloading the page.
     *
     * @param  array<string, mixed>  $extra
     */
    private function listJsonResponse(Request $request, array $extra = []): JsonResponse
    {
        $data = $this->buildListData($request);

        return response()->json(array_merge([
            'success' => true,
            'tbody_html' => view('admin.jam-pelajaran._rows', $data)->render(),
            'pagination_html' => view('admin.jam-pelajaran._pagination', $data)->render(),
            'total' => $data['jamPelajaranList']->total(),
            'total_all' => $data['totalAll'],
            'sort' => $data['sort'],
            'direction' => $data['direction'],
            'page' => $data['jamPelajaranList']->currentPage(),
        ], $extra));
    }

    /**
     * Build the list query data shared by the index page and JSON reorder response.
     *
     * @return array<string, mixed>
     */
    private function buildListData(Request $request): array
    {
        $search = trim((string) $request->query('search', ''));
        $tipe = (string) $request->query('tipe', '');
        $hari = strtolower(trim((string) $request->query('hari', '')));
        $status = (string) $request->query('status', '');

        $sort = (string) $request->query('sort', 'urutan');
        if (! array_key_exists($sort, self::SORTABLE_COLUMNS)) {
            $sort = 'urutan';
        }

        $direction = strtolower((string) $request->query('direction', 'asc')) === 'desc' ? 'desc' : 'asc';

        $matchedDays = [];
        if ($search !== '') {
            $searchLower = strtolower($search);
            foreach (JamPelajaran::HARI_OPTIONS as $dayKey => $dayLabel) {
                if (str_contains($dayKey, $searchLower) || str_contains(strtolower($dayLabel), $searchLower)) {
                    $matchedDays[] = $dayKey;
                }
            }
        }

        $jamPelajaranList = JamPelajaran::query()
            ->select([
                'id',
                'urutan',
                'nama_kegiatan',
                'tipe',
                'jam_mulai',
                'jam_selesai',
                'kbm_menit',
                'hari',
                'status',
                'created_at',
            ])
            ->when($search !== '', function ($query) use ($search, $matchedDays) {
                $query->where(function ($subQuery) use ($search, $matchedDays) {
                    $subQuery->where('nama_kegiatan', 'like', '%'.$search.'%')
                        ->orWhere('tipe', 'like', '%'.$search.'%')
                        ->orWhere('jam_mulai', 'like', '%'.$search.'%')
                        ->orWhere('jam_selesai', 'like', '%'.$search.'%');

                    foreach ($matchedDays as $day) {
                        $subQuery->orWhereJsonContains('hari', $day);
                    }
                });
            })
            ->when(array_key_exists($tipe, JamPelajaran::TIPE_OPTIONS), function ($query) use ($tipe) {
                $query->where('tipe', $tipe);
            })
            ->when(array_key_exists($hari, JamPelajaran::HARI_OPTIONS), function ($query) use ($hari) {
                $query->whereJsonContains('hari', $hari);
            })
            ->when(array_key_exists($status, JamPelajaran::STATUS_OPTIONS), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->orderBy(self::SORTABLE_COLUMNS[$sort], $direction)
            ->orderBy('id')
            ->paginate(10)
            ->withPath(route('admin.jam-pelajaran.index'))
            ->withQueryString();

        $filterQuery = array_filter([
            'search' => $search,
            'tipe' => array_key_exists($tipe, JamPelajaran::TIPE_OPTIONS) ? $tipe : '',
            'hari' => array_key_exists($hari, JamPelajaran::HARI_OPTIONS) ? $hari : '',
            'status' => array_key_exists($status, JamPelajaran::STATUS_OPTIONS) ? $status : '',
            'sort' => $sort,
            'direction' => $direction,
        ], fn ($value) => filled($value));

        $urutanIds = JamPelajaran::query()
            ->orderBy('urutan')
            ->orderBy('id')
            ->pluck('id');

        return [
            'jamPelajaranList' => $jamPelajaranList,
            'search' => $search,
            'selectedTipe' => $tipe,
            'selectedHari' => $hari,
            'selectedStatus' => $status,
            'sort' => $sort,
            'direction' => $direction,
            'filterQuery' => $filterQuery,
            'tipeOptions' => JamPelajaran::TIPE_OPTIONS,
            'hariOptions' => JamPelajaran::HARI_OPTIONS,
            'statusOptions' => JamPelajaran::STATUS_OPTIONS,
            'totalAll' => JamPelajaran::query()->count(),
            'idUrutanPertama' => $urutanIds->first(),
            'idUrutanTerakhir' => $urutanIds->last(),
        ];
    }

    /**
     * Move a jam pelajaran one position up or down and return updated table rows as JSON.
     */
    public function move(Request $request, JamPelajaran $jamPelajaran): JsonResponse
    {
        $validated = $request->validate([
            'arah' => ['required', Rule::in(['naik', 'turun'])],
        ], [
            'arah.required' => 'Arah perpindahan wajib dipilih.',
            'arah.in' => 'Arah perpindahan harus naik atau turun.',
        ]);

        $arah = $validated['arah'];

        $result = DB::transaction(function () use ($jamPelajaran, $arah): array {
            $items = JamPelajaran::query()
                ->orderBy('urutan')
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id', 'urutan'])
                ->values();

            $index = $items->search(fn (JamPelajaran $item): bool => $item->id === $jamPelajaran->id);
            if ($index === false) {
                return ['success' => false];
            }

            $neighborIndex = $arah === 'naik' ? $index - 1 : $index + 1;
            if ($neighborIndex < 0 || $neighborIndex >= $items->count()) {
                return ['success' => false];
            }

            $current = $items[$index];
            $neighbor = $items[$neighborIndex];

            if ((int) $current->urutan !== (int) $neighbor->urutan) {
                $currentUrutan = $current->urutan;
                JamPelajaran::query()->whereKey($current->id)->update(['urutan' => $neighbor->urutan]);
                JamPelajaran::query()->whereKey($neighbor->id)->update(['urutan' => $currentUrutan]);
            } else {
                // Normalize sequence when duplicate urutan values make a simple swap ambiguous.
                $items[$index] = $neighbor;
                $items[$neighborIndex] = $current;

                foreach ($items as $position => $item) {
                    $newUrutan = $position + 1;
                    if ((int) $item->urutan !== $newUrutan) {
                        JamPelajaran::query()->whereKey($item->id)->update(['urutan' => $newUrutan]);
                    }
                }
            }

            return ['success' => true];
        });

        if (! $result['success']) {
            $message = $arah === 'naik'
                ? 'Jam pelajaran sudah berada di urutan paling atas.'
                : 'Jam pelajaran sudah berada di urutan paling bawah.';

            return response()->json([
                'success' => false,
                'message' => $message,
            ], 422);
        }

        return $this->listJsonResponse($request, [
            'message' => 'Urutan '.$jamPelajaran->nama_kegiatan.' berhasil '.($arah === 'naik' ? 'dinaikkan' : 'diturunkan').'.',
        ]);
    }

    /**
     * Show the form for creating a new jam pelajaran.
     */
    public function create(): View
    {
        return view('admin.jam-pelajaran.create', [
            'filters' => [],
        ]);
    }

    /**
     * Store a newly created jam pelajaran in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        JamPelajaran::create($this->validatedData($request));

        return redirect()
            ->route('admin.jam-pelajaran.index')
            ->with('toast_success', 'Jam pelajaran baru berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified jam pelajaran.
     */
    public function edit(Request $request, JamPelajaran $jamPelajaran): View
    {
        $filters = array_filter(
            $request->only(['search', 'tipe', 'hari', 'status', 'sort', 'direction', 'page']),
            fn ($value) => filled($value)
        );

        return view('admin.jam-pelajaran.edit', [
            'jamPelajaran' => $jamPelajaran,
            'filters' => $filters,
        ]);
    }

    /**
     * Update the specified jam pelajaran in storage.
     */
    public function update(Request $request, JamPelajaran $jamPelajaran): RedirectResponse
    {
        $jamPelajaran->update($this->validatedData($request));

        return redirect()
            ->route('admin.jam-pelajaran.index', $this->redirectFilters($request))
            ->with('toast_success', 'Data jam pelajaran berhasil diperbarui.');
    }

    /**
     * Remove the specified jam pelajaran from storage.
     */
    public function destroy(Request $request, JamPelajaran $jamPelajaran): RedirectResponse
    {
        $jamPelajaran->delete();

        return redirect()
            ->route('admin.jam-pelajaran.index', $this->redirectFilters($request))
            ->with('toast_success', 'Jam pelajaran berhasil dihapus.');
    }

    /**
     * Validate and normalize the input for creating or updating a jam pelajaran.
     *
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        $tipe = (string) $request->input('tipe', '');
        $isIstirahat = $tipe === JamPelajaran::TIPE_ISTIRAHAT;

        $hariInput = $request->input('hari', []);
        if (! is_array($hariInput)) {
            $hariInput = [$hariInput];
        }

        $hari = array_map(static fn ($day): string => strtolower(trim((string) $day)), $hariInput);
        $hari = array_values(array_intersect(JamPelajaran::HARI_ORDER, $hari));

        $request->merge([
            'nama_kegiatan' => trim((string) $request->input('nama_kegiatan', '')),
            'hari' => $hari,
            'kbm_jam' => $isIstirahat ? 0 : $request->input('kbm_jam', 0),
            'kbm_menit' => $isIstirahat ? 0 : $request->input('kbm_menit', 0),
        ]);

        $validated = $request->validate([
            'urutan' => ['required', 'integer', 'min:1', 'max:999'],
            'nama_kegiatan' => ['required', 'string', 'max:100'],
            'tipe' => ['required', Rule::in(array_keys(JamPelajaran::TIPE_OPTIONS))],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'kbm_jam' => ['nullable', 'integer', 'min:0', 'max:12'],
            'kbm_menit' => ['nullable', 'integer', 'min:0', 'max:59'],
            'hari' => ['required', 'array', 'min:1'],
            'hari.*' => ['string', Rule::in(JamPelajaran::HARI_ORDER)],
            'status' => ['required', Rule::in(array_keys(JamPelajaran::STATUS_OPTIONS))],
        ], [
            'urutan.required' => 'Urutan wajib diisi.',
            'urutan.integer' => 'Urutan harus berupa angka bulat.',
            'urutan.min' => 'Urutan minimal bernilai 1.',
            'urutan.max' => 'Urutan maksimal bernilai 999.',
            'nama_kegiatan.required' => 'Nama kegiatan wajib diisi.',
            'nama_kegiatan.max' => 'Nama kegiatan maksimal 100 karakter.',
            'tipe.required' => 'Tipe kegiatan wajib dipilih.',
            'tipe.in' => 'Tipe kegiatan harus Pelajaran atau Istirahat.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_mulai.date_format' => 'Format jam mulai harus HH:MM.',
            'jam_selesai.required' => 'Jam selesai wajib diisi.',
            'jam_selesai.date_format' => 'Format jam selesai harus HH:MM.',
            'jam_selesai.after' => 'Jam selesai harus lebih lambat dari jam mulai.',
            'kbm_jam.integer' => 'Jam KBM harus berupa angka bulat.',
            'kbm_jam.min' => 'Jam KBM tidak boleh negatif.',
            'kbm_jam.max' => 'Jam KBM maksimal 12 jam.',
            'kbm_menit.integer' => 'Menit KBM harus berupa angka bulat.',
            'kbm_menit.min' => 'Menit KBM tidak boleh negatif.',
            'kbm_menit.max' => 'Menit KBM maksimal 59 menit.',
            'hari.required' => 'Pilih minimal satu hari berlaku.',
            'hari.min' => 'Pilih minimal satu hari berlaku.',
            'hari.*.in' => 'Hari berlaku yang dipilih tidak valid.',
            'status.required' => 'Status wajib dipilih.',
            'status.in' => 'Status harus Aktif atau Nonaktif.',
        ]);

        $validated['kbm_menit'] = ((int) ($validated['kbm_jam'] ?? 0) * 60) + (int) ($validated['kbm_menit'] ?? 0);
        unset($validated['kbm_jam']);

        $validated['hari'] = array_values(array_intersect(
            JamPelajaran::HARI_ORDER,
            array_unique($validated['hari'])
        ));

        return $validated;
    }

    /**
     * Extract non-empty index query filters submitted with forms.
     *
     * @return array<string, mixed>
     */
    private function redirectFilters(Request $request): array
    {
        return array_filter([
            'search' => $request->input('filter_search'),
            'tipe' => $request->input('filter_tipe'),
            'hari' => $request->input('filter_hari'),
            'status' => $request->input('filter_status'),
            'sort' => $request->input('filter_sort'),
            'direction' => $request->input('filter_direction'),
            'page' => $request->input('filter_page'),
        ], fn ($value) => filled($value));
    }
}
