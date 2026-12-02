<?php

use App\Http\Controllers\Admin\AkunController;
use App\Http\Controllers\Admin\ArsipController;
use App\Http\Controllers\Admin\BisController;
use App\Http\Controllers\Admin\DasborController;
use App\Http\Controllers\Admin\LogAuditController;
use App\Http\Controllers\Admin\PembagianController;
use App\Http\Controllers\Admin\PendaftaranController as PendaftaranAdminController;
use App\Http\Controllers\Admin\ProgramController;
use App\Http\Controllers\Checkin\CheckinController;
use App\Http\Controllers\FileKkController;
use App\Http\Controllers\HalamanDepanController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\ManifestController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\Verifikator\VerifikasiController;
use App\Support\Captcha;
use Illuminate\Support\Facades\Route;

Route::get('/', HalamanDepanController::class);
Route::get('/daftar', [PendaftaranController::class, 'create']);
Route::get('/captcha', fn () => response(Captcha::gambarBaru(), 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'no-store']));

// /status?kode= hanya mengalihkan, jadi tidak dihitung: satu pencarian = satu hitungan.
Route::get('/status', [StatusController::class, 'cari']);

// Dibatasi per alamat IP (lihat AppServiceProvider). Semua halaman yang mencari lewat kode masuk di sini.
Route::middleware('throttle:status')->group(function () {
    Route::get('/status/{kode}', [StatusController::class, 'show']);
    Route::get('/status/{pendaftaran}/kirim-ulang', [PendaftaranController::class, 'edit']);
});
Route::middleware('throttle:pengiriman')->group(function () {
    // block(): kiriman bersamaan dari satu sesi antre, supaya satu captcha tidak terpakai dua kali.
    Route::post('/daftar', [PendaftaranController::class, 'store'])->block();
    Route::put('/status/{pendaftaran}', [PendaftaranController::class, 'update'])->block();
    Route::post('/status/{pendaftaran}/batal', [PendaftaranController::class, 'batal']);
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'auth.session', 'peran:admin'])->prefix('admin')->group(function () {
    Route::get('/', DasborController::class);
    Route::get('/program', [ProgramController::class, 'edit']);
    Route::post('/program', [ProgramController::class, 'store']);
    Route::put('/program', [ProgramController::class, 'update']);
    Route::post('/program/tutup', [ProgramController::class, 'tutup']);
    Route::post('/program/buka-kembali', [ProgramController::class, 'bukaKembali']);
    Route::post('/program/arsip', [ProgramController::class, 'arsipkan']);
    Route::get('/arsip', [ArsipController::class, 'index']);
    Route::get('/arsip/{program}', [ArsipController::class, 'show']);
    Route::get('/bis', [BisController::class, 'index']);
    Route::post('/bis', [BisController::class, 'store']);
    Route::put('/bis/{bis}', [BisController::class, 'update']);
    Route::delete('/bis/{bis}', [BisController::class, 'destroy']);
    Route::get('/log', [LogAuditController::class, 'index']);
    Route::get('/pembagian', [PembagianController::class, 'index']);
    Route::get('/pembagian/{rute}', [PembagianController::class, 'show']);
    Route::post('/pembagian/{rute}', [PembagianController::class, 'store']);
    Route::post('/pembagian/{rute}/umumkan', [PembagianController::class, 'umumkan']);
    Route::get('/manifest/{rute}', [ManifestController::class, 'show']);
    Route::get('/manifest/{rute}/{format}', [ManifestController::class, 'unduhRute'])->whereIn('format', ['pdf', 'xlsx']);
    Route::get('/manifest/bis/{bis}/{format}', [ManifestController::class, 'unduhBis'])->whereIn('format', ['pdf', 'xlsx']);
    Route::put('/pendaftaran/{pendaftaran}/bis', [PembagianController::class, 'pindah']);
    Route::get('/pendaftaran', [PendaftaranAdminController::class, 'index']);
    Route::get('/pendaftaran/{pendaftaran}', [PendaftaranAdminController::class, 'show']);
    Route::get('/akun', [AkunController::class, 'index']);
    Route::post('/akun', [AkunController::class, 'store']);
    Route::patch('/akun/{akun}/aktif', [AkunController::class, 'ubahAktif']);
    Route::put('/akun/{akun}/password', [AkunController::class, 'gantiPassword']);
});

Route::middleware(['auth', 'auth.session', 'peran:verifikator'])->prefix('verifikator')->group(function () {
    Route::get('/', [VerifikasiController::class, 'index']);
    Route::get('/pendaftaran/{pendaftaran}', [VerifikasiController::class, 'show']);
    Route::post('/pendaftaran/{pendaftaran}/terima', [VerifikasiController::class, 'terima']);
    Route::post('/pendaftaran/{pendaftaran}/tolak', [VerifikasiController::class, 'tolak']);
    Route::post('/pendaftaran/{pendaftaran}/penumpang/{penumpang}/usia', [VerifikasiController::class, 'koreksiUsia']);
});

// File KK berisi data pribadi: hanya admin dan verifikator.
Route::get('/kk/{pendaftaran}', FileKkController::class)->middleware(['auth', 'auth.session', 'peran:admin,verifikator']);

Route::middleware(['auth', 'auth.session', 'peran:petugas_checkin'])->prefix('checkin')->group(function () {
    Route::get('/', [CheckinController::class, 'index']);
    Route::get('/bis/{bis}', [CheckinController::class, 'show']);
    Route::get('/bis/{bis}/pindai', [CheckinController::class, 'pindai']);
    Route::get('/bis/{bis}/manifest.pdf', [ManifestController::class, 'unduhBis']);
    Route::post('/bis/{bis}/pendaftaran/{pendaftaran}/hadir-semua', [CheckinController::class, 'hadirSemua']);
    Route::put('/penumpang/{penumpang}', [CheckinController::class, 'tandai']);
});
