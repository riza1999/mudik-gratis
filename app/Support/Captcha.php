<?php

namespace App\Support;

/**
 * Captcha gambar buatan sendiri (GD), tanpa layanan pihak ketiga. Jawabannya disimpan di sesi
 * dan hanya berlaku sekali. Bisa dimatikan lewat CAPTCHA_AKTIF=false (dipakai tes).
 */
final class Captcha
{
    private const SESI = 'captcha';

    private const PANJANG = 5;

    public static function aktif(): bool
    {
        return (bool) config('app.captcha');
    }

    /** Membuat kode baru, menyimpannya di sesi, dan mengembalikan gambarnya sebagai PNG. */
    public static function gambarBaru(): string
    {
        $kode = str_pad((string) random_int(0, 10 ** self::PANJANG - 1), self::PANJANG, '0', STR_PAD_LEFT);
        session()->put(self::SESI, $kode);

        // Digambar kecil dengan fon bawaan GD, lalu diperbesar 3x.
        $gambar = imagecreatetruecolor(80, 28);
        imagefill($gambar, 0, 0, (int) imagecolorallocate($gambar, 255, 255, 255));
        $tinta = fn (): int => (int) imagecolorallocate($gambar, random_int(0, 110), random_int(0, 110), random_int(0, 110));
        foreach (str_split($kode) as $i => $angka) {
            imagestring($gambar, 5, 7 + $i * 14 + random_int(-2, 2), random_int(2, 11), $angka, $tinta());
        }
        for ($i = 0; $i < 4; $i++) {
            imageline($gambar, random_int(0, 20), random_int(0, 27), random_int(60, 79), random_int(0, 27), $tinta());
        }
        for ($i = 0; $i < 90; $i++) {
            imagesetpixel($gambar, random_int(0, 79), random_int(0, 27), $tinta());
        }
        $besar = imagescale($gambar, 240, 84, IMG_BILINEAR_FIXED);

        ob_start();
        imagepng($besar ?: $gambar);

        return (string) ob_get_clean();
    }

    public static function cocok(string $jawaban): bool
    {
        $kode = session()->pull(self::SESI);

        return is_string($kode) && hash_equals($kode, trim($jawaban));
    }
}
