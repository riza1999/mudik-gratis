<?php

namespace Tests\Unit;

use App\Support\UsiaDariNik;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class UsiaDariNikTest extends TestCase
{
    /**
     * NIK: 6 digit wilayah, DDMMYY lahir (DD + 40 untuk perempuan), 4 digit urut.
     *
     * @return array<string, array{string, string, int|null}>
     */
    public static function kasus(): array
    {
        return [
            // nik, tanggal keberangkatan, usia (null = tidak valid)
            'laki-laki' => ['6271011505900001', '2027-03-07', 36],
            'perempuan (DD + 40)' => ['6271015505900002', '2027-03-07', 36],
            'perempuan tanggal 31' => ['6271017112850003', '2027-03-07', 41],
            'ulang tahun tepat di tanggal keberangkatan' => ['6271010703900001', '2027-03-07', 37],
            'sehari sebelum ulang tahun' => ['6271010803900001', '2027-03-07', 36],
            'abad: YY lebih besar dari tahun keberangkatan berarti 19YY' => ['6271010101280001', '2027-03-07', 99],
            'abad: YY sama dengan tahun keberangkatan berarti 20YY' => ['6271010101270001', '2027-03-07', 0],
            'abad: YY lebih kecil berarti 20YY' => ['6271010101100001', '2027-03-07', 17],
            'balita 1 tahun' => ['6271011006250001', '2027-03-07', 1],
            'balita tepat 2 tahun bukan balita lagi' => ['6271010703250001', '2027-03-07', 2],
            'sehari sebelum 2 tahun masih balita' => ['6271010803250001', '2027-03-07', 1],
            'lahir 29 Februari, sebelum 1 Maret tahun bukan kabisat' => ['6271012902000001', '2027-02-28', 26],
            'lahir 29 Februari, pada 1 Maret tahun bukan kabisat' => ['6271012902000001', '2027-03-01', 27],
            '29 Februari tahun bukan kabisat tidak valid' => ['6271012902010001', '2027-03-07', null],
            '31 Februari tidak valid' => ['6271013102900001', '2027-03-07', null],
            'bulan 13 tidak valid' => ['6271011513900001', '2027-03-07', null],
            'tanggal 00 tidak valid' => ['6271010005900001', '2027-03-07', null],
            'tanggal 32 sampai 40 tidak valid' => ['6271013605900001', '2027-03-07', null],
            'perempuan tanggal 72 (32) tidak valid' => ['6271017205900001', '2027-03-07', null],
            'lahir setelah tanggal keberangkatan tidak valid' => ['6271011012270001', '2027-03-07', null],
            '15 digit' => ['627101150590000', '2027-03-07', null],
            '17 digit' => ['62710115059000012', '2027-03-07', null],
            'berisi huruf' => ['62710115059A0001', '2027-03-07', null],
            'berisi spasi' => ['6271 0115059 0001', '2027-03-07', null],
            'kosong' => ['', '2027-03-07', null],
        ];
    }

    #[DataProvider('kasus')]
    public function test_usia_dari_nik(string $nik, string $tanggalBerangkat, ?int $usia): void
    {
        $this->assertSame($usia, UsiaDariNik::hitung($nik, new DateTimeImmutable($tanggalBerangkat)));
    }
}
