<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agama;
use App\Models\Tendik;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TendikController extends Controller
{
    /**
     * Build filtered Tendik listing query.
     */
    protected function buildTendikQuery(Request $request): Builder
    {
        $query = Tendik::query();

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nuptk', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('hp', 'like', "%{$search}%")
                    ->orWhere('telepon', 'like', "%{$search}%")
                    ->orWhere('jenis_ptk', 'like', "%{$search}%");
            });
        }

        if ($jenisPtk = trim((string) $request->input('jenis_ptk', ''))) {
            $query->where('jenis_ptk', $jenisPtk);
        }

        if ($kepegawaian = trim((string) $request->input('status_kepegawaian', ''))) {
            $query->where('status_kepegawaian', $kepegawaian);
        }

        if ($request->has('status_aktif') && $request->input('status_aktif') !== '' && $request->input('status_aktif') !== null) {
            $query->where('status_aktif', (bool) $request->input('status_aktif'));
        }

        return $query;
    }

    /**
     * Display a listing of Tendik records.
     */
    public function index(Request $request): View
    {
        $tendiks = $this->buildTendikQuery($request)
            ->with(['agama:id,nama', 'user:id,name,email,role'])
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $totalTendik = Tendik::count();
        $totalAktif = Tendik::where('status_aktif', true)->count();
        $totalNonAktif = Tendik::where('status_aktif', false)->count();
        $totalBerAkun = Tendik::whereNotNull('user_id')->count();

        $jenisPtkOptions = Tendik::query()
            ->whereNotNull('jenis_ptk')
            ->where('jenis_ptk', '!=', '')
            ->distinct()
            ->orderBy('jenis_ptk')
            ->pluck('jenis_ptk');

        $statusKepegawaianOptions = Tendik::query()
            ->whereNotNull('status_kepegawaian')
            ->where('status_kepegawaian', '!=', '')
            ->distinct()
            ->orderBy('status_kepegawaian')
            ->pluck('status_kepegawaian');

        return view('pages.admin.tendik.index', compact(
            'tendiks',
            'totalTendik',
            'totalAktif',
            'totalNonAktif',
            'totalBerAkun',
            'jenisPtkOptions',
            'statusKepegawaianOptions'
        ));
    }

    /**
     * Show the form for creating a new Tendik record.
     */
    public function create(): View
    {
        $agamaList = Agama::orderBy('id')->get();

        return view('pages.admin.tendik.create', compact('agamaList'));
    }

    /**
     * Display the specified Tendik detail page.
     */
    public function show(Tendik $tendik): View
    {
        $tendik->load(['agama:id,nama', 'user:id,name,email,role']);

        return view('pages.admin.tendik.show', compact('tendik'));
    }

    /**
     * Show the form for editing the specified Tendik record.
     */
    public function edit(Tendik $tendik): View
    {
        $tendik->load(['agama:id,nama', 'user:id,name,email,role']);
        $agamaList = Agama::orderBy('id')->get();

        return view('pages.admin.tendik.edit', compact('tendik', 'agamaList'));
    }

    /**
     * Store a newly created Tendik record and auto-create a login account.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateTendik($request);

        DB::beginTransaction();
        try {
            $email = $validated['email'] ?? null;
            if (! $email || User::where('email', $email)->exists()) {
                $email = $this->generateUniqueEmail($validated['nama_lengkap']);
            }

            $tglLahir = $validated['tanggal_lahir']
                ? date('Y-m-d', strtotime($validated['tanggal_lahir']))
                : '1990-01-01';

            $user = User::create([
                'name' => $validated['nama_lengkap'],
                'email' => $email,
                'password' => Hash::make($tglLahir),
                'role' => User::ROLE_TENDIK,
                'email_verified_at' => now(),
            ]);

            $fotoPath = null;
            if ($request->hasFile('foto')) {
                $fotoPath = $request->file('foto')->store('tendik-photos', 'public');
            }

            $tendik = Tendik::create(array_merge($validated, [
                'user_id' => $user->id,
                'email' => $email,
                'foto' => $fotoPath,
                'kewarganegaraan' => $validated['kewarganegaraan'] ?? 'ID',
                'sudah_lisensi_kepala_sekolah' => $request->boolean('sudah_lisensi_kepala_sekolah'),
                'pernah_diklat_kepengawasan' => $request->boolean('pernah_diklat_kepengawasan'),
                'keahlian_braille' => $request->boolean('keahlian_braille'),
                'keahlian_bahasa_isyarat' => $request->boolean('keahlian_bahasa_isyarat'),
                'status_aktif' => $request->boolean('status_aktif', true),
            ]));

            DB::commit();

            return redirect()->route('admin.tendik.index')
                ->with('success', "Data Tendik '{$tendik->nama_lengkap}' berhasil ditambahkan. Akun login dibuat dengan Email: {$email} dan Password: {$tglLahir}");
        } catch (\Throwable $th) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menambahkan data tendik: '.$th->getMessage());
        }
    }

    /**
     * Update the specified Tendik record.
     */
    public function update(Request $request, Tendik $tendik): RedirectResponse
    {
        $validated = $this->validateTendik($request, $tendik->id);

        DB::beginTransaction();
        try {
            $fotoPath = $tendik->foto;
            if ($request->boolean('hapus_foto')) {
                if ($tendik->foto && Storage::disk('public')->exists($tendik->foto)) {
                    Storage::disk('public')->delete($tendik->foto);
                }
                $fotoPath = null;
            } elseif ($request->hasFile('foto')) {
                if ($tendik->foto && Storage::disk('public')->exists($tendik->foto)) {
                    Storage::disk('public')->delete($tendik->foto);
                }
                $fotoPath = $request->file('foto')->store('tendik-photos', 'public');
            }

            $tendik->update(array_merge($validated, [
                'foto' => $fotoPath,
                'kewarganegaraan' => $validated['kewarganegaraan'] ?? ($tendik->kewarganegaraan ?: 'ID'),
                'sudah_lisensi_kepala_sekolah' => $request->boolean('sudah_lisensi_kepala_sekolah'),
                'pernah_diklat_kepengawasan' => $request->boolean('pernah_diklat_kepengawasan'),
                'keahlian_braille' => $request->boolean('keahlian_braille'),
                'keahlian_bahasa_isyarat' => $request->boolean('keahlian_bahasa_isyarat'),
                'status_aktif' => $request->boolean('status_aktif', true),
            ]));

            if ($tendik->user) {
                $userUpdates = ['name' => $validated['nama_lengkap']];

                if (! empty($validated['email']) && $validated['email'] !== $tendik->user->email) {
                    $emailExists = User::where('email', $validated['email'])
                        ->where('id', '!=', $tendik->user_id)
                        ->exists();
                    if (! $emailExists) {
                        $userUpdates['email'] = $validated['email'];
                    }
                }

                $tendik->user->update($userUpdates);
            }

            DB::commit();

            return redirect()->route('admin.tendik.index')
                ->with('success', "Data Tendik '{$tendik->nama_lengkap}' berhasil diperbarui.");
        } catch (\Throwable $th) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui data tendik: '.$th->getMessage());
        }
    }

    /**
     * Toggle active status of a Tendik record.
     */
    public function toggleStatus(Tendik $tendik): RedirectResponse
    {
        $tendik->status_aktif = ! $tendik->status_aktif;
        $tendik->save();

        $statusText = $tendik->status_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.tendik.index')
            ->with('success', "Status data tendik '{$tendik->nama_lengkap}' berhasil {$statusText}.");
    }

    /**
     * Reset Tendik login password to birth date (YYYY-MM-DD).
     */
    public function resetPassword(Tendik $tendik): RedirectResponse
    {
        $tglLahir = $tendik->tanggal_lahir ? $tendik->tanggal_lahir->format('Y-m-d') : '1990-01-01';

        if (! $tendik->user) {
            $email = ($tendik->email && ! User::where('email', $tendik->email)->exists())
                ? $tendik->email
                : $this->generateUniqueEmail($tendik->nama_lengkap);

            $user = User::create([
                'name' => $tendik->nama_lengkap,
                'email' => $email,
                'password' => Hash::make($tglLahir),
                'role' => User::ROLE_TENDIK,
                'email_verified_at' => now(),
            ]);

            $tendik->update([
                'user_id' => $user->id,
                'email' => $email,
            ]);

            return redirect()->back()
                ->with('success', "Akun login baru berhasil dibuat untuk '{$tendik->nama_lengkap}' dengan Email: {$email} dan Password: {$tglLahir}");
        }

        $tendik->user->update([
            'password' => Hash::make($tglLahir),
        ]);

        return redirect()->back()
            ->with('success', "Password login untuk '{$tendik->nama_lengkap}' berhasil di-reset ke tanggal lahir: {$tglLahir}");
    }

    /**
     * Delete a single Tendik record and its associated login account.
     */
    public function destroy(Tendik $tendik): RedirectResponse
    {
        DB::beginTransaction();
        try {
            $nama = $tendik->nama_lengkap;
            $tendik->load('user');

            $this->performDeleteTendik($tendik, auth()->id());

            DB::commit();

            return redirect()->route('admin.tendik.index')
                ->with('success', "Data Tendik '{$nama}' dan akun login berhasil dihapus.");
        } catch (\Throwable $th) {
            DB::rollBack();

            return redirect()->route('admin.tendik.index')
                ->with('error', 'Gagal menghapus data tendik: '.$th->getMessage());
        }
    }

    /**
     * Delete all Tendik records (or filtered subset) with strict confirmation.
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

        DB::beginTransaction();
        try {
            $query = $scope === 'filtered'
                ? $this->buildTendikQuery($request)
                : Tendik::query();

            $tendiks = $query->with('user')->get();

            $count = 0;
            foreach ($tendiks as $tendik) {
                $this->performDeleteTendik($tendik, $currentUserId);
                $count++;
            }

            DB::commit();

            $label = $scope === 'filtered' ? 'sesuai filter' : 'secara keseluruhan';

            return redirect()->route('admin.tendik.index')
                ->with('success', "Berhasil menghapus {$count} data tendik {$label}.");
        } catch (\Throwable $th) {
            DB::rollBack();

            return redirect()->back()
                ->with('error', 'Gagal menghapus seluruh data tendik: '.$th->getMessage());
        }
    }

    /**
     * Remove a Tendik row, photo file, and linked non-admin tendik user.
     */
    protected function performDeleteTendik(Tendik $tendik, ?int $protectedUserId = null): void
    {
        if ($tendik->foto && Storage::disk('public')->exists($tendik->foto)) {
            Storage::disk('public')->delete($tendik->foto);
        }

        $user = $tendik->user;
        $tendik->delete();

        if ($user && $user->id !== $protectedUserId && $user->role === User::ROLE_TENDIK) {
            $user->delete();
        }
    }

    /**
     * Validate Tendik form input.
     *
     * @return array<string, mixed>
     */
    protected function validateTendik(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nuptk' => ['nullable', 'string', 'max:25', Rule::unique('tendiks', 'nuptk')->ignore($ignoreId)],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'nip' => ['nullable', 'string', 'max:35'],
            'status_kepegawaian' => ['nullable', 'string', 'max:100'],
            'jenis_ptk' => ['nullable', 'string', 'max:100'],
            'agama_id' => ['nullable', 'exists:agama,id'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_foto' => ['nullable', 'boolean'],

            'alamat_jalan' => ['nullable', 'string'],
            'rt' => ['nullable', 'string', 'max:10'],
            'rw' => ['nullable', 'string', 'max:10'],
            'nama_dusun' => ['nullable', 'string', 'max:100'],
            'desa_kelurahan' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'string', 'max:10'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'hp' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'email', 'max:255'],

            'tugas_tambahan' => ['nullable', 'string', 'max:150'],
            'sk_cpns' => ['nullable', 'string', 'max:150'],
            'tanggal_cpns' => ['nullable', 'date'],
            'sk_pengangkatan' => ['nullable', 'string', 'max:150'],
            'tmt_pengangkatan' => ['nullable', 'date'],
            'lembaga_pengangkatan' => ['nullable', 'string', 'max:150'],
            'pangkat_golongan' => ['nullable', 'string', 'max:50'],
            'sumber_gaji' => ['nullable', 'string', 'max:100'],
            'tmt_pns' => ['nullable', 'date'],
            'nuks' => ['nullable', 'string', 'max:50'],

            'nama_ibu_kandung' => ['nullable', 'string', 'max:255'],
            'status_perkawinan' => ['nullable', 'string', 'max:50'],
            'nama_suami_istri' => ['nullable', 'string', 'max:255'],
            'nip_suami_istri' => ['nullable', 'string', 'max:35'],
            'pekerjaan_suami_istri' => ['nullable', 'string', 'max:100'],

            'sudah_lisensi_kepala_sekolah' => ['nullable', 'boolean'],
            'pernah_diklat_kepengawasan' => ['nullable', 'boolean'],
            'keahlian_braille' => ['nullable', 'boolean'],
            'keahlian_bahasa_isyarat' => ['nullable', 'boolean'],

            'npwp' => ['nullable', 'string', 'max:35'],
            'nama_wajib_pajak' => ['nullable', 'string', 'max:255'],
            'kewarganegaraan' => ['nullable', 'string', 'max:50'],
            'bank' => ['nullable', 'string', 'max:100'],
            'nomor_rekening_bank' => ['nullable', 'string', 'max:50'],
            'rekening_atas_nama' => ['nullable', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:20'],
            'no_kk' => ['nullable', 'string', 'max:20'],
            'karpeg' => ['nullable', 'string', 'max:50'],
            'karis_karsu' => ['nullable', 'string', 'max:50'],

            'lintang' => ['nullable', 'string', 'max:30'],
            'bujur' => ['nullable', 'string', 'max:30'],
            'status_aktif' => ['nullable', 'boolean'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nuptk.unique' => 'NUPTK sudah terdaftar pada data tendik lain.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'jenis_kelamin.in' => 'Jenis kelamin harus L atau P.',
            'email.email' => 'Format email tidak valid.',
            'foto.image' => 'File foto harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2MB.',
        ]);
    }

    /**
     * Generate a unique fallback login email for a Tendik account.
     */
    protected function generateUniqueEmail(string $namaLengkap): string
    {
        $cleanName = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $namaLengkap) ?? '');
        if ($cleanName === '') {
            $cleanName = 'tendik';
        }

        $nextId = ((int) User::max('id')) + 1;
        $candidate = $cleanName.$nextId.'@gmail.com';
        while (User::where('email', $candidate)->exists()) {
            $nextId++;
            $candidate = $cleanName.$nextId.'@gmail.com';
        }

        return $candidate;
    }
}
