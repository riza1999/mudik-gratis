# Pola tes

Jalankan semua tes: `composer test`. Satu file: `php artisan test tests/Feature/LoginTest.php`.
Pemeriksaan tipe: `composer typecheck`.

Tes menguji perilaku yang terlihat dari luar, bukan detail internal. Ada dua seam:

## 1. Seam HTTP (`tests/Feature`)

Tes mengirim request seperti browser lalu memeriksa respons, isi halaman, atau perilaku berikutnya
(mis. bisa login atau tidak). Jangan memeriksa tabel database secara langsung kalau perilakunya
bisa diamati lewat HTTP.

Setiap tes turunan `Tests\TestCase` otomatis mendapat:

- **Database uji**: SQLite di memori, dibuat ulang per tes.
- **Penyimpanan file palsu**: disk `kk` (file KK) diganti disk sementara. Periksa dengan
  `Storage::disk('kk')->assertExists(...)`.
- **Tanpa aset build**: `withoutVite()`, jadi tes tidak butuh `npm run build`.
- **Halaman Inertia**: periksa halaman dan datanya dengan `assertInertia`, bukan HTML. Untuk beranda
  ada `beranda()`, `assertKuota()`, dan `assertStatusJadwal()` (`tests/Concerns/HalamanBeranda.php`);
  untuk halaman status `halamanStatus()`, `assertStatusPendaftaran()`, dan `assertPenumpangDiStatus()`
  (`tests/Concerns/HalamanStatus.php`); untuk formulir pendaftaran dan kirim ulang `formulirPendaftaran()`,
  `formulirKirimUlang()`, dan `assertPilihanRute()` (`tests/Concerns/HalamanFormulir.php`); untuk halaman
  verifikator `antreanVerifikator()`, `antreanRute()`, `cariVerifikator()`, dan `detailVerifikator()`
  (`tests/Concerns/HalamanVerifikator.php`); untuk halaman admin `dashboardAdmin()`,
  `daftarPendaftaranAdmin()`, `detailAdmin()`, `programAdmin()`, `daftarProgramAdmin()`, `bisAdmin()`, `akunAdmin()`,
  `pembagianAdmin()`, `isiBis()`, dan `tidakMuat()` (`tests/Concerns/HalamanAdmin.php`).
- **Data pribadi**: `assertTanpaDataPribadi($respons, ...)` memastikan nilai asli tidak ada di respons.
- **Jam palsu**: `$this->travelTo(Carbon::parse('2027-03-01 08:00'))`, `$this->travel(2)->days()`.
  Kode aplikasi wajib membaca jam lewat `now()`.

Untuk menyiapkan program lewat HTTP (login sebagai admin) ada `buatProgramDisiapkan()`,
`buatProgramAktif()` (empat rute, tanpa bis), `pilihRute()`, `idRute()`, dan `urlProgram()` (`tests/TestCase.php`).

Contoh: `tests/Feature/LoginTest.php` (login per peran), `tests/Feature/HakAksesTest.php`.

## 2. Modul logika murni (`tests/Unit`)

Modul tanpa database, HTTP, atau jam (mis. usia dari NIK, pembagian bis) diuji langsung lewat
antarmukanya. Tes unit memakai `PHPUnit\Framework\TestCase` (tanpa menyalakan Laravel) dan
`#[DataProvider]` untuk kasus tepi:

```php
namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class UsiaDariNikTest extends TestCase
{
    /** @return array<string, array{string, string, int|null}> */
    public static function kasus(): array
    {
        return ['laki-laki' => ['6271011505900001', '2027-03-01', 36]];
    }

    #[DataProvider('kasus')]
    public function test_usia_dari_nik(string $nik, string $berangkat, ?int $usia): void
    {
        // $this->assertSame($usia, UsiaDariNik::hitung($nik, $berangkat));
    }
}
```
