<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memberi setiap browser cookie acak (HttpOnly, terenkripsi, tanpa data pribadi) yang dipakai
 * batas pengiriman untuk membedakan perangkat di IP yang sama.
 */
class CookiePerangkat
{
    public const NAMA = 'perangkat';

    private const UMUR_MENIT = 60 * 24 * 365;

    public function handle(Request $request, Closure $next): Response
    {
        if (! is_string($request->cookie(self::NAMA))) {
            Cookie::queue(self::NAMA, Str::random(40), self::UMUR_MENIT);
        }

        return $next($request);
    }
}
