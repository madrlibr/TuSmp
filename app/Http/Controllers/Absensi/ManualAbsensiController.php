<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\ManualAbsensiRequest;
use App\Models\Absensi;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ManualAbsensiController extends Controller
{
    /**
     * Show the manual attendance form.
     */
    public function index(): View
    {
        return view('absensi.admin.manual', [
            'siswas' => Student::query()
                ->select(['id', 'nama', 'nisn', 'kelas_id'])
                ->with('kelas:id,nama_kelas')
                ->orderBy('nama')
                ->get(),
            'gurus' => User::query()
                ->select(['id', 'name'])
                ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_GURU])
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * Store a manual attendance record with an audit trail.
     */
    public function store(ManualAbsensiRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $actor = $request->user();

        $studentId = null;
        $userId = null;

        if ($validated['jenis'] === 'guru') {
            $guru = User::findOrFail($validated['user_id']);

            if (! $guru->hasRole([User::ROLE_ADMIN, User::ROLE_GURU])) {
                return back()->with('toast_error', 'Target yang dipilih bukan akun guru.');
            }

            $userId = $guru->id;
        } else {
            $studentId = (int) $validated['student_id'];
        }

        $absensi = Absensi::entry(
            $validated['tanggal'],
            $validated['mode'],
            $studentId,
            $userId
        )->first();

        if ($absensi) {
            return back()->with(
                'toast_error',
                'Absensi '.$validated['mode'].' pada tanggal tersebut sudah tercatat. Gunakan Koreksi Absensi.'
            );
        }

        $absensi = new Absensi;

        $absensi->fill([
            'tanggal' => $validated['tanggal'],
            'student_id' => $studentId,
            'user_id' => $userId,
            'mode' => $validated['mode'],
            'waktu' => $validated['waktu'],
            'status' => $validated['status'],
            'sumber' => Absensi::SUMBER_MANUAL,
            'keterangan' => $validated['keterangan'] ?? null,
            'created_by' => $actor->id,
        ])->save();

        $absensi->koreksiLogs()->create([
            'field_diubah' => 'created',
            'nilai_lama' => null,
            'nilai_baru' => $validated['status'],
            'alasan' => $validated['alasan'],
            'aktor_id' => $actor->id,
        ]);

        return back()->with(
            'toast_success',
            'Absensi manual berhasil dicatat: '.$validated['status'].'.'
        );
    }
}
