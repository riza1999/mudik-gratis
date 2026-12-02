<?php

namespace App\Support;

/**
 * Pembagian bis: modul logika murni (tanpa database, HTTP, atau jam).
 *
 * Pendaftaran diurutkan dari kursi terpakai terbesar; ukuran sama menurut waktu daftar (per detik),
 * lalu id, supaya hasilnya deterministik. Bis diisi satu per satu menurut urutan masukan: setiap
 * pendaftaran masuk ke bis pertama yang sisa kursinya cukup, kalau tidak dicoba di bis berikutnya.
 * Satu pendaftaran tidak pernah dipecah; yang tidak muat di bis mana pun dikembalikan terpisah.
 */
final class PembagianBis
{
    /**
     * @param  list<array{id: int|string, kapasitas: int}>  $bis  berurutan
     * @param  list<array{id: int|string, kursi: int, waktu_daftar: string|\DateTimeInterface}>  $pendaftaran  hanya yang diterima
     */
    public static function bagi(array $bis, array $pendaftaran): HasilPembagianBis
    {
        usort($pendaftaran, fn (array $a, array $b) => [$b['kursi'], self::waktu($a['waktu_daftar']), $a['id']]
            <=> [$a['kursi'], self::waktu($b['waktu_daftar']), $b['id']]);

        $sisa = [];
        foreach ($bis as $satuBis) {
            $sisa[$satuBis['id']] = $satuBis['kapasitas'];
        }

        $penempatan = [];
        $tidakMuat = [];
        foreach ($pendaftaran as $p) {
            $tujuan = null;
            foreach ($sisa as $idBis => $kursiKosong) {
                if ($kursiKosong >= $p['kursi']) {
                    $tujuan = $idBis;
                    break;
                }
            }

            if ($tujuan === null) {
                $tidakMuat[] = $p['id'];
            } else {
                $sisa[$tujuan] -= $p['kursi'];
                $penempatan[$p['id']] = $tujuan;
            }
        }

        return new HasilPembagianBis($penempatan, $tidakMuat);
    }

    /** Waktu daftar dibandingkan per detik, dalam bentuk teks "Y-m-d H:i:s". */
    private static function waktu(string|\DateTimeInterface $waktu): string
    {
        return $waktu instanceof \DateTimeInterface ? $waktu->format('Y-m-d H:i:s') : $waktu;
    }
}
