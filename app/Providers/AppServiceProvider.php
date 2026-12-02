<?php

namespace App\Providers;

use App\Models\Pendaftaran;
use App\Support\KodePendaftaran;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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

        // Batas per menit per alamat IP. Cukup longgar karena banyak ponsel bisa berbagi satu IP operator.
        RateLimiter::for('pengiriman', fn (Request $request) => Limit::perMinute(10)->by((string) $request->ip()));
        RateLimiter::for('status', fn (Request $request) => Limit::perMinute(30)->by((string) $request->ip()));
    }
}
