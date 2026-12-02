<?php

namespace Tests\Unit;

use App\Support\PembagianBis;
use PHPUnit\Framework\TestCase;

/**
 * Bis: [id => kapasitas] berurutan. Pendaftaran: [id, kursi terpakai, waktu daftar].
 */
class PembagianBisTest extends TestCase
{
    /**
     * @param  array<string, int>  $bis
     * @param  list<array{string, int, string}>  $pendaftaran
     * @return array{penempatan: array<string, string>, tidakMuat: list<string>}
     */
    private function bagi(array $bis, array $pendaftaran): array
    {
        $hasil = PembagianBis::bagi(
            array_map(fn ($id, $kapasitas) => ['id' => $id, 'kapasitas' => $kapasitas], array_keys($bis), $bis),
            array_map(fn ($p) => ['id' => $p[0], 'kursi' => $p[1], 'waktu_daftar' => $p[2]], $pendaftaran),
        );

        return ['penempatan' => $hasil->penempatan, 'tidakMuat' => $hasil->tidakMuat];
    }

    public function test_semua_muat_pas(): void
    {
        $hasil = $this->bagi(['S-01' => 4, 'S-02' => 5], [
            ['A', 3, '2027-02-01 08:00'],
            ['B', 2, '2027-02-01 09:00'],
            ['C', 4, '2027-02-01 10:00'],
        ]);

        $this->assertSame(['C' => 'S-01', 'A' => 'S-02', 'B' => 'S-02'], $hasil['penempatan']);
        $this->assertSame([], $hasil['tidakMuat']);
    }

    public function test_keluarga_terbesar_lebih_dulu(): void
    {
        $hasil = $this->bagi(['S-01' => 5], [
            ['kecil', 1, '2027-02-01 08:00'],
            ['besar', 5, '2027-02-02 08:00'],
        ]);

        $this->assertSame(['besar' => 'S-01'], $hasil['penempatan']);
        $this->assertSame(['kecil'], $hasil['tidakMuat']);
    }

    public function test_ukuran_sama_diurutkan_menurut_waktu_daftar(): void
    {
        $hasil = $this->bagi(['S-01' => 2], [
            ['belakangan', 2, '2027-02-03 08:00'],
            ['duluan', 2, '2027-02-01 08:00'],
        ]);

        $this->assertSame(['duluan' => 'S-01'], $hasil['penempatan']);
        $this->assertSame(['belakangan'], $hasil['tidakMuat']);
    }

    public function test_keluarga_tidak_dipecah_dan_dicoba_di_bis_berikutnya(): void
    {
        $hasil = $this->bagi(['S-01' => 4, 'S-02' => 4], [
            ['A', 3, '2027-02-01 08:00'],
            ['B', 3, '2027-02-01 09:00'],
            ['C', 1, '2027-02-01 10:00'],
        ]);

        $this->assertSame(['A' => 'S-01', 'B' => 'S-02', 'C' => 'S-01'], $hasil['penempatan']);
        $this->assertSame([], $hasil['tidakMuat']);
    }

    public function test_sisa_kursi_terpecah_sehingga_ada_yang_tidak_muat(): void
    {
        // Total sisa 2 + 2 = 4 kursi, tetapi keluarga 3 orang tidak boleh dipecah.
        $hasil = $this->bagi(['S-01' => 5, 'S-02' => 5], [
            ['A', 3, '2027-02-01 08:00'],
            ['B', 3, '2027-02-01 09:00'],
            ['C', 3, '2027-02-01 10:00'],
        ]);

        $this->assertSame(['A' => 'S-01', 'B' => 'S-02'], $hasil['penempatan']);
        $this->assertSame(['C'], $hasil['tidakMuat']);
    }

    public function test_balita_tidak_memakai_kursi(): void
    {
        // Pendaftaran yang hanya berisi balita butuh 0 kursi dan tetap mendapat bis walau bis penuh.
        $hasil = $this->bagi(['S-01' => 2], [
            ['dewasa', 2, '2027-02-01 08:00'],
            ['hanya-balita', 0, '2027-02-01 09:00'],
        ]);

        $this->assertSame(['dewasa' => 'S-01', 'hanya-balita' => 'S-01'], $hasil['penempatan']);
        $this->assertSame([], $hasil['tidakMuat']);
    }

    public function test_tanpa_bis_semua_tidak_muat_kecuali_tidak_ada_pendaftaran(): void
    {
        $this->assertSame(['penempatan' => [], 'tidakMuat' => ['A']], $this->bagi([], [['A', 1, '2027-02-01 08:00']]));
        $this->assertSame(['penempatan' => [], 'tidakMuat' => []], $this->bagi(['S-01' => 5], []));
    }

    public function test_hasil_deterministik_untuk_masukan_yang_sama_dalam_urutan_apa_pun(): void
    {
        $bis = ['S-01' => 6, 'S-02' => 6];
        $pendaftaran = [
            ['A', 2, '2027-02-01 08:00'],
            ['B', 2, '2027-02-01 08:00'],
            ['C', 3, '2027-02-01 09:00'],
            ['D', 1, '2027-02-01 07:00'],
            ['E', 3, '2027-02-01 06:00'],
            ['F', 2, '2027-02-01 05:00'],
        ];
        $harapan = $this->bagi($bis, $pendaftaran);

        mt_srand(42);
        for ($i = 0; $i < 20; $i++) {
            shuffle($pendaftaran);
            $hasil = $this->bagi($bis, $pendaftaran);
            $this->assertSame($harapan, $hasil);
        }
        // Urutan: E3, C3 → S-01 penuh 6; F2, A2, B2 → S-02 penuh 6; D1 tidak muat.
        $this->assertSame(['E' => 'S-01', 'C' => 'S-01', 'F' => 'S-02', 'A' => 'S-02', 'B' => 'S-02'], $harapan['penempatan']);
        $this->assertSame(['D'], $harapan['tidakMuat']);
    }

    public function test_id_angka_dibandingkan_sebagai_angka_saat_seri(): void
    {
        $hasil = PembagianBis::bagi(
            [['id' => 1, 'kapasitas' => 2]],
            [
                ['id' => 10, 'kursi' => 2, 'waktu_daftar' => '2027-02-01 08:00:00'],
                ['id' => 9, 'kursi' => 2, 'waktu_daftar' => '2027-02-01 08:00:00'],
            ],
        );

        $this->assertSame([9 => 1], $hasil->penempatan);
        $this->assertSame([10], $hasil->tidakMuat);
    }
}
