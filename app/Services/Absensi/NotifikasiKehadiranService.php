<?php

namespace App\Services\Absensi;

use App\Mail\NotifikasiKehadiranSiswa;
use App\Models\Absensi;
use App\Models\NotifikasiKehadiranLog;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;

final class NotifikasiKehadiranService
{
    /**
     * Send one notification per student whose alpa + terlambat count reaches the threshold.
     *
     * @return int number of notifications sent
     */
    public function jalankan(Carbon $saat): int
    {
        $ambang = (int) config('absensi.notifikasi.ambang_berulang', 3);
        $rentangHari = (int) config('absensi.notifikasi.rentang_hari', 7);

        $rentangSelesai = $saat->toDateString();
        $rentangMulai = $saat->copy()->subDays($rentangHari - 1)->toDateString();
        $rentangLabel = Carbon::parse($rentangMulai)->translatedFormat('d F Y')
           .' s.d. '.Carbon::parse($rentangSelesai)->translatedFormat('d F Y');

        $terkirim = 0;

        Student::query()
            ->select(['id', 'user_id', 'email'])
            ->with('user:id,name')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->orderBy('id')
            ->chunk(100, function ($siswas) use ($ambang, $rentangMulai, $rentangSelesai, $rentangLabel, &$terkirim): void {
                foreach ($siswas as $siswa) {
                    $sudahDikirim = NotifikasiKehadiranLog::query()
                        ->where('student_id', $siswa->id)
                        ->where('rentang_selesai', $rentangSelesai)
                        ->exists();

                    if ($sudahDikirim) {
                        continue;
                    }

                    $baris = Absensi::query()
                        ->where('student_id', $siswa->id)
                        ->whereDate('tanggal', '>=', $rentangMulai)
                        ->whereDate('tanggal', '<=', $rentangSelesai)
                        ->whereIn('status', [Absensi::STATUS_ALPA, Absensi::STATUS_TERLAMBAT])
                        ->get(['status']);

                    $jumlahAlpa = $baris->where('status', Absensi::STATUS_ALPA)->count();
                    $jumlahTerlambat = $baris->where('status', Absensi::STATUS_TERLAMBAT)->count();

                    if ($jumlahAlpa + $jumlahTerlambat < $ambang) {
                        continue;
                    }

                    Mail::to($siswa->email)->send(new NotifikasiKehadiranSiswa(
                        $siswa->nama,
                        $jumlahAlpa,
                        $jumlahTerlambat,
                        $rentangLabel
                    ));

                    NotifikasiKehadiranLog::create([
                        'student_id' => $siswa->id,
                        'email' => $siswa->email,
                        'jumlah_alpa' => $jumlahAlpa,
                        'jumlah_terlambat' => $jumlahTerlambat,
                        'rentang_mulai' => $rentangMulai,
                        'rentang_selesai' => $rentangSelesai,
                    ]);

                    $terkirim++;
                }
            });

        return $terkirim;
    }
}
