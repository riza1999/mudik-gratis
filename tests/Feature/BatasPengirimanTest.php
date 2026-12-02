<?php

namespace Tests\Feature;

use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

class BatasPengirimanTest extends TestCase
{
    use PendaftaranTerbuka;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
    }

    public function test_pengiriman_formulir_dibatasi_per_alamat_ip(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/daftar', [])->assertStatus(302);
        }

        $this->daftar()->assertTooManyRequests()->assertSee('Coba lagi');
        $this->put('/status/ZZZZ2222', [])->assertTooManyRequests();
        $this->get('/')->assertSee('40 kursi');

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])->daftar()->assertSessionHasNoErrors();

        $this->travel(61)->seconds();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->daftar(['nomor_kk' => '6271010101090002'])->assertSessionHasNoErrors();
    }

    public function test_pencarian_halaman_status_dibatasi_per_alamat_ip(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->get('/status/ZZZZ2222')->assertNotFound();
        }

        $this->get('/status/ZZZZ2222')->assertTooManyRequests()->assertSee('Coba lagi');
        $this->followingRedirects()->get('/status?kode=ZZZZ2222')->assertTooManyRequests();
        // Halaman perbaikan juga membuka data lewat kode, jadi tidak boleh jadi jalan memutar.
        $this->get('/status/ZZZZ2222/kirim-ulang')->assertTooManyRequests();

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])->get('/status/ZZZZ2222')->assertNotFound();
    }
}
