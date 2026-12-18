<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class NotifikasiKehadiranSiswa extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $namaSiswa,
        public int $jumlahAlpa,
        public int $jumlahTerlambat,
        public string $rentang,
    ) {}

    /**
     * Build the message.
     */
    public function build(): self
    {
        return $this
            ->subject('Notifikasi Kehadiran Siswa')
            ->view('emails.notifikasi-kehadiran');
    }
}
