<?php

namespace App\Support;

use App\Models\Program;
use GdImage;
use Illuminate\Support\Facades\Cache;

/**
 * Gambar pratinjau tautan (WhatsApp dll.): tiruan header + hero beranda, 1200x630.
 * Kalau desain hero di beranda.tsx berubah, sesuaikan juga di sini.
 */
class GambarPratinjau
{
    private const LEBAR = 1200;

    private const TINGGI = 630;

    private const KIRI = 146;

    private const PRIMER = [25, 51, 144];

    private const AKSI = [230, 175, 10];

    private const PUTIH = [255, 255, 255];

    /** Penanda isi gambar: berubah saat data program atau kode penggambar ini berubah. */
    public static function versi(): string
    {
        return substr(md5(json_encode([self::isi(), filemtime(__FILE__)])), 0, 12);
    }

    /** Isi file JPEG untuk data program saat ini. */
    public static function jpeg(): string
    {
        // Disimpan base64 karena cache database tidak menerima data biner.
        return base64_decode(Cache::remember(
            'gambar-pratinjau:'.self::versi(),
            now()->addDay(),
            fn () => base64_encode(self::gambar(...self::isi())),
        ));
    }

    /** @return array{judul: string, keterangan: string} */
    private static function isi(): array
    {
        $program = Program::aktif();

        return [
            'judul' => $program->nama ?? 'Mudik Gratis',
            'keterangan' => $program
                ? 'Berangkat '.$program->tanggal_berangkat->translatedFormat('l, j F Y').'.'
                : 'Belum ada program mudik gratis yang dibuka.',
        ];
    }

    private static function gambar(string $judul, string $keterangan): string
    {
        $kanvas = imagecreatetruecolor(self::LEBAR, self::TINGGI);
        imagefill($kanvas, 0, 0, self::warna($kanvas, self::PRIMER));

        self::latar($kanvas);
        self::header($kanvas);

        // Foto Gubernur dan Wakil Gubernur, menempel di bawah.
        self::tempel($kanvas, 'img/gubwagub2.png', 615, self::TINGGI - 374, 440);

        // Judul panjang diperkecil sampai muat empat baris.
        $ukuran = 46;
        do {
            $baris = self::bungkus($judul, $ukuran, 460);
        } while (count($baris) > 4 && ($ukuran -= 2) > 20);
        $jarak = (int) round($ukuran * 1.15);

        // Blok teks diletakkan di tengah ruang di bawah header.
        $y = 95 + intdiv(535 - (count($baris) * $jarak + 85), 2);

        self::kotak($kanvas, self::KIRI, $y, (int) self::lebarTeks('Mudik Gratis dari Palangkaraya', 14, true) + 22, 27, 13, self::AKSI);
        self::teks($kanvas, 'Mudik Gratis dari Palangkaraya', self::KIRI + 11, $y + 19, 14, self::PRIMER, true);
        $y += 43;

        foreach ($baris as $satu) {
            $y += $jarak;
            self::teks($kanvas, $satu, self::KIRI, $y - 10, $ukuran, self::PUTIH, true);
        }

        $y += 36;
        self::teks($kanvas, $keterangan, self::KIRI, $y, 18, self::PUTIH);

        ob_start();
        imagejpeg($kanvas, null, 85);

        return (string) ob_get_clean();
    }

    /** Foto pelepasan mudik (multiply 70%), gradasi dari kiri, dan ornamen Dayak. */
    private static function latar(GdImage $kanvas): void
    {
        $atas = 95;
        $tinggi = self::TINGGI - $atas;

        $foto = imagecreatefromwebp(public_path('img/pelepasan-mudik.webp'));
        $lebar = (int) round($tinggi * imagesx($foto) / imagesy($foto));
        $lapisan = imagecreatetruecolor($lebar, $tinggi);
        // Tepi foto transparan; alas putih membuatnya hilang saat di-multiply.
        imagefill($lapisan, 0, 0, self::warna($lapisan, self::PUTIH));
        imagecopyresampled($lapisan, $foto, 0, 0, 0, 0, $lebar, $tinggi, imagesx($foto), imagesy($foto));
        imagefilledrectangle($lapisan, 0, 0, $lebar, $tinggi, imagecolorallocatealpha($lapisan, 255, 255, 255, 89));

        imagelayereffect($kanvas, IMG_EFFECT_MULTIPLY);
        imagecopy($kanvas, $lapisan, intdiv(self::LEBAR - $lebar, 2), $atas, 0, 0, $lebar, $tinggi);
        imagelayereffect($kanvas, IMG_EFFECT_ALPHABLEND);

        for ($x = 0; $x < self::LEBAR; $x++) {
            $posisi = $x / self::LEBAR;
            $pekat = $posisi < 0.5 ? 0.9 - 0.8 * $posisi : 0.5 - ($posisi - 0.5);
            imageline($kanvas, $x, $atas, $x, self::TINGGI, imagecolorallocatealpha($kanvas, ...[...self::PRIMER, (int) round(127 * (1 - $pekat))]));
        }

        self::tempel($kanvas, 'img/dayak/ukiran.png', 0, $atas, 356, 0.1);
        self::tempel($kanvas, 'img/dayak/talawang.png', self::LEBAR - 356, self::TINGGI - 356, 356, 0.2);
    }

    private static function header(GdImage $kanvas): void
    {
        self::kotak($kanvas, self::KIRI, 15, 160, 64, 8, self::PUTIH);
        self::tempel($kanvas, 'img/logo-dishub.png', self::KIRI + 8, 23, 144);
        self::teks($kanvas, 'Mudik Gratis', 321, 45, 22, self::PUTIH, true);
        self::teks($kanvas, 'Dinas Perhubungan Provinsi Kalimantan Tengah', 321, 68, 15, self::PUTIH);
    }

    /** Menempel PNG dari folder public selebar $lebar piksel, dengan kepekatan 0–1. */
    private static function tempel(GdImage $kanvas, string $file, int $x, int $y, int $lebar, float $pekat = 1): void
    {
        $asal = imagecreatefrompng(public_path($file));
        $tinggi = (int) round($lebar * imagesy($asal) / imagesx($asal));
        $hasil = imagecreatetruecolor($lebar, $tinggi);
        imagealphablending($hasil, false);
        imagecopyresampled($hasil, $asal, 0, 0, 0, 0, $lebar, $tinggi, imagesx($asal), imagesy($asal));
        if ($pekat < 1) {
            imagefilter($hasil, IMG_FILTER_COLORIZE, 0, 0, 0, (int) round(127 * (1 - $pekat)));
        }
        imagecopy($kanvas, $hasil, $x, $y, 0, 0, $lebar, $tinggi);
    }

    /** @param array{int, int, int} $isi */
    private static function kotak(GdImage $kanvas, int $x, int $y, int $lebar, int $tinggi, int $radius, array $isi): void
    {
        $warna = self::warna($kanvas, $isi);
        $kanan = $x + $lebar;
        $bawah = $y + $tinggi;
        imagefilledrectangle($kanvas, $x + $radius, $y, $kanan - $radius, $bawah, $warna);
        imagefilledrectangle($kanvas, $x, $y + $radius, $kanan, $bawah - $radius, $warna);
        foreach ([[$x + $radius, $y + $radius], [$kanan - $radius, $y + $radius], [$x + $radius, $bawah - $radius], [$kanan - $radius, $bawah - $radius]] as [$cx, $cy]) {
            imagefilledellipse($kanvas, $cx, $cy, $radius * 2, $radius * 2, $warna);
        }
    }

    /** @return list<string> */
    private static function bungkus(string $teks, int $ukuran, int $lebarMaks): array
    {
        $baris = [''];
        foreach (explode(' ', $teks) as $kata) {
            $i = array_key_last($baris);
            $calon = trim($baris[$i].' '.$kata);
            if ($baris[$i] !== '' && self::lebarTeks($calon, $ukuran, true) > $lebarMaks) {
                $baris[] = $kata;
            } else {
                $baris[$i] = $calon;
            }
        }

        return $baris;
    }

    /** DejaVu bawaan dompdf: GD butuh TTF, sedangkan font web proyek hanya woff2. */
    private static function font(bool $tebal): string
    {
        return base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans'.($tebal ? '-Bold' : '').'.ttf');
    }

    /** Ukuran dalam piksel; GD memakai poin pada 96 dpi. */
    private static function lebarTeks(string $teks, int $ukuran, bool $tebal): float
    {
        $kotak = imagettfbbox($ukuran * 0.75, 0, self::font($tebal), $teks);

        return $kotak[2] - $kotak[0];
    }

    /** @param array{int, int, int} $warna */
    private static function teks(GdImage $kanvas, string $teks, int $x, int $y, int $ukuran, array $warna, bool $tebal = false): void
    {
        imagettftext($kanvas, $ukuran * 0.75, 0, $x, $y, self::warna($kanvas, $warna), self::font($tebal), $teks);
    }

    /** @param array{int, int, int} $rgb */
    private static function warna(GdImage $kanvas, array $rgb): int
    {
        return imagecolorallocate($kanvas, ...$rgb);
    }
}
