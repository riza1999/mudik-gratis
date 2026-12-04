<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Tests\Concerns\HalamanAdmin;
use Tests\TestCase;

class KelolaAkunTest extends TestCase
{
    use HalamanAdmin;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->peran(Peran::Admin)->create();
    }

    private function bisaLogin(string $username, string $password): bool
    {
        $this->post('/login', ['username' => $username, 'password' => $password]);
        $berhasil = $this->isAuthenticated();
        if ($berhasil) {
            $this->post('/logout');
        }

        return $berhasil;
    }

    public function test_admin_melihat_daftar_akun_petugas(): void
    {
        User::factory()->peran(Peran::Verifikator)->create(['name' => 'Budi Verifikator']);
        User::factory()->peran(Peran::PetugasCheckin)->create(['name' => 'Sari Lapangan']);

        $this->actingAs($this->admin);
        $akun = array_values($this->akunAdmin());

        $this->assertSame(['Budi Verifikator', 'Sari Lapangan'], array_column($akun, 'nama'));
        // Tanpa kata sandi (bahkan hash-nya) dan tanpa akun admin.
        $this->assertSame(['id', 'nama', 'username', 'peran', 'peranNilai', 'aktif', 'dibuat', 'loginTerakhir'], array_keys($akun[0]));
        $this->assertSame(['Verifikator', 'Petugas check-in'], array_column($akun, 'peran'));
    }

    public function test_admin_membuat_akun_verifikator_yang_bisa_login(): void
    {
        $this->actingAs($this->admin)->post('/admin/akun', [
            'name' => 'Budi',
            'username' => 'budi',
            'peran' => 'verifikator',
            'password' => 'rahasia123',
        ])->assertRedirect('/admin/akun');
        $this->post('/logout');

        $this->post('/login', ['username' => 'budi', 'password' => 'rahasia123'])
            ->assertRedirect('/verifikator');
    }

    public function test_admin_membuat_akun_petugas_checkin_yang_bisa_login(): void
    {
        $this->actingAs($this->admin)->post('/admin/akun', [
            'name' => 'Sari',
            'username' => 'sari',
            'peran' => 'petugas_checkin',
            'password' => 'rahasia123',
        ])->assertRedirect('/admin/akun');
        $this->post('/logout');

        $this->post('/login', ['username' => 'sari', 'password' => 'rahasia123'])
            ->assertRedirect('/checkin');
    }

    public function test_admin_tidak_bisa_membuat_akun_admin_lewat_halaman(): void
    {
        $this->actingAs($this->admin)->post('/admin/akun', [
            'name' => 'Penyusup',
            'username' => 'penyusup',
            'peran' => 'admin',
            'password' => 'rahasia123',
        ])->assertSessionHasErrors('peran');
        $this->post('/logout');

        $this->assertFalse($this->bisaLogin('penyusup', 'rahasia123'));
    }

    public function test_username_harus_unik_dan_kata_sandi_minimal_8_karakter(): void
    {
        User::factory()->create(['username' => 'budi']);

        $this->actingAs($this->admin)->post('/admin/akun', [
            'name' => 'Budi Lain',
            'username' => 'budi',
            'peran' => 'verifikator',
            'password' => 'pendek',
        ])->assertSessionHasErrors([
            'username' => 'Username ini sudah dipakai.',
            'password' => 'Kata sandi minimal 8 karakter.',
        ]);
    }

    public function test_admin_menonaktifkan_dan_mengaktifkan_lagi_akun(): void
    {
        $budi = User::factory()->peran(Peran::Verifikator)->create(['username' => 'budi', 'password' => 'rahasia123']);

        $this->actingAs($this->admin)->patch("/admin/akun/{$budi->id}/aktif", ['aktif' => '0'])
            ->assertRedirect('/admin/akun');
        $this->post('/logout');
        $this->assertFalse($this->bisaLogin('budi', 'rahasia123'));

        $this->actingAs($this->admin)->patch("/admin/akun/{$budi->id}/aktif", ['aktif' => '1']);
        $this->post('/logout');
        $this->assertTrue($this->bisaLogin('budi', 'rahasia123'));
    }

    public function test_admin_mengganti_kata_sandi_akun(): void
    {
        $sari = User::factory()->peran(Peran::PetugasCheckin)->create(['username' => 'sari', 'password' => 'lama12345']);

        $this->actingAs($this->admin)->put("/admin/akun/{$sari->id}/password", ['password' => 'baru12345'])
            ->assertRedirect('/admin/akun');
        $this->post('/logout');

        $this->assertFalse($this->bisaLogin('sari', 'lama12345'));
        $this->assertTrue($this->bisaLogin('sari', 'baru12345'));
    }

    public function test_detail_akun_memuat_login_terakhir(): void
    {
        User::factory()->peran(Peran::Verifikator)->create(['username' => 'budi', 'password' => 'rahasia123']);
        User::factory()->peran(Peran::Verifikator)->create(['username' => 'sari']);
        $this->travelTo('2026-12-01 08:30:00');
        $this->assertTrue($this->bisaLogin('budi', 'rahasia123'));

        $this->actingAs($this->admin);
        $akun = $this->akunAdmin();

        $this->assertSame('1 Des 2026 08.30', $akun['budi']['loginTerakhir']);
        $this->assertNull($akun['sari']['loginTerakhir']);
    }

    public function test_admin_mengubah_peran_akun_dan_dicatat(): void
    {
        $budi = User::factory()->peran(Peran::Verifikator)->create(['username' => 'budi']);

        $this->actingAs($this->admin)->patch("/admin/akun/{$budi->id}/peran", ['peran' => 'petugas_checkin'])
            ->assertRedirect('/admin/akun');

        $this->assertSame(Peran::PetugasCheckin, $budi->refresh()->peran);
        $this->assertDatabaseHas('log_audit', ['aksi' => 'ubah_peran', 'objek' => 'Akun budi', 'ringkasan' => 'peran: verifikator → petugas_checkin']);

        // Berlaku di permintaan berikutnya.
        $this->actingAs($budi)->get('/verifikator')->assertForbidden();
        $this->actingAs($budi)->get('/checkin')->assertOk();
    }

    public function test_peran_tidak_bisa_diubah_menjadi_admin(): void
    {
        $budi = User::factory()->peran(Peran::Verifikator)->create();

        $this->actingAs($this->admin)->patch("/admin/akun/{$budi->id}/peran", ['peran' => 'admin'])
            ->assertSessionHasErrors('peran');

        $this->assertSame(Peran::Verifikator, $budi->refresh()->peran);
    }

    public function test_akun_admin_tidak_bisa_diubah_lewat_halaman_akun(): void
    {
        $adminLain = User::factory()->peran(Peran::Admin)->create();

        $this->actingAs($this->admin)
            ->patch("/admin/akun/{$adminLain->id}/aktif", ['aktif' => '0'])
            ->assertNotFound();
        $this->actingAs($this->admin)
            ->put("/admin/akun/{$adminLain->id}/password", ['password' => 'baru12345'])
            ->assertNotFound();
        $this->actingAs($this->admin)
            ->patch("/admin/akun/{$adminLain->id}/peran", ['peran' => 'verifikator'])
            ->assertNotFound();
    }
}
