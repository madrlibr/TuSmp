<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\LokasiArsip;
use App\Models\PegawaiDokumen;
use App\Models\ProfilSekolah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LokasiArsipController extends Controller
{
    /**
     * Menampilkan daftar seluruh lokasi arsip fisik sekolah.
     */
    public function index(Request $request): View
    {
        $query = LokasiArsip::query();

        // 1. Filter Pencarian
        if ($search = $request->input('search')) {
            $query->search($search);
        }

        // 2. Filter Tipe Penyimpanan
        if ($tipe = $request->input('tipe_penyimpanan')) {
            $query->where('tipe_penyimpanan', $tipe);
        }

        // 3. Filter Kategori
        if ($kategori = $request->input('kategori')) {
            $query->where('kategori', $kategori);
        }

        // 4. Filter Ruangan / Gedung
        if ($ruang = $request->input('gedung_ruang')) {
            $query->where('gedung_ruang', $ruang);
        }

        // 5. Filter Status Aktif
        $status = $request->input('status', 'all');
        if ($status !== 'all' && $status !== null && $status !== '') {
            $query->where('status', (bool) $status);
        }

        $lokasiArsips = $query->orderBy('kode_lokasi', 'asc')
            ->paginate(15)
            ->withQueryString();

        // Statistik Cepat
        $totalLokasi = LokasiArsip::count();
        $totalLemari = LokasiArsip::where('tipe_penyimpanan', 'Lemari')->count();
        $totalRak = LokasiArsip::where('tipe_penyimpanan', 'Rak')->count();
        $totalBantexBox = LokasiArsip::whereIn('tipe_penyimpanan', ['Bantex', 'Box File', 'Filing Cabinet'])->count();
        $lokasiAktif = LokasiArsip::where('status', true)->count();

        $totalBerkasTersimpan = Guru::whereNotNull('lokasi_arsip_id')
            ->orWhere(function ($q) {
                $q->whereNotNull('lokasi_arsip_fisik')->where('lokasi_arsip_fisik', '!=', '');
            })->count();

        // Master List untuk Filter
        $tipeList = LokasiArsip::TIPE_LIST;
        $kategoriList = LokasiArsip::KATEGORI_LIST;
        $gedungList = LokasiArsip::select('gedung_ruang')
            ->whereNotNull('gedung_ruang')
            ->where('gedung_ruang', '!=', '')
            ->distinct()
            ->orderBy('gedung_ruang', 'asc')
            ->pluck('gedung_ruang');

        return view('pages.admin.lokasi-arsip.index', compact(
            'lokasiArsips',
            'totalLokasi',
            'totalLemari',
            'totalRak',
            'totalBantexBox',
            'lokasiAktif',
            'totalBerkasTersimpan',
            'tipeList',
            'kategoriList',
            'gedungList'
        ));
    }

    /**
     * Form tambah lokasi arsip baru.
     */
    public function create(): View
    {
        $tipeList = LokasiArsip::TIPE_LIST;
        $kategoriList = LokasiArsip::KATEGORI_LIST;

        // Saran kode lokasi otomatis berikutnya
        $count = LokasiArsip::count() + 1;
        $suggestedCode = 'LMR-'.str_pad($count, 2, '0', STR_PAD_LEFT);

        return view('pages.admin.lokasi-arsip.create', compact('tipeList', 'kategoriList', 'suggestedCode'));
    }

    /**
     * Menyimpan lokasi arsip baru ke database.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_lokasi' => ['required', 'string', 'max:50', 'unique:lokasi_arsips,kode_lokasi'],
            'nama_lokasi' => ['required', 'string', 'max:150'],
            'gedung_ruang' => ['nullable', 'string', 'max:100'],
            'tipe_penyimpanan' => ['required', 'string', 'max:50'],
            'kategori' => ['required', 'string', 'max:50'],
            'baris_kolom' => ['nullable', 'string', 'max:100'],
            'kapasitas' => ['nullable', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'status' => ['nullable', 'boolean'],
        ]);

        $validated['status'] = $request->boolean('status', true);
        $validated['kapasitas'] = (int) ($validated['kapasitas'] ?? 0);

        $lokasi = LokasiArsip::create($validated);

        return redirect()->route('admin.lokasi-arsip.index')
            ->with('success', "Lokasi arsip [{$lokasi->kode_lokasi}] {$lokasi->nama_lokasi} berhasil ditambahkan.");
    }

    /**
     * Menampilkan detail lokasi arsip beserta berkas/pegawai yang tersimpan.
     */
    public function show(LokasiArsip $lokasiArsip): View
    {
        // Pegawai yang tersimpan di lokasi ini
        $gurus = Guru::where('lokasi_arsip_id', $lokasiArsip->id)
            ->orWhere(function ($q) use ($lokasiArsip) {
                $q->whereNull('lokasi_arsip_id')
                    ->where(function ($sub) use ($lokasiArsip) {
                        $sub->where('lokasi_arsip_fisik', $lokasiArsip->nama_lokasi)
                            ->orWhere('lokasi_arsip_fisik', $lokasiArsip->kode_lokasi);
                    });
            })
            ->orderBy('nama_lengkap', 'asc')
            ->paginate(15, ['*'], 'gurus_page')
            ->withQueryString();

        // Dokumen fisik/digital terikat
        $dokumens = $lokasiArsip->dokumens()
            ->with('guru')
            ->orderBy('created_at', 'desc')
            ->paginate(15, ['*'], 'dokumens_page')
            ->withQueryString();

        // Pegawai yang belum memiliki lokasi arsip untuk modal penugasan cepat
        $unassignedGurus = Guru::where(function ($q) {
            $q->whereNull('lokasi_arsip_id')->whereNull('lokasi_arsip_fisik');
        })->orWhere('lokasi_arsip_fisik', '')
            ->orderBy('nama_lengkap', 'asc')
            ->limit(50)
            ->get();

        return view('pages.admin.lokasi-arsip.show', compact('lokasiArsip', 'gurus', 'dokumens', 'unassignedGurus'));
    }

    /**
     * Form ubah lokasi arsip.
     */
    public function edit(LokasiArsip $lokasiArsip): View
    {
        $tipeList = LokasiArsip::TIPE_LIST;
        $kategoriList = LokasiArsip::KATEGORI_LIST;

        return view('pages.admin.lokasi-arsip.edit', compact('lokasiArsip', 'tipeList', 'kategoriList'));
    }

    /**
     * Memperbarui data lokasi arsip.
     */
    public function update(Request $request, LokasiArsip $lokasiArsip): RedirectResponse
    {
        $validated = $request->validate([
            'kode_lokasi' => ['required', 'string', 'max:50', 'unique:lokasi_arsips,kode_lokasi,'.$lokasiArsip->id],
            'nama_lokasi' => ['required', 'string', 'max:150'],
            'gedung_ruang' => ['nullable', 'string', 'max:100'],
            'tipe_penyimpanan' => ['required', 'string', 'max:50'],
            'kategori' => ['required', 'string', 'max:50'],
            'baris_kolom' => ['nullable', 'string', 'max:100'],
            'kapasitas' => ['nullable', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'status' => ['nullable', 'boolean'],
        ]);

        $validated['status'] = $request->boolean('status', true);
        $validated['kapasitas'] = (int) ($validated['kapasitas'] ?? 0);

        $lokasiArsip->update($validated);

        // Sinkronkan nama lokasi ke guru yang terikat
        Guru::where('lokasi_arsip_id', $lokasiArsip->id)->update([
            'lokasi_arsip_fisik' => $lokasiArsip->nama_lokasi,
        ]);

        return redirect()->route('admin.lokasi-arsip.show', $lokasiArsip)
            ->with('success', "Data lokasi arsip [{$lokasiArsip->kode_lokasi}] berhasil diperbarui.");
    }

    /**
     * Menghapus lokasi arsip.
     */
    public function destroy(LokasiArsip $lokasiArsip): RedirectResponse
    {
        $kode = $lokasiArsip->kode_lokasi;
        $nama = $lokasiArsip->nama_lokasi;

        // Lepas relasi guru dan dokumen fisik
        Guru::where('lokasi_arsip_id', $lokasiArsip->id)->update([
            'lokasi_arsip_id' => null,
        ]);

        PegawaiDokumen::where('lokasi_arsip_id', $lokasiArsip->id)->update([
            'lokasi_arsip_id' => null,
        ]);

        $lokasiArsip->delete();

        return redirect()->route('admin.lokasi-arsip.index')
            ->with('success', "Lokasi arsip [{$kode}] {$nama} berhasil dihapus.");
    }

    /**
     * Memasukkan daftar pegawai ke lokasi arsip ini.
     */
    public function assignPegawai(Request $request, LokasiArsip $lokasiArsip): RedirectResponse
    {
        $validated = $request->validate([
            'guru_ids' => ['required', 'array', 'min:1'],
            'guru_ids.*' => ['exists:gurus,id'],
        ]);

        Guru::whereIn('id', $validated['guru_ids'])->update([
            'lokasi_arsip_id' => $lokasiArsip->id,
            'lokasi_arsip_fisik' => $lokasiArsip->nama_lokasi,
        ]);

        $count = count($validated['guru_ids']);

        return redirect()->back()
            ->with('success', "{$count} pegawai berhasil ditempatkan pada lokasi arsip [{$lokasiArsip->kode_lokasi}].");
    }

    /**
     * Mengeluarkan pegawai dari lokasi arsip ini.
     */
    public function removePegawai(LokasiArsip $lokasiArsip, Guru $guru): RedirectResponse
    {
        if ($guru->lokasi_arsip_id === $lokasiArsip->id || $guru->lokasi_arsip_fisik === $lokasiArsip->nama_lokasi) {
            $guru->update([
                'lokasi_arsip_id' => null,
                'lokasi_arsip_fisik' => null,
            ]);
        }

        return redirect()->back()
            ->with('success', "Pegawai {$guru->nama_lengkap} dikeluarkan dari lokasi arsip.");
    }

    /**
     * Cetak label / stiker penanda fisik lemari / rak arsip.
     */
    public function cetakLabel(LokasiArsip $lokasiArsip): View
    {
        $profilSekolah = ProfilSekolah::first();

        return view('pages.admin.lokasi-arsip.cetak-label', compact('lokasiArsip', 'profilSekolah'));
    }

    /**
     * Ekspor daftar lokasi arsip ke format CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $filename = 'Data_Lokasi_Arsip_'.date('Ymd_His').'.csv';

        $query = LokasiArsip::query();
        if ($search = $request->input('search')) {
            $query->search($search);
        }
        if ($tipe = $request->input('tipe_penyimpanan')) {
            $query->where('tipe_penyimpanan', $tipe);
        }
        if ($kategori = $request->input('kategori')) {
            $query->where('kategori', $kategori);
        }

        $list = $query->orderBy('kode_lokasi', 'asc')->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($list) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8

            fputcsv($out, [
                'No',
                'Kode Lokasi',
                'Nama Lokasi',
                'Gedung / Ruangan',
                'Tipe Penyimpanan',
                'Kategori Berkas',
                'Baris / Rak / Posisi',
                'Kapasitas Maksimal',
                'Total Berkas Tersimpan',
                'Status',
                'Keterangan',
            ]);

            foreach ($list as $index => $item) {
                fputcsv($out, [
                    $index + 1,
                    $item->kode_lokasi,
                    $item->nama_lokasi,
                    $item->gedung_ruang ?: '-',
                    $item->tipe_penyimpanan,
                    $item->kategori,
                    $item->baris_kolom ?: '-',
                    $item->kapasitas > 0 ? $item->kapasitas : 'Tidak Terbatas',
                    $item->total_berkas,
                    $item->status ? 'Aktif' : 'Nonaktif',
                    $item->keterangan ?: '-',
                ]);
            }

            fclose($out);
        }, 200, $headers);
    }
}
