<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Captcha Cloudflare Turnstile (ADR 0004). Widget di formulir menghasilkan token sekali pakai yang
 * diperiksa di server lewat siteverify. Bisa dimatikan lewat CAPTCHA_AKTIF=false (dipakai tes).
 */
final class Turnstile
{
    /** Nama isian yang ditambahkan widget Turnstile ke formulir. */
    public const ISIAN = 'cf-turnstile-response';

    private const SITEVERIFY = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public const GAGAL = 'Pemeriksaan captcha gagal atau sudah kedaluwarsa. Selesaikan captcha lagi, lalu kirim.';

    private const GANGGUAN = 'Captcha sedang tidak bisa diperiksa. Coba kirim lagi beberapa saat lagi.';

    public static function aktif(): bool
    {
        return (bool) config('app.captcha');
    }

    /**
     * Pesan galat untuk token ini, atau null kalau lolos. Kalau siteverify bermasalah (tidak bisa
     * dihubungi, jawaban tidak dikenal, atau konfigurasi kita salah), pengiriman tetap ditolak.
     */
    public static function periksa(mixed $token): ?string
    {
        if (! is_string($token) || $token === '' || strlen($token) > 2048) {
            return self::GAGAL;
        }

        try {
            $respons = Http::asForm()->connectTimeout(3)->timeout(5)->post(self::SITEVERIFY, [
                'secret' => (string) config('services.turnstile.secret_key'),
                'response' => $token,
            ]);
        } catch (ConnectionException $e) {
            Log::warning('Turnstile: siteverify tidak bisa dihubungi.', ['galat' => $e->getMessage()]);

            return self::GANGGUAN;
        }

        $lolos = $respons->json('success');
        if ($respons->successful() && $lolos === true) {
            return null;
        }

        $kodeGalat = (array) $respons->json('error-codes');
        // Galat di luar urusan token: kunci rahasia salah/kosong, permintaan keliru, atau gangguan Cloudflare.
        $bukanSalahToken = array_intersect($kodeGalat, ['missing-input-secret', 'invalid-input-secret', 'bad-request', 'internal-error']);
        if (! $respons->successful() || $lolos !== false || $bukanSalahToken) {
            Log::warning('Turnstile: siteverify gagal.', ['status' => $respons->status(), 'error-codes' => $kodeGalat]);

            return self::GANGGUAN;
        }

        return self::GAGAL;
    }
}
