<?php

namespace App\Http\Controllers;

use App\Enums\StatusPendaftaran;
use App\Models\Pendaftaran;
use App\Models\Program;
use App\Models\Rute;
use App\Support\PengajuanPendaftaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pendaftar tanpa akun mengisi formulir pendaftaran, atau memperbaikinya setelah ditolak. */
class PendaftaranController extends Controller
{
    private const TIDAK_BUKA = 'Pendaftaran sedang tidak dibuka.';

    public function create(): View
    {
        return view('pendaftaran.formulir', [
            'program' => Program::yangMenerimaPendaftaran(),
            'daftarRute' => Rute::semua(),
            'pendaftaran' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $program = Program::yangMenerimaPendaftaran();
        if (! $program) {
            return redirect('/daftar')->withErrors(['formulir' => self::TIDAK_BUKA]);
        }

        $data = PengajuanPendaftaran::validasi($request, $program, fileKkWajib: true);
        $pendaftaran = PengajuanPendaftaran::ajukan($program, $data, $request->file('file_kk'));

        return redirect("/status/{$pendaftaran->kode}")
            ->with('pesan', 'Pendaftaran terkirim. Simpan kode pendaftaran Anda untuk mengecek status.');
    }

    /** Formulir perbaikan untuk pendaftaran yang ditolak, terisi data sebelumnya. */
    public function edit(Pendaftaran $pendaftaran): View|RedirectResponse
    {
        if (! $pendaftaran->bisaDikirimUlang()) {
            return redirect("/status/{$pendaftaran->kode}");
        }

        return view('pendaftaran.formulir', [
            'program' => $pendaftaran->program,
            'daftarRute' => Rute::semua(),
            'pendaftaran' => $pendaftaran->load('penumpang'),
        ]);
    }

    /** Kirim ulang setelah ditolak: kembali menunggu dan memakai kuota lagi. */
    public function update(Request $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        if (! $pendaftaran->programnyaBuka()) {
            return back()->withErrors(['formulir' => self::TIDAK_BUKA]);
        }
        if ($pendaftaran->status !== StatusPendaftaran::Ditolak) {
            return back()->withErrors(['formulir' => Pendaftaran::HANYA_DITOLAK_BISA_DIKIRIM_ULANG]);
        }

        $program = $pendaftaran->program;
        $data = PengajuanPendaftaran::validasi($request, $program, fileKkWajib: false);
        PengajuanPendaftaran::ajukan($program, $data, $request->file('file_kk'), $pendaftaran);

        return redirect("/status/{$pendaftaran->kode}")
            ->with('pesan', 'Perbaikan terkirim. Pendaftaran Anda menunggu verifikasi lagi.');
    }

    /**
     * Pendaftar membatalkan pendaftaran menunggu, ditolak, atau diterima; kursinya kembali ke kuota.
     * UPDATE bersyarat, supaya tidak bertabrakan dengan keputusan verifikator yang berjalan bersamaan.
     */
    public function batal(Pendaftaran $pendaftaran): RedirectResponse
    {
        if (! $pendaftaran->programnyaBuka()) {
            return back()->withErrors(['pendaftaran' => 'Pendaftaran sedang tidak dibuka, jadi tidak bisa dibatalkan.']);
        }

        $berubah = Pendaftaran::query()
            ->whereKey($pendaftaran->getKey())
            ->whereIn('status', StatusPendaftaran::bisaDibatalkan())
            ->update(['status' => StatusPendaftaran::Dibatalkan, 'bis_id' => null, 'updated_at' => now()]);
        if ($berubah === 0) {
            return back()->withErrors(['pendaftaran' => 'Pendaftaran ini sudah dibatalkan.']);
        }

        return redirect("/status/{$pendaftaran->kode}")
            ->with('pesan', 'Pendaftaran dibatalkan. Kursi Anda dikembalikan ke kuota.');
    }
}
