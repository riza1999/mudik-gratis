<?php

namespace App\Http\Controllers;

use App\Models\Pendaftaran;
use App\Models\Penumpang;
use App\Models\Program;
use Inertia\Inertia;
use Inertia\Response;

/** Panduan pendaftaran: selalu bisa dibuka, juga tanpa program aktif. */
class PanduanController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('panduan', [
            'pendaftaranBuka' => Program::yangMenerimaPendaftaran() !== null,
            'maksPenumpang' => Pendaftaran::MAKS_PENUMPANG,
            'batasUsiaBalita' => Penumpang::BATAS_USIA_BALITA,
            'kontakBantuan' => self::kontakBantuan(),
        ]);
    }

    /** @return array{teks: string, whatsapp: string}|null */
    private static function kontakBantuan(): ?array
    {
        $nomor = config('app.kontak_bantuan');
        if (! $nomor) {
            return null;
        }

        // 6285111606665 → 0851-1160-6665
        $lokal = '0'.substr($nomor, 2);

        return [
            'teks' => implode('-', [substr($lokal, 0, 4), substr($lokal, 4, 4), substr($lokal, 8)]),
            'whatsapp' => $nomor,
        ];
    }
}
