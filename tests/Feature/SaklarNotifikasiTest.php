<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\HalamanAdmin;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

/** Saklar per jenis Notifikasi email, diatur admin. */
class SaklarNotifikasiTest extends TestCase
{
    use HalamanAdmin;
    use PendaftaranTerbuka;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
    }

    public function test_semua_jenis_aktif_secara_bawaan(): void
    {
        $this->actingAs($this->admin);

        $this->assertSame([
            ['jenis' => 'terkirim', 'label' => 'Pendaftaran terkirim', 'aktif' => true],
            ['jenis' => 'diterima', 'label' => 'Pendaftaran diterima', 'aktif' => true],
            ['jenis' => 'ditolak', 'label' => 'Pendaftaran ditolak', 'aktif' => true],
            ['jenis' => 'dicabut', 'label' => 'Penerimaan dicabut', 'aktif' => true],
            ['jenis' => 'bis_diumumkan', 'label' => 'Pengumuman nomor bis', 'aktif' => true],
        ], $this->saklar());
    }

    public function test_jenis_mati_tidak_mengirim_dan_tidak_menyusul(): void
    {
        Mail::fake();
        config(['queue.default' => 'database']);
        $this->atur('terkirim', false);

        $this->daftar()->assertSessionHasNoErrors();
        $this->atur('terkirim', true);
        $this->artisan('queue:work', ['--stop-when-empty' => true])->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_admin_mematikan_dan_menyalakan_dan_tercatat(): void
    {
        $this->atur('diterima', false);

        $this->actingAs($this->admin);
        $this->assertFalse(array_column($this->saklar(), 'aktif', 'jenis')['diterima']);
        $this->assertLogBerurutan(['Ubah notifikasi email', 'Notifikasi Pendaftaran diterima', 'aktif → mati']);

        $this->atur('diterima', true);

        $this->actingAs($this->admin);
        $this->assertTrue(array_column($this->saklar(), 'aktif', 'jenis')['diterima']);
        $this->assertLogBerurutan(['mati → aktif', 'aktif → mati']);
    }

    public function test_tanpa_perubahan_tidak_dicatat(): void
    {
        $this->atur('terkirim', true);
        $this->atur('ditolak', false);
        $this->atur('ditolak', false);

        $this->actingAs($this->admin);
        $this->assertCount(1, $this->logAdmin('?aksi=ubah_notifikasi'));
    }

    public function test_jenis_tak_dikenal_404(): void
    {
        $this->actingAs($this->admin)->put('/admin/notifikasi/lainnya', ['aktif' => false])->assertNotFound();
    }

    /** @return array<string, array{Peran}> */
    public static function peranLain(): array
    {
        return ['verifikator' => [Peran::Verifikator], 'petugas check-in' => [Peran::PetugasCheckin]];
    }

    #[DataProvider('peranLain')]
    public function test_hanya_admin(Peran $peran): void
    {
        $this->actingAs(User::factory()->peran($peran)->create());

        $this->get('/admin/notifikasi')->assertForbidden();
        $this->put('/admin/notifikasi/terkirim', ['aktif' => false])->assertForbidden();
    }

    /** Admin mengubah satu saklar; sesudahnya tidak ada yang login. */
    private function atur(string $jenis, bool $aktif): void
    {
        $this->actingAs($this->admin)->put("/admin/notifikasi/{$jenis}", ['aktif' => $aktif])->assertSessionHasNoErrors();
        $this->post('/logout');
    }

    /** @return list<array<string, mixed>> */
    private function saklar(): array
    {
        return $this->halamanAdmin('/admin/notifikasi', 'admin/notifikasi')['daftar'];
    }
}
