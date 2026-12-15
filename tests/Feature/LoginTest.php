<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginTest extends TestCase
{
    /** @return array<string, array{Peran, string, string}> */
    public static function peranDanBerandanya(): array
    {
        return [
            'admin' => [Peran::Admin, '/admin', 'admin/dashboard'],
            'verifikator' => [Peran::Verifikator, '/verifikator', 'verifikator/antrean'],
            'petugas check-in' => [Peran::PetugasCheckin, '/checkin', 'checkin/beranda'],
        ];
    }

    #[DataProvider('peranDanBerandanya')]
    public function test_setiap_peran_bisa_login_dan_diarahkan_ke_halamannya(Peran $peran, string $beranda, string $komponen): void
    {
        User::factory()->peran($peran)->create(['username' => 'petugas1', 'password' => 'rahasia123']);

        $this->post('/login', ['username' => 'petugas1', 'password' => 'rahasia123'])
            ->assertRedirect($beranda);

        $this->get($beranda)->assertOk()->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->component($komponen)->where('pengguna.peran', $peran->label()),
        );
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
        $this->get('/login')->assertOk()
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->component('auth/masuk'));
    }

    public function test_login_dari_halaman_inertia_memuat_ulang_penuh(): void
    {
        User::factory()->peran(Peran::Admin)->create(['username' => 'kabid', 'password' => 'rahasia123']);

        // Muat penuh supaya token CSRF di halaman ikut diperbarui.
        $this->post('/login', ['username' => 'kabid', 'password' => 'rahasia123'], ['X-Inertia' => 'true'])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', url('/admin'));
    }

    public function test_riwayat_halaman_petugas_tidak_terbaca_setelah_keluar(): void
    {
        $this->actingAs(User::factory()->peran(Peran::PetugasCheckin)->create());

        // Data halaman disimpan terenkripsi di riwayat browser...
        $this->assertTrue($this->get('/checkin')->viewData('page')['encryptHistory']);

        // ...dan kuncinya dibuang begitu halaman masuk tampil lagi.
        $respons = $this->followingRedirects()->post('/logout');
        $this->assertTrue($respons->viewData('page')['clearHistory']);
    }
}
