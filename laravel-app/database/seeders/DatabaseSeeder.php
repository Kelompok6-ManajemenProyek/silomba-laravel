<?php

namespace Database\Seeders;

use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Membuat satu-satunya akun AKAMA dan pengaturan awal.
 * Kata sandi awal wajib diatur melalui .env (SEED_AKAMA_PASSWORD).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $sandi = env('SEED_AKAMA_PASSWORD');

        if (empty($sandi)) {
            throw new \RuntimeException('SEED_AKAMA_PASSWORD harus diatur sebelum menjalankan seeder.');
        }

        User::query()->firstOrCreate(
            ['username' => env('SEED_AKAMA_USERNAME', 'akama')],
            [
                'nama' => 'AKAMA',
                'email' => env('SEED_AKAMA_EMAIL', 'akama@silomba.test'),
                'no_whatsapp' => '081234567890',
                'organisasi' => 'AKAMA UIN Imam Bonjol Padang',
                'password' => $sandi,
                'role' => 'akama',
                'status' => 'aktif',
            ]
        );

        foreach ([
            'nama_situs' => 'SILOMBA',
            'kontak_email' => env('SEED_AKAMA_EMAIL', 'akama@silomba.test'),
            'kontak_whatsapp' => '081234567890',
        ] as $kunci => $nilai) {
            if (Pengaturan::ambil($kunci) === null) {
                Pengaturan::simpan($kunci, $nilai);
            }
        }
    }
}
