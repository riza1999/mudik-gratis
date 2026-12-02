<?php

namespace App\Support;

/** Menyamarkan nomor pribadi untuk tampilan: hanya beberapa digit depan dan belakang yang terlihat. */
final class Samarkan
{
    public static function angka(string $nomor, int $depan, int $belakang): string
    {
        $panjang = strlen($nomor);
        if ($panjang <= $depan + $belakang) {
            return str_repeat('*', $panjang);
        }

        return substr($nomor, 0, $depan).str_repeat('*', $panjang - $depan - $belakang).substr($nomor, -$belakang);
    }

    /** NIK dan nomor KK: 6 digit pertama (kode wilayah) dan 4 digit terakhir terlihat. */
    public static function nik(string $nik): string
    {
        return self::angka($nik, 6, 4);
    }
}
