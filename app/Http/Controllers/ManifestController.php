<?php

namespace App\Http\Controllers;

use App\Enums\AksiAudit;
use App\Models\Bis;
use App\Models\Pembagian;
use App\Models\Program;
use App\Models\Rute;
use App\Support\Audit;
use App\Support\Manifest;
use Dompdf\Dompdf;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as ResponsInertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Manifest per rute dan per bis, hanya untuk rute yang pembagiannya sudah diumumkan.
 * Admin melihat dan mengunduh semuanya; petugas check-in hanya PDF per bis.
 */
class ManifestController extends Controller
{
    public function show(Rute $rute): ResponsInertia
    {
        $program = $this->pastikanDiumumkan($rute);

        return Inertia::render('admin/manifest', [
            'rute' => ['id' => $rute->id, 'nama' => $rute->nama],
            'daftarBis' => Manifest::untuk($program, $rute->bisBerurutan($program))->map(fn (array $m) => [
                'id' => $m['bis']->id,
                'nomor' => $m['bis']->nomor,
                'penumpang' => $m['penumpang'], // NIK sudah disamarkan di Manifest
            ]),
        ]);
    }

    public function unduhRute(Rute $rute, string $format): Response
    {
        $program = $this->pastikanDiumumkan($rute);

        return $this->unduh($program, $rute, $rute->bisBerurutan($program), $format, "Pembagian {$rute->nama}", $rute->nama);
    }

    public function unduhBis(Bis $bis, string $format = 'pdf'): Response
    {
        $program = $this->pastikanDiumumkan($bis->rute);
        abort_unless($bis->program_id === $program->id, 404);

        return $this->unduh($program, $bis->rute, [$bis], $format, $bis->namaDiLog(), "bis {$bis->nomor} {$bis->rute->nama}");
    }

    /** @param  iterable<Bis>  $daftarBis */
    private function unduh(Program $program, Rute $rute, iterable $daftarBis, string $format, string $objek, string $nama): Response
    {
        $manifest = Manifest::untuk($program, $daftarBis);
        $namaFile = Str::slug("manifest {$nama}").".{$format}";
        if ($format === 'xlsx') {
            $file = (string) tempnam(sys_get_temp_dir(), 'manifest');
            Manifest::tulisExcel($manifest, $file);
            $respons = response()->download($file, $namaFile)->deleteFileAfterSend();
        } else {
            // Dompdf boros memori: satu rute berisi ratusan penumpang melewati bawaan 128M.
            $batas = ini_parse_quantity((string) ini_get('memory_limit'));
            if ($batas > 0 && $batas < 512 * 1024 * 1024) {
                ini_set('memory_limit', '512M');
            }
            $pdf = new Dompdf;
            $pdf->loadHtml(view('manifest.pdf', ['program' => $program, 'rute' => $rute, 'manifest' => $manifest])->render());
            $pdf->setPaper('A4');
            $pdf->render();
            $respons = response((string) $pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => "attachment; filename=\"{$namaFile}\"",
            ]);
        }

        // File berisi data pribadi: setiap unduhan yang berhasil dibuat dicatat.
        Audit::catat(AksiAudit::UnduhManifest, $objek, $format === 'pdf' ? 'PDF' : 'Excel');

        return $respons;
    }

    private function pastikanDiumumkan(Rute $rute): Program
    {
        $program = Program::aktif();
        abort_unless($program && Pembagian::untuk($program, $rute->id)?->diumumkan(), 404);

        return $program;
    }
}
