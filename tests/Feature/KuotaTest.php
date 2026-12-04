<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Bis;
use App\Models\User;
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

    public function test_beranda_membawa_total_kuota_per_rute(): void
    {
        $this->diterimaVerifikator($this->kodeDari($this->daftarKk('6271010101090001', [self::DEWASA_1])));

        // Total kuota tidak berkurang oleh kursi yang sudah terpakai.
        $this->assertSame(3, array_column($this->beranda()['rute'], 'kuota', 'nama')['Sampit']);
        $this->assertKuota('Sampit', 2);
    }

    public function test_pendaftaran_yang_butuh_lebih_dari_sisa_kuota_ditolak(): void
    {
        $this->diterimaVerifikator($this->kodeDari($this->daftarKk('6271010101090001', [self::DEWASA_1, self::DEWASA_2])));

        $this->daftarKk('6271010101090002', [self::DEWASA_1, self::DEWASA_2])
            ->assertSessionHasErrors(['rute_id' => 'Kuota rute Sampit tidak cukup: sisa 1 kursi, pendaftaran ini butuh 2 kursi.']);

        $this->assertKuota('Sampit', 1);
    }

    public function test_balita_tidak_dihitung_saat_mengecek_sisa_kuota(): void
    {
        $this->daftarKk('6271010101090001', [self::DEWASA_1, self::DEWASA_2])->assertSessionHasNoErrors();

        $this->daftarKk('6271010101090002', [self::DEWASA_3, self::BALITA])->assertSessionHasNoErrors();
    }

    public function test_pendaftaran_ditolak_setelah_kursi_terakhir_diterima(): void
    {
        $this->diterimaVerifikator($this->kodeDari($this->daftarKk('6271010101090001', [self::DEWASA_1, self::DEWASA_2])));

        $this->diterimaVerifikator($this->kodeDari($this->daftarKk('6271010101090002', [self::DEWASA_3])));
        $this->daftarKk('6271010101090003', [self::DEWASA_3])
            ->assertSessionHasErrors(['rute_id' => 'Rute Sampit sudah penuh.']);
    }

    public function test_rute_penuh_ditandai_dan_tidak_bisa_dipilih_lalu_terbuka_lagi_saat_kursi_kembali(): void
    {
        $this->diterimaVerifikator($this->kodeDari($this->daftarKk('6271010101090001', [self::DEWASA_1, self::DEWASA_2, self::DEWASA_3])));

        $this->assertKuota('Sampit', 0);
        $this->assertPilihanRute('Sampit', true, 'Penuh');

        $this->ubahKapasitas('S-01', 5)->assertSessionHasNoErrors();
        $this->post('/logout');

        $this->assertKuota('Sampit', 2);
        $this->assertPilihanRute('Sampit', false, '2 kursi kosong');
        $this->daftarKk('6271010101090002', [self::DEWASA_1])->assertSessionHasNoErrors();
    }

    public function test_rute_tanpa_bis_ditandai_penuh(): void
    {
        $this->assertPilihanRute('Buntok', true, 'Penuh');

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
        $this->diterimaVerifikator($this->kodeDari($this->daftarKk('6271010101090001', [self::DEWASA_1, self::DEWASA_2, self::DEWASA_3])));

        $this->daftarKk('6271010101090002', [self::BALITA])
            ->assertSessionHasErrors(['rute_id' => 'Rute Sampit sudah penuh.']);
    }

    public function test_pendaftaran_menunggu_tidak_memakai_kuota(): void
    {
        $this->assertKuota('Sampit', 3);
        $this->assertTidakAdaYangMenunggu();

        $this->daftarKk('6271010101090001', [self::DEWASA_1, self::DEWASA_2, self::BALITA])->assertSessionHasNoErrors();
        // Yang menunggu boleh melebihi sisa kuota.
        $this->daftarKk('6271010101090002', [self::DEWASA_1, self::DEWASA_2])->assertSessionHasNoErrors();

        $teks = '3 kursi kosong, 4 orang menunggu verifikasi';   // balita tidak dihitung
        $this->assertKuota('Sampit', 3, 4);
        $this->assertPilihanRute('Sampit', false, $teks);
    }

    public function test_terima_memakai_kuota_dan_ditolak_kalau_kursi_tidak_cukup(): void
    {
        $a = $this->kodeDari($this->daftarKk('6271010101090001', [self::DEWASA_1, self::DEWASA_2]));
        $b = $this->kodeDari($this->daftarKk('6271010101090002', [self::DEWASA_1, self::DEWASA_2]));
        $this->diterimaVerifikator($a);
        $this->assertKuota('Sampit', 1, 2);

        $this->actingAs(User::factory()->peran(Peran::Verifikator)->create());
        $this->assertSame(1, $this->antreanVerifikator()['Sampit']['sisaKuota']);
        $this->assertSame(1, $this->detailVerifikator($b)['pendaftaran']['sisaKuota']);
        $this->post("/verifikator/pendaftaran/{$b}/terima")->assertSessionHasErrors([
            'pendaftaran' => 'Tidak bisa diterima: sisa kuota rute Sampit 1 kursi, pendaftaran ini butuh 2 kursi.',
        ]);
        $this->assertSame('Menunggu verifikasi', $this->detailVerifikator($b)['pendaftaran']['status']);

        $this->post("/verifikator/pendaftaran/{$b}/tolak", ['alasan' => 'kuota_penuh'])->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->assertStringContainsString('Kuota rute penuh.', $this->halamanStatus($b)['alasanPenolakan']);
    }

    public function test_rute_penuh_tetap_menyebut_yang_menunggu(): void
    {
        $a = $this->kodeDari($this->daftarKk('6271010101090001', [self::DEWASA_1, self::DEWASA_2, self::DEWASA_3]));
        $this->daftarKk('6271010101090002', [self::DEWASA_1])->assertSessionHasNoErrors();
        $this->diterimaVerifikator($a);

        $this->assertKuota('Sampit', 0, 1);
    }

    public function test_balita_saja_tidak_bisa_diterima_di_rute_tanpa_bis(): void
    {
        $kode = $this->kodeDari($this->daftarKk('6271010101090001', [self::BALITA]));
        $this->actingAs($this->admin)->delete('/admin/bis/'.Bis::where('nomor', 'S-01')->value('id'))->assertSessionHasNoErrors();

        $this->actingAs(User::factory()->peran(Peran::Verifikator)->create())
            ->post("/verifikator/pendaftaran/{$kode}/terima")
            ->assertSessionHasErrors(['pendaftaran' => 'Tidak bisa diterima: rute Sampit belum punya bis.']);
    }

    public function test_tanggal_berangkat_tidak_bisa_diubah_kalau_kursi_diterima_melampaui_kuota(): void
    {
        $this->ubahKapasitas('S-01', 1)->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->diterimaVerifikator($this->kodeDari($this->daftarKk('6271010101090001', [self::DEWASA_1, self::BALITA])));

        $this->actingAs($this->admin)->put($this->urlProgram(), [
            'nama' => 'Mudik Gratis Lebaran 2027',
            'buka_pada' => '2027-02-01T08:00',
            'tutup_pada' => '2027-02-28T16:00',
            'tanggal_berangkat' => '2027-06-15',   // balita sudah 2 tahun
        ])->assertSessionHasErrors([
            'tanggal_berangkat' => 'Tanggal keberangkatan tidak bisa diubah: kursi pendaftaran diterima akan melampaui kuota '
                .'(rute Sampit kelebihan 1 kursi). Tambah kapasitas bisnya dulu.',
        ]);
    }
}
