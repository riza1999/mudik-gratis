<?php

namespace Tests\Feature;

use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class UjiEmailTest extends TestCase
{
    public function test_mengirim_email_uji_ke_alamat_tujuan(): void
    {
        config([
            'services.mailtrap-sdk.apiKey' => 'kunci-uji',
            'mail.mailers.mailtrap-sdk' => ['transport' => 'array'],
        ]);

        $this->artisan('email:uji', ['tujuan' => 'siti@example.test'])->assertSuccessful();

        $transport = Mail::mailer('mailtrap-sdk')->getSymfonyTransport();
        $this->assertInstanceOf(ArrayTransport::class, $transport);
        $email = $transport->messages()->sole()->getOriginalMessage();
        $this->assertInstanceOf(Email::class, $email);
        $this->assertSame('siti@example.test', $email->getTo()[0]->getAddress());
    }

    public function test_penolakan_mailtrap_tampil_sebagai_pesan(): void
    {
        Mail::extend('ditolak', fn () => new class extends AbstractTransport
        {
            protected function doSend(SentMessage $message): void
            {
                throw new RuntimeException('Unauthorized');
            }

            public function __toString(): string
            {
                return 'ditolak';
            }
        });
        config([
            'services.mailtrap-sdk.apiKey' => 'kunci-salah',
            'mail.mailers.mailtrap-sdk' => ['transport' => 'ditolak'],
        ]);

        $this->artisan('email:uji', ['tujuan' => 'siti@example.test'])
            ->expectsOutputToContain('Unauthorized')
            ->assertFailed();
    }

    public function test_tanpa_token_gagal_dengan_petunjuk(): void
    {
        config(['services.mailtrap-sdk.apiKey' => null]);

        $this->artisan('email:uji', ['tujuan' => 'siti@example.test'])
            ->expectsOutputToContain('MAILTRAP_API_KEY')
            ->assertFailed();
    }
}
