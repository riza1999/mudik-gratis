<?php

namespace Tests\Feature;

use App\Mail\EmailPendaftaran;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\PembagianSampit;
use Tests\TestCase;

/** Email keputusan: diterima, ditolak, dan penerimaan dicabut. */
class NotifikasiKeputusanTest extends TestCase
{
    use PembagianSampit;

    private const GRUP = 'https://chat.whatsapp.com/AbCdEfGhIjK';

    private const AJAKAN = 'mengirim ulang sebelum';

    private const TIDAK_BISA = 'tidak bisa dikirim ulang';

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPembagianSampit();
        Mail::fake();
    }

    public function test_diterima_memuat_tanggal_jumlah_penumpang_dan_grup_whatsapp(): void
    {
        $this->actingAs($this->admin)
            ->put($this->urlProgram("/rute/{$this->idRute('Sampit')}/grup-whatsapp"), ['link' => self::GRUP])
            ->assertSessionHasNoErrors();
        $this->post('/logout');
        $kode = $this->daftarKeluarga('Keluarga A', 2, 1);

        $this->terima($kode);

        [$email] = $this->emailSetelahDaftar();
        $this->assertTrue($email->hasTo('siti@example.test'));
        $this->assertSame("Pendaftaran Anda diterima — {$kode}", $email->envelope()->subject);
        $isi = $email->render();
        $tanggal = $email->pendaftaran->program->tanggal_berangkat->translatedFormat('j F Y');
        foreach (['Keluarga A', 'Sampit', $kode, url("/status/{$kode}"), $tanggal, '3 orang', self::GRUP] as $ada) {
            $this->assertStringContainsString($ada, $isi);
        }
        $this->assertStringNotContainsString('627101', $isi);
    }

    public function test_diterima_tanpa_link_grup_kalau_belum_diisi(): void
    {
        $this->terima($this->daftarKeluarga('Keluarga A', 1));

        $this->assertStringNotContainsString('WhatsApp', $this->emailSetelahDaftar()[0]->render());
    }

    public function test_ditolak_memuat_alasan_dan_ajakan_kirim_ulang_dengan_batas_waktu(): void
    {
        $kode = $this->daftarKeluarga('Keluarga A', 1);

        $this->tolakKeluarga($kode, 'Lihat [di sini](http://jahat.test)')->assertSessionHasNoErrors();

        [$email] = $this->emailSetelahDaftar();
        $this->assertSame("Pendaftaran belum dapat diterima — {$kode}", $email->envelope()->subject);
        $isi = $email->render();
        $batas = $email->pendaftaran->program->tutup_pada->translatedFormat('j F Y H.i').' WIB';
        foreach (['File KK tidak terbaca atau buram. Lihat [di sini](http://jahat.test)', self::AJAKAN." {$batas}", url("/status/{$kode}")] as $ada) {
            $this->assertStringContainsString($ada, $isi);
        }
        $this->assertDoesNotMatchRegularExpression('/<a\b[^>]*jahat/', $isi);
    }

    public function test_ditolak_saat_rutenya_ditutup_mengajak_pindah_rute(): void
    {
        $kode = $this->daftarKeluarga('Keluarga A', 1);
        $this->actingAs($this->admin)->post($this->urlProgram("/rute/{$this->idRute('Sampit')}/tutup"))->assertSessionHasNoErrors();

        $this->tolakKeluarga($kode)->assertSessionHasNoErrors();

        $isi = $this->emailSetelahDaftar()[0]->render();
        $this->assertStringContainsString('Pendaftaran rute Sampit sudah ditutup. Anda bisa memilih rute lain', $isi);
    }

    public function test_ditolak_sesudah_pendaftaran_ditutup_tanpa_ajakan(): void
    {
        $kode = $this->daftarKeluarga('Keluarga A', 1);
        $this->tutupPendaftaran();

        $this->tolakKeluarga($kode)->assertSessionHasNoErrors();

        $isi = $this->emailSetelahDaftar()[0]->render();
        $this->assertStringContainsString(self::TIDAK_BISA, $isi);
        $this->assertStringNotContainsString(self::AJAKAN, $isi);
    }

    public function test_semua_rute_ditutup_tanpa_ajakan_dan_tanpa_menyebut_pendaftaran_ditutup(): void
    {
        $kode = $this->daftarKeluarga('Keluarga A', 1);
        $this->actingAs($this->admin);
        foreach (['Sampit', 'Pangkalan Bun', 'Buntok', 'Kuala Kurun'] as $rute) {
            $this->post($this->urlProgram("/rute/{$this->idRute($rute)}/tutup"))->assertSessionHasNoErrors();
        }

        $this->tolakKeluarga($kode)->assertSessionHasNoErrors();

        $isi = $this->emailSetelahDaftar()[0]->render();
        $this->assertStringContainsString(self::TIDAK_BISA, $isi);
        $this->assertStringNotContainsString(self::AJAKAN, $isi);
        $this->assertStringNotContainsString('sudah ditutup', $isi);
    }

    public function test_keterangan_pencabutan_tidak_menjadi_judul(): void
    {
        $kode = $this->keluargaDiterima();

        $this->actingAs($this->admin)
            ->post("/admin/pendaftaran/{$kode}/cabut", ['alasan' => 'tidak_jadi_berangkat', 'catatan' => '# Bayar di loket'])
            ->assertSessionHasNoErrors();

        $isi = $this->emailSetelahDaftar()[1]->render();
        $this->assertStringContainsString('# Bayar di loket', $isi);
    }

    public function test_dicabut_memuat_alasan_sebagai_jenis_tersendiri(): void
    {
        $kode = $this->keluargaDiterima();

        $this->cabut($kode, 'data_tidak_sesuai_kk')->assertSessionHasNoErrors();

        $email = $this->emailSetelahDaftar()[1];
        $this->assertSame("Penerimaan pendaftaran dicabut — {$kode}", $email->envelope()->subject);
        $isi = $email->render();
        foreach (['DICABUT', 'Nama atau NIK penumpang tidak sesuai KK.', self::AJAKAN, url("/status/{$kode}")] as $ada) {
            $this->assertStringContainsString($ada, $isi);
        }
    }

    public function test_dicabut_karena_tidak_jadi_berangkat_berupa_konfirmasi_tanpa_maaf(): void
    {
        $kode = $this->keluargaDiterima();

        $this->cabut($kode, 'tidak_jadi_berangkat')->assertSessionHasNoErrors();

        $email = $this->emailSetelahDaftar()[1];
        $this->assertSame("Konfirmasi tidak jadi berangkat — {$kode}", $email->envelope()->subject);
        $isi = $email->render();
        $this->assertStringContainsString('Sesuai permintaan Anda', $isi);
        $this->assertStringContainsString(self::AJAKAN, $isi);
        $this->assertStringNotContainsStringIgnoringCase('maaf', $isi);
    }

    public function test_dicabut_sesudah_pendaftaran_ditutup_tanpa_ajakan(): void
    {
        $kode = $this->keluargaDiterima();
        $this->tutupPendaftaran();

        $this->cabut($kode, 'pendaftaran_ganda')->assertSessionHasNoErrors();

        $isi = $this->emailSetelahDaftar()[1]->render();
        $this->assertStringContainsString(self::TIDAK_BISA, $isi);
        $this->assertStringNotContainsString(self::AJAKAN, $isi);
    }

    public function test_keputusan_yang_gagal_tidak_mengirim_apa_pun(): void
    {
        // Sampit hanya 9 kursi: keluarga kedua tidak muat.
        $pertama = $this->daftarKeluarga('Keluarga A', 5);
        $kode = $this->daftarKeluarga('Keluarga B', 5);
        $this->terima($pertama);

        $this->actingAs($this->verifikator)->post("/verifikator/pendaftaran/{$kode}/terima")->assertSessionHasErrors('pendaftaran');
        $this->cabut($kode, 'pendaftaran_ganda')->assertSessionHasErrors('pendaftaran');
        $this->tolakKeluarga($kode)->assertSessionHasNoErrors();
        $this->tolakKeluarga($kode)->assertSessionHasErrors('pendaftaran');

        // Terkirim A, diterima A, terkirim B, ditolak B.
        Mail::assertSentCount(4);
    }

    public function test_email_yang_tidak_cocok_lagi_dengan_status_terbaru_dilewati(): void
    {
        config(['queue.default' => 'database']);
        $kode = $this->keluargaDiterima();
        $this->cabut($kode, 'pendaftaran_ganda')->assertSessionHasNoErrors();

        $this->artisan('queue:work', ['--stop-when-empty' => true])->assertSuccessful();

        // Terkirim dan diterima sudah basi.
        Mail::assertSentCount(1);
        $this->assertSame("Penerimaan pendaftaran dicabut — {$kode}", Mail::sent(EmailPendaftaran::class)[0]->envelope()->subject);
    }

    public function test_penolakan_lama_dilewati_sesudah_kirim_ulang_dan_ditolak_lagi(): void
    {
        config(['queue.default' => 'database']);
        $kode = $this->daftarKeluarga('Keluarga A', 1);
        $this->tolakKeluarga($kode)->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->travel(1)->minutes();
        $this->put("/status/{$kode}", [
            'nomor_kk' => '6271010101090001',
            'nama_pendaftar' => 'Keluarga A',
            'nomor_whatsapp' => '',
            'email' => '',
            'rute_id' => $this->idRute('Sampit'),
            'penumpang' => [['nama' => 'Keluarga A', 'nik' => '6271011505850001']],
            'setuju_pdp' => '1',
        ])->assertSessionHasNoErrors();
        $this->tolakKeluarga($kode)->assertSessionHasNoErrors();

        $this->artisan('queue:work', ['--stop-when-empty' => true])->assertSuccessful();

        Mail::assertSentCount(1);
    }

    private function keluargaDiterima(): string
    {
        $kode = $this->daftarKeluarga('Keluarga A', 1);
        $this->terima($kode);

        return $kode;
    }

    /** @return TestResponse<Response> */
    private function tolakKeluarga(string $kode, ?string $catatan = null): TestResponse
    {
        return $this->actingAs($this->verifikator)
            ->post("/verifikator/pendaftaran/{$kode}/tolak", ['alasan' => 'kk_tidak_terbaca', 'catatan' => $catatan]);
    }

    /** @return TestResponse<Response> */
    private function cabut(string $kode, string $alasan): TestResponse
    {
        return $this->actingAs($this->admin)->post("/admin/pendaftaran/{$kode}/cabut", ['alasan' => $alasan]);
    }

    /** @return list<EmailPendaftaran> tanpa email "terkirim", urut waktu kirim */
    private function emailSetelahDaftar(): array
    {
        return Mail::sent(EmailPendaftaran::class, fn (EmailPendaftaran $e) => $e->jenis->value !== 'terkirim')->values()->all();
    }
}
