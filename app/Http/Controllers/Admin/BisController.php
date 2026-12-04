<?php

namespace App\Http\Controllers\Admin;

use App\Support\Audit;
use App\Enums\AksiAudit;
use App\Http\Controllers\Controller;
use App\Models\Bis;
use App\Models\Pembagian;
use App\Models\Program;
use App\Models\Rute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\ValidationException;

/** Admin mengatur bis per rute di halaman program. Kuota rute mengikuti jumlah kapasitas bisnya di program itu. */
class BisController extends Controller
{
    public function store(Request $request, Program $program): RedirectResponse
    {
        abort_if($program->diarsipkan(), 404);
        $data = $request->validate([
            'rute_id' => ['required', 'integer', 'exists:rute,id'],
            ...$this->aturanBis(Rule::unique('bis')->where('program_id', $program->id)->where('rute_id', $request->integer('rute_id'))),
        ], $this->pesan());

        DB::transaction(function () use ($program, $data) {
            Program::kunciBelumDiarsipkan($program->id);
            // Diperiksa setelah program dikunci: rute bisa sedang dikeluarkan.
            if (! $program->melayani((int) $data['rute_id'])) {
                $nama = Rute::query()->findOrFail($data['rute_id'])->nama;
                throw ValidationException::withMessages(['rute_id' => "Rute {$nama} tidak dilayani program ini."]);
            }
            $bis = Bis::create([...$data, 'program_id' => $program->id]);
            Audit::catat(AksiAudit::TambahBis, $bis->namaDiLog(), "kapasitas {$bis->kapasitas}");
        });

        return $this->keProgram($program->id, "Bis {$data['nomor']} ditambahkan.");
    }

    public function update(Request $request, Bis $bis): RedirectResponse
    {
        abort_if($bis->program->diarsipkan(), 404);
        $data = $request->validate([
            ...$this->aturanBis(Rule::unique('bis')->where('program_id', $bis->program_id)->where('rute_id', $bis->rute_id)->ignore($bis)),
        ], $this->pesan());

        DB::transaction(function () use ($bis, $data) {
            Program::kunciBelumDiarsipkan($bis->program_id);
            $this->pastikanKuotaCukup($bis, (int) $data['kapasitas'], 'kapasitas', 'Kapasitas tidak bisa dikurangi');
            $this->pastikanPengumumanTetapBerlaku($bis, $data['nomor'], (int) $data['kapasitas']);
            $bis->update($data);
            $perubahan = Audit::perubahan($bis, ['nomor' => 'nomor', 'kapasitas' => 'kapasitas']);
            if ($perubahan) {
                Audit::catat(AksiAudit::UbahBis, $bis->namaDiLog(), $perubahan);
            }
        });

        return $this->keProgram($bis->program_id, "Bis {$bis->nomor} diubah.");
    }

    public function destroy(Bis $bis): RedirectResponse
    {
        abort_if($bis->program->diarsipkan(), 404);
        DB::transaction(function () use ($bis) {
            Program::kunciBelumDiarsipkan($bis->program_id);
            $this->pastikanKuotaCukup($bis, 0, 'bis', "Bis {$bis->nomor} tidak bisa dihapus");
            // Diperiksa setelah rute dikunci oleh pastikanKuotaCukup, supaya pengumuman tidak menyalip.
            if (Pembagian::untuk($bis->program, $bis->rute_id)?->diumumkan()) {
                throw ValidationException::withMessages([
                    'bis' => "Bis {$bis->nomor} tidak bisa dihapus: pembagian rute {$bis->rute->nama} sudah diumumkan.",
                ]);
            }
            $bis->delete();
            Audit::catat(AksiAudit::HapusBis, $bis->namaDiLog(), "kapasitas {$bis->kapasitas}");
        });

        return $this->keProgram($bis->program_id, "Bis {$bis->nomor} dihapus.");
    }

    private function keProgram(int $idProgram, string $pesan): RedirectResponse
    {
        return redirect("/admin/program/{$idProgram}")->with('pesan', $pesan);
    }

    /**
     * Kuota rute tidak boleh turun di bawah kursi terpakai. Baris rute dikunci (sama seperti
     * saat pendaftaran disimpan), jadi pengurangan dan pendaftaran tidak bisa saling menyalip.
     */
    private function pastikanKuotaCukup(Bis $bis, int $kapasitasBaru, string $kolom, string $awalPesan): void
    {
        $rute = Rute::query()->lockForUpdate()->findOrFail($bis->rute_id);
        $bis->refresh(); // kapasitas terkini, dibaca setelah kunci
        $kuotaBaru = $rute->kuotaTerkini($bis->program) - $bis->kapasitas + $kapasitasBaru;
        $kursiTerpakai = $rute->kursiTerpakaiTerkini($bis->program);

        if ($kuotaBaru < $kursiTerpakai) {
            $kurang = $kursiTerpakai - $kuotaBaru;
            throw ValidationException::withMessages([$kolom => "{$awalPesan}: rute {$rute->nama} kekurangan {$kurang} kursi "
                ."untuk pendaftaran yang ada (kursi terpakai {$kursiTerpakai}, kuota akan menjadi {$kuotaBaru})."]);
        }
    }

    /**
     * Nomor bis yang sudah diumumkan ke pendaftar tidak boleh diganti, dan kapasitasnya tidak boleh
     * turun di bawah kursi terisi. Panggil setelah pastikanKuotaCukup (rute sudah dikunci).
     */
    private function pastikanPengumumanTetapBerlaku(Bis $bis, string $nomorBaru, int $kapasitasBaru): void
    {
        $program = $bis->program;
        if (! $bis->sudahDiumumkanKePendaftar($program)) {
            return;
        }

        if ($nomorBaru !== $bis->nomor) {
            throw ValidationException::withMessages(['nomor' => "Nomor bis {$bis->nomor} tidak bisa diganti: sudah diumumkan ke pendaftar."]);
        }
        $terisi = $bis->kursiTerisi($program);
        if ($kapasitasBaru < $bis->kapasitas && $kapasitasBaru < $terisi) {
            throw ValidationException::withMessages(['kapasitas' => "Kapasitas tidak bisa dikurangi: bis {$bis->nomor} sudah diumumkan dan terisi {$terisi} kursi."]);
        }
    }

    /**
     * Nomor unik per rute dalam satu program; kapasitas 1 sampai Bis::KAPASITAS_MAKS kursi.
     *
     * @return array<string, list<mixed>>
     */
    private function aturanBis(Unique $nomorUnik): array
    {
        return [
            'nomor' => ['required', 'string', 'max:20', $nomorUnik],
            'kapasitas' => ['required', 'integer', 'min:1', 'max:'.Bis::KAPASITAS_MAKS],
        ];
    }

    /** @return array<string, string> */
    private function pesan(): array
    {
        return [
            'nomor.unique' => 'Nomor bis ini sudah ada di rute yang sama.',
            'kapasitas.integer' => 'Kapasitas harus berupa angka.',
            'kapasitas.min' => 'Kapasitas minimal 1 kursi.',
            'kapasitas.max' => 'Kapasitas maksimal '.Bis::KAPASITAS_MAKS.' kursi.',
        ];
    }
}
