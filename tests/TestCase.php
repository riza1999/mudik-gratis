<?php

namespace Tests;

use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\HalamanBeranda;
use Tests\Concerns\HalamanFormulir;
use Tests\Concerns\HalamanStatus;
use Tests\Concerns\HalamanVerifikator;

/**
 * Dasar semua tes.
 *
 * - Database uji: SQLite di memori, dibuat ulang per tes (RefreshDatabase).
 * - Penyimpanan file palsu: disk `kk` diganti disk sementara (Storage::fake).
 * - Jam palsu: atur dengan $this->travelTo(...) atau $this->travel(...);
 *   kode aplikasi selalu membaca jam lewat now().
 */
abstract class TestCase extends BaseTestCase
{
    use HalamanBeranda;
    use HalamanFormulir;
    use HalamanStatus;
    use HalamanVerifikator;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('kk');
        // Tes tidak boleh bergantung pada aset hasil `npm run build`.
        $this->withoutVite();
        // Aplikasi tidak memakai SSR; tanpa ini, `npm run dev` yang berjalan membuat tes menghubunginya.
        config(['inertia.ssr.enabled' => false]);
    }

    /** URL halaman atau aksi program pertama yang dibuat dalam tes (id hanya untuk menyusun URL). */
    protected function urlProgram(string $aksi = ''): string
    {
        return '/admin/program/'.Program::query()->min('id').$aksi;
    }

    /**
     * Membuat program lewat HTTP seperti admin yang sedang login.
     *
     * @param  array<string, string>  $isian
     * @return string URL halaman program itu
     */
    protected function buatProgramDisiapkan(array $isian): string
    {
        $respons = $this->post('/admin/program', $isian)->assertSessionHasNoErrors()->assertRedirect();

        return (string) parse_url((string) $respons->headers->get('Location'), PHP_URL_PATH);
    }

    /**
     * Membuat lalu mengaktifkan program, lewat HTTP seperti admin yang sedang login.
     *
     * @param  array<string, string>  $isian
     * @return string URL halaman program itu
     */
    protected function buatProgramAktif(array $isian): string
    {
        $url = $this->buatProgramDisiapkan($isian);
        $this->post("{$url}/aktifkan")->assertSessionHasNoErrors();

        return $url;
    }

    /**
     * Memastikan nilai data pribadi tidak ada di mana pun dalam respons, termasuk props Inertia.
     * Dipakai juga untuk nilai lain yang tidak boleh sampai ke browser (mis. kata sandi, tautan wa.me).
     *
     * @param  TestResponse<Response>  $respons
     */
    protected function assertTanpaDataPribadi(TestResponse $respons, string ...$nilai): void
    {
        $this->assertNotSame([], $nilai);
        $isi = (string) $respons->getContent();

        foreach ($nilai as $satu) {
            // Juga bentuk ter-escape JSON, seperti di props Inertia.
            foreach ([$satu, trim((string) json_encode($satu), '"')] as $bentuk) {
                $this->assertStringNotContainsString($bentuk, $isi, "Data pribadi {$satu} bocor ke respons.");
            }
        }
    }
}
