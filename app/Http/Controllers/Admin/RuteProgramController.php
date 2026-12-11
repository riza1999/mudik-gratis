<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AksiAudit;
use App\Http\Controllers\Controller;
use App\Models\Bis;
use App\Models\Pembagian;
use App\Models\Pendaftaran;
use App\Models\Program;
use App\Models\Rute;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Admin memilih rute yang dilayani sebuah program, di halaman program. */
class RuteProgramController extends Controller
{
    public function store(Request $request, Program $program): RedirectResponse
    {
        $data = $request->validate(['rute_id' => ['required', 'integer', 'exists:rute,id']]);
        $rute = Rute::query()->findOrFail($data['rute_id']);

        DB::transaction(function () use ($program, $rute) {
            Program::kunciBelumDiarsipkan($program->id);
            if ($program->melayani($rute->id)) {
                return;
            }
            $program->rute()->attach($rute);
            Audit::catat(AksiAudit::TambahRuteProgram, $program->namaDiLog(), "rute {$rute->nama}");
        });

        return redirect("/admin/program/{$program->id}")->with('pesan', "Rute {$rute->nama} dilayani program ini.");
    }

    /** Bis dan draf pembagian rute ini ikut terhapus. */
    public function destroy(Program $program, Rute $rute): RedirectResponse
    {
        DB::transaction(function () use ($program, $rute) {
            // Urutan kunci sama dengan saat mendaftar (program, lalu rute): pengiriman bersamaan tidak lolos.
            Program::kunciBelumDiarsipkan($program->id);
            Rute::query()->lockForUpdate()->findOrFail($rute->id);
            abort_unless($program->melayani($rute->id), 404);

            // Dibaca ulang: aktivasi bisa mendahului. Program disiapkan tidak punya pendaftaran maupun pembagian.
            $program->refresh();
            $awalPesan = "Rute {$rute->nama} tidak bisa dikeluarkan:";
            if (Pendaftaran::query()->where('program_id', $program->id)->where('rute_id', $rute->id)->exists()) {
                throw ValidationException::withMessages(['rute' => "{$awalPesan} sudah ada pendaftaran di rute ini."]);
            }
            $pembagian = Pembagian::untuk($program, $rute->id);
            if ($pembagian?->diumumkan()) {
                throw ValidationException::withMessages(['rute' => "{$awalPesan} pembagiannya sudah diumumkan."]);
            }

            $pembagian?->delete();
            $jumlahBis = Bis::query()->where('program_id', $program->id)->where('rute_id', $rute->id)->delete();
            $program->rute()->detach($rute);
            Audit::catat(AksiAudit::KeluarkanRuteProgram, $program->namaDiLog(), "rute {$rute->nama}".($jumlahBis ? ", {$jumlahBis} bis dihapus" : ''));
        });

        return redirect("/admin/program/{$program->id}")->with('pesan', "Rute {$rute->nama} dikeluarkan dari program.");
    }

    /** Tutup rute berdiri sendiri dari jadwal pendaftaran program, jadi boleh diubah selama belum diarsipkan. */
    public function tutup(Program $program, Rute $rute): RedirectResponse
    {
        return $this->aturDitutup($program, $rute, true);
    }

    public function bukaKembali(Program $program, Rute $rute): RedirectResponse
    {
        return $this->aturDitutup($program, $rute, false);
    }

    private function aturDitutup(Program $program, Rute $rute, bool $ditutup): RedirectResponse
    {
        DB::transaction(function () use ($program, $rute, $ditutup) {
            // Baris program juga dikunci saat mendaftar, jadi pengiriman bersamaan tidak lolos.
            Program::kunciBelumDiarsipkan($program->id);
            abort_unless($program->melayani($rute->id), 404);
            if ($program->ruteDitutup($rute->id) === $ditutup) {
                return;
            }
            $program->rute()->updateExistingPivot($rute->id, ['ditutup' => $ditutup]);
            Audit::catat($ditutup ? AksiAudit::TutupRute : AksiAudit::BukaRute, $program->namaDiLog(), "rute {$rute->nama}");
        });

        return redirect("/admin/program/{$program->id}")
            ->with('pesan', "Pendaftaran rute {$rute->nama} ".($ditutup ? 'ditutup.' : 'dibuka kembali.'));
    }

    /** Link grup WhatsApp boleh diisi, diganti, atau dikosongkan selama program belum diarsipkan. */
    public function grupWhatsapp(Request $request, Program $program, Rute $rute): RedirectResponse
    {
        $data = $request->validate(
            ['link' => ['nullable', 'string', 'max:255', 'regex:#^https://chat\.whatsapp\.com/[A-Za-z0-9]+(\?[\w=&.-]*)?$#']],
            ['link.regex' => 'Link harus link undangan grup WhatsApp (https://chat.whatsapp.com/...).'],
        );
        $link = $data['link'] ?? null;

        DB::transaction(function () use ($program, $rute, $link) {
            Program::kunciBelumDiarsipkan($program->id);
            abort_unless($program->melayani($rute->id), 404);
            $program->rute()->updateExistingPivot($rute->id, ['grup_whatsapp' => $link]);
            Audit::catat(AksiAudit::UbahGrupWhatsapp, $program->namaDiLog(), "rute {$rute->nama}: ".($link ?? 'dikosongkan'));
        });

        return redirect("/admin/program/{$program->id}")->with('pesan', "Grup WhatsApp rute {$rute->nama} disimpan.");
    }
}
