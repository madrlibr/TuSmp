<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BerkasGuru;
use App\Models\Guru;
use App\Models\LokasiArsip;
use App\Models\PegawaiDokumen;
use App\Models\PegawaiKeluarga;
use App\Models\PegawaiRiwayatJabatan;
use App\Models\PegawaiRiwayatPendidikan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PegawaiDossierController extends Controller
{
    /**
     * Menampilkan rekapitulasi arsip & berkas fisik/digital seluruh pegawai.
     */
    public function rekapArsip(Request $request): View
    {
        $query = Guru::query()->with(['dokumens']);

        // Filter Pencarian
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('nuptk', 'like', "%{$search}%")
                    ->orWhere('nip_yayasan', 'like', "%{$search}%")
                    ->orWhere('lokasi_arsip_fisik', 'like', "%{$search}%");
            });
        }

        // Filter Status Kepegawaian
        if ($statusKepegawaian = $request->input('status_kepegawaian')) {
            $query->where('status_kepegawaian', $statusKepegawaian);
        }

        // Filter Status Aktif
        $statusAktif = $request->input('status_aktif', '1');
        if ($statusAktif !== 'all') {
            $query->where('status_aktif', (bool) $statusAktif);
        }

        // Filter Berdasarkan Lokasi Fisik Terisi / Kosong
        if ($statusLokasi = $request->input('status_lokasi')) {
            if ($statusLokasi === 'terisi') {
                $query->whereNotNull('lokasi_arsip_fisik')->where('lokasi_arsip_fisik', '!=', '');
            } elseif ($statusLokasi === 'kosong') {
                $query->where(function ($q) {
                    $q->whereNull('lokasi_arsip_fisik')->orWhere('lokasi_arsip_fisik', '');
                });
            }
        }

        $pegawais = $query->orderBy('nama_lengkap', 'asc')->paginate(20)->withQueryString();

        // Statistik
        $totalPegawai = Guru::count();
        $totalBerkasDigital = PegawaiDokumen::count();
        $totalArsipFisikTerdata = Guru::whereNotNull('lokasi_arsip_fisik')->where('lokasi_arsip_fisik', '!=', '')->count();
        $kepegawaianList = Guru::select('status_kepegawaian')->whereNotNull('status_kepegawaian')->distinct()->pluck('status_kepegawaian');
        $lokasiArsipList = LokasiArsip::where('status', true)->orderBy('nama_lokasi')->get();

        return view('pages.admin.guru.arsip.index', compact(
            'pegawais',
            'totalPegawai',
            'totalBerkasDigital',
            'totalArsipFisikTerdata',
            'kepegawaianList',
            'lokasiArsipList'
        ));
    }

    /**
     * Memperbarui lokasi penyimpanan berkas fisik pegawai (Bantex/Lemari).
     */
    public function updateLokasiFisik(Request $request, Guru $guru): RedirectResponse
    {
        $validated = $request->validate([
            'lokasi_arsip_fisik' => ['nullable', 'string', 'max:150'],
            'lokasi_arsip_id' => ['nullable', 'exists:lokasi_arsips,id'],
        ]);

        $lokasiId = $validated['lokasi_arsip_id'] ?? null;
        $lokasiFisik = $validated['lokasi_arsip_fisik'] ?? null;

        if ($lokasiId && ! $lokasiFisik) {
            $lokasiObj = LokasiArsip::find($lokasiId);
            $lokasiFisik = $lokasiObj?->nama_lokasi;
        } elseif ($lokasiFisik && ! $lokasiId) {
            $lokasiObj = LokasiArsip::where('nama_lokasi', $lokasiFisik)->orWhere('kode_lokasi', $lokasiFisik)->first();
            $lokasiId = $lokasiObj?->id;
        }

        $guru->update([
            'lokasi_arsip_fisik' => $lokasiFisik,
            'lokasi_arsip_id' => $lokasiId,
        ]);

        return redirect()->back()->with('success', "Lokasi arsip fisik untuk {$guru->nama_lengkap} berhasil diperbarui.");
    }

    /**
     * Menyimpan data anggota keluarga baru.
     */
    public function storeKeluarga(Request $request, Guru $guru): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'hubungan' => ['required', 'string', 'max:50'],
            'nik' => ['nullable', 'string', 'max:16'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'pekerjaan' => ['nullable', 'string', 'max:100'],
            'status_perkawinan' => ['nullable', 'string', 'max:50'],
            'dapat_tunjangan' => ['nullable', 'boolean'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['dapat_tunjangan'] = $request->boolean('dapat_tunjangan');
        $validated['guru_id'] = $guru->id;

        PegawaiKeluarga::create($validated);

        return redirect()->back()->with('success', 'Anggota keluarga berhasil ditambahkan ke Buku Induk.');
    }

    /**
     * Menghapus data anggota keluarga.
     */
    public function destroyKeluarga(Guru $guru, PegawaiKeluarga $keluarga): RedirectResponse
    {
        if ($keluarga->guru_id !== $guru->id) {
            abort(403, 'Akses tidak sah ke data keluarga.');
        }

        $keluarga->delete();

        return redirect()->back()->with('success', 'Data anggota keluarga berhasil dihapus.');
    }

    /**
     * Menyimpan riwayat pendidikan.
     */
    public function storePendidikan(Request $request, Guru $guru): RedirectResponse
    {
        $validated = $request->validate([
            'jenjang' => ['required', 'string', 'max:50'],
            'nama_institusi' => ['required', 'string', 'max:150'],
            'jurusan_prodi' => ['nullable', 'string', 'max:150'],
            'tahun_masuk' => ['nullable', 'string', 'max:4'],
            'tahun_lulus' => ['nullable', 'string', 'max:4'],
            'nomor_ijazah' => ['nullable', 'string', 'max:100'],
            'gelar' => ['nullable', 'string', 'max:50'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['guru_id'] = $guru->id;

        PegawaiRiwayatPendidikan::create($validated);

        return redirect()->back()->with('success', 'Riwayat pendidikan berhasil ditambahkan.');
    }

    /**
     * Menghapus riwayat pendidikan.
     */
    public function destroyPendidikan(Guru $guru, PegawaiRiwayatPendidikan $pendidikan): RedirectResponse
    {
        if ($pendidikan->guru_id !== $guru->id) {
            abort(403, 'Akses tidak sah ke data pendidikan.');
        }

        $pendidikan->delete();

        return redirect()->back()->with('success', 'Riwayat pendidikan berhasil dihapus.');
    }

    /**
     * Menyimpan riwayat jabatan / kepangkatan.
     */
    public function storeJabatan(Request $request, Guru $guru): RedirectResponse
    {
        $validated = $request->validate([
            'jenis' => ['required', 'in:jabatan,pangkat'],
            'nama_jabatan_pangkat' => ['required', 'string', 'max:150'],
            'golongan_ruang' => ['nullable', 'string', 'max:50'],
            'no_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
            'tmt' => ['nullable', 'date'],
            'pejabat_penetap' => ['nullable', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['guru_id'] = $guru->id;

        PegawaiRiwayatJabatan::create($validated);

        return redirect()->back()->with('success', 'Riwayat jabatan/kepangkatan berhasil ditambahkan.');
    }

    /**
     * Menghapus riwayat jabatan.
     */
    public function destroyJabatan(Guru $guru, PegawaiRiwayatJabatan $jabatan): RedirectResponse
    {
        if ($jabatan->guru_id !== $guru->id) {
            abort(403, 'Akses tidak sah ke data jabatan.');
        }

        $jabatan->delete();

        return redirect()->back()->with('success', 'Riwayat jabatan berhasil dihapus.');
    }

    /**
     * Mengunggah dokumen/berkas digital ke lemari berkas pegawai.
     */
    public function storeDokumen(Request $request, Guru $guru): RedirectResponse
    {
        $validKeys = array_unique(array_merge(
            array_keys(PegawaiDokumen::KATEGORI_OPTIONS),
            BerkasGuru::where('status', true)->pluck('kode')->toArray()
        ));
        $kategoriKeys = implode(',', $validKeys);

        $validated = $request->validate([
            'kategori_dokumen' => ['required', 'string', "in:{$kategoriKeys}"],
            'nama_dokumen' => ['required', 'string', 'max:150'],
            'nomor_dokumen' => ['nullable', 'string', 'max:100'],
            'tanggal_terbit' => ['nullable', 'date'],
            'lokasi_fisik' => ['nullable', 'string', 'max:100'],
            'lokasi_arsip_id' => ['nullable', 'exists:lokasi_arsips,id'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'], // Max 10MB
        ]);

        $uploadedFile = $request->file('file');
        $fileExt = strtolower($uploadedFile->getClientOriginalExtension());
        $fileOriginalName = $uploadedFile->getClientOriginalName();
        $fileSize = $uploadedFile->getSize();

        // Simpan ke storage: storage/app/public/pegawai-dokumen/{guru_id}/
        $filePath = $uploadedFile->store("pegawai-dokumen/{$guru->id}", 'public');

        PegawaiDokumen::create([
            'guru_id' => $guru->id,
            'kategori_dokumen' => $validated['kategori_dokumen'],
            'nama_dokumen' => $validated['nama_dokumen'],
            'nomor_dokumen' => $validated['nomor_dokumen'] ?? null,
            'tanggal_terbit' => $validated['tanggal_terbit'] ?? null,
            'file_path' => $filePath,
            'file_nama_asli' => $fileOriginalName,
            'file_size' => $fileSize,
            'file_ext' => $fileExt,
            'lokasi_fisik' => $validated['lokasi_fisik'] ?? null,
            'lokasi_arsip_id' => $validated['lokasi_arsip_id'] ?? null,
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        return redirect()->back()->with('success', "Berkas '{$validated['nama_dokumen']}' berhasil diunggah.");
    }

    /**
     * Mengunduh berkas digital pegawai.
     */
    public function downloadDokumen(Guru $guru, PegawaiDokumen $dokumen): BinaryFileResponse|StreamedResponse|RedirectResponse
    {
        if ($dokumen->guru_id !== $guru->id) {
            abort(403, 'Akses tidak sah ke dokumen pegawai.');
        }

        if (! $dokumen->file_path || ! Storage::disk('public')->exists($dokumen->file_path)) {
            return redirect()->back()->with('error', 'File berkas tidak ditemukan di penyimpanan server.');
        }

        $namaDownload = $dokumen->file_nama_asli ?: basename($dokumen->file_path);

        return Storage::disk('public')->download($dokumen->file_path, $namaDownload);
    }

    /**
     * Menghapus dokumen digital pegawai beserta file fisiknya.
     */
    public function destroyDokumen(Guru $guru, PegawaiDokumen $dokumen): RedirectResponse
    {
        if ($dokumen->guru_id !== $guru->id) {
            abort(403, 'Akses tidak sah ke dokumen pegawai.');
        }

        if ($dokumen->file_path && Storage::disk('public')->exists($dokumen->file_path)) {
            Storage::disk('public')->delete($dokumen->file_path);
        }

        $namaDok = $dokumen->nama_dokumen;
        $dokumen->delete();

        return redirect()->back()->with('success', "Berkas '{$namaDok}' berhasil dihapus.");
    }
}
