<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\LogAudit;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LogAuditTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2027-02-10 09:15'));
        $this->admin = User::factory()->peran(Peran::Admin)->create(['name' => 'Kepala Bidang', 'username' => 'kabid', 'password' => 'rahasia123']);
    }

    public function test_login_tercatat_dengan_pengguna_waktu_aksi_dan_objek(): void
    {
        User::factory()->peran(Peran::Verifikator)->create(['name' => 'Vera', 'username' => 'vera', 'password' => 'rahasia123']);

        $this->post('/login', ['username' => 'vera', 'password' => 'rahasia123']);
        $this->post('/logout');

        $this->actingAs($this->admin)->get('/admin/log')
            ->assertOk()
            ->assertSeeInOrder(['10 Feb 2027 09.15', 'Vera', 'Login', 'Akun vera']);
    }

    private function login(string $username): void
    {
        $this->post('/login', ['username' => $username, 'password' => 'rahasia123'])->assertSessionHasNoErrors();
        $this->post('/logout');
    }

    public function test_log_bisa_disaring_menurut_pengguna_aksi_dan_tanggal(): void
    {
        $vera = User::factory()->peran(Peran::Verifikator)->create(['name' => 'Vera', 'username' => 'vera', 'password' => 'rahasia123']);
        $this->login('vera');
        $this->travelTo(Carbon::parse('2027-02-12 10:00'));
        $this->login('kabid');
        $this->actingAs($this->admin)->post('/admin/akun', [
            'name' => 'Budi', 'username' => 'budi', 'peran' => 'verifikator', 'password' => 'rahasia123',
        ]);
        $this->get('/admin/akun'); // pesan "Akun budi dibuat." tampil sekali di sini

        $this->get('/admin/log?pengguna='.$vera->id)
            ->assertSee('Akun vera')->assertDontSee('Akun kabid')->assertDontSee('Akun budi');
        $this->get('/admin/log?aksi=buat_akun')
            ->assertSee('Akun budi')->assertDontSee('Akun vera')->assertDontSee('Akun kabid');
        $this->get('/admin/log?dari=2027-02-12&sampai=2027-02-12')
            ->assertSee('Akun kabid')->assertSee('Akun budi')->assertDontSee('Akun vera');
        $this->get('/admin/log?sampai=2027-02-10')
            ->assertSee('Akun vera')->assertDontSee('Akun kabid');
    }

    public function test_log_hanya_bisa_dibuka_admin(): void
    {
        $this->get('/admin/log')->assertRedirect('/login');
        $this->actingAs(User::factory()->peran(Peran::Verifikator)->create())->get('/admin/log')->assertForbidden();
        $this->actingAs(User::factory()->peran(Peran::PetugasCheckin)->create())->get('/admin/log')->assertForbidden();
    }

    public function test_catatan_log_tidak_bisa_diubah_atau_dihapus_dari_aplikasi(): void
    {
        $this->login('kabid');
        $catatan = LogAudit::query()->firstOrFail();

        $this->actingAs($this->admin);
        foreach ([
            $this->put("/admin/log/{$catatan->id}", ['ringkasan' => 'diubah']),
            $this->patch("/admin/log/{$catatan->id}", ['ringkasan' => 'diubah']),
            $this->delete("/admin/log/{$catatan->id}"),
            $this->delete('/admin/log'),
        ] as $respons) {
            $this->assertContains($respons->status(), [404, 405], 'Tidak ada rute untuk mengubah atau menghapus log.');
        }
        $this->get('/admin/log')->assertSee('Akun kabid')->assertDontSee('diubah');

        $this->expectException(\LogicException::class);
        $catatan->update(['ringkasan' => 'diubah']);
    }

    public function test_catatan_log_tidak_bisa_dihapus_lewat_model(): void
    {
        $this->login('kabid');

        $this->expectException(\LogicException::class);
        LogAudit::query()->firstOrFail()->delete();
    }

    public function test_saringan_tanggal_yang_salah_ditolak_dengan_pesan(): void
    {
        $this->login('kabid');
        $this->actingAs($this->admin);

        $this->get('/admin/log?dari=besok')->assertOk()->assertSee('Tanggal dari tidak valid.')->assertSee('Akun kabid');
        $this->get('/admin/log?dari=2027-02-12&sampai=2027-02-10')->assertOk()
            ->assertSee('Tanggal sampai tidak boleh sebelum tanggal dari.');
    }
}
