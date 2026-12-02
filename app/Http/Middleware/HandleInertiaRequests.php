<?php

namespace App\Http\Middleware;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

/** Data yang dipakai bersama semua halaman Inertia. Semuanya bisa dibaca di browser (ADR 0005). */
class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'inertia';

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'pesan' => fn () => $request->hasSession() ? $request->session()->get('pesan') : null,
            'pengguna' => function () use ($request) {
                /** @var User|null $user */
                $user = $request->user();

                return $user ? ['nama' => $user->name, 'peran' => $user->peran->label()] : null;
            },
        ];
    }
}
