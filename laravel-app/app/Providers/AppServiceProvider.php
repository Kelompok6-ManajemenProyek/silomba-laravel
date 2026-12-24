<?php

namespace App\Providers;

use App\Models\Lomba;
use App\Models\LombaPost;
use App\Models\Notifikasi;
use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.silomba');
        Paginator::defaultSimpleView('vendor.pagination.silomba');
        Schema::defaultStringLength(191);

        // Nama situs dari pengaturan AKAMA (aman dipanggil sebelum migrasi dijalankan).
        View::composer(['layouts.*', 'auth.*', 'public.*'], function ($view) {
            $view->with('namaSitus', rescue(fn () => Pengaturan::ambil('nama_situs', 'SILOMBA'), 'SILOMBA', false));
        });

        // Penanda jumlah pada menu samping.
        View::composer('layouts.app', function ($view) {
            $user = Auth::user();
            $hitung = ['notifikasi' => 0, 'akun' => 0, 'lomba' => 0, 'post' => 0, 'lengkapi' => 0];
            if ($user) {
                $hitung['notifikasi'] = Notifikasi::query()->where('user_id', $user->id)->whereNull('dibaca_at')->count();
                if ($user->isAkama()) {
                    $hitung['akun'] = User::query()->where('role', 'pic')->where('status', 'menunggu')->count();
                    $hitung['lomba'] = Lomba::query()->whereIn('status', ['menunggu', 'siap_publikasi'])->count();
                    $hitung['post'] = LombaPost::query()->where('tinjau_diminta', true)->count();
                } else {
                    $hitung['lengkapi'] = Lomba::query()->where('pic_id', $user->id)->whereIn('status', ['disetujui', 'ditolak'])->count();
                }
            }
            $view->with('menuHitung', $hitung);
        });
    }
}
