<?php

namespace Tests\Feature;

use App\Models\Bis;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\Concerns\HalamanAdmin;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

/** Sampit: S-01 (40 kursi) dan S-02 (5 kursi). 42 kursi terpakai. */
class KapasitasBisTest extends TestCase
{
    use HalamanAdmin, PendaftaranTerbuka;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
        $this->actingAs($this->admin)
            ->post($this->urlProgram('/bis'), ['rute_id' => $this->idRute('Sampit'), 'nomor' => 'S-02', 'kapasitas' => 5])
            ->assertSessionHasNoErrors();
        $this->post('/logout');

        $dewasa = ['nama' => 'Penumpang Dewasa', 'nik' => '6271011505850001'];
        // 14 keluarga dari satu alamat IP: batas pengiriman bukan urusan tes ini.
        $this->withoutMiddleware(ThrottleRequests::class);
        for ($kk = 1; $kk <= 14; $kk++) {
            $this->diterimaVerifikator($this->kodeDari($this->daftar([
                'nomor_kk' => sprintf('62710101010900%02d', $kk),
                'penumpang' => [$dewasa, $dewasa, $dewasa],
            ])));
        }
        $this->assertKuota('Sampit', 3);
    }

    private function idBis(string $nomor): int
    {
        return Bis::where('nomor', $nomor)->value('id');
    }

    public function test_kapasitas_boleh_dikurangi_selama_kuota_cukup(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/bis/'.$this->idBis('S-02'), ['nomor' => 'S-02', 'kapasitas' => 2])
            ->assertSessionHasNoErrors();

        $this->assertKuota('Sampit', 0);
    }

    public function test_kapasitas_tidak_bisa_dikurangi_di_bawah_kursi_terpakai(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/bis/'.$this->idBis('S-01'), ['nomor' => 'S-01', 'kapasitas' => 35])
            ->assertSessionHasErrors(['kapasitas' => 'Kapasitas tidak bisa dikurangi: rute Sampit kekurangan 2 kursi untuk pendaftaran yang ada (kursi terpakai 42, kuota akan menjadi 40).']);

        $this->assertSame(40, $this->bisAdmin()['Sampit']['S-01']);
    }

    public function test_bis_tidak_bisa_dihapus_kalau_kuota_jadi_kurang(): void
    {
        $this->actingAs($this->admin)
            ->delete('/admin/bis/'.$this->idBis('S-02'))
            ->assertSessionHasErrors(['bis' => 'Bis S-02 tidak bisa dihapus: rute Sampit kekurangan 2 kursi untuk pendaftaran yang ada (kursi terpakai 42, kuota akan menjadi 40).']);

        $this->assertArrayHasKey('S-02', $this->bisAdmin()['Sampit']);
    }

    public function test_bis_boleh_dihapus_kalau_kuota_tetap_cukup(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/bis/'.$this->idBis('S-01'), ['nomor' => 'S-01', 'kapasitas' => 45])
            ->assertSessionHasNoErrors();

        $this->delete('/admin/bis/'.$this->idBis('S-02'))->assertSessionHasNoErrors();

        $this->assertArrayNotHasKey('S-02', $this->bisAdmin()['Sampit']);
    }
}
