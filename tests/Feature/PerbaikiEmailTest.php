<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Pendaftaran;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\HalamanAdmin;
use Tests\Concerns\HalamanVerifikator;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

/** Admin melihat email pendaftar di detail pendaftaran dan membetulkan salah ketik. */
class PerbaikiEmailTest extends TestCase
{
    use HalamanAdmin, HalamanVerifikator, PendaftaranTerbuka;

    private string $kode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
        $this->kode = $this->kodeDari($this->daftar(['email' => 'siti@example.tset']));
    }

    public function test_admin_melihat_dan_membetulkan_email(): void
    {
        $this->actingAs($this->admin);
        $this->assertSame('siti@example.tset', $this->detailAdmin($this->kode)['pendaftaran']['email']);

        $this->put($this->urlEmail(), ['email' => ' siti@example.test '])
            ->assertSessionHasNoErrors()->assertRedirect("/admin/pendaftaran/{$this->kode}");

        $this->assertSame('siti@example.test', $this->detailAdmin($this->kode)['pendaftaran']['email']);
    }

    public function test_admin_mengisi_email_pendaftaran_lama_yang_kosong(): void
    {
        // Pendaftaran sebelum email diwajibkan tidak bisa dibuat lewat HTTP.
        Pendaftaran::query()->where('kode', $this->kode)->update(['email' => null]);
        $this->actingAs($this->admin);

        $this->put($this->urlEmail(), ['email' => 'siti@example.test'])->assertSessionHasNoErrors();

        $this->assertSame('siti@example.test', $this->detailAdmin($this->kode)['pendaftaran']['email']);
        $this->assertStringContainsString('email diisi', $this->isiLog('?aksi=ubah_email'));
    }

    public function test_alamat_berbentuk_salah_ditolak(): void
    {
        $this->actingAs($this->admin);

        foreach (['', 'siti', 'siti@', 'siti@localhost'] as $salah) {
            $this->put($this->urlEmail(), ['email' => $salah])->assertSessionHasErrors('email');
        }

        $this->assertSame('siti@example.tset', $this->detailAdmin($this->kode)['pendaftaran']['email']);
    }

    public function test_tidak_bisa_diubah_setelah_program_diarsipkan(): void
    {
        $this->travelTo(Carbon::parse('2027-03-01 09:00'));
        $this->actingAs($this->admin)->post($this->urlProgram('/arsip'))->assertSessionHasNoErrors();

        $this->put($this->urlEmail(), ['email' => 'siti@example.test'])->assertNotFound();

        $this->assertSame('siti@example.tset', $this->detailAdmin($this->kode)['pendaftaran']['email']);
    }

    public function test_log_audit_mencatat_perubahan_tanpa_alamat(): void
    {
        $this->actingAs($this->admin);
        // Disimpan tanpa perubahan: tidak dicatat.
        $this->put($this->urlEmail(), ['email' => 'siti@example.tset'])->assertSessionHasNoErrors();
        $this->assertSame([], $this->logAdmin('?aksi=ubah_email'));

        $this->put($this->urlEmail(), ['email' => 'siti@example.test']);

        $this->assertLogBerurutan(['Ubah email pendaftar', "Pendaftaran {$this->kode}", 'email diubah'], '?aksi=ubah_email');
        $this->assertTanpaDataPribadi($this->get('/admin/log'), 'siti@example.tset', 'siti@example.test');
    }

    public function test_mengubah_email_tidak_mengirim_apa_pun(): void
    {
        Mail::fake();
        Queue::fake();

        $this->actingAs($this->admin)->put($this->urlEmail(), ['email' => 'siti@example.test'])->assertSessionHasNoErrors();

        Mail::assertNothingOutgoing();
        Queue::assertNothingPushed();
    }

    public function test_verifikator_tidak_melihat_dan_tidak_bisa_mengubah_email(): void
    {
        $this->actingAs(User::factory()->peran(Peran::Verifikator)->create());

        $this->assertArrayNotHasKey('email', $this->detailVerifikator($this->kode)['pendaftaran']);
        $this->assertTanpaDataPribadi($this->get("/verifikator/pendaftaran/{$this->kode}"), 'siti@example.tset');
        $this->put($this->urlEmail(), ['email' => 'siti@example.test'])->assertForbidden();
    }

    private function urlEmail(): string
    {
        return "/admin/pendaftaran/{$this->kode}/email";
    }
}
