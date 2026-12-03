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
        $this->actingAs($this->verifikator);

        $this->assertSame(['Budi Santoso'], $this->cariVerifikator($kata));
    }

    public function test_cari_dengan_kode_pendaftaran(): void
    {
        $this->actingAs($this->verifikator);

        $this->assertSame(['Budi Santoso'], $this->cariVerifikator(strtolower($this->kodeBudi)));
    }

    public function test_hasil_cari_mencakup_pendaftaran_yang_sudah_diputuskan(): void
    {
        $this->actingAs($this->verifikator)->post("/verifikator/pendaftaran/{$this->kodeBudi}/terima");

        $hasil = $this->get('/verifikator?cari=budi')->inertiaProps('hasil');
        $this->assertSame([['Budi Santoso', 'Diterima']], array_map(fn (array $p) => [$p['nama'], $p['status']], $hasil));
    }

    public function test_hasil_cari_tidak_memuat_nomor_pribadi(): void
    {
        $respons = $this->actingAs($this->verifikator)->get('/verifikator?cari=budi')->assertOk();

        $this->assertTanpaDataPribadi($respons, '6271010101090001', '6271015203180003', '6281234567890', '081234567890');
    }

    public function test_pencarian_tanpa_hasil(): void
    {
        $this->actingAs($this->verifikator);

        $this->assertSame([], $this->cariVerifikator('Tidak Ada Orang'));
    }

    public function test_tanda_persen_dan_garis_bawah_tidak_menjadi_wildcard(): void
    {
        $this->actingAs($this->verifikator);

        $this->assertSame([], $this->cariVerifikator('_'));
        $this->assertSame([], $this->cariVerifikator('%'));
    }
}
