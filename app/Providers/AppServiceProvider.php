<?php

namespace App\Providers;

use App\Enums\Peran;
use App\Http\Middleware\CookiePerangkat;
use App\Models\Pendaftaran;
use App\Models\User;
use App\Support\KodePendaftaran;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Gate;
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
        // Nama dan alasan di email diketik orang luar: [teks](alamat) tidak boleh menjadi tautan.
        Markdown::withSecuredEncoding();

        // {pendaftaran} di URL adalah kode pendaftaran, boleh diketik huruf kecil atau berspasi.
        Route::bind('pendaftaran', fn (string $kode) => Pendaftaran::query()
            ->where('kode', KodePendaftaran::rapikan($kode))
            ->firstOrFail());

        RateLimiter::for('pengiriman', fn (Request $request) => $this->batasPerPerangkat($request, 10, 'pengiriman'));
        RateLimiter::for('status', fn (Request $request) => $this->batasPerPerangkat($request, 30, 'status'));
        Gate::define('viewPulse', fn (User $user) => $user->aktif && $user->peran === Peran::Admin);
    }

    /**
     * Batas per menit per IP + cookie perangkat, supaya orang di WiFi atau jaringan operator yang sama
     * tidak saling memblokir. Semua permintaan tanpa cookie berbagi satu jatah per IP, dan plafon per
     * IP menahan yang mengganti-ganti cookie.
     *
     * @return list<Limit>
     */
    private function batasPerPerangkat(Request $request, int $perMenit, string $jenis): array
    {
        $ip = (string) $request->ip();
        $cookie = $request->cookie(CookiePerangkat::NAMA);

        return [
            Limit::perMinute($perMenit)->by('perangkat:'.$ip.'|'.(is_string($cookie) ? $cookie : '')),
            Limit::perMinute((int) config("app.plafon_ip.{$jenis}"))->by('ip:'.$ip),
        ];
    }
}
