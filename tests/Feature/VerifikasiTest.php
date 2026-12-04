<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

class VerifikasiTest extends TestCase
{
    use PendaftaranTerbuka;

    private User $verifikator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
        $this->actingAs($this->admin)
            ->post($this->urlProgram('/bis'), ['rute_id' => $this->idRute('Buntok'), 'nomor' => 'B-01', 'kapasitas' => 30]);
        $this->post('/logout');
        $this->verifikator = User::factory()->peran(Peran::Verifikator)->create(['name' => 'Vera Verifikator']);
    }

    public function test_antrean_menampilkan_pendaftaran_menunggu_per_rute_dari_yang_paling_lama(): void
    {
        $this->daftar(['nomor_kk' => '6271010101090001', 'nama_pendaftar' => 'Pendaftar Pertama']);
        $this->travel(5)->minutes();
        $this->daftar(['nomor_kk' => '6271010101090002', 'nama_pendaftar' => 'Pendaftar Buntok', 'rute_id' => $this->idRute('Buntok')]);
        $this->travel(5)->minutes();
        $this->daftar(['nomor_kk' => '6271010101090003', 'nama_pendaftar' => 'Pendaftar Kedua']);

        $this->actingAs($this->verifikator);
        $antrean = $this->antreanVerifikator();

        $this->assertSame(['Pendaftar Pertama', 'Pendaftar Kedua'], array_column($antrean['Sampit']['antrean'], 'nama'));
        $this->assertSame(['Pendaftar Buntok'], array_column($antrean['Buntok']['antrean'], 'nama'));
        $this->assertSame([40, 30], [$antrean['Sampit']['sisaKuota'], $antrean['Buntok']['sisaKuota']]);
        $this->assertSame(1, $antrean['Sampit']['antrean'][0]['jumlahPenumpang']);
    }

    public function test_beranda_verifikator_meringkas_antrean_per_rute(): void
    {
        $this->travelTo(now()->startOfMinute());
        $this->daftar(['nomor_kk' => '6271010101090001']);
        $terlama = now()->translatedFormat('j M H.i');
        $this->travel(5)->minutes();
        $this->daftar(['nomor_kk' => '6271010101090002']);

        $this->actingAs($this->verifikator);
        $ringkasan = $this->antreanVerifikator();

        $this->assertSame([2, $terlama], [$ringkasan['Sampit']['menunggu'], $ringkasan['Sampit']['terlama']]);
        $this->assertSame([0, null], [$ringkasan['Buntok']['menunggu'], $ringkasan['Buntok']['terlama']]);
    }

    public function test_antrean_rute_dibagi_per_50_dengan_nomor_berlanjut(): void
    {
        for ($i = 1; $i <= 51; $i++) {
            $this->daftar(['nomor_kk' => sprintf('62710101010%05d', $i), 'nama_pendaftar' => "Pendaftar {$i}"]);
            $this->travel(1)->minutes();
        }

        $this->actingAs($this->verifikator);
        $pertama = $this->antreanRute($this->idRute('Sampit'));
        $kedua = $this->antreanRute($this->idRute('Sampit'), 2);

        $this->assertSame(51, $pertama['menunggu']);
        $this->assertSame(range(1, 50), array_column($pertama['antrean'], 'nomor'));
        $this->assertSame(['Pendaftar 51'], array_column($kedua['antrean'], 'nama'));
        $this->assertSame([51], array_column($kedua['antrean'], 'nomor'));
        $this->assertSame(2, $kedua['halaman']['terakhir']);
    }

    public function test_antrean_rute_yang_tidak_dilayani_tidak_ditemukan(): void
    {
        $this->actingAs($this->verifikator)->get('/verifikator/rute/999999')->assertNotFound();
    }

    public function test_antrean_tidak_memuat_nomor_pribadi(): void
    {
        $this->daftar();

        $this->actingAs($this->verifikator);

        foreach (['/verifikator', '/verifikator/rute/'.$this->idRute('Sampit')] as $url) {
            $this->assertTanpaDataPribadi($this->get($url)->assertOk(), '6271010101090001', '6271014505900002', '6281234567890', '081234567890');
        }
    }

    public function test_detail_menampilkan_data_pendaftaran_di_samping_file_kk(): void
    {
        $kode = $this->kodeDari($this->daftar());

        $this->actingAs($this->verifikator);
        $halaman = $this->detailVerifikator($kode);

        // Verifikator mencocokkan dengan file KK, jadi nomornya tidak disamarkan.
        $this->assertSame('6271010101090001', $halaman['pendaftaran']['nomorKk']);
        $this->assertSame('Siti Aminah', $halaman['pendaftaran']['nama']);
        $this->assertSame("/kk/{$kode}", $halaman['fileKk']);
        $this->assertSame(['6271014505900002'], array_column($halaman['penumpang'], 'nik'));
        $this->assertSame([36], array_column($halaman['penumpang'], 'usia'));
    }

    public function test_file_kk_bisa_dibuka_verifikator_dan_admin_sesuai_isi_aslinya(): void
    {
        $fileKk = UploadedFile::fake()->image('kk.png', 20, 20);
        $isiAsli = (string) file_get_contents($fileKk->getPathname());
        $kode = $this->kodeDari($this->daftar(['file_kk' => $fileKk]));

        foreach ([$this->verifikator, $this->admin] as $pengguna) {
            $respons = $this->actingAs($pengguna)->get("/kk/{$kode}")->assertOk();
            $this->assertSame($isiAsli, $respons->getContent());
            $respons->assertHeader('Content-Type', 'image/png');
            $respons->assertHeader('X-Content-Type-Options', 'nosniff');
            $respons->assertHeader('Content-Security-Policy', 'sandbox');
            $respons->assertHeader('Content-Disposition', 'inline; filename="kk-'.$kode.'.png"');
            $this->assertStringContainsString('no-store', (string) $respons->headers->get('Cache-Control'));
            $this->post('/logout');
        }
    }

    public function test_file_kk_ditolak_untuk_petugas_checkin_dan_pengunjung(): void
    {
        $kode = $this->kodeDari($this->daftar());

        $this->get("/kk/{$kode}")->assertRedirect('/login');
        $this->actingAs(User::factory()->peran(Peran::PetugasCheckin)->create())
            ->get("/kk/{$kode}")->assertForbidden();
    }

    public function test_halaman_verifikasi_tertutup_untuk_admin_dan_petugas(): void
    {
        $kode = $this->kodeDari($this->daftar());

        $this->actingAs($this->admin)->get("/verifikator/pendaftaran/{$kode}")->assertForbidden();
        $this->actingAs(User::factory()->peran(Peran::PetugasCheckin)->create())
            ->get("/verifikator/pendaftaran/{$kode}")->assertForbidden();
    }

    public function test_verifikator_menerima_pendaftaran(): void
    {
        $kode = $this->kodeDari($this->daftar());

        $this->actingAs($this->verifikator)->post("/verifikator/pendaftaran/{$kode}/terima")
            ->assertRedirect('/verifikator/rute/'.$this->idRute('Sampit'))
            ->assertSessionHasNoErrors();

        $this->assertSame([], $this->antreanVerifikator()['Sampit']['antrean']);
        $this->post('/logout');
        $this->assertStatusPendaftaran($kode, 'Diterima');
        $this->assertKuota('Sampit', 39);
    }

    public function test_verifikator_menolak_dengan_alasan_standar_dan_teks_bebas(): void
    {
        $kode = $this->kodeDari($this->daftar());

        $this->actingAs($this->verifikator)->post("/verifikator/pendaftaran/{$kode}/tolak", [
            'alasan' => 'kk_tidak_terbaca',
            'catatan' => 'Foto KK terpotong di bagian bawah.',
        ])->assertRedirect('/verifikator/rute/'.$this->idRute('Sampit'))->assertSessionHasNoErrors();
        $this->post('/logout');

        $this->assertStatusPendaftaran($kode, 'Ditolak');
        $alasan = $this->halamanStatus($kode)['alasanPenolakan'];
        $this->assertStringContainsString('File KK tidak terbaca atau buram', $alasan);
        $this->assertStringContainsString('Foto KK terpotong di bagian bawah.', $alasan);
    }

    public function test_pendaftaran_ditolak_keluar_dari_hitungan_menunggu(): void
    {
        $kode = $this->kodeDari($this->daftar());
        $this->assertKuota('Sampit', 40, 1);

        $this->actingAs($this->verifikator)->post("/verifikator/pendaftaran/{$kode}/tolak", ['alasan' => 'data_tidak_sesuai_kk']);
        $this->post('/logout');

        $this->assertKuota('Sampit', 40);
        $this->assertTidakAdaYangMenunggu();
    }

    public function test_penolakan_tanpa_alasan_ditolak(): void
    {
        $kode = $this->kodeDari($this->daftar());

        $this->actingAs($this->verifikator)
            ->post("/verifikator/pendaftaran/{$kode}/tolak", ['catatan' => 'Tidak jelas.'])
            ->assertSessionHasErrors(['alasan' => 'Pilih alasan penolakan.']);
        $this->actingAs($this->verifikator)
            ->post("/verifikator/pendaftaran/{$kode}/tolak", ['alasan' => 'asal-asalan'])
            ->assertSessionHasErrors('alasan');
        $this->actingAs($this->verifikator)
            ->post("/verifikator/pendaftaran/{$kode}/tolak", ['alasan' => 'lainnya', 'catatan' => ' '])
            ->assertSessionHasErrors(['catatan' => 'Tuliskan alasannya kalau memilih Lainnya.']);
        $this->post('/logout');

        $this->assertStatusPendaftaran($kode, 'Menunggu verifikasi');
    }

    public function test_formulir_tolak_menampilkan_pilihan_alasan_standar(): void
    {
        $kode = $this->kodeDari($this->daftar());

        $this->actingAs($this->verifikator);
        $halaman = $this->detailVerifikator($kode);

        $label = array_column($halaman['pilihanAlasan'], 'label', 'nilai');
        $this->assertSame('File KK tidak terbaca atau buram', $label['kk_tidak_terbaca']);
        $this->assertSame('Nama atau NIK penumpang tidak sesuai KK', $label['data_tidak_sesuai_kk']);
        $this->assertSame('Lainnya', $label['lainnya']);
        $this->assertTrue($halaman['pendaftaran']['menunggu']);
        $this->assertSame($this->idRute('Sampit'), $halaman['pendaftaran']['ruteId']);
    }

    public function test_keputusan_atas_pendaftaran_yang_sudah_diputuskan_verifikator_lain_ditolak(): void
    {
        $kode = $this->kodeDari($this->daftar());
        $verifikatorLain = User::factory()->peran(Peran::Verifikator)->create();

        $this->actingAs($verifikatorLain)->post("/verifikator/pendaftaran/{$kode}/terima")->assertSessionHasNoErrors();

        $this->actingAs($this->verifikator)
            ->post("/verifikator/pendaftaran/{$kode}/tolak", ['alasan' => 'kk_tidak_terbaca'])
            ->assertSessionHasErrors(['pendaftaran' => 'Status pendaftaran ini sudah berubah menjadi Diterima. Muat ulang halaman sebelum memutuskan.']);
        $this->actingAs($this->verifikator)
            ->post("/verifikator/pendaftaran/{$kode}/terima")
            ->assertSessionHasErrors('pendaftaran');
        $this->post('/logout');

        $this->assertStatusPendaftaran($kode, 'Diterima');
    }
}
