<?php

use App\Http\Controllers\Account\NotificationController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Akama\LaporanController;
use App\Http\Controllers\Akama\LombaController as AkamaLomba;
use App\Http\Controllers\Akama\PengaturanController;
use App\Http\Controllers\Akama\PicController as AkamaPic;
use App\Http\Controllers\Akama\PostController as AkamaPost;
use App\Http\Controllers\Akama\RiwayatController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BerkasController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Pic\ImporController;
use App\Http\Controllers\Pic\LombaController as PicLomba;
use App\Http\Controllers\Pic\PostController as PicPost;
use App\Http\Controllers\Public\LombaController as PublikLomba;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman publik (tanpa login) — dipakai mahasiswa untuk melihat informasi lomba
|--------------------------------------------------------------------------
*/
Route::get('/', fn () => \Illuminate\Support\Facades\Auth::check() ? redirect()->route('dashboard') : view('landing'))->name('landing');
Route::get('/lomba', [PublikLomba::class, 'index'])->name('beranda');
Route::get('/lomba/{lomba}', [PublikLomba::class, 'show'])->whereNumber('lomba')->name('lomba.show');

Route::get('/berkas/poster/{lomba}', [BerkasController::class, 'poster'])->whereNumber('lomba')->name('berkas.poster');
Route::get('/berkas/lampiran/{lampiran}', [BerkasController::class, 'lampiranLomba'])->whereNumber('lampiran')->name('berkas.lampiran');
Route::get('/berkas/post/{lampiran}', [BerkasController::class, 'lampiranPost'])->whereNumber('lampiran')->name('berkas.post');

/*
|--------------------------------------------------------------------------
| Tamu: login dan pendaftaran akun PIC
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/daftar-mahasiswa', [\App\Http\Controllers\MahasiswaController::class, 'form'])->name('mahasiswa.daftar');
    Route::post('/daftar-mahasiswa', [\App\Http\Controllers\MahasiswaController::class, 'daftar'])->middleware('throttle:10,1');
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/daftar', [RegisterController::class, 'create'])->name('register');
    Route::post('/daftar', [RegisterController::class, 'store'])->middleware('throttle:10,1')->name('register.store');
});

/*
|--------------------------------------------------------------------------
| Area login (AKAMA dan PIC)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'aktif'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profil/foto', [ProfileController::class, 'foto'])->name('profile.photo');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'bacaSemua'])->name('notifications.read_all');
    Route::post('/notifikasi/{notifikasi}/baca', [NotificationController::class, 'baca'])
        ->whereNumber('notifikasi')->name('notifications.read');

    Route::middleware('role:mahasiswa')->controller(\App\Http\Controllers\MahasiswaController::class)->group(function () {
        Route::get('/lomba-saya', 'lomba')->name('mahasiswa.lomba');
        Route::get('/sertifikat-saya', 'sertifikat')->name('mahasiswa.sertifikat');
        Route::get('/sertifikat-saya/{id}', 'unduh')->whereNumber('id')->name('mahasiswa.unduh');
        Route::post('/lomba/{lomba}/simpan', 'simpan')->name('mahasiswa.simpan');
    });
    Route::post('/pic/lomba/{lomba}/sertifikat', [\App\Http\Controllers\MahasiswaController::class, 'unggah'])->middleware('role:pic')->name('pic.sertifikat');
    Route::delete('/pic/lomba/{lomba}/sertifikat/{jenis}', [\App\Http\Controllers\MahasiswaController::class, 'hapusSertifikat'])->whereIn('jenis', ['peserta', 'pemenang'])->middleware('role:pic')->name('pic.sertifikat.hapus');

    /* ---------------------------- PIC ---------------------------- */
    Route::middleware('role:pic')->prefix('pic')->name('pic.')->group(function () {
        Route::get('/lomba', [PicLomba::class, 'index'])->name('lomba.index');
        Route::get('/lomba/ajukan', [PicLomba::class, 'create'])->name('lomba.create');
        Route::post('/lomba', [PicLomba::class, 'store'])->name('lomba.store');
        Route::get('/lomba/{lomba}', [PicLomba::class, 'show'])->whereNumber('lomba')->name('lomba.show');
        Route::get('/lomba/{lomba}/ubah', [PicLomba::class, 'edit'])->whereNumber('lomba')->name('lomba.edit');
        Route::put('/lomba/{lomba}', [PicLomba::class, 'update'])->whereNumber('lomba')->name('lomba.update');
        Route::post('/lomba/{lomba}/selesai', [PicLomba::class, 'selesai'])->whereNumber('lomba')->name('lomba.selesai');

        Route::post('/lomba/{lomba}/impor', [ImporController::class, 'unggah'])->whereNumber('lomba')->name('impor.unggah');
        Route::get('/impor/{token}', [ImporController::class, 'pemetaan'])->where('token', '[A-Za-z0-9]{32}')->name('impor.pemetaan');
        Route::post('/impor/{token}', [ImporController::class, 'proses'])->where('token', '[A-Za-z0-9]{32}')->name('impor.proses');
        Route::post('/impor/{token}/batal', [ImporController::class, 'batal'])->where('token', '[A-Za-z0-9]{32}')->name('impor.batal');

        Route::get('/lomba/{lomba}/post/baru', [PicPost::class, 'create'])->whereNumber('lomba')->name('post.create');
        Route::post('/lomba/{lomba}/post', [PicPost::class, 'store'])->whereNumber('lomba')->name('post.store');
        Route::get('/post/{post}/ubah', [PicPost::class, 'edit'])->whereNumber('post')->name('post.edit');
        Route::put('/post/{post}', [PicPost::class, 'update'])->whereNumber('post')->name('post.update');
        Route::delete('/post/{post}', [PicPost::class, 'destroy'])->whereNumber('post')->name('post.destroy');
        Route::post('/post/{post}/tinjau', [PicPost::class, 'tinjau'])->whereNumber('post')->name('post.tinjau');
    });

    /* --------------------------- AKAMA --------------------------- */
    Route::middleware('role:akama')->prefix('akama')->name('akama.')->group(function () {
        Route::get('/pic', [AkamaPic::class, 'index'])->name('pic.index');
        Route::post('/pic/{user}/setujui', [AkamaPic::class, 'setujui'])->whereNumber('user')->name('pic.setujui');
        Route::post('/pic/{user}/tolak', [AkamaPic::class, 'tolak'])->whereNumber('user')->name('pic.tolak');
        Route::post('/pic/{user}/nonaktifkan', [AkamaPic::class, 'nonaktifkan'])->whereNumber('user')->name('pic.nonaktifkan');
        Route::post('/pic/{user}/aktifkan', [AkamaPic::class, 'aktifkan'])->whereNumber('user')->name('pic.aktifkan');

        Route::get('/lomba', [AkamaLomba::class, 'index'])->name('lomba.index');
        Route::get('/lomba/{lomba}', [AkamaLomba::class, 'show'])->whereNumber('lomba')->name('lomba.show');
        Route::get('/lomba/{lomba}/ubah', [AkamaLomba::class, 'edit'])->whereNumber('lomba')->name('lomba.edit');
        Route::put('/lomba/{lomba}', [AkamaLomba::class, 'update'])->whereNumber('lomba')->name('lomba.update');
        Route::post('/lomba/{lomba}/setujui', [AkamaLomba::class, 'setujui'])->whereNumber('lomba')->name('lomba.setujui');
        Route::post('/lomba/{lomba}/tolak', [AkamaLomba::class, 'tolak'])->whereNumber('lomba')->name('lomba.tolak');
        Route::post('/lomba/{lomba}/publikasi', [AkamaLomba::class, 'publikasi'])->whereNumber('lomba')->name('lomba.publikasi');
        Route::post('/lomba/{lomba}/buka-kembali', [AkamaLomba::class, 'bukaKembali'])->whereNumber('lomba')->name('lomba.buka_kembali');
        Route::post('/lomba/{lomba}/sembunyikan', [AkamaLomba::class, 'sembunyikan'])->whereNumber('lomba')->name('lomba.sembunyikan');
        Route::post('/lomba/{lomba}/pulihkan', [AkamaLomba::class, 'pulihkan'])->whereNumber('lomba')->name('lomba.pulihkan');
        Route::post('/lomba/{lomba}/pindah-pemilik', [AkamaLomba::class, 'pindahPemilik'])->whereNumber('lomba')->name('lomba.pindah');
        Route::delete('/lomba/{lomba}', [AkamaLomba::class, 'destroy'])->whereNumber('lomba')->name('lomba.destroy');

        Route::get('/post', [AkamaPost::class, 'index'])->name('post.index');
        Route::post('/post/{post}/sembunyikan', [AkamaPost::class, 'sembunyikan'])->whereNumber('post')->name('post.sembunyikan');
        Route::post('/post/{post}/pulihkan', [AkamaPost::class, 'pulihkan'])->whereNumber('post')->name('post.pulihkan');
        Route::post('/post/{post}/tolak-tinjau', [AkamaPost::class, 'tolakTinjau'])->whereNumber('post')->name('post.tolak_tinjau');

        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/rekap.pdf', [LaporanController::class, 'rekap'])->name('laporan.rekap');
        Route::get('/laporan/lomba/{lomba}.pdf', [LaporanController::class, 'lomba'])->whereNumber('lomba')->name('laporan.lomba');
        Route::get('/statistik', [LaporanController::class, 'statistik'])->name('statistik');
        Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::post('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
    });
});
