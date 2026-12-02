<?php

namespace App\Http\Controllers;

use App\Enums\AksiAudit;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $kredensial = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([...$kredensial, 'aktif' => true])) {
            throw ValidationException::withMessages([
                'username' => 'Username atau kata sandi salah.',
            ]);
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();
        Audit::catat(AksiAudit::Login, $user->namaDiLog(), $user->peran->label());

        $beranda = $user->peran->beranda();
        $tujuan = (string) $request->session()->pull('url.intended', $beranda);

        // Tujuan dari halaman peran lain diabaikan, supaya pengguna tidak mendarat di 403.
        $path = '/'.ltrim((string) parse_url($tujuan, PHP_URL_PATH), '/');
        if ($path !== $beranda && ! str_starts_with($path, $beranda.'/')) {
            $tujuan = $beranda;
        }

        return redirect($tujuan);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
