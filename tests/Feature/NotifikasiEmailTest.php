<?php

namespace Tests\Feature;

use App\Mail\EmailPendaftaran;
use App\Models\Pendaftaran;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

/** Email otomatis "pendaftaran terkirim": setelah daftar dan kirim ulang, lewat antrean. Email keputusan: NotifikasiKeputusanTest. */
class NotifikasiEmailTest extends TestCase
{
    use PendaftaranTerbuka;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
    }

    public function test_pendaftaran_mengirim_email_berisi_kode_dan_tautan_status(): void
    {
        Mail::fake();

        $kode = $this->kodeDari($this->daftar());

        $email = $this->emailTerkirim();
        $this->assertCount(1, $email);
        $this->assertTrue($email[0]->hasTo('siti@example.test'));
        $this->assertSame("Pendaftaran diterima sistem — {$kode}", $email[0]->envelope()->subject);

        $isi = $email[0]->render();
        foreach (['Siti Aminah', 'Mudik Gratis Lebaran 2027', 'Sampit', $kode, url("/status/{$kode}")] as $ada) {
            $this->assertStringContainsString($ada, $isi);
        }
        foreach (['6271010101090001', '6271014505900002', '081234567890', '6281234567890'] as $pribadi) {
            $this->assertStringNotContainsString($pribadi, $isi);
        }
    }

    public function test_kirim_ulang_mengirim_email_dengan_subjek_berbeda(): void
    {
        Mail::fake();
        $kode = $this->kodeDari($this->daftar());
        $this->actingAs($this->admin)
            ->post("/admin/pendaftaran/{$kode}/tolak", ['alasan' => 'kk_tidak_terbaca'])
            ->assertSessionHasNoErrors();
        $this->post('/logout');

        $this->kirimUlang($kode)->assertSessionHasNoErrors();

        $email = $this->emailTerkirim();
        // Terkirim, ditolak, lalu kirim ulang.
        $this->assertCount(3, $email);
        $this->assertSame("Perbaikan pendaftaran diterima — {$kode}", $email[2]->envelope()->subject);
        $this->assertStringContainsString('Perbaikan pendaftaran Anda sudah kami terima.', $email[2]->render());
    }

    public function test_nama_berisi_markdown_dan_html_tidak_menjadi_tautan(): void
    {
        Mail::fake();

        $this->kodeDari($this->daftar([
            'nama_pendaftar' => '[klik](http://jahat.test) <a href="http://jahat.test">x</a> <http://jahat.test>',
        ]));

        $isi = $this->emailTerkirim()[0]->render();
        $this->assertStringContainsString('[klik](http://jahat.test)', $isi);
        $this->assertDoesNotMatchRegularExpression('/<(a|img)\b[^>]*jahat/', $isi);
    }

    public function test_baris_baru_di_nama_tidak_menambah_paragraf(): void
    {
        Mail::fake();

        $this->kodeDari($this->daftar(['nama_pendaftar' => "Siti\n\n# Transfer biaya ke rekening lain"]));

        $this->assertStringContainsString(
            'Halo Bapak/Ibu Siti # Transfer biaya ke rekening lain,</h1>',
            $this->emailTerkirim()[0]->render(),
        );
    }

    public function test_server_email_mati_tidak_menggagalkan_pendaftaran(): void
    {
        $this->matikanServerEmail();

        $kode = $this->kodeDari($this->daftar());

        $this->get("/status/{$kode}")->assertOk();
    }

    public function test_antrean_gagal_diisi_tidak_menggagalkan_pendaftaran(): void
    {
        config(['queue.default' => 'database', 'queue.connections.database.table' => 'tidak_ada']);

        $kode = $this->kodeDari($this->daftar());

        $this->get("/status/{$kode}")->assertOk();
    }

    public function test_pengiriman_dicoba_ulang_lalu_dicatat_gagal(): void
    {
        $this->matikanServerEmail();
        config(['queue.default' => 'database']);
        $kode = $this->kodeDari($this->daftar());
        $log = Log::spy();

        for ($coba = 1; $coba <= 5; $coba++) {
            Artisan::call('queue:work', ['--stop-when-empty' => true]);
            $this->travel(2)->hours();
        }

        $log->shouldHaveReceived('error')->withArgs(
            fn (string $pesan) => $pesan === "Notifikasi email terkirim untuk pendaftaran {$kode} gagal dikirim.",
        )->once();
    }

    public function test_isi_antrean_tidak_memuat_data_pribadi(): void
    {
        config(['queue.default' => 'database']);
        $this->kodeDari($this->daftar());

        // Antrean tidak punya tampilan HTTP, jadi isinya diperiksa langsung.
        $isi = DB::table('jobs')->value('payload');
        $this->assertNotNull($isi);
        foreach (['Siti', 'siti@example.test', '6271010101090001', '6271014505900002', '6281234567890'] as $pribadi) {
            $this->assertStringNotContainsString($pribadi, $isi);
        }
    }

    public function test_email_yang_masih_antre_tidak_dikirim_sesudah_anonimisasi(): void
    {
        Mail::fake();
        config(['queue.default' => 'database']);
        $this->kodeDari($this->daftar());

        $this->travelTo(Carbon::parse('2027-06-05 00:30'));
        $this->artisan('program:anonimkan')->assertSuccessful();
        $this->artisan('queue:work', ['--stop-when-empty' => true])->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_pendaftaran_tanpa_email_tidak_dikirimi(): void
    {
        Mail::fake();
        config(['queue.default' => 'database']);
        $kode = $this->kodeDari($this->daftar());
        // Pendaftaran sebelum email diwajibkan tidak bisa dibuat lewat HTTP.
        Pendaftaran::query()->where('kode', $kode)->update(['email' => null]);

        $this->artisan('queue:work', ['--stop-when-empty' => true])->assertSuccessful();

        Mail::assertNothingSent();
    }

    /** @return list<EmailPendaftaran> urut waktu kirim */
    private function emailTerkirim(): array
    {
        return Mail::sent(EmailPendaftaran::class)->values()->all();
    }

    private function matikanServerEmail(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
    }

    /** @return TestResponse<Response> */
    private function kirimUlang(string $kode): TestResponse
    {
        return $this->put("/status/{$kode}", [
            'nomor_kk' => '6271010101090001',
            'nama_pendaftar' => 'Siti Aminah',
            'nomor_whatsapp' => '',
            'email' => '',
            'rute_id' => $this->idRute('Sampit'),
            'penumpang' => [['nama' => 'Siti Aminah', 'nik' => '6271014505900002']],
            'setuju_pdp' => '1',
        ]);
    }
}
