<?php

namespace Tests\Feature;

use App\Support\QrKode;
use Tests\Concerns\PembagianSampit;
use Tests\TestCase;

/** Pindah manual, umumkan, dan nomor bis di halaman status. Rute Sampit: S-01 (5 kursi) dan S-02 (4 kursi). */
class UmumkanPembagianTest extends TestCase
{
    use PembagianSampit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPembagianSampit();
    }

    /** @return \Illuminate\Testing\TestResponse<\Symfony\Component\HttpFoundation\Response> */
    private function pindah(string $kode, string $nomorBis): \Illuminate\Testing\TestResponse
    {
        return $this->put("/admin/pendaftaran/{$kode}/bis", ['bis_id' => $this->idBis($nomorBis)]);
    }

    /** @return \Illuminate\Testing\TestResponse<\Symfony\Component\HttpFoundation\Response> */
    private function umumkan(string $rute = 'Sampit'): \Illuminate\Testing\TestResponse
    {
        return $this->post($this->urlRute($rute).'/umumkan');
    }

    public function test_admin_memindahkan_pendaftaran_ke_bis_lain_yang_cukup(): void
    {
        $a = $this->daftarKeluarga('Keluarga A', 3);
        $c = $this->daftarKeluarga('Keluarga C', 2);
        $this->terima($a);
        $this->terima($c);
        $this->actingAs($this->admin)->post($this->urlRute());   // A dan C → S-01

        $this->pindah($c, 'S-02')->assertRedirect($this->urlRute())->assertSessionHasNoErrors();

        $this->get($this->urlRute())->assertSeeInOrder([
            'Bis S-01', 'terisi 3 dari 5 kursi', 'Keluarga A',
            'Bis S-02', 'terisi 2 dari 4 kursi', 'Keluarga C',
        ]);
        $this->get('/admin/log')->assertSeeInOrder(['Pindah bis', "Pendaftaran {$c}", 'S-01 → S-02']);
    }

    public function test_pemindahan_ditolak_kalau_kursi_bis_tujuan_tidak_cukup(): void
    {
        $a = $this->daftarKeluarga('Keluarga A', 3);
        $c = $this->daftarKeluarga('Keluarga C', 2);
        $this->terima($a);
        $this->terima($c);
        $this->actingAs($this->admin)->post($this->urlRute());
        $this->pindah($c, 'S-02');

        $this->pindah($a, 'S-02')->assertSessionHasErrors(['pembagian' => 'Kursi bis S-02 tidak cukup: perlu 3, sisa 2.']);

        $this->get($this->urlRute())->assertSeeInOrder(['Bis S-01', 'Keluarga A', 'Bis S-02', 'terisi 2 dari 4 kursi']);
    }

    public function test_pendaftaran_tidak_muat_bisa_ditempatkan_ke_bis_yang_cukup(): void
    {
        foreach (['A', 'B', 'C'] as $nama) {
            $kode[$nama] = $this->daftarKeluarga("Keluarga {$nama}", 3);
            $this->terima($kode[$nama]);
        }
        $this->actingAs($this->admin)->post($this->urlRute());   // A → S-01 (sisa 2), B → S-02 (sisa 1), C tidak muat
        $this->put('/admin/bis/'.$this->idBis('S-01'), ['nomor' => 'S-01', 'kapasitas' => 6]);

        $this->pindah($kode['C'], 'S-02')->assertSessionHasErrors(['pembagian' => 'Kursi bis S-02 tidak cukup: perlu 3, sisa 1.']);
        $this->pindah($kode['C'], 'S-01')->assertSessionHasNoErrors();

        $this->get($this->urlRute())
            ->assertSeeInOrder(['Bis S-01', 'terisi 6 dari 6 kursi', 'Keluarga A', 'Keluarga C'])
            ->assertDontSee('Tidak muat');
    }

    public function test_bis_tujuan_harus_di_rute_yang_sama(): void
    {
        $this->actingAs($this->admin)->post('/admin/bis', ['rute_id' => $this->idRute('Buntok'), 'nomor' => 'B-01', 'kapasitas' => 10]);
        $this->post('/logout');
        $a = $this->daftarKeluarga('Keluarga A', 2);
        $this->terima($a);
        $this->actingAs($this->admin)->post($this->urlRute());

        $this->pindah($a, 'B-01')->assertSessionHasErrors(['pembagian' => 'Bis tujuan harus di rute Sampit.']);
    }

    public function test_pemindahan_perlu_draf_pembagian(): void
    {
        $a = $this->daftarKeluarga('Keluarga A', 2);
        $this->terima($a);

        $this->actingAs($this->admin)->pindah($a, 'S-01')
            ->assertSessionHasErrors(['pembagian' => 'Buat pembagian rute Sampit dulu.']);
    }

    public function test_umumkan_ditolak_selama_ada_pendaftaran_diterima_tanpa_bis(): void
    {
        foreach (['A', 'B', 'C'] as $nama) {
            $this->terima($this->daftarKeluarga("Keluarga {$nama}", 3));
        }
        $this->actingAs($this->admin)->post($this->urlRute());   // C tidak muat

        $pesan = 'Pembagian belum bisa diumumkan: 1 pendaftaran diterima belum punya bis.';
        $this->get($this->urlRute())->assertSee($pesan);
        $this->umumkan()->assertSessionHasErrors(['pembagian' => $pesan]);

        $this->get($this->urlRute())->assertDontSee('Diumumkan');
    }

    public function test_umumkan_ditolak_selama_ada_bis_kelebihan_muatan(): void
    {
        $this->terima($this->daftarKeluarga('Keluarga A', 3));
        $this->terima($this->daftarKeluarga('Keluarga C', 2));
        $this->actingAs($this->admin)->post($this->urlRute());   // A dan C → S-01 (5 kursi)
        $this->put('/admin/bis/'.$this->idBis('S-01'), ['nomor' => 'S-01', 'kapasitas' => 3]);

        $this->umumkan()->assertSessionHasErrors(['pembagian' => 'Pembagian belum bisa diumumkan: bis S-01 kelebihan 2 kursi.']);
    }

    public function test_umumkan_perlu_draf_pembagian(): void
    {
        $this->actingAs($this->admin)->umumkan()->assertSessionHasErrors(['pembagian' => 'Buat pembagian rute Sampit dulu.']);
    }

    public function test_umumkan_mengunci_pembagian_rute_itu_saja(): void
    {
        $this->actingAs($this->admin)->post('/admin/bis', ['rute_id' => $this->idRute('Buntok'), 'nomor' => 'B-01', 'kapasitas' => 10]);
        $this->post('/logout');
        $a = $this->daftarKeluarga('Keluarga A', 2);
        $this->terima($a);
        $this->actingAs($this->admin)->post($this->urlRute());

        $this->umumkan()->assertRedirect($this->urlRute())->assertSessionHasNoErrors();

        $terkunci = 'Pembagian rute Sampit sudah diumumkan dan tidak bisa diubah.';
        $this->get($this->urlRute())->assertSee('Diumumkan')->assertDontSee('Buat ulang pembagian')->assertDontSee('Pindahkan');
        $this->post($this->urlRute())->assertSessionHasErrors(['pembagian' => $terkunci]);
        $this->pindah($a, 'S-02')->assertSessionHasErrors(['pembagian' => $terkunci]);
        $this->umumkan()->assertSessionHasErrors(['pembagian' => $terkunci]);
        $this->get('/admin/pembagian')->assertSeeInOrder(['Sampit', 'Diumumkan']);
        $this->get('/admin/log')->assertSeeInOrder(['Umumkan pembagian', 'Pembagian Sampit']);

        // Rute lain belum diumumkan dan masih bisa dibuat pembagiannya.
        $this->post($this->urlRute('Buntok'))->assertSessionHasNoErrors();
        $this->get($this->urlRute('Buntok'))->assertSee('Buat ulang pembagian')->assertDontSee('Diumumkan');
    }

    public function test_pendaftaran_yang_diterima_setelah_diumumkan_bisa_ditempatkan_sekali(): void
    {
        $this->terima($this->daftarKeluarga('Keluarga A', 3));
        $this->actingAs($this->admin)->post($this->urlRute());   // A → S-01 (sisa 2)
        $this->umumkan()->assertSessionHasNoErrors();
        $this->post('/logout');
        $baru = $this->daftarKeluarga('Keluarga Baru', 3);
        $this->terima($baru);

        $this->actingAs($this->admin)->get($this->urlRute())->assertSeeInOrder(['Belum ditempatkan', 'Keluarga Baru', 'Tempatkan']);
        $this->pindah($baru, 'S-01')->assertSessionHasErrors(['pembagian' => 'Kursi bis S-01 tidak cukup: perlu 3, sisa 2.']);
        $this->pindah($baru, 'S-02')->assertSessionHasNoErrors();

        $this->get($this->urlRute())->assertDontSee('Belum ditempatkan')->assertDontSee('Tempatkan');
        $this->get('/admin/log')->assertSeeInOrder(['Pindah bis', "Pendaftaran {$baru}", 'belum ditempatkan → S-02']);
        $this->pindah($baru, 'S-01')
            ->assertSessionHasErrors(['pembagian' => 'Pembagian rute Sampit sudah diumumkan dan tidak bisa diubah.']);
        $this->post('/logout');
        $this->get("/status/{$baru}")->assertSeeInOrder(['Bis', 'S-02'])->assertSee('<svg', false);
    }

    public function test_bis_di_rute_yang_sudah_diumumkan_tidak_bisa_dihapus(): void
    {
        $this->actingAs($this->admin)->post('/admin/bis', ['rute_id' => $this->idRute('Buntok'), 'nomor' => 'B-01', 'kapasitas' => 10]);
        $this->post('/logout');
        $this->terima($this->daftarKeluarga('Keluarga A', 2));
        $this->actingAs($this->admin)->post($this->urlRute());   // A → S-01, S-02 kosong
        $this->umumkan()->assertSessionHasNoErrors();

        foreach (['S-01', 'S-02'] as $nomor) {
            $this->delete('/admin/bis/'.$this->idBis($nomor))->assertSessionHasErrors([
                'bis' => "Bis {$nomor} tidak bisa dihapus: pembagian rute Sampit sudah diumumkan.",
            ]);
        }
        $this->get('/admin/bis')->assertSee('S-01')->assertSee('S-02');

        $this->delete('/admin/bis/'.$this->idBis('B-01'))->assertSessionHasNoErrors();
    }

    public function test_halaman_status_menampilkan_nomor_bis_dan_qr_setelah_diumumkan(): void
    {
        $a = $this->daftarKeluarga('Keluarga A', 2);
        $this->terima($a);
        $akanDiumumkan = 'Nomor bis akan diumumkan';

        $this->get("/status/{$a}")->assertSee($akanDiumumkan)->assertDontSee('<svg', false);

        $this->actingAs($this->admin)->post($this->urlRute());
        $this->post('/logout');
        $this->get("/status/{$a}")->assertSee($akanDiumumkan)->assertDontSee('S-01');

        $this->actingAs($this->admin)->umumkan();
        $this->post('/logout');
        $this->get("/status/{$a}")
            ->assertDontSee($akanDiumumkan)
            ->assertSeeInOrder(['Bis', 'S-01'])
            ->assertSee(QrKode::svg($a), false);
    }

    public function test_halaman_status_pendaftar_belum_diterima_tidak_menyebut_bis(): void
    {
        $a = $this->daftarKeluarga('Keluarga A', 2);

        $this->get("/status/{$a}")->assertDontSee('Nomor bis')->assertDontSee('<svg', false);
    }

    public function test_pindah_dan_umumkan_hanya_untuk_admin(): void
    {
        $a = $this->daftarKeluarga('Keluarga A', 2);
        $this->terima($a);

        $this->actingAs($this->verifikator)->pindah($a, 'S-01')->assertForbidden();
        $this->umumkan()->assertForbidden();
    }
}
