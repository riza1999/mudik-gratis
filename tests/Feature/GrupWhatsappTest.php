<?php

namespace Tests\Feature;

use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\HalamanAdmin;
use Tests\Concerns\HalamanStatus;
use Tests\Concerns\PembagianSampit;
use Tests\TestCase;

/** Link grup WhatsApp per rute per program: diatur admin, tampil di halaman status pendaftaran diterima. */
class GrupWhatsappTest extends TestCase
{
    use HalamanAdmin, HalamanStatus, PembagianSampit;

    private const LINK = 'https://chat.whatsapp.com/AbCdEf123456';

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPembagianSampit();
    }

    /** @return TestResponse<Response> */
    private function aturGrup(string $rute, ?string $link, ?string $url = null): TestResponse
    {
        return $this->actingAs($this->admin)
            ->put(($url ?? $this->urlProgram())."/rute/{$this->idRute($rute)}/grup-whatsapp", ['link' => $link]);
    }

    /** @return array<string, string|null> nama rute => link grup di halaman program */
    private function grupDiAdmin(): array
    {
        $this->actingAs($this->admin);

        return array_column($this->programAdmin()['daftarRute'], 'grupWhatsapp', 'nama');
    }

    public function test_admin_mengatur_link_grup_per_rute(): void
    {
        $this->aturGrup('Sampit', self::LINK)->assertRedirect($this->urlProgram())->assertSessionHasNoErrors();

        $grup = $this->grupDiAdmin();
        $this->assertSame(self::LINK, $grup['Sampit']);
        $this->assertNull($grup['Buntok']);
    }

    public function test_hanya_link_undangan_grup_whatsapp_yang_diterima(): void
    {
        $pesan = ['link' => 'Link harus link undangan grup WhatsApp (https://chat.whatsapp.com/...).'];
        foreach (['https://wa.me/6281234567890', 'http://chat.whatsapp.com/AbCdEf123456', 'https://chat.whatsapp.com.contoh.id/Ab', 'https://chat.whatsapp.com/'] as $salah) {
            $this->aturGrup('Sampit', $salah)->assertSessionHasErrors($pesan);
        }

        $this->assertNull($this->grupDiAdmin()['Sampit']);
    }

    public function test_link_bisa_diganti_lalu_dikosongkan(): void
    {
        $baru = 'https://chat.whatsapp.com/XyZ987?mode=ems_copy_t';
        $this->aturGrup('Sampit', self::LINK);
        $this->aturGrup('Sampit', $baru)->assertSessionHasNoErrors();
        $this->assertSame($baru, $this->grupDiAdmin()['Sampit']);

        $this->aturGrup('Sampit', '')->assertSessionHasNoErrors();
        $this->assertNull($this->grupDiAdmin()['Sampit']);
    }

    public function test_rute_di_luar_program_dan_program_arsip_tidak_bisa_diatur(): void
    {
        $this->actingAs($this->admin)->delete($this->urlProgram("/rute/{$this->idRute('Buntok')}"))->assertSessionHasNoErrors();
        $this->aturGrup('Buntok', self::LINK)->assertNotFound();

        $this->tutupPendaftaran();
        $this->post($this->urlProgram('/arsip'))->assertSessionHasNoErrors();
        $this->aturGrup('Sampit', self::LINK)->assertNotFound();
    }

    public function test_halaman_status_menampilkan_grup_hanya_untuk_pendaftaran_diterima(): void
    {
        $menunggu = $this->daftarKeluarga('Keluarga A', 1);
        $diterima = $this->daftarKeluarga('Keluarga B', 1);
        $this->terima($diterima);

        // Belum diisi: pendaftar diterima diberi tahu bahwa link akan dibagikan.
        $this->assertSame(['link' => null], $this->halamanStatus($diterima)['grupWhatsapp']);

        $this->aturGrup('Sampit', self::LINK);
        $this->post('/logout');

        $this->assertSame(['link' => self::LINK], $this->halamanStatus($diterima)['grupWhatsapp']);
        $this->assertNull($this->halamanStatus($menunggu)['grupWhatsapp']);
    }

    public function test_pendaftaran_ditolak_tidak_melihat_grup(): void
    {
        $this->aturGrup('Sampit', self::LINK);
        $kode = $this->daftarKeluarga('Keluarga A', 1);
        $this->actingAs($this->verifikator)
            ->post("/verifikator/pendaftaran/{$kode}/tolak", ['alasan' => 'lainnya', 'catatan' => 'uji'])
            ->assertSessionHasNoErrors();
        $this->post('/logout');

        $this->assertNull($this->halamanStatus($kode)['grupWhatsapp']);
    }

    public function test_grup_disembunyikan_setelah_program_diarsipkan(): void
    {
        $this->aturGrup('Sampit', self::LINK);
        $kode = $this->daftarKeluarga('Keluarga A', 1);
        $this->terima($kode);

        $this->tutupPendaftaran();
        $this->post($this->urlProgram('/arsip'))->assertSessionHasNoErrors();
        $this->post('/logout');

        $this->assertNull($this->halamanStatus($kode)['grupWhatsapp']);
    }

    public function test_perubahan_grup_tercatat_di_log_audit(): void
    {
        $this->aturGrup('Sampit', self::LINK);
        $this->aturGrup('Sampit', '');

        $this->assertLogBerurutan([
            'Ubah grup WhatsApp', 'Program Mudik Gratis Lebaran 2027', 'rute Sampit: dikosongkan',
            'Ubah grup WhatsApp', 'Program Mudik Gratis Lebaran 2027', 'rute Sampit: '.self::LINK,
        ]);
    }
}
