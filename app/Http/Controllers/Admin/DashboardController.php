<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusPendaftaran;
use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\Rute;
use Inertia\Inertia;
use Inertia\Response;

/** Dashboard admin: ringkasan setiap rute di program aktif. */
class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $program = Program::aktif();

        return Inertia::render('admin/dashboard', [
            'program' => $program ? [
                'nama' => $program->nama,
                'jadwal' => $program->statusJadwal()->label(),
                'ditutupManual' => $program->ditutup_manual,
            ] : null,
            'daftarStatus' => StatusPendaftaran::pilihan(),
            'daftarRute' => Rute::ringkasan(),
        ]);
    }
}
