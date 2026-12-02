<?php

namespace App\Support;

use App\Models\Pendaftaran;

/**
 * Kode pendaftaran adalah satu-satunya akses ke halaman status, jadi harus acak, pendek,
 * dan tidak bisa ditebak. 8 karakter dari 31 simbol (tanpa 0/O dan 1/I/L yang mirip)
 * memberi sekitar 8,5 × 10^11 kemungkinan.
 */
final class KodePendaftaran
{
    private const ALFABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    private const PANJANG = 8;

    public static function baru(): string
    {
        do {
            $kode = '';
            for ($i = 0; $i < self::PANJANG; $i++) {
                $kode .= self::ALFABET[random_int(0, strlen(self::ALFABET) - 1)];
            }
        } while (Pendaftaran::where('kode', $kode)->exists());

        return $kode;
    }

    /** Merapikan kode yang diketik pendaftar: huruf besar, tanpa spasi atau tanda hubung. */
    public static function rapikan(string $masukan): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $masukan));
    }
}
