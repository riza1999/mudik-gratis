<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * Menghitung usia penumpang (tahun penuh) dari NIK per tanggal keberangkatan.
 * Modul logika murni: tanpa database, HTTP, atau jam.
 *
 * NIK 16 digit: digit 7-12 adalah DDMMYY tanggal lahir. DD > 40 berarti perempuan
 * dan tanggal sebenarnya DD - 40. Abad ditebak dari tahun keberangkatan: YY lebih besar
 * dari dua digit tahun keberangkatan berarti 19YY, selain itu 20YY.
 */
final class UsiaDariNik
{
    /** @return int|null usia dalam tahun, atau null kalau NIK tidak valid */
    public static function hitung(string $nik, DateTimeInterface $tanggalBerangkat): ?int
    {
        if (preg_match('/^\d{6}(\d{2})(\d{2})(\d{2})\d{4}$/', $nik, $bagian) !== 1) {
            return null;
        }

        [, $dd, $mm, $yy] = array_map('intval', $bagian);
        $hari = $dd > 40 ? $dd - 40 : $dd;
        $tahun = ($yy > (int) $tanggalBerangkat->format('y') ? 1900 : 2000) + $yy;

        if (! checkdate($mm, $hari, $tahun)) {
            return null;
        }

        $lahir = new DateTimeImmutable(sprintf('%04d-%02d-%02d', $tahun, $mm, $hari));
        $berangkat = new DateTimeImmutable($tanggalBerangkat->format('Y-m-d'));
        if ($lahir > $berangkat) {
            return null;
        }

        return $lahir->diff($berangkat)->y;
    }
}
