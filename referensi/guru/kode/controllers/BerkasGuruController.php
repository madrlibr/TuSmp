<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BerkasGuru;
use App\Models\PegawaiDokumen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BerkasGuruController extends Controller
{
    /**
     * Menampilkan daftar master jenis berkas arsip guru.
     */
    public function index(Request $request): View
    {
        $query = BerkasGuru::query();

        // 1. Filter Pencarian
        if ($search = $request->input('search')) {
            $query->search($search);
        }

        // 2. Filter Kategori
        if ($kategori = $request->input('kategori')) {
            $query->where('kategori', $kategori);
        }

        // 3. Filter Wajib / Opsional
        $wajib = $request->input('wajib', 'all');
        if ($wajib !== 'all' && $wajib !== null && $wajib !== '') {
            $query->where('wajib', (bool) $wajib);
        }

        // 4. Filter Status
        $status = $request->input('status', 'all');
        if ($status !== 'all' && $status !== null && $status !== '') {
            $query->where('status', (bool) $status);
        }

        $berkasGurus = $query->orderBy('urutan', 'asc')
            ->orderBy('id', 'asc')
            ->paginate(15)
            ->withQueryString();

        // Statistik
        $totalBerkas = BerkasGuru::count();
        $totalWajib = BerkasGuru::where('wajib', true)->count();
        $totalOpsional = BerkasGuru::where('wajib', false)->count();
        $totalAktif = BerkasGuru::where('status', true)->count();
        $totalDokumenTerunggah = PegawaiDokumen::count();

        $kategoriList = BerkasGuru::KATEGORI_LIST;

        return view('pages.admin.berkas-guru.index', compact(
            'berkasGurus',
            'totalBerkas',
            'totalWajib',
            'totalOpsional',
            'totalAktif',
            'totalDokumenTerunggah',
            'kategoriList'
        ));
    }

    /**
     * Form tambah jenis berkas guru baru.
     */
    public function create(): View
    {
        $kategoriList = BerkasGuru::KATEGORI_LIST;
        $nextUrutan = (BerkasGuru::max('urutan') ?? 0) + 1;

        return view('pages.admin.berkas-guru.create', compact('kategoriList', 'nextUrutan'));
    }

    /**
     * Menyimpan jenis berkas guru baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_berkas' => ['required', 'string', 'max:150'],
            'kode' => ['nullable', 'string', 'max:50', 'unique:berkas_gurus,kode'],
            'kategori' => ['required', 'string', 'max:50'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'format_diizinkan' => ['nullable', 'string', 'max:100'],
            'max_size_mb' => ['nullable', 'integer', 'min:1', 'max:50'],
            'wajib' => ['nullable', 'boolean'],
            'status' => ['nullable', 'boolean'],
            'urutan' => ['nullable', 'integer', 'min:1'],
        ]);

        // Generate kode unik jika tidak diisi
        if (empty($validated['kode'])) {
            $baseSlug = Str::slug($validated['nama_berkas'], '_');
            $kode = $baseSlug;
            $counter = 1;
            while (BerkasGuru::where('kode', $kode)->exists()) {
                $kode = "{$baseSlug}_{$counter}";
                $counter++;
            }
            $validated['kode'] = $kode;
        } else {
            $validated['kode'] = Str::slug($validated['kode'], '_');
        }

        $validated['wajib'] = $request->boolean('wajib');
        $validated['status'] = $request->boolean('status', true);
        $validated['format_diizinkan'] = $validated['format_diizinkan'] ?? 'pdf,jpg,jpeg,png';
        $validated['max_size_mb'] = (int) ($validated['max_size_mb'] ?? 5);
        $validated['urutan'] = (int) ($validated['urutan'] ?? ((BerkasGuru::max('urutan') ?? 0) + 1));

        $berkas = BerkasGuru::create($validated);

        return redirect()->route('admin.berkas-guru.index')
            ->with('success', "Jenis berkas arsip [{$berkas->nama_berkas}] berhasil ditambahkan.");
    }

    /**
     * Form edit jenis berkas guru.
     */
    public function edit(BerkasGuru $berkasGuru): View
    {
        $kategoriList = BerkasGuru::KATEGORI_LIST;

        return view('pages.admin.berkas-guru.edit', compact('berkasGuru', 'kategoriList'));
    }

    /**
     * Memperbarui jenis berkas guru.
     */
    public function update(Request $request, BerkasGuru $berkasGuru): RedirectResponse
    {
        $validated = $request->validate([
            'nama_berkas' => ['required', 'string', 'max:150'],
            'kode' => ['required', 'string', 'max:50', 'unique:berkas_gurus,kode,'.$berkasGuru->id],
            'kategori' => ['required', 'string', 'max:50'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'format_diizinkan' => ['nullable', 'string', 'max:100'],
            'max_size_mb' => ['nullable', 'integer', 'min:1', 'max:50'],
            'wajib' => ['nullable', 'boolean'],
            'status' => ['nullable', 'boolean'],
            'urutan' => ['nullable', 'integer', 'min:1'],
        ]);

        $validated['kode'] = Str::slug($validated['kode'], '_');
        $validated['wajib'] = $request->boolean('wajib');
        $validated['status'] = $request->boolean('status', true);
        $validated['format_diizinkan'] = $validated['format_diizinkan'] ?? 'pdf,jpg,jpeg,png';
        $validated['max_size_mb'] = (int) ($validated['max_size_mb'] ?? 5);
        $validated['urutan'] = (int) ($validated['urutan'] ?? $berkasGuru->urutan);

        // Jika kode berubah, perbarui referensi di pegawai_dokumens
        $oldKode = $berkasGuru->kode;
        $newKode = $validated['kode'];
        if ($oldKode !== $newKode) {
            PegawaiDokumen::where('kategori_dokumen', $oldKode)->update(['kategori_dokumen' => $newKode]);
        }

        $berkasGuru->update($validated);

        return redirect()->route('admin.berkas-guru.index')
            ->with('success', "Jenis berkas arsip [{$berkasGuru->nama_berkas}] berhasil diperbarui.");
    }

    /**
     * Menghapus jenis berkas guru jika belum digunakan oleh dokumen pegawai.
     */
    public function destroy(BerkasGuru $berkasGuru): RedirectResponse
    {
        $count = PegawaiDokumen::where('kategori_dokumen', $berkasGuru->kode)->count();
        if ($count > 0) {
            return redirect()->back()->with('error', "Jenis berkas [{$berkasGuru->nama_berkas}] tidak dapat dihapus karena telah digunakan oleh {$count} berkas digital pegawai. Anda dapat menonaktifkan statusnya.");
        }

        $nama = $berkasGuru->nama_berkas;
        $berkasGuru->delete();

        return redirect()->route('admin.berkas-guru.index')
            ->with('success', "Jenis berkas arsip [{$nama}] berhasil dihapus.");
    }

    /**
     * Toggle status wajib berkas (Wajib / Opsional).
     */
    public function toggleWajib(BerkasGuru $berkasGuru): RedirectResponse
    {
        $berkasGuru->update([
            'wajib' => ! $berkasGuru->wajib,
        ]);

        $statusText = $berkasGuru->wajib ? 'Wajib' : 'Opsional';

        return redirect()->back()
            ->with('success', "Status kelengkapan [{$berkasGuru->nama_berkas}] diubah menjadi {$statusText}.");
    }

    /**
     * Toggle status aktif berkas.
     */
    public function toggleStatus(BerkasGuru $berkasGuru): RedirectResponse
    {
        $berkasGuru->update([
            'status' => ! $berkasGuru->status,
        ]);

        $statusText = $berkasGuru->status ? 'Diaktifkan' : 'Dinonaktifkan';

        return redirect()->back()
            ->with('success', "Jenis berkas [{$berkasGuru->nama_berkas}] berhasil {$statusText}.");
    }
}
