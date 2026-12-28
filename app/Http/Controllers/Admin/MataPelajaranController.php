<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\MataPelajaran;
use App\Support\StudentSpreadsheetHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class MataPelajaranController extends Controller
{
    /**
     * Whitelisted sortable columns mapped to their database column names.
     *
     * @var array<string, string>
     */
    private const SORTABLE_COLUMNS = [
        'kode_pelajaran' => 'kode_pelajaran',
        'nama_mata_pelajaran' => 'nama_mata_pelajaran',
        'status' => 'status',
    ];

    /**
     * Display a paginated, searchable, filterable, and sortable list of mata pelajaran.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $guruId = (string) $request->query('guru_id', '');

        $sort = (string) $request->query('sort', 'kode_pelajaran');
        if (! array_key_exists($sort, self::SORTABLE_COLUMNS)) {
            $sort = 'kode_pelajaran';
        }

        $direction = strtolower((string) $request->query('direction', 'asc')) === 'desc' ? 'desc' : 'asc';

        $mataPelajaranList = $this->filteredQuery($search, $status, $guruId)
            ->orderBy(self::SORTABLE_COLUMNS[$sort], $direction)
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        $gurus = $this->guruOptions();

        $filterQuery = array_filter([
            'search' => $search,
            'status' => array_key_exists($status, MataPelajaran::STATUS_OPTIONS) ? $status : '',
            'guru_id' => ctype_digit($guruId) ? $guruId : '',
            'sort' => $sort,
            'direction' => $direction,
        ], fn ($value) => filled($value));

        return view('admin.mata-pelajaran.index', [
            'mataPelajaranList' => $mataPelajaranList,
            'gurus' => $gurus,
            'search' => $search,
            'selectedStatus' => $status,
            'selectedGuruId' => $guruId,
            'sort' => $sort,
            'direction' => $direction,
            'filterQuery' => $filterQuery,
            'statusOptions' => MataPelajaran::STATUS_OPTIONS,
            'totalAll' => MataPelajaran::query()->count(),
        ]);
    }

    /**
     * Show the form for creating a new mata pelajaran.
     */
    public function create(): View
    {
        return view('admin.mata-pelajaran.create', [
            'gurus' => $this->guruOptions(),
            'statusOptions' => MataPelajaran::STATUS_OPTIONS,
        ]);
    }

    /**
     * Store a newly created mata pelajaran in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        MataPelajaran::create($this->validatedData($request));

        return redirect()
            ->route('admin.mata-pelajaran.index')
            ->with('toast_success', 'Mata pelajaran baru berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified mata pelajaran.
     */
    public function edit(Request $request, MataPelajaran $mataPelajaran): View
    {
        return view('admin.mata-pelajaran.edit', [
            'mataPelajaran' => $mataPelajaran,
            'gurus' => $this->guruOptions(),
            'statusOptions' => MataPelajaran::STATUS_OPTIONS,
            'filters' => array_filter(
                $request->only(['search', 'status', 'guru_id', 'sort', 'direction', 'page']),
                fn ($value) => filled($value)
            ),
        ]);
    }

    /**
     * Update the specified mata pelajaran in storage.
     */
    public function update(Request $request, MataPelajaran $mataPelajaran): RedirectResponse
    {
        $mataPelajaran->update($this->validatedData($request, $mataPelajaran->id));

        return redirect()
            ->route('admin.mata-pelajaran.index', $this->redirectFilters($request))
            ->with('toast_success', 'Data mata pelajaran berhasil diperbarui.');
    }

    /**
     * Remove the specified mata pelajaran from storage.
     */
    public function destroy(Request $request, MataPelajaran $mataPelajaran): RedirectResponse
    {
        $mataPelajaran->delete();

        return redirect()
            ->route('admin.mata-pelajaran.index', $this->redirectFilters($request))
            ->with('toast_success', 'Mata pelajaran berhasil dihapus.');
    }

    /**
     * Show the dedicated export page for mata pelajaran.
     */
    public function export(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $guruId = (string) $request->query('guru_id', '');

        return view('admin.mata-pelajaran.export', [
            'search' => $search,
            'selectedStatus' => $status,
            'selectedGuruId' => $guruId,
            'gurus' => $this->guruOptions(),
            'statusOptions' => MataPelajaran::STATUS_OPTIONS,
            'total' => $this->filteredQuery($search, $status, $guruId)->count(),
            'filterQuery' => array_filter([
                'search' => $search !== '' ? $search : null,
                'status' => array_key_exists($status, MataPelajaran::STATUS_OPTIONS) ? $status : null,
                'guru_id' => ctype_digit($guruId) ? $guruId : null,
            ], fn ($value) => filled($value)),
        ]);
    }

    /**
     * Download the filtered mata pelajaran list as XLSX or CSV.
     */
    public function exportDownload(Request $request): BinaryFileResponse|Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $guruId = (string) $request->query('guru_id', '');
        $format = strtolower((string) $request->query('format', 'xlsx'));

        $items = $this->filteredQuery($search, $status, $guruId)
            ->orderBy('kode_pelajaran')
            ->orderBy('id')
            ->get();

        $rows = [['No', 'Kode Pelajaran', 'Nama Mata Pelajaran', 'Guru Pengajar', 'Status']];

        foreach ($items as $index => $item) {
            $rows[] = [
                (string) ($index + 1),
                (string) $item->kode_pelajaran,
                (string) $item->nama_mata_pelajaran,
                $item->guru?->nama_gelar ?? '-',
                $item->statusLabel(),
            ];
        }

        $dateSuffix = now()->format('Y-m-d');

        if ($format === 'csv') {
            return response(StudentSpreadsheetHelper::toCsvString($rows), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="data-mata-pelajaran-'.$dateSuffix.'.csv"',
            ]);
        }

        $xlsxPath = StudentSpreadsheetHelper::createXlsxFile($rows);

        return response()
            ->download($xlsxPath, 'data-mata-pelajaran-'.$dateSuffix.'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Show the mata pelajaran import page.
     */
    public function importForm(): View
    {
        return view('admin.mata-pelajaran.import');
    }

    /**
     * Download an import template file (.xlsx or .csv).
     */
    public function importTemplate(Request $request): BinaryFileResponse|Response
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $rows = [
            ['Kode Pelajaran', 'Nama Mata Pelajaran', 'Guru Pengajar', 'Status'],
            ['MTK', 'Matematika', 'Nama Guru atau NIP', 'aktif'],
        ];

        if ($format === 'csv') {
            return response(StudentSpreadsheetHelper::toCsvString($rows), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="template-import-mata-pelajaran.csv"',
            ]);
        }

        $xlsxPath = StudentSpreadsheetHelper::createXlsxFile($rows);

        return response()
            ->download($xlsxPath, 'template-import-mata-pelajaran.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Import mata pelajaran records synchronously from an uploaded XLSX or CSV file.
     */
    public function importStore(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120'],
        ], [
            'file.required' => 'Silakan pilih file Excel (.xlsx) atau CSV terlebih dahulu.',
            'file.max' => 'Ukuran file maksimal 5MB.',
        ]);

        /** @var UploadedFile $uploadedFile */
        $uploadedFile = $request->file('file');
        $extension = strtolower((string) $uploadedFile->getClientOriginalExtension());

        if (! in_array($extension, ['xlsx', 'csv'], true)) {
            throw ValidationException::withMessages([
                'file' => ['Format file harus berupa .xlsx atau .csv.'],
            ]);
        }

        try {
            $rows = StudentSpreadsheetHelper::readRows($uploadedFile->getRealPath(), $extension);
        } catch (\Throwable $e) {
            return back()
                ->withInput()
                ->withErrors(['file' => 'Gagal membaca berkas: '.$e->getMessage()]);
        }

        $rows = array_values(array_filter($rows, static function (array $row): bool {
            return array_filter($row, static fn ($cell): bool => trim((string) $cell) !== '') !== [];
        }));

        if ($rows === []) {
            return back()
                ->withInput()
                ->withErrors(['file' => 'Berkas yang diunggah kosong.']);
        }

        $headerRow = array_shift($rows);
        $headerMap = [];
        foreach ((array) $headerRow as $index => $header) {
            $normalized = strtolower(preg_replace('/[^a-z0-9]+/i', '', (string) $header) ?? '');
            $headerMap[$index] = match (true) {
                in_array($normalized, ['kode', 'kodepelajaran', 'kodemapel'], true) => 'kode',
                in_array($normalized, ['nama', 'namamapel', 'namamatapelajaran'], true) => 'nama',
                in_array($normalized, ['guru', 'gurupengajar', 'namaguru', 'guruid', 'nip'], true) => 'guru',
                $normalized === 'status' => 'status',
                default => null,
            };
        }

        if (! in_array('kode', $headerMap, true) || ! in_array('nama', $headerMap, true)) {
            return back()
                ->withInput()
                ->withErrors(['file' => 'Kolom Kode Pelajaran dan Nama Mata Pelajaran wajib ada pada baris header.']);
        }

        $gurus = Guru::query()
            ->select(['id', 'nama_lengkap', 'gelar', 'nip', 'nip_yayasan'])
            ->get();

        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            $data = [
                'kode' => '',
                'nama' => '',
                'guru' => '',
                'status' => '',
            ];

            foreach ($headerMap as $index => $key) {
                if ($key !== null) {
                    $data[$key] = trim((string) ($row[$index] ?? ''));
                }
            }

            if ($data['kode'] === '' || $data['nama'] === '') {
                $skipped++;

                continue;
            }

            $guruId = null;
            if ($data['guru'] !== '') {
                $needle = strtolower($data['guru']);
                $guru = $gurus->first(static function (Guru $candidate) use ($needle): bool {
                    return strtolower((string) $candidate->nama_lengkap) === $needle
                        || strtolower((string) $candidate->nama_gelar) === $needle
                        || (string) $candidate->nip === $data['guru']
                        || (string) $candidate->nip_yayasan === $data['guru'];
                });

                if (! $guru) {
                    $skipped++;

                    continue;
                }

                $guruId = $guru->id;
            }

            $status = strtolower($data['status']) ?: MataPelajaran::STATUS_AKTIF;
            if (! array_key_exists($status, MataPelajaran::STATUS_OPTIONS)) {
                $status = MataPelajaran::STATUS_AKTIF;
            }

            $mataPelajaran = MataPelajaran::query()->firstOrNew([
                'kode_pelajaran' => $data['kode'],
            ]);

            $isNew = ! $mataPelajaran->exists;
            $mataPelajaran->fill([
                'nama_mata_pelajaran' => $data['nama'],
                'guru_id' => $guruId,
                'status' => $status,
            ])->save();

            if ($isNew) {
                $created++;
            } else {
                $updated++;
            }
        }

        $message = 'Import selesai: '.$created.' mata pelajaran ditambahkan, '.$updated.' diperbarui, '.$skipped.' baris dilewati.';

        return redirect()
            ->route('admin.mata-pelajaran.index')
            ->with($created + $updated > 0 ? 'toast_success' : 'toast_error', $message);
    }

    /**
     * Build the paginated filter query shared by index and export.
     */
    private function filteredQuery(string $search, string $status, string $guruId)
    {
        return MataPelajaran::query()
            ->with(['guru:id,nama_lengkap,gelar,nip,nip_yayasan'])
            ->select(['id', 'kode_pelajaran', 'nama_mata_pelajaran', 'guru_id', 'status', 'created_at'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('kode_pelajaran', 'like', '%'.$search.'%')
                        ->orWhere('nama_mata_pelajaran', 'like', '%'.$search.'%')
                        ->orWhereHas('guru', function ($guruQuery) use ($search): void {
                            $guruQuery->where('nama_lengkap', 'like', '%'.$search.'%')
                                ->orWhere('nip', 'like', '%'.$search.'%')
                                ->orWhere('nip_yayasan', 'like', '%'.$search.'%');
                        });
                });
            })
            ->when(array_key_exists($status, MataPelajaran::STATUS_OPTIONS), function ($query) use ($status): void {
                $query->where('status', $status);
            })
            ->when($guruId !== '' && ctype_digit($guruId), function ($query) use ($guruId): void {
                $query->where('guru_id', (int) $guruId);
            });
    }

    /**
     * Get guru options ordered by name.
     */
    private function guruOptions()
    {
        return Guru::query()
            ->select(['id', 'nama_lengkap', 'gelar', 'nip', 'nip_yayasan'])
            ->orderBy('nama_lengkap')
            ->orderBy('id')
            ->get();
    }

    /**
     * Validate and normalize input for creating or updating a mata pelajaran.
     *
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'kode_pelajaran' => trim((string) $request->input('kode_pelajaran', '')),
            'nama_mata_pelajaran' => trim((string) $request->input('nama_mata_pelajaran', '')),
            'guru_id' => filled($request->input('guru_id')) ? $request->input('guru_id') : null,
        ]);

        return $request->validate([
            'kode_pelajaran' => [
                'required',
                'string',
                'max:30',
                Rule::unique('mata_pelajaran', 'kode_pelajaran')->ignore($ignoreId),
            ],
            'nama_mata_pelajaran' => ['required', 'string', 'max:150'],
            'guru_id' => ['nullable', 'integer', 'exists:gurus,id'],
            'status' => ['required', Rule::in(array_keys(MataPelajaran::STATUS_OPTIONS))],
        ], [
            'kode_pelajaran.required' => 'Kode pelajaran wajib diisi.',
            'kode_pelajaran.max' => 'Kode pelajaran maksimal 30 karakter.',
            'kode_pelajaran.unique' => 'Kode pelajaran sudah digunakan.',
            'nama_mata_pelajaran.required' => 'Nama mata pelajaran wajib diisi.',
            'nama_mata_pelajaran.max' => 'Nama mata pelajaran maksimal 150 karakter.',
            'guru_id.integer' => 'Guru pengajar tidak valid.',
            'guru_id.exists' => 'Guru pengajar tidak ditemukan.',
            'status.required' => 'Status wajib dipilih.',
            'status.in' => 'Status harus Aktif atau Nonaktif.',
        ]);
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
            'status' => $request->input('filter_status'),
            'guru_id' => $request->input('filter_guru_id'),
            'sort' => $request->input('filter_sort'),
            'direction' => $request->input('filter_direction'),
            'page' => $request->input('filter_page'),
        ], fn ($value) => filled($value));
    }
}
