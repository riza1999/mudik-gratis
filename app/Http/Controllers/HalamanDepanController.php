<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\Rute;
use Inertia\Inertia;
use Inertia\Response;

class HalamanDepanController extends Controller
{
    private const FORMAT_JAM = 'j F Y H.i';

    public function __invoke(): Response
    {
        $program = Program::aktif();

        return Inertia::render('beranda', [
            'program' => $program ? [
                'nama' => $program->nama,
                'status' => $program->statusJadwal()->value,
                'bukaPada' => $program->buka_pada->translatedFormat(self::FORMAT_JAM),
                'tutupPada' => $program->tutup_pada->translatedFormat(self::FORMAT_JAM),
                'tanggalBerangkat' => $program->tanggal_berangkat->translatedFormat('l, j F Y'),
            ] : null,
            'rute' => $program ? Rute::semua()->map(fn (Rute $rute) => [
                'nama' => $rute->nama,
                'kuota' => $rute->kuota(),
                'sisaKuota' => $rute->sisaKuota(),
                'orangMenunggu' => (int) $rute->orang_menunggu,
                'ditutup' => (bool) $rute->ditutup,
            ])->all() : [],
        ]);
    }
}
