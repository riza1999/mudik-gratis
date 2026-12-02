<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class BuatAdminTest extends TestCase
{
    public function test_perintah_membuat_akun_admin_yang_bisa_login(): void
    {
        $this->artisan('admin:buat')
            ->expectsQuestion('Nama', 'Kepala Bidang')
            ->expectsQuestion('Username', 'kabid')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'rahasia123')
            ->expectsOutputToContain('Akun admin kabid dibuat.')
            ->assertSuccessful();

        $this->post('/login', ['username' => 'kabid', 'password' => 'rahasia123'])
            ->assertRedirect('/admin');
    }

    public function test_perintah_menolak_username_yang_sudah_dipakai(): void
    {
        User::factory()->create(['username' => 'kabid', 'password' => 'lama12345']);

        $this->artisan('admin:buat')
            ->expectsQuestion('Nama', 'Kepala Bidang')
            ->expectsQuestion('Username', 'kabid')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'rahasia123')
            ->assertFailed();

        $this->post('/login', ['username' => 'kabid', 'password' => 'rahasia123'])
            ->assertSessionHasErrors('username');
    }
}
