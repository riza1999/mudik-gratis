<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

class PembatalanTest extends TestCase
{
    use PendaftaranTerbuka;

    private User $verifikator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
        $this->verifikator = User::factory()->peran(Peran::Verifikator)->create();
    }

    private function putuskan(string $kode, string $keputusan): void
    {
        $this->actingAs($this->verifikator)
            ->post("/verifikator/pendaftaran/{$kode}/{$keputusan}", ['alasan' => 'kk_tidak_terbaca'])
            ->assertSessionHasNoErrors();
        $this->post('/logout');
    }

    /** @return array<string, array{string|null}> */
    public static function statusYangBisaDibatalkan(): array
    {
        return ['menunggu' => [null], 'ditolak' => ['tolak'], 'diterima' => ['terima']];
    }

    #[DataProvider('statusYangBisaDibatalkan')]
    public function test_pendaftar_membatalkan_pendaftaran(?string $keputusan): void
    {
        $kode = $this->kodeDari($this->daftar());
        if ($keputusan) {
            $this->putuskan($kode, $keputusan);
        }

        $this->get("/status/{$kode}")->assertSee("/status/{$kode}/batal", false);
        $this->post("/status/{$kode}/batal")->assertRedirect("/status/{$kode}")->assertSessionHasNoErrors();

        $this->get("/status/{$kode}")
            ->assertSee('Dibatalkan')
            ->assertDontSee("/status/{$kode}/batal", false)
            ->assertDontSee("/status/{$kode}/kirim-ulang", false);
    }

    public function test_pembatalan_mengembalikan_kursi_ke_kuota(): void
    {
        $kode = $this->kodeDari($this->daftar());
        $this->putuskan($kode, 'terima');
        $this->get('/')->assertSeeInOrder(['Sampit', '39 kursi']);

        $this->post("/status/{$kode}/batal");

        $this->get('/')->assertSeeInOrder(['Sampit', '40 kursi']);
    }

    public function test_pendaftaran_dibatalkan_tidak_bisa_dikirim_ulang_atau_dibatalkan_lagi(): void
    {
        $kode = $this->kodeDari($this->daftar());
        $this->post("/status/{$kode}/batal");

        $this->get("/status/{$kode}/kirim-ulang")->assertRedirect("/status/{$kode}");
        $this->put("/status/{$kode}", [])->assertSessionHasErrors('formulir');
        $this->post("/status/{$kode}/batal")
            ->assertSessionHasErrors(['pendaftaran' => 'Pendaftaran ini sudah dibatalkan.']);
    }

    public function test_nomor_kk_pendaftaran_yang_dibatalkan_boleh_mendaftar_lagi(): void
    {
        $kode = $this->kodeDari($this->daftar(['nomor_kk' => '6271010101090001']));
        $this->post("/status/{$kode}/batal");

        $kodeBaru = $this->kodeDari($this->daftar(['nomor_kk' => '6271010101090001']));

        $this->assertNotSame($kode, $kodeBaru);
        $this->get("/status/{$kodeBaru}")->assertSee('Menunggu verifikasi');
    }

    public function test_pembatalan_ditolak_saat_pendaftaran_tidak_buka(): void
    {
        $kode = $this->kodeDari($this->daftar());
        $this->travelTo(Carbon::parse('2027-03-01 09:00'));

        $this->get("/status/{$kode}")->assertDontSee("/status/{$kode}/batal", false);
        $this->post("/status/{$kode}/batal")
            ->assertSessionHasErrors(['pendaftaran' => 'Pendaftaran sedang tidak dibuka, jadi tidak bisa dibatalkan.']);
        $this->get("/status/{$kode}")->assertSee('Menunggu verifikasi');
    }

    public function test_kode_salah_tidak_bisa_dibatalkan(): void
    {
        $this->post('/status/ZZZZ2222/batal')->assertNotFound();
    }
}
