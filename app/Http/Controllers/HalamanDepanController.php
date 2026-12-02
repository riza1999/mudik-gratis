<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\Rute;
use Illuminate\View\View;

class HalamanDepanController extends Controller
{
    public function __invoke(): View
    {
        return view('welcome', [
            'program' => Program::aktif(),
            'daftarRute' => Rute::semua(),
        ]);
    }
}
