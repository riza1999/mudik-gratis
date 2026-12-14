<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Tests\Concerns\HalamanAdmin;
use Tests\Concerns\HalamanStatus;
use Tests\Concerns\PembagianSampit;
use Tests\TestCase;

/** Cabut penerimaan: admin mengubah pendaftaran diterima menjadi ditolak. */
class CabutPenerimaanTest extends TestCase
{
    use HalamanAdmin, HalamanStatus, PembagianSampit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPembagianSampit();
    }

    public function test_admin_mencabut_penerimaan_dan_kursinya_kembali(): void
    {
        $kode = $this->keluargaDiterima();
        $this->actingAs($this->admin);

        $this->post("/admin/pendaftaran/{$kode}/cabut", ['alasan' => 'data_tidak_sesuai_kk'])
            ->assertSessionHasNoErrors()
            ->assertRedirect("/admin/pendaftaran/{$kode}");

        $detail = $this->detailAdmin($kode)['pendaftaran'];
        $this->assertSame(['Ditolak', 9, false], [$detail['status'], $detail['sisaKuota'], $detail['bisaDicabut']]);
        $this->assertSame('Nama atau NIK penumpang tidak sesuai KK.', $this->halamanStatus($kode)['alasanPenolakan']);
        $this->actingAs($this->admin);
        $this->assertLogBerurutan(['Cabut penerimaan']);
    }

    public function test_keluar_dari_bis_yang_sudah_diumumkan_tanpa_menggeser_yang_lain(): void
    {
        $kode = $this->keluargaDiterima('Keluarga A');
        $this->keluargaDiterima('Keluarga C', 2);
        $this->actingAs($this->admin)->post($this->urlRute())->assertSessionHasNoErrors();
        $this->tutupPendaftaran();
        $this->post($this->urlRute().'/umumkan')->assertSessionHasNoErrors();

        $this->post("/admin/pendaftaran/{$kode}/cabut", ['alasan' => 'pendaftaran_ganda'])->assertSessionHasNoErrors();

        $this->assertSame(['S-01 2/5' => ['Keluarga C'], 'S-02 0/4' => []], $this->isiBis($this->urlRute()));
        $status = $this->halamanStatus($kode);
        $this->assertSame([null, null], [$status['bis'], $status['grupWhatsapp']]);
    }

    public function test_ditolak_kalau_sudah_ada_penumpang_hadir_tetapi_tidak_untuk_tidak_hadir(): void
    {
        $kode = $this->keluargaDiterima();
        $this->actingAs($this->admin)->post($this->urlRute())->assertSessionHasNoErrors();
        $this->tutupPendaftaran();
        $this->post($this->urlRute().'/umumkan')->assertSessionHasNoErrors();
        $id = $this->detailAdmin($kode)['penumpang'][0]['id'];
        $petugas = User::factory()->peran(Peran::PetugasCheckin)->create();

        $this->actingAs($petugas)->put("/checkin/penumpang/{$id}", ['kehadiran' => 'hadir'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)
            ->post("/admin/pendaftaran/{$kode}/cabut", ['alasan' => 'pendaftaran_ganda'])
            ->assertSessionHasErrors('pendaftaran');
        $this->assertStatusPendaftaran($kode, 'Diterima');

        $this->actingAs($petugas)->put("/checkin/penumpang/{$id}", ['kehadiran' => 'tidak_hadir'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)
            ->post("/admin/pendaftaran/{$kode}/cabut", ['alasan' => 'pendaftaran_ganda'])
            ->assertSessionHasNoErrors();
        $this->assertStatusPendaftaran($kode, 'Ditolak');
    }

    public function test_hanya_pendaftaran_diterima_yang_bisa_dicabut(): void
    {
        $kode = $this->daftarKeluarga('Keluarga A', 1);

        $this->actingAs($this->admin)
            ->post("/admin/pendaftaran/{$kode}/cabut", ['alasan' => 'pendaftaran_ganda'])
            ->assertSessionHasErrors('pendaftaran');
        $this->assertStatusPendaftaran($kode, 'Menunggu verifikasi');
    }

    public function test_alasan_wajib_dan_daftarnya_berbeda_dari_tolak(): void
    {
        $kode = $this->keluargaDiterima();
        $this->actingAs($this->admin);
        $url = "/admin/pendaftaran/{$kode}/cabut";

        $this->post($url)->assertSessionHasErrors('alasan');
        $this->post($url, ['alasan' => 'kuota_penuh'])->assertSessionHasErrors('alasan');
        $this->post($url, ['alasan' => 'lainnya'])->assertSessionHasErrors('catatan');

        $detail = $this->detailAdmin($kode);
        $this->assertContains('tidak_jadi_berangkat', array_column($detail['pilihanAlasanCabut'], 'nilai'));
        $this->assertNotContains('tidak_jadi_berangkat', array_column($detail['pilihanAlasan'], 'nilai'));

        $menunggu = $this->daftarKeluarga('Keluarga B', 1);
        $this->actingAs($this->admin)
            ->post("/admin/pendaftaran/{$menunggu}/tolak", ['alasan' => 'pendaftaran_ganda'])
            ->assertSessionHasErrors('alasan');
    }

    public function test_verifikator_tidak_bisa_mencabut(): void
    {
        $kode = $this->keluargaDiterima();

        $this->actingAs($this->verifikator)
            ->post("/admin/pendaftaran/{$kode}/cabut", ['alasan' => 'pendaftaran_ganda'])
            ->assertForbidden();
    }

    public function test_pesan_whatsapp_pencabutan_berbeda_dari_penolakan_biasa(): void
    {
        $kode = $this->keluargaDiterima();
        $this->actingAs($this->admin)
            ->post("/admin/pendaftaran/{$kode}/cabut", ['alasan' => 'data_tidak_sesuai_kk'])->assertSessionHasNoErrors();

        $pesan = $this->pesan($kode);
        $this->assertStringContainsString('penerimaan pendaftaran Mudik Gratis Lebaran 2027 rute Palangkaraya → Sampit Anda DICABUT', $pesan);
        $this->assertStringContainsString('Alasan: Nama atau NIK penumpang tidak sesuai KK.', $pesan);
        $this->assertStringContainsString('mengirim ulang sebelum 28 Februari 2027 16.00 WIB', $pesan);
        $this->assertStringNotContainsString('belum dapat kami terima', $pesan);
    }

    public function test_pesan_tidak_jadi_berangkat_berupa_konfirmasi_tanpa_maaf(): void
    {
        $kode = $this->keluargaDiterima();
        $this->actingAs($this->admin)
            ->post("/admin/pendaftaran/{$kode}/cabut", ['alasan' => 'tidak_jadi_berangkat'])->assertSessionHasNoErrors();

        $pesan = $this->pesan($kode);
        $this->assertStringContainsString('Sesuai permintaan Anda', $pesan);
        $this->assertStringContainsString('sudah kami cabut', $pesan);
        $this->assertStringNotContainsString('Mohon maaf', $pesan);
    }

    private function pesan(string $kode): string
    {
        return rawurldecode(explode('?text=', $this->detailAdmin($kode)['tautanWhatsapp'])[1]);
    }

    private function keluargaDiterima(string $nama = 'Keluarga A', int $dewasa = 3): string
    {
        $kode = $this->daftarKeluarga($nama, $dewasa);
        $this->terima($kode);

        return $kode;
    }
}
