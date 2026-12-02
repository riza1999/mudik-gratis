<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AksiAudit;
use App\Enums\StatusPendaftaran;
use App\Http\Controllers\Controller;
use App\Models\Pembagian;
use App\Models\Pendaftaran;
use App\Models\Program;
use App\Models\Rute;
use App\Support\Audit;
use App\Support\PembagianBis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Admin membuat draf pembagian bis per rute dari pendaftaran yang diterima. */
class PembagianController extends Controller
{
    public function index(): View
    {
        $program = Program::aktif();

        return view('admin.pembagian-daftar', [
            'daftarRute' => Rute::query()->orderBy('urutan')->get(),
            'menunggu' => $this->jumlahPerRute($program, StatusPendaftaran::Menunggu),
            'diterima' => $this->jumlahPerRute($program, StatusPendaftaran::Diterima),
            'pembagian' => Pembagian::query()->where('program_id', $program?->id)->get()->keyBy('rute_id'),
        ]);
    }

    public function show(Rute $rute): View
    {
        $program = Program::aktif();
        $diterima = $this->diterima($program, $rute)->get();

        return view('admin.pembagian', [
            'rute' => $rute,
            'daftarBis' => $rute->bisBerurutan(),
            'perBis' => $diterima->whereNotNull('bis_id')->groupBy('bis_id'),
            'tidakMuat' => $diterima->whereNull('bis_id'),
            'pembagian' => Pembagian::query()->where('program_id', $program?->id)->where('rute_id', $rute->id)->first(),
            'pesanBlokir' => $this->pesanBlokir($program, $rute),
        ]);
    }

    /** Membuat (atau membuat ulang) draf pembagian rute ini. */
    public function store(Rute $rute): RedirectResponse
    {
        $program = Program::aktif() ?? abort(404);

        DB::transaction(function () use ($program, $rute) {
            // Kunci rute seperti saat mendaftar: pendaftaran dan perubahan bis tidak bisa menyalip.
            Rute::query()->lockForUpdate()->findOrFail($rute->id);

            if ($pesan = $this->pesanBlokir($program, $rute)) {
                throw ValidationException::withMessages(['pembagian' => $pesan]);
            }

            $diterima = $this->diterima($program, $rute)->get();
            $hasil = PembagianBis::bagi(
                $rute->bisBerurutan()->map(fn ($bis) => ['id' => $bis->id, 'kapasitas' => $bis->kapasitas])->all(),
                // Waktu daftar = waktu pertama mendaftar; kirim ulang tidak menggesernya.
                $diterima->map(fn (Pendaftaran $p) => ['id' => $p->id, 'kursi' => $p->kursiTerpakai(), 'waktu_daftar' => $p->created_at])->all(),
            );

            Pendaftaran::query()->whereIn('id', $diterima->modelKeys())->update(['bis_id' => null]);
            foreach ($hasil->penempatan as $idPendaftaran => $idBis) {
                Pendaftaran::query()->whereKey($idPendaftaran)->update(['bis_id' => $idBis]);
            }
            Pembagian::query()->updateOrCreate(
                ['program_id' => $program->id, 'rute_id' => $rute->id],
                ['dibuat_pada' => now()],
            );

            Audit::catat(AksiAudit::BuatPembagian, "Pembagian {$rute->nama}", sprintf(
                '%d pendaftaran ditempatkan, %d tidak muat', count($hasil->penempatan), count($hasil->tidakMuat),
            ));
        });

        return redirect("/admin/pembagian/{$rute->id}")->with('pesan', 'Draf pembagian dibuat.');
    }

    private function pesanBlokir(?Program $program, Rute $rute): ?string
    {
        $menunggu = Pendaftaran::query()
            ->where('program_id', $program?->id)
            ->where('rute_id', $rute->id)
            ->where('status', StatusPendaftaran::Menunggu)
            ->count();

        return $menunggu > 0
            ? "Pembagian belum bisa dibuat: masih ada {$menunggu} pendaftaran menunggu verifikasi di rute {$rute->nama}."
            : null;
    }

    /** @return \Illuminate\Database\Eloquent\Builder<Pendaftaran> */
    private function diterima(?Program $program, Rute $rute): \Illuminate\Database\Eloquent\Builder
    {
        return Pendaftaran::query()
            ->with('penumpang')
            ->where('program_id', $program?->id)
            ->where('rute_id', $rute->id)
            ->where('status', StatusPendaftaran::Diterima)
            ->orderBy('created_at')
            ->orderBy('id');
    }

    /** @return \Illuminate\Support\Collection<array-key, int> rute_id => jumlah */
    private function jumlahPerRute(?Program $program, StatusPendaftaran $status): \Illuminate\Support\Collection
    {
        return Pendaftaran::query()
            ->where('program_id', $program?->id)
            ->where('status', $status)
            ->pluck('rute_id')
            ->countBy();
    }
}
