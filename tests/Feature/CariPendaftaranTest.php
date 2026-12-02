<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

class CariPendaftaranTest extends TestCase
{
    use PendaftaranTerbuka;

    private User $verifikator;

    private string $kodeBudi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
        $this->verifikator = User::factory()->peran(Peran::Verifikator)->create();

        $this->kodeBudi = $this->kodeDari($this->daftar([
            'nomor_kk' => '6271010101090001',
            'nama_pendaftar' => 'Budi Santoso',
            'penumpang' => [['nama' => 'Rani Wulandari', 'nik' => '6271015203180003']],
        ]));
        $this->daftar(['nomor_kk' => '6271010101090002', 'nama_pendaftar' => 'Ahmad Yani'])->assertSessionHasNoErrors();
    }

    /** @return array<string, array{string}> */
    public static function kataKunci(): array
    {
        return [
            'nomor KK' => ['6271010101090001'],
            'nama pendaftar sebagian, huruf kecil' => ['budi'],
            'nama penumpang' => ['Wulandari'],
        ];
    }

    #[DataProvider('kataKunci')]
    public function test_verifikator_mencari_pendaftaran(string $kata): void
    {
        $this->actingAs($this->verifikator)->get('/verifikator?cari='.urlencode($kata))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Ahmad Yani');
    }

    public function test_cari_dengan_kode_pendaftaran(): void
    {
        $this->actingAs($this->verifikator)->get('/verifikator?cari='.strtolower($this->kodeBudi))
            ->assertSee('Budi Santoso')
            ->assertDontSee('Ahmad Yani');
    }

    public function test_hasil_cari_mencakup_pendaftaran_yang_sudah_diputuskan(): void
    {
        $this->actingAs($this->verifikator)->post("/verifikator/pendaftaran/{$this->kodeBudi}/terima");

        $this->get('/verifikator?cari=budi')->assertSee('Budi Santoso')->assertSee('Diterima');
    }

    public function test_pencarian_tanpa_hasil(): void
    {
        $this->actingAs($this->verifikator)->get('/verifikator?cari=Tidak+Ada+Orang')
            ->assertSee('Tidak ada pendaftaran yang cocok');
    }

    public function test_tanda_persen_dan_garis_bawah_tidak_menjadi_wildcard(): void
    {
        $this->actingAs($this->verifikator)->get('/verifikator?cari=_')
            ->assertSee('Tidak ada pendaftaran yang cocok')
            ->assertDontSee('Budi Santoso');
        $this->get('/verifikator?cari=%25')->assertDontSee('Ahmad Yani');
    }
}
