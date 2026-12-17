<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

/** Tes lain berjalan dengan captcha dimatikan (phpunit.xml); di sini dinyalakan dan siteverify dipalsukan. */
class CaptchaTest extends TestCase
{
    use PendaftaranTerbuka;

    private const SALAH = 'Pemeriksaan captcha gagal atau sudah kedaluwarsa. Selesaikan captcha lagi, lalu kirim.';

    private const GANGGUAN = 'Captcha sedang tidak bisa diperiksa. Coba kirim lagi beberapa saat lagi.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
        config([
            'app.captcha' => true,
            'services.turnstile.site_key' => 'kunci-situs',
            'services.turnstile.secret_key' => 'kunci-rahasia',
        ]);
        Http::preventStrayRequests();
    }

    public function test_formulir_memuat_widget_turnstile_tanpa_kunci_rahasia(): void
    {
        $this->assertSame('kunci-situs', $this->formulirPendaftaran()['kunciCaptcha']);
        $this->assertStringNotContainsString('kunci-rahasia', (string) $this->get('/daftar')->getContent());
    }

    public function test_formulir_tanpa_captcha_saat_dimatikan(): void
    {
        config(['app.captcha' => false]);

        $this->assertNull($this->formulirPendaftaran()['kunciCaptcha']);
    }

    public function test_token_yang_lolos_siteverify_diterima(): void
    {
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);

        $this->daftar(['cf-turnstile-response' => 'token-baik'])->assertSessionHasNoErrors();

        Http::assertSent(fn (Request $r) => $r->url() === 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
            && $r['secret'] === 'kunci-rahasia' && $r['response'] === 'token-baik');
    }

    public function test_tanpa_token_ditolak_tanpa_menghubungi_cloudflare(): void
    {
        Http::fake();

        $this->daftar()->assertSessionHasErrors(['cf-turnstile-response' => self::SALAH]);
        $this->daftar(['cf-turnstile-response' => ['x']])->assertSessionHasErrors(['cf-turnstile-response' => self::SALAH]);

        Http::assertNothingSent();
        $this->assertKuota('Sampit', 40);
    }

    public function test_token_salah_kedaluwarsa_atau_sudah_dipakai_ditolak(): void
    {
        Http::fake(['*' => Http::sequence()
            ->push(['success' => false, 'error-codes' => ['invalid-input-response']])
            ->push(['success' => false, 'error-codes' => ['timeout-or-duplicate']])]);

        $this->daftar(['cf-turnstile-response' => 'salah'])->assertSessionHasErrors(['cf-turnstile-response' => self::SALAH]);
        $this->daftar(['cf-turnstile-response' => 'bekas'])->assertSessionHasErrors(['cf-turnstile-response' => self::SALAH]);
        $this->assertKuota('Sampit', 40);
    }

    /** @return array<string, array{\Closure}> */
    public static function gangguan(): array
    {
        return [
            'tidak bisa dihubungi atau lewat waktu' => [fn () => Http::failedConnection()],
            'galat server' => [fn () => Http::response('', 500)],
            'jawaban bukan JSON' => [fn () => Http::response('<html>')],
            'kunci rahasia salah' => [fn () => Http::response(['success' => false, 'error-codes' => ['invalid-input-secret']])],
        ];
    }

    #[DataProvider('gangguan')]
    public function test_siteverify_bermasalah_ditolak_dan_dicatat_di_log(\Closure $jawaban): void
    {
        Http::fake(['*' => $jawaban()]);
        $log = Log::spy();

        $this->daftar(['cf-turnstile-response' => 'token'])->assertSessionHasErrors(['cf-turnstile-response' => self::GANGGUAN]);

        $log->shouldHaveReceived('warning')->once();
        $this->assertKuota('Sampit', 40);
    }

    public function test_kirim_ulang_juga_wajib_captcha(): void
    {
        Http::fake(['*' => Http::response(['success' => true])]);
        $kode = $this->kodeDari($this->daftar(['cf-turnstile-response' => 'token-1']));
        $this->actingAs(User::factory()->peran(Peran::Verifikator)->create())
            ->post("/verifikator/pendaftaran/{$kode}/tolak", ['alasan' => 'kk_tidak_terbaca']);
        $this->post('/logout');
        $isian = [
            'nomor_kk' => '6271010101090001',
            'nama_pendaftar' => 'Siti Aminah',
            'nomor_whatsapp' => '081234567890',
            'email' => 'siti@example.test',
            'rute_id' => $this->idRute('Sampit'),
            'penumpang' => [['nama' => 'Siti Aminah', 'nik' => '6271014505900002']],
            'setuju_pdp' => '1',
        ];

        $this->assertSame('kunci-situs', $this->formulirKirimUlang($kode)['kunciCaptcha']);
        $this->put("/status/{$kode}", $isian)->assertSessionHasErrors('cf-turnstile-response');
        $this->put("/status/{$kode}", [...$isian, 'cf-turnstile-response' => 'token-2'])->assertSessionHasNoErrors();
    }
}
