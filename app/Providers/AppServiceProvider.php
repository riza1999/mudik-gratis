<?php

namespace App\Providers;

use App\Models\Pendaftaran;
use App\Support\KodePendaftaran;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // {pendaftaran} di URL adalah kode pendaftaran, boleh diketik huruf kecil atau berspasi.
        Route::bind('pendaftaran', fn (string $kode) => Pendaftaran::query()
            ->where('kode', KodePendaftaran::rapikan($kode))
            ->firstOrFail());
    }
}
