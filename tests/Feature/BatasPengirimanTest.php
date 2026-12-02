<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cookie;
use Inertia\Testing\AssertableInertia;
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

    public function test_pengiriman_formulir_dibatasi_per_ip_dan_perangkat(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/daftar', [])->assertStatus(302);
        }

        $this->daftar()->assertTooManyRequests()
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->component('terlalu-banyak')->has('detik'));
        $this->put('/status/ZZZZ2222', [])->assertTooManyRequests();
        $this->assertKuota('Sampit', 40);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])->daftar()->assertSessionHasNoErrors();

        $this->travel(61)->seconds();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->daftar(['nomor_kk' => '6271010101090002'])->assertSessionHasNoErrors();
    }

    public function test_pencarian_halaman_status_dibatasi_per_ip_dan_perangkat(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->get('/status/ZZZZ2222')->assertNotFound();
        }

        $this->get('/status/ZZZZ2222')->assertTooManyRequests()->assertHeader('Retry-After')
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->component('terlalu-banyak')->where('detik', 60));
        $this->followingRedirects()->get('/status?kode=ZZZZ2222')->assertTooManyRequests();
        // Halaman perbaikan juga membuka data lewat kode, jadi tidak boleh jadi jalan memutar.
        $this->get('/status/ZZZZ2222/kirim-ulang')->assertTooManyRequests();

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])->get('/status/ZZZZ2222')->assertNotFound();
    }

    public function test_dua_perangkat_di_ip_yang_sama_tidak_saling_menghabiskan_jatah(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->withCookie('perangkat', 'ponsel-a')->post('/daftar', [])->assertStatus(302);
        }
        $this->post('/daftar', [])->assertTooManyRequests();

        $this->withCookie('perangkat', 'ponsel-b')->daftar()->assertSessionHasNoErrors();

        for ($i = 0; $i < 30; $i++) {
            $this->withCookie('perangkat', 'ponsel-a')->get('/status/ZZZZ2222')->assertNotFound();
        }
        $this->get('/status/ZZZZ2222')->assertTooManyRequests();
        $this->withCookie('perangkat', 'ponsel-b')->get('/status/ZZZZ2222')->assertNotFound();
    }

    public function test_mengganti_cookie_terus_menerus_tetap_berhenti_di_plafon_ip(): void
    {
        config(['app.plafon_ip.pengiriman' => 12, 'app.plafon_ip.status' => 32]);

        for ($i = 0; $i < 12; $i++) {
            $this->withCookie('perangkat', "p{$i}")->post('/daftar', [])->assertStatus(302);
        }
        $this->withCookie('perangkat', 'baru')->post('/daftar', [])->assertTooManyRequests()
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->component('terlalu-banyak'));

        for ($i = 0; $i < 32; $i++) {
            $this->withCookie('perangkat', "p{$i}")->get('/status/ZZZZ2222')->assertNotFound();
        }
        $this->withCookie('perangkat', 'baru')->get('/status/ZZZZ2222')->assertTooManyRequests();
    }

    public function test_permintaan_tanpa_cookie_atau_dengan_cookie_karangan_berbagi_satu_jatah(): void
    {
        for ($i = 0; $i < 10; $i++) {
            // Cookie yang tidak dienkripsi server dianggap tidak ada.
            $this->withUnencryptedCookie('perangkat', "karangan-{$i}")->post('/daftar', [])->assertStatus(302);
        }

        $this->post('/daftar', [])->assertTooManyRequests();
    }

    /** Browser baru yang jatah tanpa cookienya habis tetap harus bisa keluar dari jatah bersama. */
    public function test_respons_terlalu_banyak_percobaan_tetap_memberi_cookie_perangkat(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->get('/status/ZZZZ2222');
        }
        Cookie::flushQueuedCookies();

        $this->get('/status/ZZZZ2222')->assertTooManyRequests()->assertCookie('perangkat');
    }

    public function test_browser_mendapat_cookie_perangkat_acak_sekali(): void
    {
        $cookie = $this->get('/')->assertCookie('perangkat')->getCookie('perangkat');

        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame(40, strlen((string) $cookie->getValue()));
        $this->assertNotSame($cookie->getValue(), $this->get('/')->getCookie('perangkat')?->getValue());
        // Antrean cookie menempel di aplikasi yang sama selama satu tes.
        Cookie::flushQueuedCookies();
        $this->withCookie('perangkat', (string) $cookie->getValue())->get('/')->assertCookieMissing('perangkat');
    }

    public function test_ip_pendaftar_dibaca_dari_proxy_hanya_kalau_proxy_dipercaya(): void
    {
        $lewatProxy = fn (string $ip) => $this->withHeader('X-Forwarded-For', $ip)->post('/daftar', []);

        // Tanpa proxy tepercaya, header itu diabaikan supaya tidak bisa dipalsukan.
        for ($i = 0; $i < 10; $i++) {
            $lewatProxy("203.0.113.{$i}")->assertStatus(302);
        }
        $lewatProxy('203.0.113.99')->assertTooManyRequests();

        config(['trustedproxy.proxies' => '127.0.0.1']);
        $lewatProxy('203.0.113.99')->assertStatus(302);
    }
}
