<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\KoreksiRequest;
use App\Models\Absensi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KoreksiController extends Controller
{
    /**
     * Display a filterable list of attendance rows to correct.
     */
    public function index(Request $request): View
    {
        $tanggal = trim((string) $request->query('tanggal', ''));
        $status = trim((string) $request->query('status', ''));

        $absensis = Absensi::query()
            ->with(['student.kelas.tingkat', 'guru'])
            ->when($tanggal !== '', fn ($query) => $query->whereDate('tanggal', $tanggal))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('absensi.admin.koreksi', [
            'absensis' => $absensis,
            'tanggal' => $tanggal,
            'status' => $status,
        ]);
    }

    /**
     * Correct one attendance row and log every changed field.
     */
    public function update(KoreksiRequest $request, Absensi $absensi): RedirectResponse
    {
        $validated = $request->validated();
        $actor = $request->user();

        $lama = [
            'status' => $absensi->status,
            'waktu' => $absensi->waktu->format('Y-m-d H:i'),
            'keterangan' => $absensi->keterangan ?? '',
        ];

        $baru = [
            'status' => $validated['status'],
            'waktu' => $validated['waktu'],
            'keterangan' => $validated['keterangan'] ?? '',
        ];

        $perubahan = [];

        foreach ($lama as $field => $nilai) {
            if ((string) $nilai !== (string) $baru[$field]) {
                $perubahan[$field] = [$nilai, $baru[$field]];
            }
        }

        if ($perubahan === []) {
            return back()->with('toast_error', 'Tidak ada perubahan pada data absensi.');
        }

        $absensi->update([
            'status' => $validated['status'],
            'waktu' => $validated['waktu'],
            'keterangan' => $validated['keterangan'] ?? null,
            'sumber' => Absensi::SUMBER_KOREKSI,
            'updated_by' => $actor->id,
        ]);

        foreach ($perubahan as $field => [$nilaiLama, $nilaiBaru]) {
            $absensi->koreksiLogs()->create([
                'field_diubah' => $field,
                'nilai_lama' => (string) $nilaiLama,
                'nilai_baru' => (string) $nilaiBaru,
                'alasan' => $validated['alasan'],
                'aktor_id' => $actor->id,
            ]);
        }

        return back()->with('toast_success', 'Koreksi absensi berhasil disimpan.');
    }
}
