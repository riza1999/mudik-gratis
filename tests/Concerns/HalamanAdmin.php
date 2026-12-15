<?php

namespace Tests\Concerns;

use Illuminate\Testing\Constraints\SeeInOrder;
use Inertia\Testing\AssertableInertia;

/** Memeriksa data yang sampai ke halaman admin, lewat HTTP. Pengguna harus sudah login sebagai admin. */
trait HalamanAdmin
{
    /** @return array<string, mixed> props dashboard */
    protected function dashboardAdmin(): array
    {
        return $this->halamanAdmin('/admin', 'admin/dashboard');
    }

    /** @return list<string> nama pendaftar di daftar pendaftaran */
    protected function daftarPendaftaranAdmin(string $saringan = ''): array
    {
        return array_column($this->halamanAdmin("/admin/pendaftaran{$saringan}", 'admin/pendaftaran-daftar')['daftar'], 'nama');
    }

    /** @return array<string, mixed> props halaman detail */
    protected function detailAdmin(string $kode): array
    {
        return $this->halamanAdmin("/admin/pendaftaran/{$kode}", 'admin/pendaftaran');
    }

    /** @return array<string, mixed> props halaman satu program (disiapkan atau aktif) */
    protected function programAdmin(?string $url = null): array
    {
        return $this->halamanAdmin($url ?? $this->urlProgram(), 'admin/program');
    }

    /** @return list<array<string, mixed>> baris daftar semua program */
    protected function daftarProgramAdmin(): array
    {
        return $this->halamanAdmin('/admin/program', 'admin/program-daftar')['daftar'];
    }

    /** @return array<string, array<string, int>> nama rute => (nomor bis => kapasitas) */
    protected function bisAdmin(?string $url = null): array
    {
        return array_map(
            fn (array $rute) => array_column($rute['bis'], 'kapasitas', 'nomor'),
            array_column($this->programAdmin($url)['daftarRute'], null, 'nama'),
        );
    }

    /** @return array<string, array<string, mixed>> akun petugas per username */
    protected function akunAdmin(): array
    {
        return array_column($this->halamanAdmin('/admin/akun', 'admin/akun')['daftarAkun'], null, 'username');
    }

    /** @return array<string, mixed> props halaman pembagian satu rute */
    protected function pembagianAdmin(string $url): array
    {
        return $this->halamanAdmin($url, 'admin/pembagian');
    }

    /**
     * Isi pembagian satu rute, diringkas: kunci "nomor terisi/kapasitas" => nama pendaftar.
     *
     * @return array<string, list<string>>
     */
    protected function isiBis(string $url): array
    {
        $isi = [];
        foreach ($this->pembagianAdmin($url)['daftarBis'] as $bis) {
            $isi["{$bis['nomor']} {$bis['terisi']}/{$bis['kapasitas']}"] = array_column($bis['pendaftaran'], 'nama');
        }

        return $isi;
    }

    /** @return list<string> nama pendaftar yang diterima tetapi belum punya bis */
    protected function tidakMuat(string $url): array
    {
        return array_column($this->pembagianAdmin($url)['tidakMuat'], 'nama');
    }

    /** @return list<array<string, mixed>> catatan di halaman log audit */
    protected function logAdmin(string $saringan = ''): array
    {
        return $this->halamanAdmin("/admin/log{$saringan}", 'admin/log')['catatan'];
    }

    /** Isi tabel log sebagai teks, baris demi baris dari atas. */
    protected function isiLog(string $saringan = ''): string
    {
        return implode("\n", array_map(
            fn (array $c) => implode(' | ', [$c['waktu'], $c['pengguna'], $c['aksi'], $c['objek'], $c['ringkasan']]),
            $this->logAdmin($saringan),
        ));
    }

    /** @param list<string> $urutan */
    protected function assertLogBerurutan(array $urutan, string $saringan = ''): void
    {
        $this->assertThat($urutan, new SeeInOrder($this->isiLog($saringan)));
    }

    /**
     * Ringkasan satu rute di halaman program diarsipkan: pendaftar, menunggu, diterima, ditolak, kursi terpakai, kuota, kuota tersisa.
     *
     * @return list<int>
     */
    protected function ringkasanArsip(string $url, string $rute): array
    {
        $baris = array_column($this->halamanAdmin($url, 'admin/arsip')['daftarRute'], null, 'nama')[$rute];

        return [
            $baris['pendaftar'], $baris['status']['menunggu'], $baris['status']['diterima'], $baris['status']['ditolak'],
            $baris['kursiTerpakai'], $baris['kuota'], $baris['sisaKuota'],
        ];
    }

    /** @return array<string, mixed> */
    protected function halamanAdmin(string $url, string $komponen): array
    {
        return $this->get($url)->assertOk()
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->component($komponen))
            ->inertiaProps();
    }
}
