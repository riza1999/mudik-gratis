<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusPendaftaran;
use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\Program;
use App\Models\Rute;
use Illuminate\View\View;

/** Dasbor admin: ringkasan setiap rute di program aktif. */
class DasborController extends Controller
{
    public function __invoke(): View
    {
        $program = Program::aktif();

        return view('admin.beranda', [
            'program' => $program,
            'daftarRute' => Rute::semua(),
            'jumlah' => Pendaftaran::jumlahPerRuteDanStatus($program),
            'daftarStatus' => StatusPendaftaran::cases(),
        ]);
    }
}
