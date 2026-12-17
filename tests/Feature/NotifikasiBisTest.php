<?php

namespace Tests\Feature;

use App\Enums\JenisNotifikasi;
use App\Mail\EmailPendaftaran;
use App\Models\Pendaftaran;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\PembagianSampit;
use Tests\TestCase;

/** Email nomor bis saat Umumkan. Rute Sampit: S-01 (5 kursi) dan S-02 (4 kursi). */
class NotifikasiBisTest extends TestCase
{
    use PembagianSampit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPembagianSampit();
        Mail::fake();
    }

    public function test_setiap_keluarga_diterima_menerima_nomor_bisnya_sendiri(): void
    {
        $a = $this->keluargaDiterima('Keluarga A', 4, 'a@example.test');
        $b = $this->keluargaDiterima('Keluarga B', 3, 'b@example.test');
        $this->susunDanTutup();

        $this->umumkan()->assertSessionHasNoErrors();

        $email = $this->emailBis();
        $this->assertCount(2, $email);
        foreach ([[$a, 'a@example.test', 'S-01', 4], [$b, 'b@example.test', 'S-02', 3]] as [$kode, $alamat, $bis, $orang]) {
            $milik = collect($email)->sole(fn (EmailPendaftaran $e) => $e->hasTo($alamat));
            $this->assertSame("Nomor bis Anda {$bis} — {$kode}", $milik->envelope()->subject);
            $isi = $milik->render();
            $tanggal = $milik->pendaftaran->program->tanggal_berangkat->translatedFormat('j F Y');
            foreach (["Keluarga {$alamat[0]}", 'Sampit', $kode, url("/status/{$kode}"), $tanggal, "{$orang} orang", $bis] as $ada) {
                $this->assertStringContainsStringIgnoringCase($ada, $isi);
            }
            $this->assertStringNotContainsString('627101', $isi);
        }
    }

    public function test_rute_lain_dan_pendaftaran_ditolak_tidak_dikirimi(): void
    {
        $this->actingAs($this->admin)
            ->post($this->urlProgram('/bis'), ['rute_id' => $this->idRute('Buntok'), 'nomor' => 'B-01', 'kapasitas' => 10])
            ->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->keluargaDiterima('Keluarga A', 1, 'a@example.test');
        $this->keluargaDiterima('Keluarga B', 1, 'b@example.test', 'Buntok');
        $ditolak = $this->daftarKeluarga('Keluarga C', 1);
        $this->actingAs($this->verifikator)
            ->post("/verifikator/pendaftaran/{$ditolak}/tolak", ['alasan' => 'kk_tidak_terbaca'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post($this->urlRute('Buntok'))->assertSessionHasNoErrors();
        $this->susunDanTutup();

        $this->umumkan()->assertSessionHasNoErrors();

        [$email] = $this->emailBis();
        $this->assertCount(1, $this->emailBis());
        $this->assertTrue($email->hasTo('a@example.test'));
    }

    public function test_pendaftaran_tanpa_email_dilewati_tanpa_menahan_yang_lain(): void
    {
        $tanpa = $this->keluargaDiterima('Keluarga A', 4, 'a@example.test');
        $this->keluargaDiterima('Keluarga B', 3, 'b@example.test');
        // Pendaftaran lama dari sebelum email wajib: tidak bisa dibuat lewat HTTP.
        Pendaftaran::where('kode', $tanpa)->update(['email' => null]);
        $this->susunDanTutup();

        $this->umumkan()->assertSessionHasNoErrors();

        $this->assertCount(1, $this->emailBis());
        $this->assertTrue($this->emailBis()[0]->hasTo('b@example.test'));
    }

    public function test_umumkan_yang_ditolak_tidak_mengirim_apa_pun(): void
    {
        $this->keluargaDiterima('Keluarga A', 1, 'a@example.test');
        $this->actingAs($this->admin)->post($this->urlRute())->assertSessionHasNoErrors();

        // Pendaftaran belum ditutup.
        $this->umumkan()->assertSessionHasErrors();

        $this->assertSame([], $this->emailBis());
    }

    public function test_umumkan_ulang_tidak_mengirim_dua_kali(): void
    {
        $this->keluargaDiterima('Keluarga A', 1, 'a@example.test');
        $this->susunDanTutup();
        $this->umumkan()->assertSessionHasNoErrors();

        $this->umumkan()->assertSessionHasErrors();

        $this->assertCount(1, $this->emailBis());
    }

    public function test_kegagalan_email_tidak_menggagalkan_pengumuman(): void
    {
        $kode = $this->keluargaDiterima('Keluarga A', 1, 'a@example.test');
        $this->susunDanTutup();
        config(['queue.default' => 'database', 'queue.connections.database.table' => 'tidak_ada']);

        $this->umumkan()->assertSessionHasNoErrors();

        $this->get("/status/{$kode}")->assertInertia(fn ($halaman) => $halaman->where('bis.nomor', 'S-01'));
    }

    public function test_dilewati_kalau_penerimaan_dicabut_sebelum_terkirim(): void
    {
        config(['queue.default' => 'database']);
        $kode = $this->keluargaDiterima('Keluarga A', 1, 'a@example.test');
        $this->susunDanTutup();
        $this->umumkan()->assertSessionHasNoErrors();
        $this->post("/admin/pendaftaran/{$kode}/cabut", ['alasan' => 'pendaftaran_ganda'])->assertSessionHasNoErrors();

        $this->artisan('queue:work', ['--stop-when-empty' => true])->assertSuccessful();

        $this->assertSame([], $this->emailBis());
        Mail::assertSentCount(1);
    }

    public function test_dilewati_kalau_program_diarsipkan_sebelum_terkirim(): void
    {
        config(['queue.default' => 'database']);
        $this->keluargaDiterima('Keluarga A', 1, 'a@example.test');
        $this->susunDanTutup();
        $this->umumkan()->assertSessionHasNoErrors();
        $this->post($this->urlProgram('/arsip'))->assertRedirect()->assertSessionHasNoErrors();

        $this->artisan('queue:work', ['--stop-when-empty' => true])->assertSuccessful();

        $this->assertSame([], $this->emailBis());
    }

    private function keluargaDiterima(string $nama, int $dewasa, string $email, string $rute = 'Sampit'): string
    {
        $kode = $this->daftarKeluarga($nama, $dewasa, 0, $rute);
        Pendaftaran::where('kode', $kode)->update(['email' => $email]);
        $this->terima($kode);

        return $kode;
    }

    /** Membuat draf Sampit lalu menutup pendaftaran; sesudahnya tetap login sebagai admin. */
    private function susunDanTutup(): void
    {
        $this->actingAs($this->admin)->post($this->urlRute())->assertSessionHasNoErrors();
        $this->tutupPendaftaran();
    }

    /** @return TestResponse<Response> */
    private function umumkan(): TestResponse
    {
        return $this->post($this->urlRute().'/umumkan');
    }

    /** @return list<EmailPendaftaran> */
    private function emailBis(): array
    {
        return Mail::sent(EmailPendaftaran::class, fn (EmailPendaftaran $e) => $e->jenis === JenisNotifikasi::BisDiumumkan)->values()->all();
    }
}
