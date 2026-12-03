<?php

namespace Tests\Concerns;

use Inertia\Testing\AssertableInertia;

/** Memeriksa data yang sampai ke formulir pendaftaran, lewat HTTP seperti pendaftar. */
trait HalamanFormulir
{
    /** @return array<string, mixed> props formulir pendaftaran */
    protected function formulirPendaftaran(): array
    {
        return $this->formulirDi('/daftar');
    }

    /** @return array<string, mixed> props formulir kirim ulang */
    protected function formulirKirimUlang(string $kode): array
    {
        return $this->formulirDi("/status/{$kode}/kirim-ulang");
    }

    /** @return array<string, mixed> */
    private function formulirDi(string $url): array
    {
        return $this->get($url)->assertOk()
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->component('pendaftaran/formulir'))
            ->inertiaProps();
    }

    protected function assertPilihanRute(string $rute, bool $penuh, string $teksKuota): void
    {
        $data = array_column($this->formulirPendaftaran()['rute'], null, 'nama')[$rute] ?? null;

        $this->assertNotNull($data, "Rute {$rute} tidak ada di formulir.");
        $this->assertSame([$penuh, $teksKuota], [$data['penuh'], $data['teksKuota']], "Pilihan rute {$rute}.");
    }
}
