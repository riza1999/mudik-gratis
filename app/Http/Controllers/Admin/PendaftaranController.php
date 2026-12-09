<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AlasanPenolakan;
use App\Enums\StatusPendaftaran;
use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\Penumpang;
use App\Models\Program;
use App\Models\Rute;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Admin melihat pendaftaran di program aktif dan menghubungi pendaftar lewat wa.me. Keputusan: VerifikasiController. */
class PendaftaranController extends Controller
{
    public function index(Request $request): Response
    {
        $rute = Rute::query()->find($request->integer('rute') ?: null);
        $status = StatusPendaftaran::tryFrom((string) $request->query('status', ''));

        // Menurut waktu daftar (pertama mendaftar; tidak bergeser karena kirim ulang).
        $urut = $request->query('urut') === 'terbaru' ? 'terbaru' : 'terlama';
        $arah = $urut === 'terbaru' ? 'desc' : 'asc';

        $cari = $request->query('cari');
        $cari = is_string($cari) ? trim($cari) : '';

        $daftar = Pendaftaran::query()
            ->with('rute')
            ->withCount('penumpang')
            ->where('program_id', Program::aktif()?->id)
            ->when($rute, fn ($q) => $q->where('rute_id', $rute->id))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($cari !== '', fn ($q) => $q->cocok($cari))
            ->orderBy('created_at', $arah)
            ->orderBy('id', $arah)
            ->paginate(50)
            ->withQueryString();

        return Inertia::render('admin/pendaftaran-daftar', [
            'saringan' => ['rute' => $rute?->id, 'status' => $status?->value, 'urut' => $urut, 'cari' => $cari],
            'pilihanRute' => Rute::dilayani(Program::aktif())->get()->map(fn (Rute $r) => ['id' => $r->id, 'nama' => $r->nama])->values(),
            'pilihanStatus' => StatusPendaftaran::pilihan(),
            'daftar' => collect($daftar->items())->map(fn (Pendaftaran $p) => [
                'kode' => $p->kode,
                'nama' => $p->nama_pendaftar,
                'rute' => $p->rute->nama,
                'jumlahPenumpang' => $p->penumpang_count,
                'status' => $p->status->labelSingkat(),
                'terdaftar' => $p->created_at->translatedFormat('j M Y H.i'),
            ]),
            'halaman' => $this->halaman($daftar),
        ]);
    }

    /** Nomor KK, NIK, dan WhatsApp tampil utuh; kosong kalau sudah dianonimkan. File KK hanya dikirim tautannya. */
    public function show(Pendaftaran $pendaftaran): Response
    {
        $pendaftaran->load(['rute', 'penumpang', 'program']);
        $program = $pendaftaran->program;
        $arsip = $program->diarsipkan();

        return Inertia::render('admin/pendaftaran', [
            'pendaftaran' => [
                'kode' => $pendaftaran->kode,
                'nama' => $pendaftaran->nama_pendaftar,
                'status' => $pendaftaran->status->label(),
                'menunggu' => ! $arsip && $pendaftaran->status === StatusPendaftaran::Menunggu,
                'usiaBisaDikoreksi' => ! $arsip && $pendaftaran->aktif(),
                'sisaKuota' => $arsip ? null : max(0, $pendaftaran->rute->sisaKuotaTerkini($program)),
                'versi' => $pendaftaran->versi(),
                'alasanPenolakan' => $pendaftaran->alasan_penolakan,
                'rute' => $pendaftaran->rute->nama,
                'nomorKk' => $pendaftaran->nomor_kk ?: null,
                'whatsapp' => $pendaftaran->nomor_whatsapp ? $pendaftaran->nomorWhatsappLokal() : null,
                'diajukan' => $pendaftaran->diajukan_pada->translatedFormat('j F Y H.i'),
            ],
            'penumpang' => $pendaftaran->penumpang->map(fn (Penumpang $p) => [
                'id' => $p->id,
                'nama' => $p->nama,
                'nik' => $p->nik ?: null,
                'usia' => $p->usiaBerlaku(),
                'balita' => $p->balita(),
                // Hanya terisi kalau usianya dikoreksi.
                'usiaNik' => $p->usia_koreksi === null ? null : $p->usia,
            ])->values(),
            'pilihanAlasan' => AlasanPenolakan::pilihan(),
            'ruteId' => $pendaftaran->rute_id,
            'arsip' => $arsip ? ['id' => $program->id, 'nama' => $program->nama] : null,
            // Hanya membuka percakapan; tidak ada pesan yang dikirim otomatis (lihat PesanWhatsapp).
            'tautanWhatsapp' => $arsip || ! $pendaftaran->nomor_whatsapp ? null : $pendaftaran->tautanWhatsapp(),
            'fileKk' => $pendaftaran->lokasi_file_kk ? "/kk/{$pendaftaran->kode}" : null,
        ]);
    }
}
