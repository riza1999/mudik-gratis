<?php

namespace App\Http\Controllers;

use App\Enums\AksiAudit;
use App\Enums\Peran;
use App\Enums\StatusPendaftaran;
use App\Models\Bis;
use App\Models\Pembagian;
use App\Models\Pendaftaran;
use App\Models\Program;
use App\Models\Rute;
use App\Support\Audit;
use App\Support\Manifest;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as ResponsInertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Manifest per rute dan per bis. Sebelum pembagian diumumkan hanya admin yang bisa mengunduhnya, sebagai
 * manifest sementara dari draf. Layar manifest dan petugas check-in (PDF per bis) menunggu pengumuman.
 */
class ManifestController extends Controller
{
    public function show(Rute $rute): ResponsInertia
    {
        [$program] = $this->pembagian($rute, harusDiumumkan: true);

        return Inertia::render('admin/manifest', [
            'rute' => ['id' => $rute->id, 'nama' => $rute->nama],
            'daftarBis' => Manifest::untuk($program, $rute->bisBerurutan($program))->map(fn (array $m) => [
                'id' => $m['bis']->id,
                'nomor' => $m['bis']->nomor,
                'penumpang' => array_map(fn (array $p) => Arr::except($p, 'whatsapp'), $m['penumpang']), // NIK sudah disamarkan; layar tanpa WhatsApp
            ]),
        ]);
    }

    public function unduhRute(Rute $rute, string $format): Response
    {
        [$program, $sementara] = $this->pembagian($rute);
        // Hanya di draf: yang tidak muat atau diterima sesudah draf dibuat tetap harus kelihatan.
        $tanpaBis = $sementara
            ? Pendaftaran::query()->with('penumpang')->where('program_id', $program->id)->where('rute_id', $rute->id)
                ->where('status', StatusPendaftaran::Diterima)->whereNull('bis_id')->orderBy('nama_pendaftar')->orderBy('id')->get()
            : [];

        return $this->unduh($program, $rute, Manifest::untuk($program, $rute->bisBerurutan($program), $tanpaBis), $sementara, $format, "Pembagian {$rute->nama}", $rute->nama);
    }

    public function unduhBis(Request $request, Bis $bis, string $format = 'pdf'): Response
    {
        [$program, $sementara] = $this->pembagian($bis->rute, harusDiumumkan: $request->user()?->peran !== Peran::Admin);
        abort_unless($bis->program_id === $program->id, 404);

        return $this->unduh($program, $bis->rute, Manifest::untuk($program, [$bis]), $sementara, $format, $bis->namaDiLog(), "bis {$bis->nomor} {$bis->rute->nama}");
    }

    /** @param  Collection<int, array{bis: Bis|null, penumpang: list<array{no: int, kode: string, nama: string, usia: int, balita: bool, nik: string, whatsapp: string}>}>  $manifest */
    private function unduh(Program $program, Rute $rute, Collection $manifest, bool $sementara, string $format, string $objek, string $nama): Response
    {
        $tanda = $sementara ? 'SEMENTARA - dapat berubah. Diunduh '.now()->translatedFormat('j F Y H.i').' WIB' : null;
        $namaFile = Str::slug('manifest '.($sementara ? 'sementara ' : '').$nama).".{$format}";
        if ($format === 'xlsx') {
            $file = (string) tempnam(sys_get_temp_dir(), 'manifest');
            Manifest::tulisExcel($manifest, $file, $tanda);
            $respons = response()->download($file, $namaFile)->deleteFileAfterSend();
        } else {
            // Dompdf boros memori: satu rute berisi ratusan penumpang melewati bawaan 128M.
            $batas = ini_parse_quantity((string) ini_get('memory_limit'));
            if ($batas > 0 && $batas < 512 * 1024 * 1024) {
                ini_set('memory_limit', '512M');
            }
            $pdf = new Dompdf;
            $pdf->loadHtml(view('manifest.pdf', ['program' => $program, 'rute' => $rute, 'manifest' => $manifest, 'tanda' => $tanda])->render());
            $pdf->setPaper('A4');
            $pdf->render();
            $respons = response((string) $pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => "attachment; filename=\"{$namaFile}\"",
            ]);
        }

        // File berisi data pribadi: setiap unduhan yang berhasil dibuat dicatat.
        Audit::catat(AksiAudit::UnduhManifest, $objek, ($format === 'pdf' ? 'PDF' : 'Excel').($sementara ? ' sementara' : ''));

        return $respons;
    }

    /**
     * Program aktif dan apakah pembagian rute ini masih draf. 404 kalau belum ada pembagian, atau
     * masih draf padahal harus sudah diumumkan.
     *
     * @return array{Program, bool}
     */
    private function pembagian(Rute $rute, bool $harusDiumumkan = false): array
    {
        $program = Program::aktif();
        $pembagian = $program ? Pembagian::untuk($program, $rute->id) : null;
        abort_unless($pembagian && ($pembagian->diumumkan() || ! $harusDiumumkan), 404);

        return [$program, ! $pembagian->diumumkan()];
    }
}
