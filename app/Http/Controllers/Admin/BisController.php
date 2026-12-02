<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bis;
use App\Models\Rute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Illuminate\View\View;

/** Admin mengatur bis per rute. Kuota rute mengikuti jumlah kapasitas bisnya. */
class BisController extends Controller
{
    public function index(): View
    {
        return view('admin.bis', ['daftarRute' => Rute::semua()->load('bis')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'rute_id' => ['required', 'integer', 'exists:rute,id'],
            ...$this->aturanBis(Rule::unique('bis')->where('rute_id', $request->integer('rute_id'))),
        ], $this->pesan());

        Bis::create($data);

        return redirect('/admin/bis')->with('pesan', "Bis {$data['nomor']} ditambahkan.");
    }

    public function update(Request $request, Bis $bis): RedirectResponse
    {
        $data = $request->validate([
            ...$this->aturanBis(Rule::unique('bis')->where('rute_id', $bis->rute_id)->ignore($bis)),
        ], $this->pesan());

        $bis->update($data);

        return redirect('/admin/bis')->with('pesan', "Bis {$bis->nomor} diubah.");
    }

    public function destroy(Bis $bis): RedirectResponse
    {
        $bis->delete();

        return redirect('/admin/bis')->with('pesan', "Bis {$bis->nomor} dihapus.");
    }

    /**
     * Nomor unik dalam satu rute; kapasitas 1 sampai Bis::KAPASITAS_MAKS kursi.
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
