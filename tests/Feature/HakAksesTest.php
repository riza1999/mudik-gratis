<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Program;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HakAksesTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function halamanBerlogin(): array
    {
        return [
            'admin' => ['/admin'],
            'akun admin' => ['/admin/akun'],
            'program admin' => ['/admin/program'],
            'satu program admin' => ['/admin/program/1'],
            'bis admin' => ['/admin/bis'],
            'verifikator' => ['/verifikator'],
            'petugas check-in' => ['/checkin'],
        ];
    }

    #[DataProvider('halamanBerlogin')]
    public function test_tamu_diarahkan_ke_login(string $halaman): void
    {
        $this->get($halaman)->assertRedirect('/login');
    }

    /** @return array<string, array{Peran, string}> */
    public static function halamanPeranLain(): array
    {
        return [
            'verifikator ke admin' => [Peran::Verifikator, '/admin'],
            'verifikator ke akun admin' => [Peran::Verifikator, '/admin/akun'],
            'verifikator ke program admin' => [Peran::Verifikator, '/admin/program'],
            'verifikator ke satu program' => [Peran::Verifikator, '/admin/program/1'],
            'verifikator ke bis admin' => [Peran::Verifikator, '/admin/bis'],
            'verifikator ke check-in' => [Peran::Verifikator, '/checkin'],
            'petugas check-in ke admin' => [Peran::PetugasCheckin, '/admin'],
            'petugas check-in ke akun admin' => [Peran::PetugasCheckin, '/admin/akun'],
            'petugas check-in ke program admin' => [Peran::PetugasCheckin, '/admin/program'],
            'petugas check-in ke bis admin' => [Peran::PetugasCheckin, '/admin/bis'],
            'petugas check-in ke verifikator' => [Peran::PetugasCheckin, '/verifikator'],
            'admin ke verifikator' => [Peran::Admin, '/verifikator'],
            'admin ke check-in' => [Peran::Admin, '/checkin'],
        ];
    }

    #[DataProvider('halamanPeranLain')]
    public function test_peran_tidak_bisa_membuka_halaman_peran_lain(Peran $peran, string $halaman): void
    {
        // Halaman satu program butuh programnya ada, supaya 403 bukan tertutup 404.
        Program::create(['nama' => 'Uji', 'buka_pada' => '2027-02-01 08:00', 'tutup_pada' => '2027-02-28 16:00', 'tanggal_berangkat' => '2027-03-07']);
        $this->actingAs(User::factory()->peran($peran)->create())
            ->get($halaman)
            ->assertForbidden();
    }

    public function test_akun_yang_dinonaktifkan_saat_login_dikeluarkan(): void
    {
        $verifikator = User::factory()->peran(Peran::Verifikator)->create();
        $this->actingAs($verifikator)->get('/verifikator')->assertOk();

        $verifikator->update(['aktif' => false]);

        $this->get('/verifikator')->assertRedirect('/login');
        $this->assertGuest();
    }
}
