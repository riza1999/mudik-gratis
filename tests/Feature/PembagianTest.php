<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Bis;
use App\Models\User;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

/** Rute Sampit: S-01 (5 kursi) dan S-02 (4 kursi). */
class PembagianTest extends TestCase
{
    use PendaftaranTerbuka;

    private User $verifikator;

    private int $nomorKk = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
        $this->actingAs($this->admin)
            ->put('/admin/bis/'.Bis::where('nomor', 'S-01')->value('id'), ['nomor' => 'S-01', 'kapasitas' => 5]);
        $this->post('/admin/bis', ['rute_id' => $this->idRute('Sampit'), 'nomor' => 'S-02', 'kapasitas' => 4]);
        $this->post('/logout');
        $this->verifikator = User::factory()->peran(Peran::Verifikator)->create();
    }

    private function urlRute(): string
    {
        return '/admin/pembagian/'.$this->idRute('Sampit');
    }

    /** Mendaftar dengan $dewasa penumpang dewasa dan $balita balita. */
    private function daftarKeluarga(string $nama, int $dewasa, int $balita = 0): string
    {
        $penumpang = array_merge(
            array_fill(0, $dewasa, ['nama' => "{$nama} dewasa", 'nik' => '6271011505850001']),
            array_fill(0, $balita, ['nama' => "{$nama} balita", 'nik' => '6271011006250004']),
        );
        $this->nomorKk++;

        return $this->kodeDari($this->daftar([
            'nomor_kk' => sprintf('62710101010900%02d', $this->nomorKk),
            'nama_pendaftar' => $nama,
            'penumpang' => $penumpang,
        ]));
    }

    private function terima(string $kode): void
    {
        $this->actingAs($this->verifikator)->post("/verifikator/pendaftaran/{$kode}/terima")->assertSessionHasNoErrors();
        $this->post('/logout');
    }

    public function test_pembagian_diblokir_selama_ada_pendaftaran_menunggu(): void
    {
        $this->terima($this->daftarKeluarga('Keluarga A', 2));
        $this->daftarKeluarga('Keluarga B', 1);
        $this->daftarKeluarga('Keluarga C', 1);

        $pesan = 'Pembagian belum bisa dibuat: masih ada 2 pendaftaran menunggu verifikasi di rute Sampit.';
        $this->actingAs($this->admin)->get($this->urlRute())->assertOk()->assertSee($pesan)->assertSee('disabled', false);
        $this->post($this->urlRute())->assertSessionHasErrors(['pembagian' => $pesan]);

        $this->get($this->urlRute())->assertSee('Belum ada pembagian');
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
        $this->get($this->urlRute())->assertSeeInOrder([
            'Bis S-01', 'terisi 5 dari 5 kursi', 'sisa 0', $a, 'Keluarga A', '3 kursi', $c, 'Keluarga C', '2 kursi',
            'Bis S-02', 'terisi 4 dari 4 kursi', 'sisa 0', $b, 'Keluarga B', '3 kursi · 4 penumpang', $d, 'Keluarga D', '1 kursi',
        ])->assertDontSee('Keluarga Ditolak')->assertDontSee('Tidak muat');
    }

    public function test_admin_bisa_membuat_ulang_draf_pembagian(): void
    {
        foreach (['A' => 3, 'B' => 3, 'C' => 3] as $nama => $dewasa) {
            $this->terima($this->daftarKeluarga("Keluarga {$nama}", $dewasa));
        }
        $this->actingAs($this->admin)->post($this->urlRute());
        $this->get($this->urlRute())->assertSeeInOrder(['Tidak muat', 'Keluarga C']);

        $this->put('/admin/bis/'.Bis::where('nomor', 'S-02')->value('id'), ['nomor' => 'S-02', 'kapasitas' => 6]);
        $this->get($this->urlRute())->assertSee('Buat ulang pembagian');
        $this->post($this->urlRute())->assertSessionHasNoErrors();

        $this->get($this->urlRute())
            ->assertSeeInOrder(['Bis S-02', 'terisi 6 dari 6 kursi', 'Keluarga B', 'Keluarga C'])
            ->assertDontSee('Tidak muat');
    }

    public function test_daftar_pembagian_menunjukkan_keadaan_setiap_rute(): void
    {
        $this->daftarKeluarga('Keluarga A', 1);

        $this->actingAs($this->admin)->get('/admin/pembagian')
            ->assertSeeInOrder(['Sampit', '1 menunggu', 'Belum ada pembagian'])
            ->assertSee($this->urlRute(), false);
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

        $this->get($this->urlRute())->assertSeeInOrder(['Bis S-2', 'Keluarga A', 'Bis S-10', 'Kosong']);
    }

    public function test_bis_yang_kelebihan_muatan_setelah_draf_diberi_peringatan(): void
    {
        $this->terima($this->daftarKeluarga('Keluarga A', 3));
        $this->terima($this->daftarKeluarga('Keluarga C', 2));
        $this->actingAs($this->admin)->post($this->urlRute());

        $this->put('/admin/bis/'.Bis::where('nomor', 'S-01')->value('id'), ['nomor' => 'S-01', 'kapasitas' => 3])
            ->assertSessionHasNoErrors();

        $this->get($this->urlRute())->assertSeeInOrder(['Bis S-01', 'terisi 5 dari 3 kursi', 'Kelebihan 2 kursi. Buat ulang pembagian.']);
    }

    public function test_pendaftaran_yang_diterima_setelah_draf_tampil_belum_ditempatkan(): void
    {
        $this->terima($this->daftarKeluarga('Keluarga A', 2));
        $this->actingAs($this->admin)->post($this->urlRute());
        $this->post('/logout');

        $this->terima($this->daftarKeluarga('Keluarga Baru', 1));

        $this->actingAs($this->admin)->get($this->urlRute())
            ->assertSeeInOrder(['Tidak muat atau belum ditempatkan', 'Keluarga Baru']);
    }

    public function test_pendaftaran_yang_dibatalkan_keluar_dari_bis(): void
    {
        $kode = $this->daftarKeluarga('Keluarga A', 2);
        $this->terima($kode);
        $this->actingAs($this->admin)->post($this->urlRute());
        $this->post('/logout');

        $this->post("/status/{$kode}/batal")->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get($this->urlRute())
            ->assertSeeInOrder(['Bis S-01', 'terisi 0 dari 5 kursi'])
            ->assertDontSee('Keluarga A');
    }
}
