<?php

namespace Tests\Concerns;

use Inertia\Testing\AssertableInertia;

/** Memeriksa data yang sampai ke halaman beranda, lewat HTTP seperti pengunjung. */
trait HalamanBeranda
{
    /** @return array<string, mixed> props halaman beranda */
    protected function beranda(): array
    {
        $respons = $this->get('/')->assertOk()
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->component('beranda'));

        return $respons->inertiaProps();
    }

    /** Sisa kuota 0 berarti rute tampil "Penuh". Orang menunggu hanya diperiksa kalau disebut. */
    protected function assertKuota(string $rute, int $sisa, ?int $menunggu = null): void
    {
        $data = array_column($this->beranda()['rute'], null, 'nama')[$rute] ?? null;

        $this->assertNotNull($data, "Rute {$rute} tidak ada di beranda.");
        $this->assertSame($sisa, $data['sisaKuota'], "Sisa kuota {$rute}.");
        if ($menunggu !== null) {
            $this->assertSame($menunggu, $data['orangMenunggu'], "Orang menunggu verifikasi {$rute}.");
        }
    }

    protected function assertTidakAdaYangMenunggu(): void
    {
        $this->assertSame([0, 0, 0, 0], array_column($this->beranda()['rute'], 'orangMenunggu'));
    }

    /** @param 'belum_dibuka'|'buka'|'ditutup' $status */
    protected function assertStatusJadwal(string $status): void
    {
        $this->assertSame($status, $this->beranda()['program']['status'] ?? null);
    }
}
