<?php

namespace App\Console\Commands;

use App\Services\Absensi\NotifikasiKehadiranService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class NotifikasiKehadiranCommand extends Command
{
    protected $signature = 'absensi:notifikasi-orang-tua';

    protected $description = 'Mengirim notifikasi kehadiran berulang kepada orang tua siswa';

    public function handle(NotifikasiKehadiranService $service): int
    {
        $jumlah = $service->jalankan(Carbon::now());

        $this->info('Notifikasi kehadiran selesai. '.$jumlah.' email terkirim.');

        return self::SUCCESS;
    }
}
