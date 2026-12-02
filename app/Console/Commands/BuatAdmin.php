<?php

namespace App\Console\Commands;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class BuatAdmin extends Command
{
    protected $signature = 'admin:buat';

    protected $description = 'Membuat akun admin (dipakai untuk admin pertama)';

    public function handle(): int
    {
        $data = [
            'name' => $this->ask('Nama'),
            'username' => $this->ask('Username'),
            'password' => $this->secret('Kata sandi (minimal 8 karakter)'),
        ];

        $validator = Validator::make($data, User::aturanAkunBaru());

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $galat) {
                $this->error($galat);
            }

            return self::FAILURE;
        }

        User::create([...$data, 'peran' => Peran::Admin]);
        $this->info("Akun admin {$data['username']} dibuat.");

        return self::SUCCESS;
    }
}
