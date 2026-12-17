<?php

namespace Tests\Feature;

use App\Models\Pendaftaran;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\HalamanAdmin;
use Tests\Concerns\HalamanFormulir;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

/** Email wajib di pendaftaran: diisi sekali, tampil tersamar, dan dipakai lagi saat kirim ulang. */
class EmailPendaftarTest extends TestCase
{
    use HalamanAdmin, HalamanFormulir, PendaftaranTerbuka;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
    }

    public function test_email_wajib_dan_harus_berbentuk_alamat(): void
    {
        foreach (['', 'siti', 'siti@', 'siti@localhost', str_repeat('a', 64).'@'.str_repeat('b', 63).'.'.str_repeat('c', 63).'.'.str_repeat('d', 63).'.id'] as $salah) {
            $this->daftar(['email' => $salah])->assertSessionHasErrors('email');
        }
    }

    public function test_email_tampil_tersamar_di_halaman_status(): void
    {
        $kode = $this->kodeDari($this->daftar(['email' => '  siti@example.test ']));

        $this->assertSame('s***@example.test', $this->halamanStatus($kode)['email']);
        $this->assertTanpaDataPribadi($this->get("/status/{$kode}"), 'siti@example.test');
    }

    public function test_satu_email_boleh_untuk_dua_kk(): void
    {
        $this->kodeDari($this->daftar());
        $this->kodeDari($this->daftar(['nomor_kk' => '6271010101090002']));
    }

    public function test_kirim_ulang_memakai_email_dan_whatsapp_lama_kalau_dikosongkan(): void
    {
        $kode = $this->daftarLaluDitolak();

        $this->kirimUlang($kode, ['email' => '', 'nomor_whatsapp' => ''])->assertSessionHasNoErrors();

        $this->assertSame('s***@example.test', $this->halamanStatus($kode)['email']);
        $this->actingAs($this->admin);
        $this->assertSame('081234567890', $this->detailAdmin($kode)['pendaftaran']['whatsapp']);
    }

    public function test_kirim_ulang_bisa_mengganti_email(): void
    {
        $kode = $this->daftarLaluDitolak();

        $this->kirimUlang($kode, ['email' => 'baru@example.test'])->assertSessionHasNoErrors();

        $this->assertSame('b***@example.test', $this->halamanStatus($kode)['email']);
    }

    public function test_kirim_ulang_pendaftaran_lama_tanpa_email_wajib_mengisinya(): void
    {
        $kode = $this->daftarLaluDitolak();
        // Pendaftaran sebelum email diwajibkan tidak bisa dibuat lewat HTTP.
        Pendaftaran::query()->where('kode', $kode)->update(['email' => null]);

        $this->assertNull($this->formulirKirimUlang($kode)['semula']['emailSamar']);
        $this->kirimUlang($kode, ['email' => ''])->assertSessionHasErrors(['email' => 'Email wajib diisi.']);
    }

    public function test_formulir_kirim_ulang_hanya_menerima_email_tersamar(): void
    {
        $kode = $this->daftarLaluDitolak();

        $this->assertSame('s***@example.test', $this->formulirKirimUlang($kode)['semula']['emailSamar']);
        $this->assertTanpaDataPribadi($this->get("/status/{$kode}/kirim-ulang"), 'siti@example.test');
    }

    private function daftarLaluDitolak(): string
    {
        $kode = $this->kodeDari($this->daftar());
        $this->actingAs($this->admin)
            ->post("/admin/pendaftaran/{$kode}/tolak", ['alasan' => 'kk_tidak_terbaca'])
            ->assertSessionHasNoErrors();
        $this->post('/logout');

        return $kode;
    }

    /**
     * @param  array<string, mixed>  $ubah
     * @return TestResponse<Response>
     */
    private function kirimUlang(string $kode, array $ubah): TestResponse
    {
        return $this->put("/status/{$kode}", [
            'nomor_kk' => '6271010101090001',
            'nama_pendaftar' => 'Siti Aminah',
            'nomor_whatsapp' => '081234567890',
            'email' => '',
            'rute_id' => $this->idRute('Sampit'),
            'penumpang' => [['nama' => 'Siti Aminah', 'nik' => '6271014505900002']],
            'setuju_pdp' => '1',
            ...$ubah,
        ]);
    }
}
