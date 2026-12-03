<?php

namespace Tests\Feature;

use App\Models\Pendaftaran;
use App\Support\QrKode;
use Illuminate\Support\Carbon;
use Tests\Concerns\HalamanAdmin;
use Tests\Concerns\PembagianSampit;
use Tests\TestCase;

/** Pindah manual, umumkan, dan nomor bis di halaman status. Rute Sampit: S-01 (5 kursi) dan S-02 (4 kursi). */
class UmumkanPembagianTest extends TestCase
{
    use HalamanAdmin, PembagianSampit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPembagianSampit();
    }

    /** @return \Illuminate\Testing\TestResponse<\Symfony\Component\HttpFoundation\Response> */
    private function pindah(string $kode, string $nomorBis): \Illuminate\Testing\TestResponse
    {
        return $this->put("/admin/pendaftaran/{$kode}/bis", ['bis_id' => $this->idBis($nomorBis)]);
    }

    /** @return \Illuminate\Testing\TestResponse<\Symfony\Component\HttpFoundation\Response> */
    private function umumkan(string $rute = 'Sampit'): \Illuminate\Testing\TestResponse
    {
        return $this->post($this->urlRute($rute).'/umumkan');
    }

    public function test_admin_memindahkan_pendaftaran_ke_bis_lain_yang_cukup(): void
    {
        $a = $this->daftarKeluarga('Keluarga A', 3);
        $c = $this->daftarKeluarga('Keluarga C', 2);
        $this->terima($a);
        $this->terima($c);
        $this->actingAs($this->admin)->post($this->urlRute());   // A dan C → S-01

        $this->pindah($c, 'S-02')->assertRedirect($this->urlRute())->assertSessionHasNoErrors();

        $this->assertSame(['S-01 3/5' => ['Keluarga A'], 'S-02 2/4' => ['Keluarga C']], $this->isiBis($this->urlRute()));
        $this->get('/admin/log')->assertSeeInOrder(['Pindah bis', "Pendaftaran {$c}", 'S-01 → S-02']);
    }

    public function test_pemindahan_ditolak_kalau_kursi_bis_tujuan_tidak_cukup(): void
    {
        $a = $this->daftarKeluarga('Keluarga A', 3);
        $c = $this->daftarKeluarga('Keluarga C', 2);
        $this->terima($a);
        $this->terima($c);
        $this->actingAs($this->admin)->post($this->urlRute());
        $this->pindah($c, 'S-02');

        $this->pindah($a, 'S-02')->assertSessionHasErrors(['pembagian' => 'Kursi bis S-02 tidak cukup: perlu 3, sisa 2.']);

        $this->assertSame(['S-01 3/5' => ['Keluarga A'], 'S-02 2/4' => ['Keluarga C']], $this->isiBis($this->urlRute()));
    }

    public function test_pendaftaran_tidak_muat_bisa_ditempatkan_ke_bis_yang_cukup(): void
    {
        foreach (['A', 'B', 'C'] as $nama) {
            $kode[$nama] = $this->daftarKeluarga("Keluarga {$nama}", 3);
            $this->terima($kode[$nama]);
        }
        $this->actingAs($this->admin)->post($this->urlRute());   // A → S-01 (sisa 2), B → S-02 (sisa 1), C tidak muat
        $this->put('/admin/bis/'.$this->idBis('S-01'), ['nomor' => 'S-01', 'kapasitas' => 6]);

        $this->pindah($kode['C'], 'S-02')->assertSessionHasErrors(['pembagian' => 'Kursi bis S-02 tidak cukup: perlu 3, sisa 1.']);
        $this->pindah($kode['C'], 'S-01')->assertSessionHasNoErrors();

        $this->assertSame(['Keluarga A', 'Keluarga C'], $this->isiBis($this->urlRute())['S-01 6/6']);
        $this->assertSame([], $this->tidakMuat($this->urlRute()));
    }

    public function test_bis_tujuan_harus_di_rute_yang_sama(): void
    {
        $this->actingAs($this->admin)->post('/admin/bis', ['rute_id' => $this->idRute('Buntok'), 'nomor' => 'B-01', 'kapasitas' => 10]);
        $this->post('/logout');
        $a = $this->daftarKeluarga('Keluarga A', 2);
        $this->terima($a);
        $this->actingAs($this->admin)->post($this->urlRute());

        $this->pindah($a, 'B-01')->assertSessionHasErrors(['pembagian' => 'Bis tujuan harus di rute Sampit.']);
    }

    public function test_pemindahan_perlu_draf_pembagian(): void
    {
        $a = $this->daftarKeluarga('Keluarga A', 2);
        $this->terima($a);

        $this->actingAs($this->admin)->pindah($a, 'S-01')
            ->assertSessionHasErrors(['pembagian' => 'Buat pembagian rute Sampit dulu.']);
    }

    public function test_umumkan_ditolak_selama_ada_pendaftaran_diterima_tanpa_bis(): void
    {
        foreach (['A', 'B', 'C'] as $nama) {
            $this->terima($this->daftarKeluarga("Keluarga {$nama}", 3));
        }
        $this->actingAs($this->admin)->post($this->urlRute());   // C tidak muat

        $pesan = 'Pembagian belum bisa diumumkan: 1 pendaftaran diterima belum punya bis.';
        $this->tutupPendaftaran();
        $this->assertSame($pesan, $this->pembagianAdmin($this->urlRute())['pesanBlokirUmumkan']);
        $this->umumkan()->assertSessionHasErrors(['pembagian' => $pesan]);

        $this->assertNull($this->pembagianAdmin($this->urlRute())['pembagian']['diumumkanPada']);
    }

    public function test_umumkan_ditolak_selama_ada_bis_kelebihan_muatan(): void
    {
        $this->terima($this->daftarKeluarga('Keluarga A', 3));
        $this->terima($this->daftarKeluarga('Keluarga C', 2));
        $this->actingAs($this->admin)->post($this->urlRute());   // A dan C → S-01 (5 kursi)
        $this->put('/admin/bis/'.$this->idBis('S-01'), ['nomor' => 'S-01', 'kapasitas' => 3]);

        $this->tutupPendaftaran();
        $this->umumkan()->assertSessionHasErrors(['pembagian' => 'Pembagian belum bisa diumumkan: bis S-01 kelebihan 2 kursi.']);
    }

    public function test_umumkan_ditolak_selama_pendaftaran_belum_ditutup(): void
    {
        $this->terima($this->daftarKeluarga('Keluarga A', 2));
        $this->actingAs($this->admin)->post($this->urlRute());   // draf boleh saat pendaftaran buka

        $pesan = 'Pembagian belum bisa diumumkan: pendaftaran belum ditutup.';
        $this->assertSame($pesan, $this->pembagianAdmin($this->urlRute())['pesanBlokirUmumkan']);
        $this->umumkan()->assertSessionHasErrors(['pembagian' => $pesan]);
        $this->assertNull($this->pembagianAdmin($this->urlRute())['pembagian']['diumumkanPada']);
    }

    public function test_umumkan_bisa_setelah_lewat_jadwal_tutup(): void
    {
        $this->terima($this->daftarKeluarga('Keluarga A', 2));
        $this->actingAs($this->admin)->post($this->urlRute());
        $this->travelTo(Carbon::parse('2027-02-28 16:00'));

        $this->actingAs($this->admin)->umumkan()->assertSessionHasNoErrors();
    }

    public function test_pendaftaran_tidak_bisa_dibuka_lagi_setelah_ada_rute_diumumkan(): void
    {
        $this->terima($this->daftarKeluarga('Keluarga A', 2));
        $this->tutupPendaftaran();
        $this->actingAs($this->admin)->post($this->urlRute());
        $this->umumkan()->assertSessionHasNoErrors();
        $pesan = 'Pendaftaran tidak bisa dibuka lagi: sudah ada pembagian yang diumumkan.';

        $this->assertFalse($this->programAdmin()['bisaBukaKembali']);
        $this->post('/admin/program/buka-kembali')->assertSessionHasErrors(['program' => $pesan]);
        $program = [
            'nama' => 'Mudik Gratis Lebaran 2027',
            'buka_pada' => '2027-02-15T08:00',   // jadi "belum dibuka"
            'tutup_pada' => '2027-02-28T16:00',
            'tanggal_berangkat' => '2027-03-07',
        ];
        // Tutup manual masih aktif, jadi status tetap ditutup dan perubahan jadwal diterima.
        $this->put('/admin/program', $program)->assertSessionHasNoErrors();

        // Setelah jadwal tutup lewat, membatalkan tutup manual tidak membuka apa pun.
        $this->travelTo(Carbon::parse('2027-03-01 09:00'));
        $this->actingAs($this->admin)->post('/admin/program/buka-kembali')->assertSessionHasNoErrors();
        $this->put('/admin/program', [...$program, 'tutup_pada' => '2027-03-05T16:00'])
            ->assertSessionHasErrors(['tutup_pada' => $pesan]);
        $this->put('/admin/program', [...$program, 'buka_pada' => '2027-03-02T08:00', 'tutup_pada' => '2027-03-05T16:00'])
            ->assertSessionHasErrors(['buka_pada' => $pesan]);
        $this->get('/admin/log')->assertDontSee('2027-03-05');
    }

    public function test_umumkan_perlu_draf_pembagian(): void
    {
        $this->actingAs($this->admin)->umumkan()->assertSessionHasErrors(['pembagian' => 'Buat pembagian rute Sampit dulu.']);
    }

    public function test_umumkan_mengunci_pembagian_rute_itu_saja(): void
    {
        $this->actingAs($this->admin)->post('/admin/bis', ['rute_id' => $this->idRute('Buntok'), 'nomor' => 'B-01', 'kapasitas' => 10]);
        $this->post('/logout');
        $a = $this->daftarKeluarga('Keluarga A', 2);
        $this->terima($a);
        $this->actingAs($this->admin)->post($this->urlRute());

        $this->tutupPendaftaran();
        $this->umumkan()->assertRedirect($this->urlRute())->assertSessionHasNoErrors();

        $terkunci = 'Pembagian rute Sampit sudah diumumkan dan tidak bisa diubah.';
        $this->assertNotNull($this->pembagianAdmin($this->urlRute())['pembagian']['diumumkanPada']);
        $this->post($this->urlRute())->assertSessionHasErrors(['pembagian' => $terkunci]);
        $this->pindah($a, 'S-02')->assertSessionHasErrors(['pembagian' => $terkunci]);
        $this->umumkan()->assertSessionHasErrors(['pembagian' => $terkunci]);
        $daftar = array_column($this->halamanAdmin('/admin/pembagian', 'admin/pembagian-daftar')['daftarRute'], null, 'nama');
        $this->assertNotNull($daftar['Sampit']['diumumkanPada']);
        $this->get('/admin/log')->assertSeeInOrder(['Umumkan pembagian', 'Pembagian Sampit']);

        // Rute lain belum diumumkan dan masih bisa dibuat pembagiannya.
        $this->post($this->urlRute('Buntok'))->assertSessionHasNoErrors();
        $buntok = $this->pembagianAdmin($this->urlRute('Buntok'))['pembagian'];
        $this->assertNotNull($buntok);
        $this->assertNull($buntok['diumumkanPada']);
    }

    public function test_umumkan_ditolak_selama_ada_pendaftaran_menunggu_di_rute_itu(): void
    {
        $this->terima($this->daftarKeluarga('Keluarga A', 2));
        $this->actingAs($this->admin)->post($this->urlRute());
        $this->post('/logout');
        $this->daftarKeluarga('Keluarga Baru', 1);   // masuk setelah draf dibuat
        $this->tutupPendaftaran();

        $pesan = 'Pembagian belum bisa diumumkan: masih ada 1 pendaftaran menunggu di rute Sampit.';
        $this->assertSame($pesan, $this->pembagianAdmin($this->urlRute())['pesanBlokirUmumkan']);
        $this->umumkan()->assertSessionHasErrors(['pembagian' => $pesan]);
        $this->assertNull($this->pembagianAdmin($this->urlRute())['pembagian']['diumumkanPada']);
    }

    public function test_bis_di_rute_yang_sudah_diumumkan_tidak_bisa_dihapus(): void
    {
        $this->actingAs($this->admin)->post('/admin/bis', ['rute_id' => $this->idRute('Buntok'), 'nomor' => 'B-01', 'kapasitas' => 10]);
        $this->post('/logout');
        $this->terima($this->daftarKeluarga('Keluarga A', 2));
        $this->actingAs($this->admin)->post($this->urlRute());   // A → S-01, S-02 kosong
        $this->tutupPendaftaran();
        $this->umumkan()->assertSessionHasNoErrors();

        foreach (['S-01', 'S-02'] as $nomor) {
            $this->delete('/admin/bis/'.$this->idBis($nomor))->assertSessionHasErrors([
                'bis' => "Bis {$nomor} tidak bisa dihapus: pembagian rute Sampit sudah diumumkan.",
            ]);
        }
        $this->assertSame(['S-01', 'S-02'], array_keys($this->bisAdmin()['Sampit']));

        $this->delete('/admin/bis/'.$this->idBis('B-01'))->assertSessionHasNoErrors();
    }

    public function test_kapasitas_bis_yang_diumumkan_tidak_bisa_turun_di_bawah_kursi_terisi(): void
    {
        $this->terima($this->daftarKeluarga('Keluarga A', 3));
        $this->actingAs($this->admin)->post($this->urlRute());   // A → S-01
        $this->tutupPendaftaran();
        $this->umumkan()->assertSessionHasNoErrors();
        $url = '/admin/bis/'.$this->idBis('S-01');

        $this->put($url, ['nomor' => 'S-01', 'kapasitas' => 2])->assertSessionHasErrors([
            'kapasitas' => 'Kapasitas tidak bisa dikurangi: bis S-01 sudah diumumkan dan terisi 3 kursi.',
        ]);
        $this->assertArrayHasKey('S-01 3/5', $this->isiBis($this->urlRute()));

        $this->put($url, ['nomor' => 'S-01', 'kapasitas' => 3])->assertSessionHasNoErrors();
        $this->put($url, ['nomor' => 'S-01', 'kapasitas' => 8])->assertSessionHasNoErrors();
    }

    public function test_nomor_bis_yang_sudah_diumumkan_ke_pendaftar_tidak_bisa_diganti(): void
    {
        $a = $this->daftarKeluarga('Keluarga A', 3);
        $this->terima($a);
        $this->actingAs($this->admin)->post($this->urlRute());   // A → S-01, S-02 kosong
        $this->tutupPendaftaran();
        $this->umumkan()->assertSessionHasNoErrors();

        $this->put('/admin/bis/'.$this->idBis('S-01'), ['nomor' => 'S-09', 'kapasitas' => 5])->assertSessionHasErrors([
            'nomor' => 'Nomor bis S-01 tidak bisa diganti: sudah diumumkan ke pendaftar.',
        ]);
        // Bis tanpa pendaftaran belum diumumkan ke siapa pun, jadi masih bisa diperbaiki.
        $this->put('/admin/bis/'.$this->idBis('S-02'), ['nomor' => 'S-08', 'kapasitas' => 4])->assertSessionHasNoErrors();

        $this->assertSame(['nomor' => 'S-01'], $this->halamanStatus($a)['bis']);
    }

    public function test_koreksi_usia_tidak_bisa_membuat_bis_yang_diumumkan_kelebihan_muatan(): void
    {
        $a = $this->daftarKeluarga('Keluarga A', 3, balita: 1);
        $b = $this->daftarKeluarga('Keluarga B', 2, balita: 1);
        $this->terima($a);
        $this->terima($b);
        $this->actingAs($this->admin)->put('/admin/bis/'.$this->idBis('S-01'), ['nomor' => 'S-01', 'kapasitas' => 3]);
        $this->post($this->urlRute());   // A → S-01 (penuh), B → S-02 (sisa 2)
        $this->tutupPendaftaran();
        $this->umumkan()->assertSessionHasNoErrors();
        $this->actingAs($this->verifikator);

        $this->post($this->urlKoreksiBalita($a), ['usia' => 5])->assertSessionHasErrors([
            'usia' => 'Koreksi ini membuat Keluarga A balita memakai kursi, tetapi bis S-01 yang sudah diumumkan sudah penuh.',
        ]);
        $this->assertContains(true, array_column($this->halamanStatus($a)['penumpang'], 'balita'));

        $this->post($this->urlKoreksiBalita($b), ['usia' => 5])->assertSessionHasNoErrors();
    }

    public function test_ubah_tanggal_berangkat_tidak_bisa_membuat_bis_yang_diumumkan_kelebihan_muatan(): void
    {
        $a = $this->daftarKeluarga('Keluarga A', 3, balita: 1);   // balita lahir 10 Juni 2025
        $this->terima($a);
        $this->actingAs($this->admin)->put('/admin/bis/'.$this->idBis('S-01'), ['nomor' => 'S-01', 'kapasitas' => 3]);
        $this->post($this->urlRute());
        $this->tutupPendaftaran();
        $this->umumkan()->assertSessionHasNoErrors();
        $program = [
            'nama' => 'Mudik Gratis Lebaran 2027',
            'buka_pada' => '2027-02-01T08:00',
            'tutup_pada' => '2027-02-28T16:00',
            'tanggal_berangkat' => '2027-06-15',   // balita sudah 2 tahun
        ];

        $this->put('/admin/program', $program)->assertSessionHasErrors([
            'tanggal_berangkat' => 'Tanggal keberangkatan tidak bisa diubah: bis yang sudah diumumkan akan kelebihan muatan '
                .'(S-01 rute Sampit kelebihan 1 kursi). Tambah kapasitas bisnya dulu.',
        ]);
        $this->assertContains(true, array_column($this->halamanStatus($a)['penumpang'], 'balita'));
        $this->get('/admin/log')->assertDontSee('tanggal keberangkatan');

        $this->put('/admin/bis/'.$this->idBis('S-01'), ['nomor' => 'S-01', 'kapasitas' => 4]);
        $this->put('/admin/program', $program)->assertSessionHasNoErrors();
        $this->assertNotContains(true, array_column($this->halamanStatus($a)['penumpang'], 'balita'));
    }

    /** Id penumpang hanya dipakai untuk menyusun URL; perilaku diperiksa lewat halaman. */
    private function urlKoreksiBalita(string $kode): string
    {
        $penumpang = Pendaftaran::where('kode', $kode)->firstOrFail()->penumpang()->where('nama', 'like', '% balita')->firstOrFail();

        return "/verifikator/pendaftaran/{$kode}/penumpang/{$penumpang->id}/usia";
    }

    public function test_halaman_status_menampilkan_nomor_bis_dan_qr_setelah_diumumkan(): void
    {
        $a = $this->daftarKeluarga('Keluarga A', 2);
        $this->terima($a);
        // Diterima tetapi nomor null: halaman menulis bahwa nomor bis akan diumumkan.
        $belumDiumumkan = function () use ($a) {
            $status = $this->halamanStatus($a);
            $this->assertSame(['nomor' => null], $status['bis']);
            $this->assertNull($status['qr']);
            $this->assertFalse($status['diarsipkan']);
        };

        $belumDiumumkan();

        $this->actingAs($this->admin)->post($this->urlRute());
        $this->post('/logout');
        $belumDiumumkan();

        $this->tutupPendaftaran();
        $this->actingAs($this->admin)->umumkan();
        $this->post('/logout');
        $status = $this->halamanStatus($a);
        $this->assertSame(['nomor' => 'S-01'], $status['bis']);
        $this->assertSame(QrKode::svg($a), $status['qr']);
    }

    public function test_halaman_status_pendaftar_belum_diterima_tidak_menyebut_bis(): void
    {
        $a = $this->daftarKeluarga('Keluarga A', 2);

        $status = $this->halamanStatus($a);
        $this->assertNull($status['bis']);
        $this->assertNull($status['qr']);
    }

    public function test_pindah_dan_umumkan_hanya_untuk_admin(): void
    {
        $a = $this->daftarKeluarga('Keluarga A', 2);
        $this->terima($a);

        $this->actingAs($this->verifikator)->pindah($a, 'S-01')->assertForbidden();
        $this->umumkan()->assertForbidden();
    }
}
