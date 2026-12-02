<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginTest extends TestCase
{
    /** @return array<string, array{Peran, string, string}> */
    public static function peranDanBerandanya(): array
    {
        return [
            'admin' => [Peran::Admin, '/admin', 'Admin'],
            'verifikator' => [Peran::Verifikator, '/verifikator', 'Verifikator'],
            'petugas check-in' => [Peran::PetugasCheckin, '/checkin', 'Petugas check-in'],
        ];
    }

    #[DataProvider('peranDanBerandanya')]
    public function test_setiap_peran_bisa_login_dan_diarahkan_ke_halamannya(Peran $peran, string $beranda, string $judul): void
    {
        User::factory()->peran($peran)->create(['username' => 'petugas1', 'password' => 'rahasia123']);

        $this->post('/login', ['username' => 'petugas1', 'password' => 'rahasia123'])
            ->assertRedirect($beranda);

        $this->get($beranda)->assertOk()->assertSee($judul);
    }

    public function test_kata_sandi_salah_ditolak(): void
    {
        User::factory()->create(['username' => 'petugas1', 'password' => 'rahasia123']);

        $this->from('/login')
            ->post('/login', ['username' => 'petugas1', 'password' => 'salah'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        User::factory()->nonaktif()->create(['username' => 'petugas1', 'password' => 'rahasia123']);

        $this->post('/login', ['username' => 'petugas1', 'password' => 'rahasia123'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_pengguna_bisa_logout(): void
    {
        $this->actingAs(User::factory()->peran(Peran::Admin)->create())
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_tujuan_milik_peran_lain_diabaikan_setelah_login(): void
    {
        User::factory()->peran(Peran::Verifikator)->create(['username' => 'budi', 'password' => 'rahasia123']);

        $this->get('/admin')->assertRedirect('/login');

        $this->post('/login', ['username' => 'budi', 'password' => 'rahasia123'])
            ->assertRedirect('/verifikator');
    }

    public function test_tujuan_milik_peran_sendiri_dipertahankan_setelah_login(): void
    {
        User::factory()->peran(Peran::Admin)->create(['username' => 'kabid', 'password' => 'rahasia123']);

        $this->get('/admin/akun')->assertRedirect('/login');

        $this->post('/login', ['username' => 'kabid', 'password' => 'rahasia123'])
            ->assertRedirect('/admin/akun');
    }

    public function test_halaman_login_bisa_dibuka(): void
    {
        $this->get('/login')->assertOk()->assertSee('Username');
    }
}
