<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Models\AbsensiGuruSlot;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class KoreksiSlotGuruController extends Controller
{
    /**
     * Close an unfinished teaching slot on behalf of a teacher with an audit trail.
     */
    public function update(Request $request, AbsensiGuruSlot $slot): RedirectResponse
    {
        $validated = $request->validate([
            'waktu_selesai' => ['required', 'date'],
            'alasan' => ['required', 'string', 'max:500'],
        ], [
            'waktu_selesai.required' => 'Waktu selesai wajib diisi.',
            'alasan.required' => 'Alasan penutupan slot wajib diisi.',
        ]);

        if ($slot->waktu_masuk === null) {
            return back()->with('toast_error', 'Slot ini belum memiliki scan masuk. Gunakan absensi manual piket.');
        }

        if ($slot->waktu_selesai !== null) {
            return back()->with('toast_error', 'Slot ini sudah ditutup.');
        }

        $lama = $slot->waktu_selesai?->format('H:i');
        $baru = Carbon::parse($validated['waktu_selesai']);

        $slot->forceFill([
            'waktu_selesai' => $baru,
            'sumber' => AbsensiGuruSlot::SUMBER_KOREKSI,
            'updated_by' => $request->user()->id,
        ])->save();

        $slot->koreksiLogs()->create([
            'field_diubah' => 'waktu_selesai',
            'nilai_lama' => $lama,
            'nilai_baru' => $baru->format('H:i'),
            'alasan' => $validated['alasan'],
            'aktor_id' => $request->user()->id,
        ]);

        return back()->with('toast_success', 'Slot guru berhasil ditutup dan tercatat di audit.');
    }
}
