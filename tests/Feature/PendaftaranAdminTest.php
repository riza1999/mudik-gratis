<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Tests\Concerns\HalamanAdmin;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

class PendaftaranAdminTest extends TestCase
{
    use HalamanAdmin, PendaftaranTerbuka;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
    }

    public function test_detail_pendaftaran_punya_tautan_wa_me_dengan_nomor_62(): void
    {
        $kode = $this->kodeDari($this->daftar(['nomor_whatsapp' => '0812-3456-7890']));

        $this->actingAs($this->admin);
        $detail = $this->detailAdmin($kode);

        $this->assertSame('Siti Aminah', $detail['pendaftaran']['nama']);
        $this->assertSame('081234567890', $detail['pendaftaran']['whatsapp']);
        $this->assertSame('https://wa.me/6281234567890', $detail['tautanWhatsapp']);
        $this->assertSame("/kk/{$kode}", $detail['fileKk']);
        $this->assertNull($detail['arsip']);
    }

    // Pratinjau di halaman detail memuat /kk/{kode}; pencatatan terjadi di sana, bukan di data halaman.
    public function test_log_buka_file_kk_dicatat_saat_file_dimuat_bukan_dari_data_detail(): void
    {
        $kode = $this->kodeDari($this->daftar());

        $this->actingAs($this->admin);
        $this->detailAdmin($kode);

        $this->assertSame([], $this->logAdmin('?aksi=buka_file_kk'));

        $this->get("/kk/{$kode}")->assertOk();

        $this->assertCount(1, $this->logAdmin('?aksi=buka_file_kk'));
    }

    public function test_tautan_wa_me_tidak_membawa_pesan_selama_menunggu(): void
    {
        $kode = $this->kodeDari($this->daftar(['nomor_whatsapp' => '+62 812 3456 7890']));

        $this->actingAs($this->admin);

        $this->assertSame('https://wa.me/6281234567890', $this->detailAdmin($kode)['tautanWhatsapp']);
    }

    public function test_halaman_pendaftaran_hanya_menerima_kolom_yang_ditampilkan(): void
    {
        $kode = $this->kodeDari($this->daftar());
        $this->actingAs($this->admin);

        $baris = $this->halamanAdmin('/admin/pendaftaran', 'admin/pendaftaran-daftar')['daftar'][0];
        $this->assertSame(['kode', 'nama', 'rute', 'jumlahPenumpang', 'status', 'terdaftar'], array_keys($baris));
        $this->assertTanpaDataPribadi($this->get('/admin/pendaftaran'), '6271010101090001', '6271014505900002', '81234567890');

        $detail = $this->detailAdmin($kode);
        $this->assertSame(['kode', 'nama', 'status', 'menunggu', 'usiaBisaDikoreksi', 'sisaKuota', 'versi', 'bisaDicabut', 'alasanPenolakan', 'rute', 'nomorKk', 'whatsapp', 'email', 'diajukan'], array_keys($detail['pendaftaran']));
        $this->assertSame(['id', 'nama', 'nik', 'usia', 'balita', 'usiaNik'], array_keys($detail['penumpang'][0]));
        $this->assertSame(
            ['id', 'nama', 'pendaftar', 'status', 'kursiTerpakai', 'kuota', 'sisaKuota', 'ditutup'],
            array_keys($this->dashboardAdmin()['daftarRute'][0]),
        );
        $this->assertTanpaDataPribadi($this->get('/admin'), 'Siti Aminah', '6271010101090001', '6271014505900002', '81234567890');
    }

    public function test_daftar_pendaftaran_dibagi_per_halaman_dengan_saringan_tetap_terbawa(): void
    {
        for ($i = 1; $i <= 51; $i++) {
            $this->daftar(['nomor_kk' => sprintf('62710101010%05d', $i), 'nama_pendaftar' => "Pendaftar {$i}"])->assertSessionHasNoErrors();
            $this->travel(2)->minutes(); // lewati batas pengiriman per menit
        }
        $this->actingAs($this->admin);

        $pertama = $this->halamanAdmin('/admin/pendaftaran?status=menunggu', 'admin/pendaftaran-daftar');
        $this->assertCount(50, $pertama['daftar']);
        $this->assertSame(1, $pertama['halaman']['kini']);
        $this->assertSame(2, $pertama['halaman']['terakhir']);
        $this->assertNull($pertama['halaman']['sebelumnya']);
        $this->assertStringContainsString('status=menunggu', $pertama['halaman']['berikutnya']);
        $this->assertSame(['Pendaftar 51'], $this->daftarPendaftaranAdmin('?status=menunggu&page=2'));
    }

    public function test_daftar_pendaftaran_bisa_disaring_dari_dashboard_menurut_rute_dan_status(): void
    {
        $this->actingAs($this->admin)
            ->post($this->urlProgram('/bis'), ['rute_id' => $this->idRute('Buntok'), 'nomor' => 'B-01', 'kapasitas' => 30]);
        $this->post('/logout');
        $kodeA = $this->kodeDari($this->daftar(['nomor_kk' => '6271010101090001', 'nama_pendaftar' => 'Pendaftar Sampit']));
        $this->daftar(['nomor_kk' => '6271010101090002', 'nama_pendaftar' => 'Pendaftar Buntok', 'rute_id' => $this->idRute('Buntok')]);
        $this->actingAs(User::factory()->peran(Peran::Verifikator)->create())
            ->post("/verifikator/pendaftaran/{$kodeA}/tolak", ['alasan' => 'kk_tidak_terbaca'])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin);
        $sampit = $this->idRute('Sampit');
        $buntok = $this->idRute('Buntok');

        $halaman = $this->halamanAdmin("/admin/pendaftaran?rute={$sampit}&status=ditolak", 'admin/pendaftaran-daftar');
        $this->assertSame(['rute' => $sampit, 'status' => 'ditolak', 'urut' => 'terlama', 'cari' => ''], $halaman['saringan']);
        $this->assertSame([$kodeA], array_column($halaman['daftar'], 'kode'));
        $this->assertSame(['Pendaftar Buntok'], $this->daftarPendaftaranAdmin("?rute={$buntok}"));
        $this->assertSame(['Pendaftar Buntok'], $this->daftarPendaftaranAdmin('?status=menunggu'));
    }

    public function test_daftar_pendaftaran_menampilkan_waktu_daftar_dan_bisa_diurutkan(): void
    {
        $this->daftar(['nomor_kk' => '6271010101090001', 'nama_pendaftar' => 'Pertama']);
        $this->travel(1)->days();
        $this->daftar(['nomor_kk' => '6271010101090002', 'nama_pendaftar' => 'Kedua']);
        $this->actingAs($this->admin);

        $halaman = $this->halamanAdmin('/admin/pendaftaran?urut=terbaru', 'admin/pendaftaran-daftar');
        $this->assertSame('terbaru', $halaman['saringan']['urut']);
        $this->assertSame(['Kedua', 'Pertama'], array_column($halaman['daftar'], 'nama'));
        $this->assertSame(now()->translatedFormat('j M Y H.i'), $halaman['daftar'][0]['terdaftar']);
        $this->assertSame(['Pertama', 'Kedua'], $this->daftarPendaftaranAdmin());
        $this->assertSame(['Pertama', 'Kedua'], $this->daftarPendaftaranAdmin('?urut=ngawur'));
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
