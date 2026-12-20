<?php

use App\Http\Controllers\Account\NotificationController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Akama\CompetitionController as AkamaCompetitionController;
use App\Http\Controllers\Akama\ReportingController as AkamaReportingController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Mahasiswa\CompetitionController as MahasiswaCompetitionController;
use App\Http\Controllers\Pic\CertificateController;
use App\Http\Controllers\Pic\CompetitionController as PicCompetitionController;
use App\Http\Controllers\Pic\CompetitionSubmissionController;
use App\Http\Controllers\Pic\ParticipantController;
use App\Http\Controllers\PosterController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');

    Route::get('/register', [RegisteredUserController::class, 'create'])
        ->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/photo', [ProfileController::class, 'photo'])->name('profile.photo');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notificationId}/read', [NotificationController::class, 'markRead'])
        ->whereNumber('notificationId')
        ->name('notifications.read');
    Route::get('/posters/{filename}', [PosterController::class, 'show'])
        ->where('filename', '[A-Za-z0-9._-]+')
        ->name('posters.show');
    Route::get('/certificates/{certificateId}/file', [CertificateController::class, 'file'])
        ->whereNumber('certificateId')
        ->name('certificates.file');

    Route::middleware('role:pic')->prefix('pic')->name('pic.')->group(function () {
        Route::get('/competitions', [PicCompetitionController::class, 'index'])
            ->name('competitions.index');
        Route::get('/competitions/{competitionId}', [PicCompetitionController::class, 'show'])
            ->whereNumber('competitionId')
            ->name('competitions.show');
        Route::get('/competitions/create', [CompetitionSubmissionController::class, 'create'])
            ->name('competitions.create');
        Route::post('/competitions', [CompetitionSubmissionController::class, 'store'])
            ->name('competitions.store');
        Route::get('/competitions/{competitionId}/complete', [CompetitionSubmissionController::class, 'edit'])
            ->whereNumber('competitionId')
            ->name('competitions.complete');
        Route::post('/competitions/{competitionId}/complete', [CompetitionSubmissionController::class, 'complete'])
            ->whereNumber('competitionId')
            ->name('competitions.complete.store');
        Route::get('/participants', [ParticipantController::class, 'index'])
            ->name('participants.index');
        Route::post('/participants/{registrationId}', [ParticipantController::class, 'update'])
            ->whereNumber('registrationId')
            ->name('participants.update');
        Route::get('/certificates', [CertificateController::class, 'index'])
            ->name('certificates.index');
        Route::post('/certificates', [CertificateController::class, 'store'])
            ->name('certificates.store');
    });
    Route::middleware('role:mahasiswa')->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
        Route::get('/competitions', [MahasiswaCompetitionController::class, 'index'])
            ->name('competitions.index');
        Route::get('/competitions/{competitionId}', [MahasiswaCompetitionController::class, 'show'])
            ->whereNumber('competitionId')
            ->name('competitions.show');
        Route::get('/competitions/{competitionId}/register', [MahasiswaCompetitionController::class, 'registerForm'])
            ->whereNumber('competitionId')
            ->name('competitions.register');
        Route::post('/competitions/{competitionId}/register', [MahasiswaCompetitionController::class, 'register'])
            ->whereNumber('competitionId')
            ->name('competitions.register.store');
        Route::get('/registrations', [MahasiswaCompetitionController::class, 'registrations'])
            ->name('registrations.index');
        Route::get('/certificates', [MahasiswaCompetitionController::class, 'certificates'])
            ->name('certificates.index');
    });
    Route::middleware('role:akama')->prefix('akama')->name('akama.')->group(function () {
        Route::get('/competitions', [AkamaCompetitionController::class, 'index'])
            ->name('competitions.index');
        Route::post('/competitions/{competitionId}/actions', [AkamaCompetitionController::class, 'act'])
            ->whereNumber('competitionId')
            ->name('competitions.act');
        Route::get('/participants', [AkamaReportingController::class, 'participants'])
            ->name('participants.index');
        Route::get('/certificates', [AkamaReportingController::class, 'certificates'])
            ->name('certificates.index');
        Route::get('/statistics', [AkamaReportingController::class, 'statistics'])
            ->name('statistics.index');
    });
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
