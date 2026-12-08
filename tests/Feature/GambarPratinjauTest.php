<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

class GambarPratinjauTest extends TestCase
{
    use PendaftaranTerbuka;

    public function test_gambar_pratinjau_berupa_jpeg_1200_x_630_walau_belum_ada_program(): void
    {
        $this->gambar();
    }

    public function test_gambar_dan_alamatnya_berubah_saat_program_berubah(): void
    {
        $gambarKosong = $this->gambar();
        $alamatKosong = $this->alamatGambar();

        $this->siapkanPendaftaranTerbuka();

        $this->assertNotSame($gambarKosong, $this->gambar());
        $this->assertNotSame($alamatKosong, $this->alamatGambar());
    }

    public function test_gambar_tidak_memuat_tombol_sehingga_sama_saat_pendaftaran_ditutup(): void
    {
        $this->siapkanPendaftaranTerbuka();
        $saatBuka = $this->gambar();

        $this->travelTo(Carbon::parse('2027-03-01 09:00'));

        $this->assertSame($saatBuka, $this->gambar());
    }

    private function gambar(): string
    {
        $isi = $this->get('/og.jpg')->assertOk()->assertHeader('Content-Type', 'image/jpeg')->getContent();
        $ukuran = getimagesizefromstring($isi);
        $this->assertSame([1200, 630], [$ukuran[0], $ukuran[1]]);

        return $isi;
    }

    private function alamatGambar(): string
    {
        $isi = $this->get('/')->assertOk()->getContent();
        $this->assertSame(1, preg_match('#property="og:image" content="([^"]+/og\.jpg\?v=\w+)"#', $isi, $cocok));

        return $cocok[1];
    }
}
