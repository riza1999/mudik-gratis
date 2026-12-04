<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Tests\Concerns\HalamanAdmin;
use Tests\Concerns\PembagianSampit;
use Tests\TestCase;

/**
 * Bis dan kuota milik satu program. Program aktif: Sampit S-01 (5 kursi) dan S-02 (4 kursi);
 * program kedua disiapkan di sampingnya.
 */
class BisProgramTest extends TestCase
{
    use HalamanAdmin, PembagianSampit;

    private string $urlNatal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPembagianSampit();
        $this->actingAs($this->admin);
        $this->urlNatal = $this->buatProgramDisiapkan([
            'nama' => 'Mudik Gratis Natal 2027', 'buka_pada' => '2027-11-01T08:00',
            'tutup_pada' => '2027-12-01T16:00', 'tanggal_berangkat' => '2027-12-20',
        ]);
        $this->pilihRute($this->urlNatal, 'Pangkalan Bun', 'Sampit', 'Buntok', 'Kuala Kurun');
    }

    private function tambahBisNatal(string $nomor, int $kapasitas): int
    {
        $this->actingAs($this->admin)
            ->post("{$this->urlNatal}/bis", ['rute_id' => $this->idRute('Sampit'), 'nomor' => $nomor, 'kapasitas' => $kapasitas])
            ->assertSessionHasNoErrors()->assertRedirect($this->urlNatal);

        $bisSampit = array_column($this->programAdmin($this->urlNatal)['daftarRute'], null, 'nama')['Sampit']['bis'];

        return array_column($bisSampit, 'id', 'nomor')[$nomor];
    }

    public function test_program_baru_mulai_tanpa_bis(): void
    {
        $this->assertSame(['Pangkalan Bun' => [], 'Sampit' => [], 'Buntok' => [], 'Kuala Kurun' => []], $this->bisAdmin($this->urlNatal));
    }

    public function test_nomor_sama_boleh_di_program_lain_dan_kuota_program_aktif_tidak_berubah(): void
    {
        $id = $this->tambahBisNatal('S-01', 30);

        $this->assertSame(['S-01' => 30], $this->bisAdmin($this->urlNatal)['Sampit']);
        $this->assertSame(['S-01' => 5, 'S-02' => 4], $this->bisAdmin()['Sampit']);
        $this->assertKuota('Sampit', 9);

        $this->actingAs($this->admin)->put("/admin/bis/{$id}", ['nomor' => 'S-01', 'kapasitas' => 12])
            ->assertSessionHasNoErrors()->assertRedirect($this->urlNatal);
        $this->assertKuota('Sampit', 9);

        $this->actingAs($this->admin)->delete("/admin/bis/{$id}")->assertSessionHasNoErrors();
        $this->assertKuota('Sampit', 9);
    }

    public function test_nomor_bis_tidak_boleh_dobel_dalam_program_yang_sama(): void
    {
        $this->tambahBisNatal('S-01', 30);

        $this->post("{$this->urlNatal}/bis", ['rute_id' => $this->idRute('Sampit'), 'nomor' => 'S-01', 'kapasitas' => 30])
            ->assertSessionHasErrors('nomor');
    }

    public function test_bis_program_lain_tidak_masuk_pembagian_dan_pindah_bis(): void
    {
        $idBisNatal = $this->tambahBisNatal('N-01', 40);
        $kode = $this->daftarKeluarga('Keluarga A', 2);
        $this->terima($kode);
        $this->actingAs($this->admin)->post($this->urlRute())->assertSessionHasNoErrors();

        $this->assertSame(['S-01 2/5' => ['Keluarga A'], 'S-02 0/4' => []], $this->isiBis($this->urlRute()));
        $this->put("/admin/pendaftaran/{$kode}/bis", ['bis_id' => $idBisNatal])->assertSessionHasErrors('pembagian');
    }

    public function test_bis_program_lain_ditolak_di_check_in_dan_manifest(): void
    {
        $idBisNatal = $this->tambahBisNatal('S-01', 40);
        $kode = $this->daftarKeluarga('Keluarga A', 2);
        $this->terima($kode);
        $this->actingAs($this->admin)->post($this->urlRute())->assertSessionHasNoErrors();
        $this->tutupPendaftaran();
        $this->post($this->urlRute().'/umumkan')->assertSessionHasNoErrors();

        $manifest = $this->halamanAdmin('/admin/manifest/'.$this->idRute('Sampit'), 'admin/manifest');
        $this->assertSame(['S-01', 'S-02'], array_column($manifest['daftarBis'], 'nomor'));
        $this->get("/admin/manifest/bis/{$idBisNatal}/pdf")->assertNotFound();

        $this->actingAs(User::factory()->peran(Peran::PetugasCheckin)->create());
        $this->get("/checkin/bis/{$idBisNatal}")->assertNotFound();
        $this->get("/checkin/bis/{$idBisNatal}/pindai?kode={$kode}")->assertNotFound();
        $this->get("/checkin/bis/{$idBisNatal}/manifest.pdf")->assertNotFound();
        $this->post("/checkin/bis/{$idBisNatal}/pendaftaran/{$kode}/hadir-semua")->assertNotFound();
    }

    public function test_bis_program_diarsipkan_hanya_baca(): void
    {
        $id = $this->idBis('S-02');
        $this->tutupPendaftaran();
        $this->post($this->urlProgram('/arsip'))->assertSessionHasNoErrors();

        $this->post($this->urlProgram('/bis'), ['rute_id' => $this->idRute('Sampit'), 'nomor' => 'S-03', 'kapasitas' => 5])->assertNotFound();
        $this->put("/admin/bis/{$id}", ['nomor' => 'S-02', 'kapasitas' => 50])->assertNotFound();
        $this->delete("/admin/bis/{$id}")->assertNotFound();
        $this->assertSame(9, $this->ringkasanArsip($this->urlProgram(), 'Sampit')[5]);
    }

    public function test_menghapus_program_disiapkan_ikut_menghapus_bisnya(): void
    {
        $id = $this->tambahBisNatal('N-01', 40);

        $this->delete($this->urlNatal)->assertSessionHasNoErrors();

        $this->put("/admin/bis/{$id}", ['nomor' => 'N-01', 'kapasitas' => 50])->assertNotFound();
    }

    public function test_log_audit_bis_menyebut_programnya(): void
    {
        $this->tambahBisNatal('S-01', 30);

        $this->assertSame('Bis S-01 (Sampit, Mudik Gratis Natal 2027)', $this->logAdmin('?aksi=tambah_bis')[0]['objek']);
    }

    public function test_hanya_admin_yang_bisa_menambah_bis(): void
    {
        $this->actingAs($this->verifikator)
            ->post("{$this->urlNatal}/bis", ['rute_id' => $this->idRute('Sampit'), 'nomor' => 'S-01', 'kapasitas' => 30])
            ->assertForbidden();
    }
}
