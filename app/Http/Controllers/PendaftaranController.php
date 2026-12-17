<?php

namespace App\Http\Controllers;

use App\Enums\StatusPendaftaran;
use App\Models\Pendaftaran;
use App\Models\Penumpang;
use App\Models\Program;
use App\Models\Rute;
use App\Support\PengajuanPendaftaran;
use App\Support\Samarkan;
use App\Support\Turnstile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Pendaftar tanpa akun mengisi formulir pendaftaran, atau memperbaikinya setelah ditolak. */
class PendaftaranController extends Controller
{
    private const TIDAK_BUKA = 'Pendaftaran sedang tidak dibuka.';

    public function create(): Response
    {
        return $this->formulir(Program::yangMenerimaPendaftaran());
    }

    public function store(Request $request): RedirectResponse
    {
        $program = Program::yangMenerimaPendaftaran();
        if (! $program) {
            return redirect('/daftar')->withErrors(['formulir' => self::TIDAK_BUKA]);
        }

        $data = PengajuanPendaftaran::validasi($request, $program);
        $pendaftaran = PengajuanPendaftaran::ajukan($program, $data, $request->file('file_kk'));

        return redirect("/status/{$pendaftaran->kode}")
            ->with('pesan', 'Pendaftaran terkirim. Simpan kode pendaftaran Anda untuk mengecek status.');
    }

    /** Formulir perbaikan untuk pendaftaran yang ditolak, terisi data sebelumnya. */
    public function edit(Request $request, Pendaftaran $pendaftaran): Response|RedirectResponse
    {
        if (! $pendaftaran->bisaDikirimUlang()) {
            // Pengiriman yang ditolak kembali ke sini dulu; pesannya diteruskan ke halaman status.
            $request->session()->reflash();

            return redirect("/status/{$pendaftaran->kode}");
        }

        return $this->formulir($pendaftaran->program, $pendaftaran);
    }

    /** Kirim ulang setelah ditolak: kembali menunggu dan memakai kuota lagi. */
    public function update(Request $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        if (! $pendaftaran->programnyaBuka() || ! $pendaftaran->program->adaRuteTidakDitutup()) {
            return back()->withErrors(['formulir' => self::TIDAK_BUKA]);
        }
        if ($pendaftaran->status !== StatusPendaftaran::Ditolak) {
            return back()->withErrors(['formulir' => Pendaftaran::HANYA_DITOLAK_BISA_DIKIRIM_ULANG]);
        }

        $program = $pendaftaran->program;
        $data = PengajuanPendaftaran::validasi($request, $program, $pendaftaran);
        PengajuanPendaftaran::ajukan($program, $data, $request->file('file_kk'), $pendaftaran);

        return redirect("/status/{$pendaftaran->kode}")
            ->with('pesan', 'Perbaikan terkirim. Pendaftaran Anda menunggu verifikasi lagi.');
    }

    /**
     * Satu halaman untuk pendaftaran baru ($semula null) dan kirim ulang. Siapa pun yang memegang kode
     * bisa membuka perbaikan, jadi nomor KK, NIK, WhatsApp, dan email lama hanya dikirim tersamar (ADR 0005).
     */
    private function formulir(?Program $program, ?Pendaftaran $semula = null): Response
    {
        return Inertia::render('pendaftaran/formulir', [
            'program' => $program ? [
                'nama' => $program->nama,
                'tanggalBerangkat' => $program->tanggal_berangkat->translatedFormat('l, j F Y'),
            ] : null,
            'rute' => $program ? Rute::semua($program)->map(fn (Rute $rute) => [
                'id' => $rute->id,
                'nama' => $rute->nama,
                'penuh' => $rute->penuh(),
                'ditutup' => (bool) $rute->ditutup,
                'teksKuota' => $rute->teksKuota(),
            ])->all() : [],
            'semula' => $semula ? [
                'kode' => $semula->kode,
                'alasanPenolakan' => $semula->alasan_penolakan,
                'namaPendaftar' => $semula->nama_pendaftar,
                'ruteId' => $semula->rute_id,
                'nomorKkSamar' => Samarkan::nik($semula->nomor_kk),
                'whatsappSamar' => Samarkan::angka($semula->nomorWhatsappLokal(), 4, 4),
                'emailSamar' => $semula->email ? Samarkan::email($semula->email) : null,
                'penumpang' => $semula->penumpang->map(fn (Penumpang $p) => [
                    'nama' => $p->nama,
                    'nikSamar' => Samarkan::nik($p->nik),
                ])->all(),
            ] : null,
            'maksPenumpang' => Pendaftaran::MAKS_PENUMPANG,
            'batasUsiaBalita' => Penumpang::BATAS_USIA_BALITA,
            'kunciCaptcha' => Turnstile::aktif() ? (string) config('services.turnstile.site_key') : null,
            'peringatanTanpaBatal' => Pendaftaran::PERINGATAN_TANPA_BATAL,
        ]);
    }
}
