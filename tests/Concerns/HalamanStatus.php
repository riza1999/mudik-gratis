<?php

namespace Tests\Concerns;

use Inertia\Testing\AssertableInertia;

/** Memeriksa data yang sampai ke halaman status, lewat HTTP seperti pendaftar. */
trait HalamanStatus
{
    /** @return array<string, mixed> props halaman status */
    protected function halamanStatus(string $kode): array
    {
        return $this->get("/status/{$kode}")->assertOk()
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->component('status/lihat'))
            ->inertiaProps();
    }

    /** @param 'Menunggu verifikasi'|'Diterima'|'Ditolak' $label */
    protected function assertStatusPendaftaran(string $kode, string $label): void
    {
        $this->assertSame($label, $this->halamanStatus($kode)['status']['label']);
    }

    /** @param list<array{string, int, bool}> $harapan [nama, usia, balita], sesuai urutan tampil */
    protected function assertPenumpangDiStatus(string $kode, array $harapan): void
    {
        $this->assertSame($harapan, array_map(
            fn (array $p) => [$p['nama'], $p['usia'], $p['balita']],
            $this->halamanStatus($kode)['penumpang'],
        ));
    }
}
