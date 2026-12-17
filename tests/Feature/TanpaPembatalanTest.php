<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

/** Pendaftaran yang sudah dikirim tidak bisa dibatalkan. */
class TanpaPembatalanTest extends TestCase
{
    use PendaftaranTerbuka;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
    }

    /** @return array<string, array{string|null}> */
    public static function setiapStatus(): array
    {
        return ['menunggu' => [null], 'ditolak' => ['tolak'], 'diterima' => ['terima']];
    }

    #[DataProvider('setiapStatus')]
    public function test_pendaftar_tidak_bisa_membatalkan_pendaftaran(?string $keputusan): void
    {
        $kode = $this->kodeDari($this->daftar());
        if ($keputusan) {
            $this->actingAs(User::factory()->peran(Peran::Verifikator)->create())
                ->post("/verifikator/pendaftaran/{$kode}/{$keputusan}", ['alasan' => 'kk_tidak_terbaca'])
                ->assertSessionHasNoErrors();
            $this->post('/logout');
        }

        // Daftar lengkap isi halaman status: tidak ada apa pun untuk membatalkan.
        $this->assertEqualsCanonicalizing(
            ['errors', 'pengguna', 'pesan', 'kode', 'status', 'alasanPenolakan', 'rute', 'email', 'penumpang', 'bis', 'grupWhatsapp', 'diarsipkan', 'qr', 'bisaDikirimUlang'],
            array_keys($this->halamanStatus($kode)),
        );
        $this->post("/status/{$kode}/batal")->assertNotFound();
    }

    public function test_formulir_memperingatkan_bahwa_pendaftaran_tidak_bisa_dibatalkan(): void
    {
        $this->assertSame(
            'Pendaftaran yang sudah dikirim tidak bisa dibatalkan. Periksa lagi data Anda sebelum mengirim.',
            $this->formulirPendaftaran()['peringatanTanpaBatal'],
        );
    }
}
