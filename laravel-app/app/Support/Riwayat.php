<?php

namespace App\Support;

use App\Models\RiwayatTindakan;
use Illuminate\Database\Eloquent\Model;

/** Mencatat jejak tindakan (siapa, apa, kapan) untuk dilihat AKAMA. */
class Riwayat
{
    public static function catat(string $aksi, ?Model $objek = null, ?string $keterangan = null, ?array $data = null, ?int $userId = null): void
    {
        RiwayatTindakan::create([
            'user_id' => $userId ?? auth()->id(),
            'aksi' => $aksi,
            'objek_tipe' => $objek ? class_basename($objek) : null,
            'objek_id' => $objek?->getKey(),
            'keterangan' => $keterangan,
            'data' => $data,
            'created_at' => now(),
        ]);
    }
}
