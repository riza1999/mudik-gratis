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
- **Jam palsu**: `$this->travelTo(Carbon::parse('2027-03-01 08:00'))`, `$this->travel(2)->days()`.
  Kode aplikasi wajib membaca jam lewat `now()`.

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
