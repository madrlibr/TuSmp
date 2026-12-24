<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agama;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\PegawaiDokumen;
use App\Models\ProfilSekolah;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class GuruController extends Controller
{
    /**
     * Bangun query daftar Guru & Tenaga Kependidikan berdasarkan filter request.
     */
    protected function buildGuruQuery(Request $request): Builder
    {
        $query = Guru::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('nuptk', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('nip_yayasan', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('telepon', 'like', "%{$search}%");
            });
        }

        if ($jabatan = $request->input('jabatan')) {
            $query->where('jabatan', $jabatan);
        }

        if ($kepegawaian = $request->input('status_kepegawaian')) {
            $query->where('status_kepegawaian', $kepegawaian);
        }

        if ($request->has('status_aktif') && $request->input('status_aktif') !== '') {
            $query->where('status_aktif', (bool) $request->input('status_aktif'));
        }

        return $query;
    }

    /**
     * Menampilkan daftar Guru dan Tenaga Kependidikan.
     */
    public function index(Request $request): View
    {
        $query = $this->buildGuruQuery($request)
            ->with(['agama', 'user', 'kelasWali.tingkat', 'kelasWali.kejuruan']);

        $gurus = $query->latest('id')->paginate(12)->withQueryString();

        // Statistik Ringkas
        $totalGuru = Guru::count();
        $totalPengajar = Guru::where('jabatan', 'like', '%Guru%')->count();
        $totalTU = Guru::where('jabatan', 'TU')->orWhere('jabatan', 'like', '%Tata Usaha%')->count();
        $totalPetugas = Guru::where('jabatan', 'Petugas')->count();
        $totalAktif = Guru::where('status_aktif', true)->count();
        $totalNonAktif = Guru::where('status_aktif', false)->count();

        // Data Agama untuk Form
        $agamaList = Agama::orderBy('id')->get();

        return view('pages.admin.guru.index', compact(
            'gurus',
            'totalGuru',
            'totalPengajar',
            'totalTU',
            'totalPetugas',
            'totalAktif',
            'totalNonAktif',
            'agamaList'
        ));
    }

    /**
     * Menampilkan formulir pendaftaran Guru baru.
     */
    public function create(): View
    {
        $agamaList = Agama::orderBy('id')->get();

        return view('pages.admin.guru.create', compact('agamaList'));
    }

    /**
     * Helper method to render a specific dossier tab with optimized eager loading.
     */
    protected function renderDossierTab(Guru $guru, string $tab): View
    {
        $guru->load([
            'agama',
            'user',
            'kelasWali.tingkat',
            'kelasWali.kejuruan',
        ]);

        $guru->loadCount([
            'keluargas',
            'riwayatPendidikans',
            'riwayatJabatans',
            'dokumens',
        ]);

        // Eager load only the specific relationship needed for the current active tab
        match ($tab) {
            'keluarga' => $guru->load(['keluargas' => fn ($q) => $q->orderBy('id', 'asc')]),
            'pendidikan' => $guru->load(['riwayatPendidikans' => fn ($q) => $q->orderBy('tahun_lulus', 'desc')]),
            'jabatan' => $guru->load(['riwayatJabatans' => fn ($q) => $q->orderBy('tmt', 'desc')]),
            'berkas' => $guru->load(['dokumens' => fn ($q) => $q->orderBy('created_at', 'desc')]),
            default => null,
        };

        return view('pages.admin.guru.show', [
            'guru' => $guru,
            'tab' => $tab,
        ]);
    }

    /**
     * Menampilkan halaman detail profil Guru & Tenaga Kependidikan (Tab Ringkasan).
     */
    public function show(Guru $guru): View
    {
        return $this->renderDossierTab($guru, 'ringkasan');
    }

    /**
     * Menampilkan tab Susunan Keluarga Guru & Tenaga Kependidikan.
     */
    public function keluarga(Guru $guru): View
    {
        return $this->renderDossierTab($guru, 'keluarga');
    }

    /**
     * Menampilkan tab Riwayat Pendidikan Guru & Tenaga Kependidikan.
     */
    public function pendidikan(Guru $guru): View
    {
        return $this->renderDossierTab($guru, 'pendidikan');
    }

    /**
     * Menampilkan tab Riwayat Jabatan & Kepangkatan Guru & Tenaga Kependidikan.
     */
    public function jabatan(Guru $guru): View
    {
        return $this->renderDossierTab($guru, 'jabatan');
    }

    /**
     * Menampilkan tab Berkas Digital & Arsip Fisik Guru & Tenaga Kependidikan.
     */
    public function berkas(Guru $guru): View
    {
        return $this->renderDossierTab($guru, 'berkas');
    }

    /**
     * Menampilkan dokumen cetak resmi Buku Induk Pegawai.
     */
    public function cetakBukuInduk(Guru $guru): View
    {
        $guru->load([
            'agama',
            'keluargas' => fn ($q) => $q->orderBy('id', 'asc'),
            'riwayatPendidikans' => fn ($q) => $q->orderBy('tahun_lulus', 'asc'),
            'riwayatJabatans' => fn ($q) => $q->orderBy('tmt', 'asc'),
            'dokumens' => fn ($q) => $q->orderBy('kategori_dokumen', 'asc'),
        ]);

        $profilSekolah = ProfilSekolah::first();
        $kepalaSekolah = Guru::where('jabatan', 'like', '%Kepala Sekolah%')->first();

        return view('pages.admin.guru.buku-induk-cetak', compact('guru', 'profilSekolah', 'kepalaSekolah'));
    }

    /**
     * Tampilkan halaman cetak Kartu Tanda Guru (KTG).
     */
    public function cetakKartu(Guru $guru): View
    {
        $guru->load('agama');

        $profilSekolah = ProfilSekolah::first();

        return view('pages.admin.guru.kartu', compact('guru', 'profilSekolah'));
    }

    /**
     * Menampilkan formulir edit data Guru.
     */
    public function edit(Guru $guru): View
    {
        $guru->load(['agama', 'user']);
        $agamaList = Agama::orderBy('id')->get();

        return view('pages.admin.guru.edit', compact('guru', 'agamaList'));
    }

    /**
     * Menyimpan data Guru baru dan membuat akun login otomatis.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            // 1. Identitas
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:16'],
            'nuptk' => ['nullable', 'string', 'max:25'],
            'nip' => ['nullable', 'string', 'max:35'],
            'nip_yayasan' => ['nullable', 'string', 'max:35'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'agama_id' => ['nullable', 'exists:agama,id'],
            'status_perkawinan' => ['nullable', 'string', 'max:50'],
            'nomor_kk' => ['nullable', 'string', 'max:16'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            // 2. Kontak & Alamat
            'telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'alamat' => ['nullable', 'string'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'kabupaten' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'desa' => ['nullable', 'string', 'max:100'],
            'rt' => ['nullable', 'string', 'max:10'],
            'rw' => ['nullable', 'string', 'max:10'],
            'kode_pos' => ['nullable', 'string', 'max:10'],

            // 3. Kepegawaian
            'status_kepegawaian' => ['required', 'string', 'max:50'],
            'jabatan' => ['required', 'string', 'max:100'],
            'no_sk_pengangkatan' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
            'tmt_kerja' => ['nullable', 'date'],
            'status_aktif' => ['nullable', 'boolean'],
            'unit_kerja' => ['nullable', 'string', 'max:100'],

            // 4. Pendidikan
            'pendidikan_terakhir' => ['required', 'string', 'max:50'],
            'jurusan_prodi' => ['nullable', 'string', 'max:150'],
            'nama_institusi' => ['nullable', 'string', 'max:150'],
            'tahun_lulus' => ['nullable', 'string', 'max:4'],
            'gelar' => ['nullable', 'string', 'max:50'],

            // 5. Kepangkatan & Nomor Dokumen Kedinasan (Buku Induk & DUK)
            'pangkat_golongan' => ['nullable', 'string', 'max:50'],
            'tmt_golongan' => ['nullable', 'date'],
            'tmt_jabatan' => ['nullable', 'date'],
            'masa_kerja_tahun' => ['nullable', 'integer', 'min:0', 'max:60'],
            'masa_kerja_bulan' => ['nullable', 'integer', 'min:0', 'max:11'],
            'karpeg' => ['nullable', 'string', 'max:50'],
            'karis_karsu' => ['nullable', 'string', 'max:50'],
            'nomor_taspen' => ['nullable', 'string', 'max:50'],
            'nomor_bpjs' => ['nullable', 'string', 'max:50'],
            'nomor_serdik' => ['nullable', 'string', 'max:50'],
            'nomor_npwp' => ['nullable', 'string', 'max:35'],
            'lokasi_arsip_fisik' => ['nullable', 'string', 'max:100'],
        ]);

        DB::beginTransaction();
        try {
            // 1. Buat Email Login unik format: [namalengkap][id]@gmail.com
            $email = $validated['email'] ?? null;
            if (! $email || User::where('email', $email)->exists()) {
                $cleanName = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $validated['nama_lengkap']));
                if (empty($cleanName)) {
                    $cleanName = 'guru';
                }
                $nextId = (User::max('id') ?? 0) + 1;
                $candidateEmail = $cleanName.$nextId.'@gmail.com';
                while (User::where('email', $candidateEmail)->exists()) {
                    $nextId++;
                    $candidateEmail = $cleanName.$nextId.'@gmail.com';
                }
                $email = $candidateEmail;
            }

            // 2. Password dari tanggal lahir: YYYY-MM-DD
            $tglLahir = date('Y-m-d', strtotime($validated['tanggal_lahir']));
            $passwordHashed = Hash::make($tglLahir);

            // 3. Buat User Login
            $user = User::create([
                'name' => $validated['nama_lengkap'],
                'email' => $email,
                'password' => $passwordHashed,
                'role' => 'guru',
                'aktif' => $request->boolean('status_aktif', true),
                'email_verified_at' => now(),
            ]);

            // 4. Handle Foto Profil jika ada
            $fotoPath = null;
            if ($request->hasFile('foto')) {
                $fotoPath = $request->file('foto')->store('guru-photos', 'public');
            }

            // 5. Simpan Data Guru
            $guruData = array_merge($validated, [
                'user_id' => $user->id,
                'email' => $email,
                'foto' => $fotoPath,
                'status_aktif' => $request->boolean('status_aktif', true),
            ]);

            $guru = Guru::create($guruData);

            DB::commit();

            return redirect()->route('admin.guru.index')
                ->with('success', "Data Guru '{$guru->nama_lengkap}' berhasil ditambahkan. Akun login dibuat dengan Email: {$email} dan Password: {$tglLahir}");
        } catch (\Throwable $th) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menambahkan data guru: '.$th->getMessage());
        }
    }

    /**
     * Memperbarui data Guru.
     */
    public function update(Request $request, Guru $guru): RedirectResponse
    {
        $validated = $request->validate([
            // 1. Identitas
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:16'],
            'nuptk' => ['nullable', 'string', 'max:25'],
            'nip' => ['nullable', 'string', 'max:35'],
            'nip_yayasan' => ['nullable', 'string', 'max:35'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'agama_id' => ['nullable', 'exists:agama,id'],
            'status_perkawinan' => ['nullable', 'string', 'max:50'],
            'nomor_kk' => ['nullable', 'string', 'max:16'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_foto' => ['nullable', 'boolean'],

            // 2. Kontak & Alamat
            'telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'alamat' => ['nullable', 'string'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'kabupaten' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'desa' => ['nullable', 'string', 'max:100'],
            'rt' => ['nullable', 'string', 'max:10'],
            'rw' => ['nullable', 'string', 'max:10'],
            'kode_pos' => ['nullable', 'string', 'max:10'],

            // 3. Kepegawaian
            'status_kepegawaian' => ['required', 'string', 'max:50'],
            'jabatan' => ['required', 'string', 'max:100'],
            'no_sk_pengangkatan' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
            'tmt_kerja' => ['nullable', 'date'],
            'status_aktif' => ['nullable', 'boolean'],
            'unit_kerja' => ['nullable', 'string', 'max:100'],

            // 4. Pendidikan
            'pendidikan_terakhir' => ['required', 'string', 'max:50'],
            'jurusan_prodi' => ['nullable', 'string', 'max:150'],
            'nama_institusi' => ['nullable', 'string', 'max:150'],
            'tahun_lulus' => ['nullable', 'string', 'max:4'],
            'gelar' => ['nullable', 'string', 'max:50'],

            // 5. Kepangkatan & Nomor Dokumen Kedinasan (Buku Induk & DUK)
            'pangkat_golongan' => ['nullable', 'string', 'max:50'],
            'tmt_golongan' => ['nullable', 'date'],
            'tmt_jabatan' => ['nullable', 'date'],
            'masa_kerja_tahun' => ['nullable', 'integer', 'min:0', 'max:60'],
            'masa_kerja_bulan' => ['nullable', 'integer', 'min:0', 'max:11'],
            'karpeg' => ['nullable', 'string', 'max:50'],
            'karis_karsu' => ['nullable', 'string', 'max:50'],
            'nomor_taspen' => ['nullable', 'string', 'max:50'],
            'nomor_bpjs' => ['nullable', 'string', 'max:50'],
            'nomor_serdik' => ['nullable', 'string', 'max:50'],
            'nomor_npwp' => ['nullable', 'string', 'max:35'],
            'lokasi_arsip_fisik' => ['nullable', 'string', 'max:100'],
        ]);

        DB::beginTransaction();
        try {
            // Handle Foto Profil
            $fotoPath = $guru->foto;
            if ($request->boolean('hapus_foto')) {
                if ($guru->foto && Storage::disk('public')->exists($guru->foto)) {
                    Storage::disk('public')->delete($guru->foto);
                }
                $fotoPath = null;
            } elseif ($request->hasFile('foto')) {
                if ($guru->foto && Storage::disk('public')->exists($guru->foto)) {
                    Storage::disk('public')->delete($guru->foto);
                }
                $fotoPath = $request->file('foto')->store('guru-photos', 'public');
            }

            $guruData = array_merge($validated, [
                'foto' => $fotoPath,
                'status_aktif' => $request->boolean('status_aktif', true),
            ]);

            $guru->update($guruData);

            // Update Sinkronisasi User Login
            if ($guru->user) {
                $userUpdates = [
                    'name' => $validated['nama_lengkap'],
                    'aktif' => $request->boolean('status_aktif', true),
                ];

                // Jika email diubah dan tidak tabrakan dengan user lain
                if (! empty($validated['email']) && $validated['email'] !== $guru->user->email) {
                    $emailExists = User::where('email', $validated['email'])->where('id', '!=', $guru->user_id)->exists();
                    if (! $emailExists) {
                        $userUpdates['email'] = $validated['email'];
                    }
                }

                $guru->user->update($userUpdates);
            }

            // Update nama wali kelas di data kelas jika guru ini adalah wali kelas
            Kelas::where('guru_id', $guru->id)->update([
                'wali_kelas' => $guru->nama_gelar,
            ]);

            DB::commit();

            return redirect()->route('admin.guru.index')
                ->with('success', "Data Guru '{$guru->nama_lengkap}' berhasil diperbarui.");
        } catch (\Throwable $th) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui data guru: '.$th->getMessage());
        }
    }

    /**
     * Memperbarui foto profil Guru / Pegawai.
     */
    public function updateFoto(Request $request, Guru $guru): RedirectResponse
    {
        $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'foto.required' => 'Pilih file foto profil terlebih dahulu.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2MB.',
        ]);

        try {
            if ($guru->foto && Storage::disk('public')->exists($guru->foto)) {
                Storage::disk('public')->delete($guru->foto);
            }

            $fotoPath = $request->file('foto')->store('guru-photos', 'public');
            $guru->update(['foto' => $fotoPath]);

            return redirect()->back()
                ->with('success', "Foto profil '{$guru->nama_lengkap}' berhasil diperbarui.");
        } catch (\Throwable $th) {
            return redirect()->back()
                ->with('error', 'Gagal memperbarui foto profil: '.$th->getMessage());
        }
    }

    /**
     * Menghapus foto profil Guru / Pegawai.
     */
    public function destroyFoto(Guru $guru): RedirectResponse
    {
        try {
            if ($guru->foto && Storage::disk('public')->exists($guru->foto)) {
                Storage::disk('public')->delete($guru->foto);
            }

            $guru->update(['foto' => null]);

            return redirect()->back()
                ->with('success', "Foto profil '{$guru->nama_lengkap}' berhasil dihapus.");
        } catch (\Throwable $th) {
            return redirect()->back()
                ->with('error', 'Gagal menghapus foto profil: '.$th->getMessage());
        }
    }

    /**
     * Reset password akun login guru ke format tanggal lahir YYYY-MM-DD.
     */
    public function resetPassword(Guru $guru): RedirectResponse
    {
        if (! $guru->user) {
            // Buat akun jika belum ada
            $tglLahir = $guru->tanggal_lahir ? $guru->tanggal_lahir->format('Y-m-d') : '1990-01-01';
            $cleanName = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $guru->nama_lengkap));
            if (empty($cleanName)) {
                $cleanName = 'guru';
            }
            $nextId = (User::max('id') ?? 0) + 1;
            $email = $cleanName.$nextId.'@gmail.com';
            while (User::where('email', $email)->exists()) {
                $nextId++;
                $email = $cleanName.$nextId.'@gmail.com';
            }

            $user = User::create([
                'name' => $guru->nama_lengkap,
                'email' => $email,
                'password' => Hash::make($tglLahir),
                'role' => 'guru',
                'aktif' => $guru->status_aktif,
                'email_verified_at' => now(),
            ]);

            $guru->update([
                'user_id' => $user->id,
                'email' => $email,
            ]);

            return redirect()->back()
                ->with('success', "Akun login baru berhasil dibuat untuk '{$guru->nama_lengkap}' dengan Email: {$email} dan Password: {$tglLahir}");
        }

        $tglLahir = $guru->tanggal_lahir ? $guru->tanggal_lahir->format('Y-m-d') : '1990-01-01';
        $guru->user->update([
            'password' => Hash::make($tglLahir),
        ]);

        return redirect()->back()
            ->with('success', "Password login untuk '{$guru->nama_lengkap}' berhasil di-reset ke tanggal lahir: {$tglLahir}");
    }

    /**
     * Mengubah status aktif / non-aktif guru.
     */
    public function toggleStatus(Guru $guru): RedirectResponse
    {
        $guru->status_aktif = ! $guru->status_aktif;
        $guru->save();

        if ($guru->user) {
            $guru->user->aktif = $guru->status_aktif;
            $guru->user->save();
        }

        $statusText = $guru->status_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.guru.index')
            ->with('success', "Status data guru '{$guru->nama_lengkap}' berhasil {$statusText}.");
    }

    /**
     * Hapus satu record Guru beserta foto profil, berkas dokumen digital, penugasan wali kelas, dan akun login.
     */
    protected function performDeleteGuru(Guru $guru, ?int $protectedUserId = null, bool $hasWaliKelasIdCol = false): void
    {
        $kelasReset = [
            'guru_id' => null,
            'wali_kelas' => '-',
        ];
        if ($hasWaliKelasIdCol) {
            $kelasReset['wali_kelas_id'] = null;
            Kelas::withoutGlobalScopes()
                ->where(function ($q) use ($guru) {
                    $q->where('guru_id', $guru->id)
                        ->orWhere('wali_kelas_id', $guru->id);
                })
                ->update($kelasReset);
        } else {
            Kelas::withoutGlobalScopes()
                ->where('guru_id', $guru->id)
                ->update($kelasReset);
        }

        if ($guru->foto && Storage::disk('public')->exists($guru->foto)) {
            Storage::disk('public')->delete($guru->foto);
        }

        foreach ($guru->dokumens as $dokumen) {
            if ($dokumen->file_path && Storage::disk('public')->exists($dokumen->file_path)) {
                Storage::disk('public')->delete($dokumen->file_path);
            }
        }

        $user = $guru->user;
        $guru->delete();

        if ($user && $user->id !== $protectedUserId && $user->role !== 'admin') {
            $user->delete();
        }
    }

    /**
     * Menghapus seluruh data guru secara massal (semua atau sesuai filter aktif).
     */
    public function destroyAll(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'konfirmasi' => ['required', 'string'],
            'scope' => ['nullable', 'string', 'in:all,filtered'],
        ]);

        if (strtoupper(trim($validated['konfirmasi'])) !== 'HAPUS SEMUA') {
            return redirect()->back()
                ->with('error', 'Konfirmasi penghapusan tidak sesuai. Harap ketik "HAPUS SEMUA" untuk melanjutkan.');
        }

        $scope = $request->input('scope', 'all');
        $currentUserId = $request->user()?->id;
        $hasWaliKelasIdCol = Schema::hasColumn('kelas', 'wali_kelas_id');

        DB::beginTransaction();
        try {
            $query = $scope === 'filtered'
                ? $this->buildGuruQuery($request)
                : Guru::query();

            $gurus = $query->with(['user', 'dokumens'])->get();

            $count = 0;
            foreach ($gurus as $guru) {
                $this->performDeleteGuru($guru, $currentUserId, $hasWaliKelasIdCol);
                $count++;
            }

            if ($scope === 'all') {
                foreach (PegawaiDokumen::all() as $doc) {
                    if ($doc->file_path && Storage::disk('public')->exists($doc->file_path)) {
                        Storage::disk('public')->delete($doc->file_path);
                    }
                }
                PegawaiDokumen::query()->delete();

                User::where('role', 'guru')
                    ->when($currentUserId, fn ($q) => $q->where('id', '!=', $currentUserId))
                    ->delete();
            }

            DB::commit();

            $label = $scope === 'filtered' ? 'sesuai filter' : 'secara keseluruhan';

            return redirect()->route('admin.guru.index')
                ->with('success', "Berhasil menghapus {$count} data guru {$label}.");
        } catch (\Throwable $th) {
            DB::rollBack();

            return redirect()->back()
                ->with('error', 'Gagal menghapus seluruh data guru: '.$th->getMessage());
        }
    }

    /**
     * Menghapus data guru beserta akun login terkait.
     */
    public function destroy(Guru $guru): RedirectResponse
    {
        DB::beginTransaction();
        try {
            $nama = $guru->nama_lengkap;
            $guru->load(['user', 'dokumens']);
            $hasWaliKelasIdCol = Schema::hasColumn('kelas', 'wali_kelas_id');

            $this->performDeleteGuru($guru, auth()->id(), $hasWaliKelasIdCol);

            DB::commit();

            return redirect()->route('admin.guru.index')
                ->with('success', "Data Guru '{$nama}' dan akun login berhasil dihapus.");
        } catch (\Throwable $th) {
            DB::rollBack();

            return redirect()->route('admin.guru.index')
                ->with('error', 'Gagal menghapus data guru: '.$th->getMessage());
        }
    }
}
