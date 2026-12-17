<?php

namespace Tests\Feature;

use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\HalamanAdmin;
use Tests\Concerns\PembagianSampit;
use Tests\TestCase;

/** Admin menutup dan membuka pendaftaran satu rute di satu program. */
class TutupRuteTest extends TestCase
{
    use HalamanAdmin, PembagianSampit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPembagianSampit();
    }

    /** @return TestResponse<Response> */
    private function tutupRute(string $rute = 'Sampit', string $aksi = 'tutup'): TestResponse
    {
        $respons = $this->actingAs($this->admin)->post($this->urlProgram("/rute/{$this->idRute($rute)}/{$aksi}"));
        $this->post('/logout');

        return $respons;
    }

    /** @return TestResponse<Response> */
    private function bukaRute(string $rute = 'Sampit'): TestResponse
    {
        return $this->tutupRute($rute, 'buka-kembali');
    }

    /** @return array<string, bool> nama rute => ditutup, di halaman program */
    private function ditutupDiAdmin(): array
    {
        $this->actingAs($this->admin);
        $hasil = array_column($this->programAdmin()['daftarRute'], 'ditutup', 'nama');
        $this->post('/logout');

        return $hasil;
    }

    public function test_admin_menutup_lalu_membuka_kembali_satu_rute(): void
    {
        $this->tutupRute()->assertRedirect($this->urlProgram())->assertSessionHasNoErrors();
        $this->assertTrue($this->ditutupDiAdmin()['Sampit']);
        $this->assertFalse($this->ditutupDiAdmin()['Buntok']);

        $this->bukaRute()->assertSessionHasNoErrors();
        $this->assertFalse($this->ditutupDiAdmin()['Sampit']);

        $this->actingAs($this->admin);
        $this->assertLogBerurutan([
            'Buka rute', 'Program Mudik Gratis Lebaran 2027', 'rute Sampit',
            'Tutup rute', 'Program Mudik Gratis Lebaran 2027', 'rute Sampit',
        ]);
    }

    public function test_hanya_admin_yang_bisa_menutup_rute(): void
    {
        $this->actingAs($this->verifikator)->post($this->urlProgram("/rute/{$this->idRute('Sampit')}/tutup"))->assertForbidden();
    }

    public function test_rute_di_luar_program_dan_program_arsip_tidak_bisa_diubah(): void
    {
        $this->actingAs($this->admin)->delete($this->urlProgram("/rute/{$this->idRute('Buntok')}"))->assertSessionHasNoErrors();
        $this->tutupRute('Buntok')->assertNotFound();

        $this->tutupPendaftaran();
        $this->post($this->urlProgram('/arsip'))->assertSessionHasNoErrors();
        $this->tutupRute()->assertNotFound();
        $this->bukaRute()->assertNotFound();
    }

    public function test_rute_ditutup_menolak_pendaftaran_baru(): void
    {
        $this->tutupRute();

        $this->daftar()->assertSessionHasErrors(['rute_id' => 'Pendaftaran rute Sampit sudah ditutup.']);

        $this->bukaRute();
        $this->kodeDari($this->daftar());
    }

    public function test_membatalkan_tutup_manual_program_tidak_membuka_rute(): void
    {
        $this->tutupRute();
        $this->tutupPendaftaran();
        $this->post($this->urlProgram('/buka-kembali'))->assertSessionHasNoErrors();

        $this->assertTrue($this->ditutupDiAdmin()['Sampit']);
    }

    public function test_pendaftaran_menunggu_di_rute_ditutup_tetap_bisa_diterima(): void
    {
        $kode = $this->daftarKeluarga('Keluarga A', 1);
        $this->tutupRute();

        $this->terima($kode);
        $this->assertStatusPendaftaran($kode, 'Diterima');
    }

    public function test_beranda_dan_formulir_menandai_rute_ditutup(): void
    {
        $this->daftarKeluarga('Keluarga A', 2);
        $this->tutupRute();

        $beranda = array_column($this->beranda()['rute'], 'ditutup', 'nama');
        $this->assertTrue($beranda['Sampit']);
        $this->assertFalse($beranda['Buntok']);

        $formulir = array_column($this->formulirPendaftaran()['rute'], null, 'nama');
        $this->assertTrue($formulir['Sampit']['ditutup']);
        $this->assertSame('Ditutup, 2 orang menunggu verifikasi', $formulir['Sampit']['teksKuota']);
        // Rute tanpa bis: penuh, tetapi kalau ditutup yang tampil "Ditutup".
        $this->tutupRute('Buntok');
        $this->assertPilihanRute('Buntok', true, 'Ditutup');
    }

    public function test_dashboard_menandai_rute_ditutup(): void
    {
        $this->tutupRute();
        $this->actingAs($this->admin);

        $dashboard = array_column($this->dashboardAdmin()['daftarRute'], 'ditutup', 'nama');
        $this->assertTrue($dashboard['Sampit']);
        $this->assertFalse($dashboard['Buntok']);
    }

    private function ditolak(): string
    {
        $kode = $this->daftarKeluarga('Keluarga A', 1);
        $this->actingAs($this->verifikator)
            ->post("/verifikator/pendaftaran/{$kode}/tolak", ['alasan' => 'lainnya', 'catatan' => 'uji'])
            ->assertSessionHasNoErrors();
        $this->post('/logout');

        return $kode;
    }

    /** @return TestResponse<Response> */
    private function kirimUlang(string $kode, string $rute): TestResponse
    {
        return $this->put("/status/{$kode}", [
            'nomor_kk' => '6271010101090001',
            'nama_pendaftar' => 'Keluarga A',
            'nomor_whatsapp' => '0812-3456-7890',
            'email' => 'siti@example.test',
            'rute_id' => $this->idRute($rute),
            'penumpang' => [['nama' => 'Keluarga A dewasa', 'nik' => '6271011505850001']],
            'setuju_pdp' => '1',
        ]);
    }

    public function test_kirim_ulang_hanya_bisa_pindah_ke_rute_yang_tidak_ditutup(): void
    {
        $kode = $this->ditolak();
        $this->tutupRute();
        $this->actingAs($this->admin)
            ->post($this->urlProgram('/bis'), ['rute_id' => $this->idRute('Buntok'), 'nomor' => 'B-01', 'kapasitas' => 10]);
        $this->post('/logout');

        $this->assertTrue($this->halamanStatus($kode)['bisaDikirimUlang']);
        $this->kirimUlang($kode, 'Sampit')->assertSessionHasErrors(['rute_id' => 'Pendaftaran rute Sampit sudah ditutup.']);
        $this->kirimUlang($kode, 'Buntok')->assertSessionHasNoErrors();
        $this->assertStatusPendaftaran($kode, 'Menunggu verifikasi');
    }

    public function test_semua_rute_ditutup_tidak_bisa_kirim_ulang(): void
    {
        $kode = $this->ditolak();
        foreach (['Sampit', 'Pangkalan Bun', 'Buntok', 'Kuala Kurun'] as $rute) {
            $this->tutupRute($rute);
        }

        $this->assertFalse($this->halamanStatus($kode)['bisaDikirimUlang']);
        $this->get("/status/{$kode}/kirim-ulang")->assertRedirect("/status/{$kode}");
        $this->kirimUlang($kode, 'Sampit')->assertSessionHasErrors(['formulir' => 'Pendaftaran sedang tidak dibuka.']);
        // Jadwal pendaftaran program tidak ikut berubah.
        $this->assertStatusJadwal('buka');
    }
}
