<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

class PendaftaranAdminTest extends TestCase
{
    use PendaftaranTerbuka;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
    }

    public function test_detail_pendaftaran_punya_tombol_wa_me_dengan_nomor_62(): void
    {
        $kode = $this->kodeDari($this->daftar(['nomor_whatsapp' => '0812-3456-7890']));

        $this->actingAs($this->admin)->get("/admin/pendaftaran/{$kode}")
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertSee('href="https://wa.me/6281234567890"', false)
            ->assertSee('target="_blank"', false)
            ->assertSee("href=\"/kk/{$kode}\"", false);
    }

    public function test_membuka_detail_tidak_otomatis_membuka_file_kk(): void
    {
        $kode = $this->kodeDari($this->daftar());

        $this->actingAs($this->admin)->get("/admin/pendaftaran/{$kode}")->assertDontSee('<iframe', false);
        $this->get('/admin/log?aksi=buka_file_kk')->assertSee('Tidak ada catatan');
    }

    public function test_tautan_wa_me_tidak_membawa_pesan_otomatis(): void
    {
        $kode = $this->kodeDari($this->daftar(['nomor_whatsapp' => '+62 812 3456 7890']));

        $halaman = (string) $this->actingAs($this->admin)->get("/admin/pendaftaran/{$kode}")->getContent();

        $this->assertStringContainsString('https://wa.me/6281234567890"', $halaman);
        $this->assertStringNotContainsString('wa.me/6281234567890?', $halaman);
        $this->assertStringNotContainsString('api.whatsapp.com', $halaman);
    }

    public function test_daftar_pendaftaran_bisa_disaring_dari_dasbor_menurut_rute_dan_status(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/bis', ['rute_id' => $this->idRute('Buntok'), 'nomor' => 'B-01', 'kapasitas' => 30]);
        $this->post('/logout');
        $kodeA = $this->kodeDari($this->daftar(['nomor_kk' => '6271010101090001', 'nama_pendaftar' => 'Pendaftar Sampit']));
        $this->daftar(['nomor_kk' => '6271010101090002', 'nama_pendaftar' => 'Pendaftar Buntok', 'rute_id' => $this->idRute('Buntok')]);
        $this->actingAs(User::factory()->peran(Peran::Verifikator)->create())
            ->post("/verifikator/pendaftaran/{$kodeA}/tolak", ['alasan' => 'kk_tidak_terbaca'])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin);
        $this->get('/admin')->assertSee('/admin/pendaftaran?rute='.$this->idRute('Sampit').'&amp;status=ditolak', false);

        $this->get('/admin/pendaftaran?rute='.$this->idRute('Sampit').'&status=ditolak')
            ->assertSee('Pendaftar Sampit')
            ->assertSee("/admin/pendaftaran/{$kodeA}", false)
            ->assertDontSee('Pendaftar Buntok');
        $this->get('/admin/pendaftaran?rute='.$this->idRute('Buntok'))
            ->assertSee('Pendaftar Buntok')
            ->assertDontSee('Pendaftar Sampit');
        $this->get('/admin/pendaftaran?status=menunggu')
            ->assertSee('Pendaftar Buntok')
            ->assertDontSee('Pendaftar Sampit');
    }

    public function test_halaman_pendaftaran_admin_tertutup_untuk_peran_lain(): void
    {
        $kode = $this->kodeDari($this->daftar());

        foreach ([Peran::Verifikator, Peran::PetugasCheckin] as $peran) {
            $pengguna = User::factory()->peran($peran)->create();
            $this->actingAs($pengguna)->get('/admin/pendaftaran')->assertForbidden();
            $this->actingAs($pengguna)->get("/admin/pendaftaran/{$kode}")->assertForbidden();
        }
    }
}
