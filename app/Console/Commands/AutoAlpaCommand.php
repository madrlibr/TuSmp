<?php

namespace App\Console\Commands;

use App\Services\Absensi\AutoAlpaService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class AutoAlpaCommand extends Command
{
    protected $signature = 'absensi:auto-alpa';

    protected $description = 'Menandai siswa yang tidak memiliki keterangan hadir sebagai alpa';

    public function handle(AutoAlpaService $service): int
    {
        $jumlah = $service->jalankan(Carbon::now());

        $this->info('Auto alpa selesai. '.$jumlah.' catatan baru dibuat.');

        return self::SUCCESS;
    }
}
