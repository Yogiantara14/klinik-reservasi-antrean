<?php

use App\Http\Controllers\Admin\AkunAdminController;
use App\Http\Controllers\Admin\AntreanController;
use App\Http\Controllers\Admin\DokterController;
use App\Http\Controllers\Admin\InformasiReservasiController;
use App\Http\Controllers\Admin\JadwalPraktikController;
use App\Http\Controllers\Admin\LayananController;
use App\Http\Controllers\Admin\PasienController;
use App\Http\Controllers\Admin\WalkInController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Dokter\PortalController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Patient\ReservasiController;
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
        Route::get('/walk-in', [WalkInController::class, 'index'])->name('walk-in.index');
        Route::post('/walk-in', [WalkInController::class, 'store'])->name('walk-in.store');
        Route::get('/antrean', [AntreanController::class, 'index'])->name('antrean.index');
        Route::get('/informasi-reservasi', [InformasiReservasiController::class, 'index'])->name('informasi-reservasi.index');
        Route::get('/informasi-reservasi/{reservasi}', [InformasiReservasiController::class, 'show'])->name('informasi-reservasi.show');
        Route::post('/antrean/panggil-berikutnya', [AntreanController::class, 'panggilBerikutnya'])->name('antrean.panggil-berikutnya');
        Route::post('/antrean/hadir', [AntreanController::class, 'hadir'])->name('antrean.hadir');
        Route::post('/antrean/tunda', [AntreanController::class, 'tunda'])->name('antrean.tunda');
        Route::post('/antrean/selesai-dilayani', [AntreanController::class, 'selesaiDilayani'])->name('antrean.selesai-dilayani');
    });

    Route::middleware('role:pasien')->group(function () {
        Route::get('/reservasi/buat', [ReservasiController::class, 'create'])->name('reservasi.buat');
        Route::post('/reservasi', [ReservasiController::class, 'store'])->name('reservasi.simpan');
        Route::delete('/reservasi/{reservasi}', [ReservasiController::class, 'cancel'])->name('reservasi.batalkan');
        Route::get('/reservasi-saya', [ReservasiController::class, 'index'])->name('reservasi.saya');
        Route::get('/riwayat', [ReservasiController::class, 'history'])->name('reservasi.riwayat');
    });

    Route::prefix('dokter')->name('dokter.')->middleware('role:dokter')->group(function () {
        Route::get('/jadwal-saya', [PortalController::class, 'jadwalSaya'])->name('jadwal-saya');
        Route::get('/daftar-pasien', [PortalController::class, 'daftarPasien'])->name('daftar-pasien');
    });
});
