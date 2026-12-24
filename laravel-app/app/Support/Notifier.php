<?php

namespace App\Support;

use App\Models\Notifikasi;
use App\Models\User;

class Notifier
{
    public static function ke(int|User|null $user, string $judul, string $pesan, ?string $tautan = null): void
    {
        if ($user === null) {
            return;
        }

        Notifikasi::create([
            'user_id' => $user instanceof User ? $user->id : $user,
            'judul' => $judul,
            'pesan' => $pesan,
            'tautan' => $tautan,
            'created_at' => now(),
        ]);
    }

    /**
     * Notifikasi untuk mahasiswa aktif; $kunci (NIM/email) membatasi penerima, null = semua.
     * Pesan yang sama tidak dikirim dua kali, misalnya saat PIC mengunggah ulang.
     */
    public static function keMahasiswa(?array $kunci, string $judul, string $pesan, string $tautan): void
    {
        $kunci = $kunci === null ? null : array_values(array_filter(array_map(fn ($k) => mb_strtolower((string) $k), $kunci)));
        $sudah = Notifikasi::query()->where('judul', $judul)->where('pesan', $pesan)->pluck('user_id')->flip();

        User::query()->where('role', 'mahasiswa')->where('status', 'aktif')->get()
            ->filter(fn ($u) => $kunci === null || in_array(mb_strtolower((string) $u->nim), $kunci, true) || in_array(mb_strtolower($u->email), $kunci, true))
            ->reject(fn ($u) => $sudah->has($u->id))
            ->each(fn ($u) => self::ke($u, $judul, $pesan, $tautan));
    }

    public static function keAkama(string $judul, string $pesan, ?string $tautan = null): void
    {
        User::query()->where('role', 'akama')->where('status', 'aktif')->pluck('id')
            ->each(fn ($id) => self::ke($id, $judul, $pesan, $tautan));
    }
}
