<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\ProfilSekolah;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PegawaiDukController extends Controller
{
    /**
     * Menampilkan Halaman Daftar Urut Kepangkatan (DUK) Pegawai & Guru.
     */
    public function index(Request $request): View
    {
        $query = Guru::query()->orderByDuk();

        // 1. Filter Pencarian
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('nuptk', 'like', "%{$search}%")
                    ->orWhere('nip_yayasan', 'like', "%{$search}%")
                    ->orWhere('pangkat_golongan', 'like', "%{$search}%")
                    ->orWhere('jabatan', 'like', "%{$search}%");
            });
        }

        // 2. Filter Status Kepegawaian (PNS, PPPK, Tetap Yayasan, Honorer, dll.)
        if ($statusKepegawaian = $request->input('status_kepegawaian')) {
            $query->where('status_kepegawaian', $statusKepegawaian);
        }

        // 3. Filter Jabatan
        if ($jabatan = $request->input('jabatan')) {
            $query->where('jabatan', $jabatan);
        }

        // 4. Filter Status Aktif
        $statusAktif = $request->input('status_aktif', '1');
        if ($statusAktif !== 'all') {
            $query->where('status_aktif', (bool) $statusAktif);
        }

        // 5. Filter Golongan Ruang
        if ($golongan = $request->input('golongan')) {
            $query->where('pangkat_golongan', 'like', "%{$golongan}%");
        }

        $pegawais = $query->paginate(20)->withQueryString();

        // Statistik Cepat DUK
        $totalPegawai = Guru::count();
        $totalPnsPppk = Guru::whereIn('status_kepegawaian', ['PNS', 'PNS DPK', 'PPPK'])->count();
        $totalGty = Guru::where('status_kepegawaian', 'Tetap Yayasan')->count();
        $totalHonorer = Guru::whereIn('status_kepegawaian', ['Honorer', 'Tidak Tetap', 'Kontrak'])->count();

        $jabatanList = Guru::select('jabatan')->whereNotNull('jabatan')->distinct()->pluck('jabatan');
        $kepegawaianList = Guru::select('status_kepegawaian')->whereNotNull('status_kepegawaian')->distinct()->pluck('status_kepegawaian');
        $profilSekolah = ProfilSekolah::first();

        return view('pages.admin.guru.duk.index', compact(
            'pegawais',
            'totalPegawai',
            'totalPnsPppk',
            'totalGty',
            'totalHonorer',
            'jabatanList',
            'kepegawaianList',
            'profilSekolah'
        ));
    }

    /**
     * Tampilan Cetak Resmi Daftar Urut Kepangkatan (DUK) Format Kedinasan.
     */
    public function cetak(Request $request): View
    {
        $query = Guru::query()->orderByDuk();

        if ($statusKepegawaian = $request->input('status_kepegawaian')) {
            $query->where('status_kepegawaian', $statusKepegawaian);
        }

        if ($jabatan = $request->input('jabatan')) {
            $query->where('jabatan', $jabatan);
        }

        $statusAktif = $request->input('status_aktif', '1');
        if ($statusAktif !== 'all') {
            $query->where('status_aktif', (bool) $statusAktif);
        }

        $pegawais = $query->get();
        $profilSekolah = ProfilSekolah::first();
        $kepalaSekolah = Guru::where('jabatan', 'like', '%Kepala Sekolah%')->first();

        return view('pages.admin.guru.duk.cetak', compact('pegawais', 'profilSekolah', 'kepalaSekolah'));
    }

    /**
     * Ekspor Data DUK ke format file Excel / CSV (UTF-8 BOM).
     */
    public function exportExcel(Request $request)
    {
        $query = Guru::query()->orderByDuk();

        if ($statusKepegawaian = $request->input('status_kepegawaian')) {
            $query->where('status_kepegawaian', $statusKepegawaian);
        }

        if ($jabatan = $request->input('jabatan')) {
            $query->where('jabatan', $jabatan);
        }

        $statusAktif = $request->input('status_aktif', '1');
        if ($statusAktif !== 'all') {
            $query->where('status_aktif', (bool) $statusAktif);
        }

        $pegawais = $query->get();
        $filename = 'Daftar_Urut_Kepangkatan_DUK_'.date('Ymd_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($pegawais) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF"); // UTF-8 BOM

            // Header Kolom DUK Standar Nasional
            fputcsv($file, [
                'NO URUT',
                'NAMA LENGKAP & GELAR',
                'NIP / NUPTK / NIP YAYASAN',
                'STATUS KEPEGAWAIAN',
                'PANGKAT / GOLONGAN RUANG',
                'TMT GOLONGAN',
                'JABATAN',
                'TMT JABATAN',
                'MASA KERJA TAHUN',
                'MASA KERJA BULAN',
                'PENDIDIKAN TERAKHIR',
                'JURUSAN / PRODI',
                'TAHUN LULUS',
                'TEMPAT LAHIR',
                'TANGGAL LAHIR',
                'USIA',
                'JENIS KELAMIN',
                'UNIT KERJA',
                'STATUS AKTIF',
            ]);

            $no = 1;
            foreach ($pegawais as $p) {
                $usia = $p->tanggal_lahir ? $p->tanggal_lahir->age : '-';
                $tglLahir = $p->tanggal_lahir ? $p->tanggal_lahir->format('d/m/Y') : '-';
                $tmtGol = $p->tmt_golongan ? $p->tmt_golongan->format('d/m/Y') : '-';
                $tmtJab = $p->tmt_jabatan ? $p->tmt_jabatan->format('d/m/Y') : ($p->tmt_kerja ? $p->tmt_kerja->format('d/m/Y') : '-');

                $noInduk = $p->nip ? "\t".$p->nip : ($p->nuptk ? "\t".$p->nuptk : ($p->nip_yayasan ? "\t".$p->nip_yayasan : '-'));

                fputcsv($file, [
                    $no++,
                    $p->nama_gelar,
                    $noInduk,
                    $p->status_kepegawaian,
                    $p->pangkat_golongan ?: '-',
                    $tmtGol,
                    $p->jabatan ?: '-',
                    $tmtJab,
                    $p->masa_kerja_tahun ?? 0,
                    $p->masa_kerja_bulan ?? 0,
                    $p->pendidikan_terakhir ?: '-',
                    $p->jurusan_prodi ?: '-',
                    $p->tahun_lulus ?: '-',
                    $p->tempat_lahir ?: '-',
                    $tglLahir,
                    $usia,
                    $p->jenis_kelamin === 'L' ? 'Laki-Laki' : 'Perempuan',
                    $p->unit_kerja ?: '-',
                    $p->status_aktif ? 'Aktif' : 'Non-Aktif',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
