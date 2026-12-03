<?php

namespace App\Http\Controllers;

use App\Enums\AksiAudit;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as ResponsHttp;

class LoginController extends Controller
{
    public function create(): Response
    {
        // Setelah keluar (atau sesi habis), data petugas di riwayat browser tidak boleh terbaca lagi.
        Inertia::clearHistory();

        return Inertia::render('auth/masuk');
    }

    public function store(Request $request): ResponsHttp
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

        // Muat halaman penuh: sebagian tujuan masih Blade, dan token CSRF di halaman ikut diperbarui.
        return Inertia::location(redirect($tujuan));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
