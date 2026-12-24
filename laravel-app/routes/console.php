<?php

use App\Support\Pemeliharaan;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('lomba:pemeliharaan', function () {
    $jumlah = Pemeliharaan::jalankan();
    $this->info("Pengingat terkirim: {$jumlah}. Berkas sementara dibersihkan.");
})->purpose('Kirim pengingat penandaan selesai ke PIC dan bersihkan berkas impor sementara');

Schedule::command('lomba:pemeliharaan')->dailyAt('06:00');
