<?php

namespace App\Support;

/** Menyamarkan nomor dan email pribadi untuk tampilan: hanya sebagian kecil yang terlihat. */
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

    /** Huruf pertama dan domain terlihat; jumlah bintang tetap supaya panjang nama tidak terbaca. */
    public static function email(string $email): string
    {
        return mb_substr($email, 0, 1).'***'.strrchr($email, '@');
    }

    /** NIK dan nomor KK: 6 digit pertama (kode wilayah) dan 4 digit terakhir terlihat. */
    public static function nik(string $nik): string
    {
        return self::angka($nik, 6, 4);
    }
}
