<?php

namespace Tests\Concerns;

use App\Enums\Peran;
use App\Models\Rute;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menyiapkan program yang pendaftarannya buka (berangkat 7 Maret 2027) dengan satu bis
 * Sampit 40 kursi, lewat HTTP seperti admin. Jam palsu: 10 Februari 2027 09.00 WIB.
 */
trait PendaftaranTerbuka
{
    protected User $admin;

    protected function siapkanPendaftaranTerbuka(): void
    {
        $this->admin = User::factory()->peran(Peran::Admin)->create();
        $this->actingAs($this->admin)->post('/admin/program', [
            'nama' => 'Mudik Gratis Lebaran 2027',
            'buka_pada' => '2027-02-01T08:00',
            'tutup_pada' => '2027-02-28T16:00',
            'tanggal_berangkat' => '2027-03-07',
        ])->assertSessionHasNoErrors();
        $this->post('/admin/bis', ['rute_id' => $this->idRute('Sampit'), 'nomor' => 'S-01', 'kapasitas' => 40])
            ->assertSessionHasNoErrors();
        $this->post('/logout');

        $this->travelTo(Carbon::parse('2027-02-10 09:00'));
    }

    /** Id hanya dipakai untuk menyusun isian formulir; perilaku diperiksa lewat halaman. */
    protected function idRute(string $nama): int
    {
        return Rute::where('nama', $nama)->value('id');
    }

    /**
     * @param  array<string, mixed>  $ubah
     * @return TestResponse<Response>
     */
    protected function daftar(array $ubah = []): TestResponse
    {
        return $this->post('/daftar', [
            'nomor_kk' => '6271010101090001',
            'nama_pendaftar' => 'Siti Aminah',
            'nomor_whatsapp' => '0812-3456-7890',
            'rute_id' => $this->idRute('Sampit'),
            'penumpang' => [['nama' => 'Siti Aminah', 'nik' => '6271014505900002']],
            'file_kk' => UploadedFile::fake()->create('kk.pdf', 300, 'application/pdf'),
            'setuju_pdp' => '1',
            ...$ubah,
        ]);
    }

    /** @param TestResponse<Response> $respons */
    protected function kodeDari(TestResponse $respons): string
    {
        $respons->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(1, preg_match('#/status/([A-Z0-9]+)$#', (string) $respons->headers->get('Location'), $cocok));

        return $cocok[1];
    }

    /** Verifikator menerima pendaftaran; sesudahnya tidak ada yang login. */
    protected function diterimaVerifikator(string $kode): void
    {
        $this->actingAs(User::factory()->peran(Peran::Verifikator)->create())
            ->post("/verifikator/pendaftaran/{$kode}/terima")->assertSessionHasNoErrors();
        $this->post('/logout');
    }
}
