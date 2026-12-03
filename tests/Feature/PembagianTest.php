<?php

namespace Tests\Feature;

use App\Models\Bis;
use Tests\Concerns\HalamanAdmin;
use Tests\Concerns\PembagianSampit;
use Tests\TestCase;

/** Rute Sampit: S-01 (5 kursi) dan S-02 (4 kursi). */
class PembagianTest extends TestCase
{
    use HalamanAdmin, PembagianSampit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPembagianSampit();
    }

    public function test_pembagian_diblokir_selama_ada_pendaftaran_menunggu(): void
    {
        $this->terima($this->daftarKeluarga('Keluarga A', 2));
        $this->daftarKeluarga('Keluarga B', 1);
        $this->daftarKeluarga('Keluarga C', 1);

        $pesan = 'Pembagian belum bisa dibuat: masih ada 2 pendaftaran menunggu verifikasi di rute Sampit.';
        $this->actingAs($this->admin);
        $this->assertSame($pesan, $this->pembagianAdmin($this->urlRute())['pesanBlokir']);
        $this->post($this->urlRute())->assertSessionHasErrors(['pembagian' => $pesan]);

        $this->assertNull($this->pembagianAdmin($this->urlRute())['pembagian']);
    }

    public function test_draf_pembagian_menempatkan_keluarga_terbesar_dulu_tanpa_memecah(): void
    {
        $ditolak = $this->daftarKeluarga('Keluarga Ditolak', 1);
        $this->actingAs($this->verifikator)->post("/verifikator/pendaftaran/{$ditolak}/tolak", ['alasan' => 'kk_tidak_terbaca']);
        $this->post('/logout');
        $a = $this->daftarKeluarga('Keluarga A', 3);
        $b = $this->daftarKeluarga('Keluarga B', 3, balita: 1);   // 3 kursi
        $c = $this->daftarKeluarga('Keluarga C', 2);
        $d = $this->daftarKeluarga('Keluarga D', 1);
        foreach ([$a, $b, $c, $d] as $kode) {
            $this->terima($kode);
        }

        $this->actingAs($this->admin)->post($this->urlRute())->assertRedirect($this->urlRute())->assertSessionHasNoErrors();

        // A(3), B(3 + balita), C(2), D(1): A→S-01 (sisa 2), B→S-02 (sisa 1), C→S-01 (sisa 0), D→S-02 (sisa 0).
        $this->assertSame([
            'S-01 5/5' => ['Keluarga A', 'Keluarga C'],
            'S-02 4/4' => ['Keluarga B', 'Keluarga D'],
        ], $this->isiBis($this->urlRute()));
        $halaman = $this->pembagianAdmin($this->urlRute());
        $this->assertSame(['kode' => $b, 'nama' => 'Keluarga B', 'kursi' => 3, 'penumpang' => 4], $halaman['daftarBis'][1]['pendaftaran'][0]);
        $this->assertSame([], $halaman['tidakMuat']);
    }

    public function test_admin_bisa_membuat_ulang_draf_pembagian(): void
    {
        foreach (['A' => 3, 'B' => 3, 'C' => 3] as $nama => $dewasa) {
            $this->terima($this->daftarKeluarga("Keluarga {$nama}", $dewasa));
        }
        $this->actingAs($this->admin)->post($this->urlRute());
        $this->assertSame(['Keluarga C'], $this->tidakMuat($this->urlRute()));

        $this->put('/admin/bis/'.Bis::where('nomor', 'S-02')->value('id'), ['nomor' => 'S-02', 'kapasitas' => 6]);
        $this->assertNotNull($this->pembagianAdmin($this->urlRute())['pembagian']);
        $this->post($this->urlRute())->assertSessionHasNoErrors();

        $this->assertSame(['Keluarga B', 'Keluarga C'], $this->isiBis($this->urlRute())['S-02 6/6']);
        $this->assertSame([], $this->tidakMuat($this->urlRute()));
    }

    public function test_daftar_pembagian_menunjukkan_keadaan_setiap_rute(): void
    {
        $this->daftarKeluarga('Keluarga A', 1);

        $this->actingAs($this->admin);
        $daftar = array_column($this->halamanAdmin('/admin/pembagian', 'admin/pembagian-daftar')['daftarRute'], null, 'nama');

        $this->assertSame(
            ['id' => $this->idRute('Sampit'), 'nama' => 'Sampit', 'diterima' => 0, 'menunggu' => 1, 'dibuatPada' => null, 'diumumkanPada' => null],
            $daftar['Sampit'],
        );
    }

    public function test_halaman_pembagian_tidak_membawa_nik_nomor_kk_atau_whatsapp(): void
    {
        $this->terima($this->daftarKeluarga('Keluarga A', 2));
        $this->actingAs($this->admin)->post($this->urlRute());

        foreach (['/admin/pembagian', $this->urlRute()] as $url) {
            $this->assertTanpaDataPribadi($this->get($url)->assertOk(), '6271011505850001', '6271010101090001', '0812-3456-7890', '81234567890');
        }
    }

    public function test_pembagian_tercatat_di_log_audit(): void
    {
        $this->terima($this->daftarKeluarga('Keluarga A', 2));

        $this->actingAs($this->admin)->post($this->urlRute());

        $this->get('/admin/log')->assertSeeInOrder(['Buat pembagian', 'Pembagian Sampit', '1 pendaftaran ditempatkan, 0 tidak muat']);
    }

    public function test_pembagian_hanya_untuk_admin(): void
    {
        $this->actingAs($this->verifikator)->get('/admin/pembagian')->assertForbidden();
        $this->actingAs($this->verifikator)->post($this->urlRute())->assertForbidden();
    }

    public function test_bis_diisi_menurut_nomor_alami(): void
    {
        $this->actingAs($this->admin);
        $this->put('/admin/bis/'.Bis::where('nomor', 'S-01')->value('id'), ['nomor' => 'S-10', 'kapasitas' => 5]);
        $this->put('/admin/bis/'.Bis::where('nomor', 'S-02')->value('id'), ['nomor' => 'S-2', 'kapasitas' => 4]);
        $this->post('/logout');
        $this->terima($this->daftarKeluarga('Keluarga A', 2));

        $this->actingAs($this->admin)->post($this->urlRute());

        $this->assertSame(['S-2 2/4' => ['Keluarga A'], 'S-10 0/5' => []], $this->isiBis($this->urlRute()));
    }

    public function test_bis_yang_kelebihan_muatan_setelah_draf_diberi_peringatan(): void
    {
        $this->terima($this->daftarKeluarga('Keluarga A', 3));
        $this->terima($this->daftarKeluarga('Keluarga C', 2));
        $this->actingAs($this->admin)->post($this->urlRute());

        $this->put('/admin/bis/'.Bis::where('nomor', 'S-01')->value('id'), ['nomor' => 'S-01', 'kapasitas' => 3])
            ->assertSessionHasNoErrors();

        // Halaman menghitung kelebihan dari terisi dan kapasitas.
        $this->assertArrayHasKey('S-01 5/3', $this->isiBis($this->urlRute()));
    }

    public function test_pendaftaran_yang_diterima_setelah_draf_tampil_belum_ditempatkan(): void
    {
        $this->terima($this->daftarKeluarga('Keluarga A', 2));
        $this->actingAs($this->admin)->post($this->urlRute());
        $this->post('/logout');

        $this->terima($this->daftarKeluarga('Keluarga Baru', 1));

        $this->actingAs($this->admin);
        $this->assertSame(['Keluarga Baru'], $this->tidakMuat($this->urlRute()));
    }
}
