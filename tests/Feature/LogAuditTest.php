<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\LogAudit;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\Concerns\HalamanAdmin;
use Tests\TestCase;

class LogAuditTest extends TestCase
{
    use HalamanAdmin;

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

        $this->actingAs($this->admin);
        $this->assertLogBerurutan(['10 Feb 2027 09.15', 'Vera', 'Login', 'Akun vera']);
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

        $objek = fn (string $saringan) => array_column($this->logAdmin($saringan), 'objek');
        $this->assertSame(['Akun vera'], $objek('?pengguna='.$vera->id));
        $this->assertSame(['Akun budi'], $objek('?aksi=buat_akun'));
        $this->assertSame(['Akun budi', 'Akun kabid'], $objek('?dari=2027-02-12&sampai=2027-02-12'));
        $this->assertSame(['Akun vera'], $objek('?sampai=2027-02-10'));

        $halaman = $this->halamanAdmin('/admin/log?aksi=buat_akun&dari=2027-02-12', 'admin/log');
        $this->assertSame(['pengguna' => null, 'aksi' => 'buat_akun', 'dari' => '2027-02-12', 'sampai' => null], $halaman['saringan']);
        $this->assertContains(['id' => $vera->id, 'label' => 'Vera (vera)'], $halaman['pilihanPengguna']);
        $this->assertContains(['nilai' => 'buat_akun', 'label' => 'Buat akun'], $halaman['pilihanAksi']);
    }

    public function test_log_dibagi_per_halaman_dan_saringan_ikut_di_tautannya(): void
    {
        foreach (range(1, 51) as $i) {
            LogAudit::query()->create(['aksi' => 'login', 'objek' => "Akun {$i}", 'dicatat_pada' => now()->addSeconds($i)]);
        }
        $this->actingAs($this->admin);

        $pertama = $this->halamanAdmin('/admin/log?aksi=login', 'admin/log');
        $this->assertCount(50, $pertama['catatan']);
        $this->assertSame('Akun 51', $pertama['catatan'][0]['objek']);
        $this->assertSame([1, 2, null], [$pertama['halaman']['kini'], $pertama['halaman']['terakhir'], $pertama['halaman']['sebelumnya']]);
        $this->assertStringContainsString('aksi=login&page=2', $pertama['halaman']['berikutnya']);
        $this->assertSame(['Akun 1'], array_column($this->logAdmin('?aksi=login&page=2'), 'objek'));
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
        $this->assertStringContainsString('Akun kabid', $this->isiLog());
        $this->assertStringNotContainsString('diubah', $this->isiLog());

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

        $halaman = $this->halamanAdmin('/admin/log?dari=besok', 'admin/log');
        $this->assertSame(['dari' => 'Tanggal dari tidak valid.'], $halaman['galatSaring']);
        $this->assertNull($halaman['saringan']['dari']);
        $this->assertContains('Akun kabid', array_column($halaman['catatan'], 'objek'));

        $this->assertSame(
            ['sampai' => 'Tanggal sampai tidak boleh sebelum tanggal dari.'],
            $this->halamanAdmin('/admin/log?dari=2027-02-12&sampai=2027-02-10', 'admin/log')['galatSaring'],
        );
    }
}
