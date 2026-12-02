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
            ->post('/admin/bis', ['rute_id' => $this->idRute('Buntok'), 'nomor' => 'B-01', 'kapasitas' => 30]);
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

        $this->actingAs($this->verifikator)->get('/verifikator')
            ->assertOk()
            ->assertSeeInOrder(['Sampit', 'Pendaftar Pertama', 'Pendaftar Kedua', 'Buntok', 'Pendaftar Buntok']);
    }

    public function test_detail_menampilkan_data_pendaftaran_di_samping_file_kk(): void
    {
        $kode = $this->kodeDari($this->daftar());

        $this->actingAs($this->verifikator)->get("/verifikator/pendaftaran/{$kode}")
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertSee('6271010101090001')
            ->assertSee('6271014505900002')
            ->assertSee('36 tahun')
            ->assertSee("/kk/{$kode}", false);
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
            ->assertRedirect('/verifikator')
            ->assertSessionHasNoErrors();

        $this->get('/verifikator')->assertDontSee("/verifikator/pendaftaran/{$kode}", false);
        $this->post('/logout');
        $this->get("/status/{$kode}")->assertSee('Diterima')->assertDontSee('Menunggu verifikasi');
        $this->get('/')->assertSeeInOrder(['Sampit', '39 kursi']);
    }

    public function test_verifikator_menolak_dengan_alasan_standar_dan_teks_bebas(): void
    {
        $kode = $this->kodeDari($this->daftar());

        $this->actingAs($this->verifikator)->post("/verifikator/pendaftaran/{$kode}/tolak", [
            'alasan' => 'kk_tidak_terbaca',
            'catatan' => 'Foto KK terpotong di bagian bawah.',
        ])->assertRedirect('/verifikator')->assertSessionHasNoErrors();
        $this->post('/logout');

        $this->get("/status/{$kode}")
            ->assertSee('Ditolak')
            ->assertSee('File KK tidak terbaca atau buram')
            ->assertSee('Foto KK terpotong di bagian bawah.');
    }

    public function test_pendaftaran_ditolak_keluar_dari_hitungan_menunggu(): void
    {
        $kode = $this->kodeDari($this->daftar());
        $this->get('/')->assertSeeInOrder(['Sampit', '40 kursi kosong, 1 orang menunggu verifikasi']);

        $this->actingAs($this->verifikator)->post("/verifikator/pendaftaran/{$kode}/tolak", ['alasan' => 'data_tidak_sesuai_kk']);
        $this->post('/logout');

        $this->get('/')->assertSeeInOrder(['Sampit', '40 kursi kosong'])->assertDontSee('menunggu verifikasi');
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

        $this->get("/status/{$kode}")->assertSee('Menunggu verifikasi');
    }

    public function test_formulir_tolak_menampilkan_pilihan_alasan_standar(): void
    {
        $kode = $this->kodeDari($this->daftar());

        $this->actingAs($this->verifikator)->get("/verifikator/pendaftaran/{$kode}")
            ->assertSee('File KK tidak terbaca atau buram')
            ->assertSee('Nama atau NIK penumpang tidak sesuai KK')
            ->assertSee('Lainnya')
            ->assertSee('Terima');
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

        $this->get("/status/{$kode}")->assertSee('Diterima')->assertDontSee('Ditolak');
    }
}
