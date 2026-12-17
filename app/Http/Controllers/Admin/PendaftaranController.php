<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AksiAudit;
use App\Enums\AlasanPenolakan;
use App\Enums\JenisNotifikasi;
use App\Enums\Kehadiran;
use App\Enums\StatusPendaftaran;
use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\Penumpang;
use App\Models\Program;
use App\Models\Rute;
use App\Support\Audit;
use App\Support\NotifikasiEmail;
use App\Support\PengajuanPendaftaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Admin melihat pendaftaran di program aktif dan menghubungi pendaftar lewat wa.me. Terima dan tolak: VerifikasiController. */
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
                'bisaDicabut' => ! $arsip && $pendaftaran->status === StatusPendaftaran::Diterima,
                'alasanPenolakan' => $pendaftaran->alasan_penolakan,
                'rute' => $pendaftaran->rute->nama,
                'nomorKk' => $pendaftaran->nomor_kk ?: null,
                'whatsapp' => $pendaftaran->nomor_whatsapp ? $pendaftaran->nomorWhatsappLokal() : null,
                'email' => $pendaftaran->email,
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
            'pilihanAlasanCabut' => AlasanPenolakan::pilihanCabut(),
            'ruteId' => $pendaftaran->rute_id,
            'arsip' => $arsip ? ['id' => $program->id, 'nama' => $program->nama] : null,
            // Hanya membuka percakapan; tidak ada pesan yang dikirim otomatis (lihat PesanWhatsapp).
            'tautanWhatsapp' => $arsip || ! $pendaftaran->nomor_whatsapp ? null : $pendaftaran->tautanWhatsapp(),
            'fileKk' => $pendaftaran->lokasi_file_kk ? "/kk/{$pendaftaran->kode}" : null,
        ]);
    }

    /** Membetulkan salah ketik atau mengisi email yang kosong. Tidak mengirim email apa pun. */
    public function ubahEmail(Request $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        abort_if($pendaftaran->program->diarsipkan(), 404);

        $data = $request->validate(['email' => PengajuanPendaftaran::ATURAN_EMAIL], PengajuanPendaftaran::PESAN_EMAIL);

        DB::transaction(function () use ($pendaftaran, $data) {
            // Dikunci supaya tidak menulis ulang email yang baru saja dianonimkan.
            Program::kunciBelumDiarsipkan($pendaftaran->program_id);
            $terkini = Pendaftaran::query()->lockForUpdate()->findOrFail($pendaftaran->id);
            $ringkasan = $terkini->email === null ? 'email diisi' : 'email diubah';
            $terkini->update(['email' => $data['email']]);
            if ($terkini->wasChanged('email')) {
                Audit::catat(AksiAudit::UbahEmail, $terkini->namaDiLog(), $ringkasan);
            }
        });

        return redirect("/admin/pendaftaran/{$pendaftaran->kode}")->with('pesan', "Email pendaftaran {$pendaftaran->kode} disimpan.");
    }

    /**
     * Cabut penerimaan: pendaftaran diterima menjadi ditolak, kursinya kembali ke kuota, dan keluar
     * dari bisnya. Ditolak kalau sudah ada penumpang yang ditandai hadir.
     */
    public function cabut(Request $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        abort_if($pendaftaran->program->diarsipkan(), 404);

        $data = $request->validate([
            'alasan' => ['required', Rule::enum(AlasanPenolakan::class)->only(AlasanPenolakan::untukCabut())],
            'catatan' => ['nullable', 'string', 'max:500', 'required_if:alasan,'.AlasanPenolakan::Lainnya->value],
        ], [
            'alasan.required' => 'Pilih alasan pencabutan.',
            'alasan.enum' => 'Pilih alasan pencabutan dari daftar.',
            'catatan.required_if' => 'Tuliskan alasannya kalau memilih Lainnya.',
        ]);
        $alasan = AlasanPenolakan::from($data['alasan']);
        $catatan = $data['catatan'] ?? null;

        DB::transaction(function () use ($pendaftaran, $alasan, $catatan) {
            // Program dikunci seperti saat check-in, jadi tanda hadir tidak bisa menyelip.
            Program::kunciBelumDiarsipkan($pendaftaran->program_id);
            $terkini = Pendaftaran::query()->lockForUpdate()->findOrFail($pendaftaran->id);
            if ($terkini->status !== StatusPendaftaran::Diterima) {
                throw ValidationException::withMessages(['pendaftaran' => 'Hanya pendaftaran diterima yang bisa dicabut penerimaannya.']);
            }
            if ($terkini->penumpang()->where('kehadiran', Kehadiran::Hadir)->exists()) {
                throw ValidationException::withMessages(['pendaftaran' => 'Tidak bisa dicabut: sudah ada penumpang yang ditandai hadir.']);
            }

            $terkini->forceFill([
                'status' => StatusPendaftaran::Ditolak,
                'alasan_penolakan' => $alasan->teks($catatan),
                'penerimaan_dicabut' => true,
                'bis_id' => null,
            ])->save();
            Audit::catat(AksiAudit::CabutPenerimaan, $terkini->namaDiLog(), $alasan->teksLog($catatan));
        });
        NotifikasiEmail::kirim(JenisNotifikasi::Dicabut, $pendaftaran->refresh());

        return redirect("/admin/pendaftaran/{$pendaftaran->kode}")->with('pesan', "Penerimaan pendaftaran {$pendaftaran->kode} dicabut.");
    }
}
