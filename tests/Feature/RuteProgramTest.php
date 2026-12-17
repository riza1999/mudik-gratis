<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\HalamanAdmin;
use Tests\Concerns\PembagianSampit;
use Tests\TestCase;

/**
 * Rute yang dilayani per program. Program aktif melayani keempat rute (hanya Sampit yang berbis:
 * S-01 5 kursi, S-02 4 kursi); program kedua disiapkan tanpa rute.
 */
class RuteProgramTest extends TestCase
{
    use HalamanAdmin, PembagianSampit;

    private const NATAL = [
        'nama' => 'Mudik Gratis Natal 2027', 'buka_pada' => '2027-11-01T08:00',
        'tutup_pada' => '2027-12-01T16:00', 'tanggal_berangkat' => '2027-12-20',
    ];

    private string $urlNatal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPembagianSampit();
        $this->actingAs($this->admin);
        $this->urlNatal = $this->buatProgramDisiapkan(self::NATAL);
    }

    /** @return TestResponse<Response> */
    private function keluarkan(string $url, string $rute): TestResponse
    {
        return $this->actingAs($this->admin)->delete("{$url}/rute/{$this->idRute($rute)}");
    }

    /** @return TestResponse<Response> */
    private function tambahBis(string $url, string $rute, string $nomor): TestResponse
    {
        return $this->actingAs($this->admin)
            ->post("{$url}/bis", ['rute_id' => $this->idRute($rute), 'nomor' => $nomor, 'kapasitas' => 10]);
    }

    /** @return list<string> */
    private function ruteDilayani(string $url): array
    {
        $this->actingAs($this->admin);

        return array_column($this->programAdmin($url)['daftarRute'], 'nama');
    }

    private function arsipkanProgramAktif(): void
    {
        $this->tutupPendaftaran();
        $this->post($this->urlProgram('/arsip'))->assertSessionHasNoErrors();
    }

    public function test_program_baru_tanpa_rute_dan_admin_memilihnya_dalam_urutan_induk(): void
    {
        $this->assertSame([], $this->ruteDilayani($this->urlNatal));

        $this->pilihRute($this->urlNatal, 'Buntok', 'Sampit');

        $this->assertSame(['Sampit', 'Buntok'], $this->ruteDilayani($this->urlNatal));
        $this->assertSame(['Pangkalan Bun', 'Kuala Kurun'], array_column($this->programAdmin($this->urlNatal)['ruteLain'], 'nama'));
    }

    public function test_mengeluarkan_rute_menghapus_bisnya(): void
    {
        $this->pilihRute($this->urlNatal, 'Sampit');
        $this->tambahBis($this->urlNatal, 'Sampit', 'N-01')->assertSessionHasNoErrors();

        $this->keluarkan($this->urlNatal, 'Sampit')->assertRedirect($this->urlNatal)->assertSessionHasNoErrors();
        $this->assertSame([], $this->ruteDilayani($this->urlNatal));

        $this->pilihRute($this->urlNatal, 'Sampit');
        $this->assertSame(['Sampit' => []], $this->bisAdmin($this->urlNatal));
        // Program lain tidak tersentuh.
        $this->assertSame(['S-01' => 5, 'S-02' => 4], $this->bisAdmin()['Sampit']);
    }

    public function test_rute_program_aktif_yang_punya_pendaftaran_ditolak_juga_yang_ditolak_verifikator(): void
    {
        $kode = $this->daftarKeluarga('Keluarga A', 2);
        $this->actingAs($this->verifikator)
            ->post("/verifikator/pendaftaran/{$kode}/tolak", ['alasan' => 'lainnya', 'catatan' => 'uji'])
            ->assertSessionHasNoErrors();

        $this->keluarkan($this->urlProgram(), 'Sampit')->assertSessionHasErrors([
            'rute' => 'Rute Sampit tidak bisa dikeluarkan: sudah ada pendaftaran di rute ini.',
        ]);

        $this->assertKuota('Sampit', 9);
    }

    public function test_rute_yang_pembagiannya_diumumkan_tidak_bisa_dikeluarkan(): void
    {
        $this->actingAs($this->admin)->post($this->urlRute())->assertSessionHasNoErrors();
        $this->tutupPendaftaran();
        $this->post($this->urlRute().'/umumkan')->assertSessionHasNoErrors();

        $this->keluarkan($this->urlProgram(), 'Sampit')->assertSessionHasErrors([
            'rute' => 'Rute Sampit tidak bisa dikeluarkan: pembagiannya sudah diumumkan.',
        ]);
    }

    public function test_mengeluarkan_rute_menghapus_draf_pembagiannya(): void
    {
        $this->actingAs($this->admin)->post($this->urlRute())->assertSessionHasNoErrors();

        $this->keluarkan($this->urlProgram(), 'Sampit')->assertSessionHasNoErrors();
        $this->pilihRute($this->urlProgram(), 'Sampit');

        $this->assertNull($this->pembagianAdmin($this->urlRute())['pembagian']);
        $this->assertKuota('Sampit', 0);
    }

    public function test_rute_ditambahkan_ke_program_aktif_tampil_penuh(): void
    {
        $this->keluarkan($this->urlProgram(), 'Buntok')->assertSessionHasNoErrors();
        $this->assertNotContains('Buntok', array_column($this->beranda()['rute'], 'nama'));

        $this->pilihRute($this->urlProgram(), 'Buntok');

        $this->assertKuota('Buntok', 0);
        $this->assertPilihanRute('Buntok', true, 'Penuh');
    }

    public function test_bis_hanya_untuk_rute_yang_dilayani(): void
    {
        $this->tambahBis($this->urlNatal, 'Sampit', 'N-01')
            ->assertSessionHasErrors(['rute_id' => 'Rute Sampit tidak dilayani program ini.']);
    }

    public function test_halaman_hanya_menampilkan_rute_program_aktif(): void
    {
        foreach (['Pangkalan Bun', 'Buntok', 'Kuala Kurun'] as $rute) {
            $this->keluarkan($this->urlProgram(), $rute)->assertSessionHasNoErrors();
        }

        $this->assertSame(['Sampit'], array_column($this->dashboardAdmin()['daftarRute'], 'nama'));
        $this->assertSame(['Sampit'], array_column($this->halamanAdmin('/admin/pembagian', 'admin/pembagian-daftar')['daftarRute'], 'nama'));
        $this->assertSame(['Sampit'], array_column($this->halamanAdmin('/admin/pendaftaran', 'admin/pendaftaran-daftar')['pilihanRute'], 'nama'));
        $buntok = $this->urlRute('Buntok');
        $this->get($buntok)->assertNotFound();
        $this->post($buntok)->assertNotFound();
        $this->post("{$buntok}/umumkan")->assertNotFound();
        $this->post('/logout');

        $this->assertSame(['Sampit'], array_column($this->beranda()['rute'], 'nama'));
        $this->assertSame(['Sampit'], array_column($this->formulirPendaftaran()['rute'], 'nama'));
        $this->actingAs($this->verifikator);
        $this->assertSame(['Sampit'], array_keys($this->antreanVerifikator()));

        $this->arsipkanProgramAktif();
        $this->assertSame(['Sampit'], array_column($this->halamanAdmin($this->urlProgram(), 'admin/arsip')['daftarRute'], 'nama'));
    }

    public function test_pengiriman_dan_kirim_ulang_ke_rute_di_luar_program_ditolak(): void
    {
        $this->keluarkan($this->urlProgram(), 'Buntok')->assertSessionHasNoErrors();
        $this->post('/logout');
        $pesan = ['rute_id' => 'Rute Buntok tidak dilayani program ini.'];

        $this->daftar(['rute_id' => $this->idRute('Buntok')])->assertSessionHasErrors($pesan);

        $kode = $this->daftarKeluarga('Keluarga A', 1);
        $this->actingAs($this->verifikator)
            ->post("/verifikator/pendaftaran/{$kode}/tolak", ['alasan' => 'lainnya', 'catatan' => 'uji']);
        $this->post('/logout');

        $this->put("/status/{$kode}", [
            'nomor_kk' => '6271010101090001', 'nama_pendaftar' => 'Keluarga A', 'nomor_whatsapp' => '0812-3456-7890',
            'email' => 'siti@example.test',
            'rute_id' => $this->idRute('Buntok'), 'penumpang' => [['nama' => 'Siti', 'nik' => '6271014505900002']], 'setuju_pdp' => '1',
        ])->assertSessionHasErrors($pesan);
        $this->assertSame('Sampit', $this->halamanStatus($kode)['rute']);
    }

    public function test_aktivasi_butuh_rute_dan_setiap_rute_punya_bis(): void
    {
        $this->arsipkanProgramAktif();
        $this->travelTo('2027-11-02 09:00');

        $this->post("{$this->urlNatal}/aktifkan")->assertSessionHasErrors(['program' => 'Pilih minimal satu rute dulu.']);

        $this->pilihRute($this->urlNatal, 'Sampit', 'Buntok', 'Kuala Kurun');
        $this->tambahBis($this->urlNatal, 'Sampit', 'N-01')->assertSessionHasNoErrors();
        $this->post("{$this->urlNatal}/aktifkan")->assertSessionHasErrors([
            'program' => 'Rute tanpa bis: Buntok, Kuala Kurun. Tambah bisnya atau keluarkan rutenya.',
        ]);

        $this->keluarkan($this->urlNatal, 'Kuala Kurun');
        $this->tambahBis($this->urlNatal, 'Buntok', 'B-01')->assertSessionHasNoErrors();
        $this->post("{$this->urlNatal}/aktifkan")->assertSessionHasNoErrors();

        $this->assertSame(['Sampit', 'Buntok'], array_column($this->beranda()['rute'], 'nama'));
    }

    public function test_rute_program_diarsipkan_tidak_bisa_diubah(): void
    {
        $this->arsipkanProgramAktif();

        $this->keluarkan($this->urlProgram(), 'Buntok')->assertNotFound();
        $this->post($this->urlProgram('/rute'), ['rute_id' => $this->idRute('Buntok')])->assertNotFound();
    }

    public function test_perubahan_rute_program_tercatat_di_log_audit(): void
    {
        $this->pilihRute($this->urlNatal, 'Sampit');
        $this->pilihRute($this->urlNatal, 'Sampit'); // sudah dilayani: tidak dicatat lagi
        $this->tambahBis($this->urlNatal, 'Sampit', 'N-01');
        $this->keluarkan($this->urlNatal, 'Sampit');

        $this->actingAs($this->admin);
        $tambah = array_values(array_filter(
            $this->logAdmin('?aksi=tambah_rute_program'),
            fn (array $c) => $c['objek'] === 'Program Mudik Gratis Natal 2027',
        ));
        $this->assertSame(['rute Sampit'], array_column($tambah, 'ringkasan'));
        $keluar = $this->logAdmin('?aksi=keluarkan_rute_program')[0];
        $this->assertSame(['Program Mudik Gratis Natal 2027', 'rute Sampit, 1 bis dihapus'], [$keluar['objek'], $keluar['ringkasan']]);
    }

    public function test_hanya_admin_yang_bisa_mengubah_rute_program(): void
    {
        $this->actingAs($this->verifikator);

        $this->post("{$this->urlNatal}/rute", ['rute_id' => $this->idRute('Sampit')])->assertForbidden();
        $this->delete("{$this->urlProgram()}/rute/{$this->idRute('Buntok')}")->assertForbidden();
        $this->actingAs(User::factory()->peran(Peran::PetugasCheckin)->create())
            ->delete("{$this->urlProgram()}/rute/{$this->idRute('Buntok')}")->assertForbidden();
    }
}
