<?php

use App\Http\Controllers\Admin\AkunAdminController;
use App\Http\Controllers\Admin\DokterController;
use App\Http\Controllers\Admin\JadwalPraktikController;
use App\Http\Controllers\Admin\LayananController;
use App\Http\Controllers\Admin\PasienController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/jadwal', [HomeController::class, 'jadwal'])->name('jadwal');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [HomeController::class, 'dashboard'])->name('dashboard');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/dashboard', [HomeController::class, 'adminDashboard'])->name('dashboard');
        Route::resource('pasien', PasienController::class)->except(['show', 'destroy']);
        Route::resource('dokter', DokterController::class)->except('show');
        Route::resource('akun-admin', AkunAdminController::class)
            ->except('show')
            ->parameters(['akun-admin' => 'akunAdmin']);
        Route::resource('layanan', LayananController::class)->except('show');
        Route::resource('jadwal-praktik', JadwalPraktikController::class)
            ->except('show')
            ->parameters(['jadwal-praktik' => 'jadwal']);
    });

    Route::middleware('role:pasien')->group(function () {
        Route::get('/reservasi/buat', [HomeController::class, 'reservasiBuat'])->name('reservasi.buat');
        Route::get('/reservasi-saya', [HomeController::class, 'reservasiSaya'])->name('reservasi.saya');
        Route::get('/riwayat', [HomeController::class, 'riwayat'])->name('reservasi.riwayat');
    });

    Route::prefix('dokter')->name('dokter.')->middleware('role:dokter')->group(function () {
        Route::get('/jadwal-saya', [HomeController::class, 'jadwalSaya'])->name('jadwal-saya');
    });
});
