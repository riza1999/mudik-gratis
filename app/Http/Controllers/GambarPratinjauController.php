<?php

namespace App\Http\Controllers;

use App\Support\GambarPratinjau;
use Illuminate\Http\Response;

class GambarPratinjauController extends Controller
{
    public function __invoke(): Response
    {
        return response(GambarPratinjau::jpeg(), 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
