<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

/** Tes lain berjalan dengan captcha dimatikan (phpunit.xml); di sini dinyalakan. */
class CaptchaTest extends TestCase
{
    use PendaftaranTerbuka;

    private const SALAH = 'Kode captcha salah atau sudah kedaluwarsa. Ketik kode pada gambar yang baru.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
        config(['app.captcha' => true]);
    }

    public function test_formulir_menampilkan_gambar_captcha(): void
    {
        $this->get('/daftar')->assertSee('src="/captcha', false)->assertSee('name="captcha"', false);

        $this->get('/captcha')->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertSessionHas('captcha');
    }

    public function test_pengiriman_tanpa_captcha_atau_dengan_kode_salah_ditolak(): void
    {
        $this->daftar()->assertSessionHasErrors(['captcha' => self::SALAH]);

        $this->get('/captcha');
        $this->daftar(['captcha' => 'salah'])->assertSessionHasErrors(['captcha' => self::SALAH]);
        $this->get('/')->assertSee('40 kursi');
    }

    public function test_kode_dari_gambar_diterima_sekali_saja(): void
    {
        $this->get('/captcha');
        $kode = session('captcha');
        $this->daftar(['captcha' => $kode])->assertSessionHasNoErrors();

        $this->daftar(['captcha' => $kode, 'nomor_kk' => '6271010101090002'])->assertSessionHasErrors('captcha');
    }

    public function test_kirim_ulang_juga_wajib_captcha(): void
    {
        $kode = $this->kodeDari($this->withSession(['captcha' => '12345'])->daftar(['captcha' => '12345']));
        $this->actingAs(User::factory()->peran(Peran::Verifikator)->create())
            ->post("/verifikator/pendaftaran/{$kode}/tolak", ['alasan' => 'kk_tidak_terbaca']);
        $this->post('/logout');
        $isian = [
            'nomor_kk' => '6271010101090001',
            'nama_pendaftar' => 'Siti Aminah',
            'nomor_whatsapp' => '081234567890',
            'rute_id' => $this->idRute('Sampit'),
            'penumpang' => [['nama' => 'Siti Aminah', 'nik' => '6271014505900002']],
            'setuju_pdp' => '1',
        ];

        $this->get("/status/{$kode}/kirim-ulang")->assertSee('name="captcha"', false);
        $this->put("/status/{$kode}", $isian)->assertSessionHasErrors('captcha');
        $this->withSession(['captcha' => '54321'])->put("/status/{$kode}", [...$isian, 'captcha' => '54321'])
            ->assertSessionHasNoErrors();
    }
}
