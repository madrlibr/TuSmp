<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ruangan;
use App\Models\SchoolProfile;
use App\Services\Absensi\RuanganQrService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class RuanganController extends Controller
{
    public function __construct(
        private readonly RuanganQrService $qrRuangan,
    ) {}

    /**
     * Display a searchable, filterable, and paginated list of rooms.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $ruanganList = Ruangan::query()
            ->select(['id', 'kode_ruangan', 'nama_ruangan', 'qr_token', 'keterangan', 'status_aktif', 'created_at'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('kode_ruangan', 'like', '%'.$search.'%')
                        ->orWhere('nama_ruangan', 'like', '%'.$search.'%')
                        ->orWhere('keterangan', 'like', '%'.$search.'%');
                });
            })
            ->when($status === 'aktif' || $status === 'nonaktif', function ($query) use ($status): void {
                $query->where('status_aktif', $status === 'aktif');
            })
            ->orderBy('nama_ruangan')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.ruangan.index', [
            'ruanganList' => $ruanganList,
            'search' => $search,
            'selectedStatus' => $status,
            'totalAllRuangan' => Ruangan::query()->count(),
        ]);
    }

    /**
     * Show the form for creating a new room.
     */
    public function create(): View
    {
        return view('admin.ruangan.create');
    }

    /**
     * Store a newly created room in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'kode_ruangan' => strtoupper(trim((string) $request->input('kode_ruangan', ''))),
            'nama_ruangan' => trim((string) $request->input('nama_ruangan', '')),
            'keterangan' => trim((string) $request->input('keterangan', '')) ?: null,
        ]);

        $validated = $request->validate([
            'kode_ruangan' => ['required', 'string', 'max:30', Rule::unique('ruangans', 'kode_ruangan')],
            'nama_ruangan' => ['required', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'status_aktif' => ['boolean'],
        ], [
            'kode_ruangan.required' => 'Kode ruangan wajib diisi.',
            'kode_ruangan.unique' => 'Kode ruangan sudah digunakan.',
            'nama_ruangan.required' => 'Nama ruangan wajib diisi.',
        ]);

        Ruangan::create($validated);

        return redirect()
            ->route('admin.ruangan.index')
            ->with('toast_success', 'Ruangan baru berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified room.
     */
    public function edit(Request $request, Ruangan $ruangan): View
    {
        return view('admin.ruangan.edit', [
            'ruangan' => $ruangan,
            'filters' => array_filter($request->only(['search', 'status', 'page']), fn ($value) => filled($value)),
        ]);
    }

    /**
     * Update the specified room in storage.
     */
    public function update(Request $request, Ruangan $ruangan): RedirectResponse
    {
        $request->merge([
            'kode_ruangan' => strtoupper(trim((string) $request->input('kode_ruangan', ''))),
            'nama_ruangan' => trim((string) $request->input('nama_ruangan', '')),
            'keterangan' => trim((string) $request->input('keterangan', '')) ?: null,
        ]);

        $validated = $request->validate([
            'kode_ruangan' => ['required', 'string', 'max:30', Rule::unique('ruangans', 'kode_ruangan')->ignore($ruangan->id)],
            'nama_ruangan' => ['required', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'status_aktif' => ['boolean'],
        ], [
            'kode_ruangan.required' => 'Kode ruangan wajib diisi.',
            'kode_ruangan.unique' => 'Kode ruangan sudah digunakan.',
            'nama_ruangan.required' => 'Nama ruangan wajib diisi.',
        ]);

        $ruangan->update($validated);

        return redirect()
            ->route('admin.ruangan.index', $this->redirectFilters($request))
            ->with('toast_success', 'Data ruangan berhasil diperbarui.');
    }

    /**
     * Remove the specified room from storage.
     */
    public function destroy(Request $request, Ruangan $ruangan): RedirectResponse
    {
        $ruangan->delete();

        return redirect()
            ->route('admin.ruangan.index', $this->redirectFilters($request))
            ->with('toast_success', 'Ruangan berhasil dihapus.');
    }

    /**
     * Show the printable QR code to be posted in this room.
     */
    public function qr(Ruangan $ruangan): View
    {
        return view('admin.ruangan.qr', [
            'ruangan' => $ruangan,
            'payload' => $this->qrRuangan->payload($ruangan),
            'qrDataUri' => $this->qrRuangan->qrDataUri($ruangan),
            'profilSekolah' => SchoolProfile::current(),
        ]);
    }

    /**
     * Download a clean A5 PDF containing only the room QR card.
     */
    public function qrPdf(Ruangan $ruangan): Response
    {
        $profil = SchoolProfile::current();

        return Pdf::loadView('admin.ruangan.qr_pdf', [
            'ruangan' => $ruangan,
            'payload' => $this->qrRuangan->payload($ruangan),
            'matrix' => $this->qrRuangan->qrMatrix($ruangan),
            'logoBase64' => $profil?->logoDataUri(),
        ])->setPaper('a5', 'portrait')
            ->download('qr-ruangan-'.Str::slug($ruangan->kode_ruangan).'-'.now()->format('Ymd-His').'.pdf');
    }

    /**
     * Rotate the room QR token so the previous printed QR becomes invalid.
     */
    public function resetQr(Ruangan $ruangan): RedirectResponse
    {
        $this->qrRuangan->resetToken($ruangan);

        return redirect()
            ->route('admin.ruangan.qr', $ruangan)
            ->with('toast_success', 'QR ruangan berhasil diperbarui. QR lama tidak lagi berlaku.');
    }

    /**
     * @return array<string, mixed>
     */
    private function redirectFilters(Request $request): array
    {
        return array_filter([
            'search' => $request->input('filter_search'),
            'status' => $request->input('filter_status'),
            'page' => $request->input('filter_page'),
        ], fn ($value) => filled($value));
    }
}
