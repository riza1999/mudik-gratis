<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Mailtrap\EmailHeader\CategoryHeader;
use Symfony\Component\Mailer\Exception\ExceptionInterface;

class UjiEmail extends Command
{
    protected $signature = 'email:uji {tujuan : Alamat email penerima}';

    protected $description = 'Mengirim email uji lewat Mailtrap';

    public function handle(): int
    {
        if (blank(config('services.mailtrap-sdk.apiKey'))) {
            $this->error('MAILTRAP_API_KEY belum diisi di .env.');

            return self::FAILURE;
        }

        try {
            $terkirim = Mail::mailer('mailtrap-sdk')->raw(
                'Email uji dari aplikasi Mudik Gratis.',
                function (Message $pesan) {
                    $pesan->to($this->argument('tujuan'))->subject('Email uji Mudik Gratis');
                    $pesan->getSymfonyMessage()->getHeaders()->add(new CategoryHeader('Integration Test'));
                },
            );
        } catch (ExceptionInterface $galat) {
            $this->error($galat->getMessage());

            return self::FAILURE;
        }

        $this->info("Email diterima Mailtrap, id: {$terkirim?->getMessageId()}");
        $this->line('Cek log: https://mailtrap.io/sending/email_logs');

        return self::SUCCESS;
    }
}
