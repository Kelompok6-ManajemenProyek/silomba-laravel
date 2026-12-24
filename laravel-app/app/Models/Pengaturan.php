<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $primaryKey = 'kunci';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];

    public static function ambil(string $kunci, ?string $bawaan = null): ?string
    {
        $nilai = static::query()->whereKey($kunci)->value('nilai');

        return filled($nilai) ? $nilai : $bawaan;
    }

    public static function simpan(string $kunci, ?string $nilai): void
    {
        static::query()->updateOrInsert(['kunci' => $kunci], ['nilai' => $nilai]);
    }
}
