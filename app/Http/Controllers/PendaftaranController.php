<?php

namespace App\Http\Controllers;

use App\Enums\StatusPendaftaran;
use App\Models\Pendaftaran;
use App\Models\Penumpang;
use App\Models\Program;
use App\Models\Rute;
use App\Support\PengajuanPendaftaran;
use App\Support\Turnstile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;

/** Pendaftar tanpa akun mengisi formulir pendaftaran, atau memperbaikinya setelah ditolak. */
class PendaftaranController extends Controller
{
    private const TIDAK_BUKA = 'Pendaftaran sedang tidak dibuka.';

    public function create(): Response
    {
        $program = Program::yangMenerimaPendaftaran();

        return Inertia::render('pendaftaran/formulir', [
            'program' => $program ? [
                'nama' => $program->nama,
                'tanggalBerangkat' => $program->tanggal_berangkat->translatedFormat('l, j F Y'),
            ] : null,
            'rute' => $program ? Rute::semua()->map(fn (Rute $rute) => [
                'id' => $rute->id,
                'nama' => $rute->nama,
                'penuh' => $rute->penuh(),
                'teksKuota' => $rute->teksKuota(),
            ])->all() : [],
            'maksPenumpang' => Pendaftaran::MAKS_PENUMPANG,
            'batasUsiaBalita' => Penumpang::BATAS_USIA_BALITA,
            'kunciCaptcha' => Turnstile::aktif() ? (string) config('services.turnstile.site_key') : null,
            'peringatanTanpaBatal' => Pendaftaran::PERINGATAN_TANPA_BATAL,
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
}
