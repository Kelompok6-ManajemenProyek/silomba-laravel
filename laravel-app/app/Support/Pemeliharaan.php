<?php

namespace App\Support;

use App\Models\Lomba;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Tugas berkala: pengingat PIC setelah tanggal selesai dan pembersihan berkas impor sementara.
 * Dijalankan oleh scheduler (php artisan lomba:pemeliharaan) dan, sebagai cadangan, saat dasbor dibuka.
 */
class Pemeliharaan
{
    public static function jalankanBerkala(): void
    {
        if (Cache::add('silomba.pemeliharaan', 1, 600)) {
            self::jalankan();
        }
    }

    public static function jalankan(): int
    {
        $dikirim = 0;

        Lomba::query()
            ->where('status', 'dipublikasikan')
            ->whereDate('tanggal_selesai', '<', today())
            ->whereNull('pengingat_selesai_at')
            ->get()
            ->each(function (Lomba $lomba) use (&$dikirim) {
                Notifier::ke(
                    $lomba->pic_id,
                    'Lomba sudah melewati tanggal selesai',
                    'Lomba "'.$lomba->judul.'" telah melewati tanggal selesai. Isi jumlah pendaftar, terbitkan hasil/sertifikat, lalu tandai lomba selesai.',
                    route('pic.lomba.show', $lomba, false)
                );
                $lomba->forceFill(['pengingat_selesai_at' => now()])->saveQuietly();
                $dikirim++;
            });

        $disk = Storage::disk('local');
        foreach ($disk->files('tmp/impor') as $berkas) {
            if ($disk->lastModified($berkas) < now()->subHours(2)->getTimestamp()) {
                $disk->delete($berkas);
            }
        }

        return $dikirim;
    }
}
