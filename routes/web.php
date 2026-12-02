<?php

use App\Http\Controllers\Admin\AkunController;
use App\Http\Controllers\Admin\BisController;
use App\Http\Controllers\Admin\ProgramController;
use App\Http\Controllers\HalamanDepanController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\StatusController;
use Illuminate\Support\Facades\Route;

Route::get('/', HalamanDepanController::class);
Route::get('/daftar', [PendaftaranController::class, 'create']);
Route::post('/daftar', [PendaftaranController::class, 'store']);
Route::get('/status', [StatusController::class, 'cari']);
Route::get('/status/{kode}', [StatusController::class, 'show']);

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'auth.session', 'peran:admin'])->prefix('admin')->group(function () {
    Route::view('/', 'admin.beranda');
    Route::get('/program', [ProgramController::class, 'edit']);
    Route::post('/program', [ProgramController::class, 'store']);
    Route::put('/program', [ProgramController::class, 'update']);
    Route::post('/program/tutup', [ProgramController::class, 'tutup']);
    Route::post('/program/buka-kembali', [ProgramController::class, 'bukaKembali']);
    Route::get('/bis', [BisController::class, 'index']);
    Route::post('/bis', [BisController::class, 'store']);
    Route::put('/bis/{bis}', [BisController::class, 'update']);
    Route::delete('/bis/{bis}', [BisController::class, 'destroy']);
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
