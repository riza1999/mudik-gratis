<?php

use App\Http\Controllers\Admin\AkunController;
use App\Http\Controllers\LoginController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'auth.session', 'peran:admin'])->prefix('admin')->group(function () {
    Route::view('/', 'admin.beranda');
    Route::get('/akun', [AkunController::class, 'index']);
    Route::post('/akun', [AkunController::class, 'store']);
    Route::patch('/akun/{akun}/aktif', [AkunController::class, 'ubahAktif']);
    Route::put('/akun/{akun}/password', [AkunController::class, 'gantiPassword']);
});

Route::middleware(['auth', 'auth.session', 'peran:verifikator'])->prefix('verifikator')->group(function () {
    Route::view('/', 'verifikator.beranda');
});

Route::middleware(['auth', 'auth.session', 'peran:petugas_checkin'])->prefix('checkin')->group(function () {
    Route::view('/', 'checkin.beranda');
});
