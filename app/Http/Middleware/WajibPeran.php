<?php

namespace App\Http\Middleware;

use App\Enums\Peran;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menolak pengguna yang perannya bukan peran halaman ini. Pakai: `peran:admin` atau `peran:admin,verifikator`.
 * Akun yang dinonaktifkan saat masih login langsung dikeluarkan.
 */
class WajibPeran
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->aktif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login');
        }

        abort_unless(in_array($user->peran, array_map(Peran::from(...), $peran), true), 403);

        // Halaman petugas memuat data pribadi: simpan terenkripsi di riwayat browser (butuh HTTPS atau localhost).
        Inertia::encryptHistory();

        return $next($request);
    }
}
