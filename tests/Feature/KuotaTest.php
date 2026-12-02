<?php

namespace Tests\Feature;

use App\Models\Bis;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\PendaftaranTerbuka;
use Tests\TestCase;

/** Rute Sampit dibuat hanya 3 kursi supaya cepat penuh. */
class KuotaTest extends TestCase
{
    use PendaftaranTerbuka;

    private const DEWASA_1 = ['nama' => 'Budi Santoso', 'nik' => '6271011505850001'];

    private const DEWASA_2 = ['nama' => 'Siti Aminah', 'nik' => '6271014505900002'];

    private const DEWASA_3 = ['nama' => 'Rani Santoso', 'nik' => '6271015203100003'];

    private const BALITA = ['nama' => 'Dimas Santoso', 'nik' => '6271011006250004'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPendaftaranTerbuka();
        $this->ubahKapasitas('S-01', 3)->assertSessionHasNoErrors();
        $this->post('/logout');
    }

    /** @return TestResponse<Response> */
    private function ubahKapasitas(string $nomor, int $kapasitas): TestResponse
    {
        return $this->actingAs($this->admin)
            ->put('/admin/bis/'.Bis::where('nomor', $nomor)->value('id'), ['nomor' => $nomor, 'kapasitas' => $kapasitas]);
    }

    /**
     * @param  list<array{nama: string, nik: string}>  $penumpang
     * @return TestResponse<Response>
     */
    private function daftarKk(string $nomorKk, array $penumpang): TestResponse
    {
        return $this->daftar(['nomor_kk' => $nomorKk, 'penumpang' => $penumpang]);
    }

    public function test_pendaftaran_yang_butuh_lebih_dari_sisa_kuota_ditolak(): void
    {
        $this->daftarKk('6271010101090001', [self::DEWASA_1, self::DEWASA_2])->assertSessionHasNoErrors();

        $this->daftarKk('6271010101090002', [self::DEWASA_1, self::DEWASA_2])
            ->assertSessionHasErrors(['rute_id' => 'Kuota rute Sampit tidak cukup: sisa 1 kursi, pendaftaran ini butuh 2 kursi.']);

        $this->get('/')->assertSeeInOrder(['Sampit', '1 kursi', 'Buntok']);
    }

    public function test_balita_tidak_dihitung_saat_mengecek_sisa_kuota(): void
    {
        $this->daftarKk('6271010101090001', [self::DEWASA_1, self::DEWASA_2])->assertSessionHasNoErrors();

        $this->daftarKk('6271010101090002', [self::DEWASA_3, self::BALITA])->assertSessionHasNoErrors();
    }

    public function test_kursi_terakhir_hanya_untuk_satu_pengiriman(): void
    {
        $this->daftarKk('6271010101090001', [self::DEWASA_1, self::DEWASA_2])->assertSessionHasNoErrors();

        $this->daftarKk('6271010101090002', [self::DEWASA_3])->assertSessionHasNoErrors();
        $this->daftarKk('6271010101090003', [self::DEWASA_3])
            ->assertSessionHasErrors(['rute_id' => 'Rute Sampit sudah penuh.']);
    }

    public function test_rute_penuh_ditandai_dan_tidak_bisa_dipilih_lalu_terbuka_lagi_saat_kursi_kembali(): void
    {
        $this->daftarKk('6271010101090001', [self::DEWASA_1, self::DEWASA_2, self::DEWASA_3])->assertSessionHasNoErrors();

        $this->get('/')->assertSeeInOrder(['Sampit', 'Penuh', 'Buntok']);
        $this->get('/daftar')
            ->assertSeeInOrder(['Sampit', 'penuh'])
            ->assertSee('value="'.$this->idRute('Sampit').'" disabled', false);

        $this->ubahKapasitas('S-01', 5)->assertSessionHasNoErrors();
        $this->post('/logout');

        $this->get('/')->assertSeeInOrder(['Sampit', '2 kursi', 'Buntok']);
        $this->get('/daftar')->assertSeeInOrder(['Sampit', 'sisa 2 kursi'])
            ->assertDontSee('value="'.$this->idRute('Sampit').'" disabled', false);
        $this->daftarKk('6271010101090002', [self::DEWASA_1])->assertSessionHasNoErrors();
    }

    public function test_rute_tanpa_bis_ditandai_penuh(): void
    {
        $this->get('/daftar')->assertSee('value="'.$this->idRute('Buntok').'" disabled', false);

        $this->daftar(['rute_id' => $this->idRute('Buntok')])
            ->assertSessionHasErrors(['rute_id' => 'Rute Buntok sudah penuh.']);
    }

    public function test_file_kk_tidak_tersimpan_saat_kuota_tidak_cukup(): void
    {
        $this->daftar(['rute_id' => $this->idRute('Buntok')])->assertSessionHasErrors('rute_id');

        Storage::disk('kk')->assertDirectoryEmpty('/');
    }

    public function test_pendaftaran_hanya_balita_tetap_ditolak_di_rute_penuh(): void
    {
        $this->daftarKk('6271010101090001', [self::DEWASA_1, self::DEWASA_2, self::DEWASA_3])->assertSessionHasNoErrors();

        $this->daftarKk('6271010101090002', [self::BALITA])
            ->assertSessionHasErrors(['rute_id' => 'Rute Sampit sudah penuh.']);
    }
}
