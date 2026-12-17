<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PengirimanEmailTest extends TestCase
{
    use RefreshDatabase;

    private const VARIABEL = [
        'MAIL_SES_HOST', 'MAIL_SES_USERNAME', 'MAIL_SES_PASSWORD',
        'MAIL_RESEND_HOST', 'MAIL_RESEND_USERNAME', 'MAIL_RESEND_PASSWORD',
        'MAIL_MAILGUN_HOST', 'MAIL_MAILGUN_USERNAME', 'MAIL_MAILGUN_PASSWORD',
    ];

    public function test_failover_berurutan_amazon_ses_resend_lalu_mailgun(): void
    {
        $mail = $this->konfigurasiDengan([
            'MAIL_MAILGUN_USERNAME' => 'postmaster@mudik.test',
            'MAIL_MAILGUN_PASSWORD' => 'rahasia-mailgun',
            'MAIL_RESEND_PASSWORD' => 're_uji',
            'MAIL_SES_HOST' => 'email-smtp.ap-southeast-1.amazonaws.com',
            'MAIL_SES_USERNAME' => 'pengguna-ses',
            'MAIL_SES_PASSWORD' => 'rahasia-ses',
        ]);

        $this->assertSame(['ses', 'resend', 'mailgun'], $mail['mailers']['failover']['mailers']);
        foreach (['ses', 'resend', 'mailgun'] as $penyedia) {
            $this->assertSame('smtp', $mail['mailers'][$penyedia]['transport']);
        }
        $this->assertSame('smtp.resend.com', $mail['mailers']['resend']['host']);
        $this->assertSame('resend', $mail['mailers']['resend']['username']);
        $this->assertSame('smtp.mailgun.org', $mail['mailers']['mailgun']['host']);
    }

    public function test_penyedia_yang_belum_diisi_dilewati(): void
    {
        $mail = $this->konfigurasiDengan([
            // SES tanpa kata sandi dianggap belum diisi.
            'MAIL_SES_HOST' => 'email-smtp.ap-southeast-1.amazonaws.com',
            'MAIL_SES_USERNAME' => 'pengguna-ses',
            'MAIL_RESEND_PASSWORD' => 're_uji',
        ]);

        $this->assertSame(['resend'], $mail['mailers']['failover']['mailers']);
    }

    public function test_catatan_job_gagal_dibersihkan_setelah_30_hari(): void
    {
        $this->catatJobGagal('lama', hariLalu: 31);
        $this->catatJobGagal('baru', hariLalu: 29);

        // Perintah terjadwal berjalan di proses lain, jadi dipanggil langsung di proses tes.
        $tugas = collect(app(Schedule::class)->events())
            ->sole(fn ($event) => str_contains((string) $event->command, 'queue:prune-failed'));
        $this->assertSame('0 0 * * *', $tugas->expression);
        Artisan::call(Str::after((string) $tugas->command, "'artisan' "));

        $this->assertSame(['baru'], DB::table('failed_jobs')->pluck('uuid')->all());
    }

    private function catatJobGagal(string $uuid, int $hariLalu): void
    {
        DB::table('failed_jobs')->insert([
            'uuid' => $uuid,
            'connection' => 'database',
            'queue' => 'default',
            'payload' => '{}',
            'exception' => 'Penyedia email menolak.',
            'failed_at' => now()->subDays($hariLalu),
        ]);
    }

    /**
     * config/mail.php dibaca ulang dengan variabel server ini saja, terlepas dari isi .env.
     *
     * @param  array<string, string>  $isi
     * @return array<string, mixed>
     */
    private function konfigurasiDengan(array $isi): array
    {
        $asli = $_SERVER;
        foreach (self::VARIABEL as $nama) {
            $_SERVER[$nama] = $isi[$nama] ?? '';
        }

        try {
            return require config_path('mail.php');
        } finally {
            $_SERVER = $asli;
        }
    }
}
