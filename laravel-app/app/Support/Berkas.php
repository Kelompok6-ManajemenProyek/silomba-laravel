<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Penyimpanan berkas di disk privat (storage/app/private); diakses hanya lewat BerkasController. */
class Berkas
{
    public static function simpan(UploadedFile $file, string $folder): array
    {
        $ext = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
        $ext = preg_replace('/[^a-z0-9]/', '', $ext) ?: 'bin';
        $nama = Str::random(40).'.'.$ext;
        $ukuran = (int) $file->getSize();
        $asli = Str::limit(preg_replace('/[\x00-\x1F\/\\\\]/', '_', $file->getClientOriginalName()), 190, '');

        $file->storeAs($folder, $nama, 'local');

        return ['path' => $folder.'/'.$nama, 'nama_asli' => $asli, 'ukuran' => $ukuran];
    }

    public static function hapus(?string $path): void
    {
        if ($path && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    public static function ada(?string $path): bool
    {
        return $path && Storage::disk('local')->exists($path);
    }

    public static function kirim(string $path, ?string $namaUnduh = null)
    {
        abort_unless(self::ada($path), 404);

        return Storage::disk('local')->response($path, $namaUnduh, [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'",
        ], 'inline');
    }

    public static function ukuranTeks(int $byte): string
    {
        if ($byte >= 1048576) {
            return number_format($byte / 1048576, 1, ',', '.').' MB';
        }

        return max(1, (int) round($byte / 1024)).' KB';
    }
}
