<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AksiAudit;
use App\Enums\JenisNotifikasi;
use App\Http\Controllers\Controller;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Admin mengaktifkan atau mematikan tiap jenis Notifikasi email. */
class NotifikasiController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/notifikasi', [
            'daftar' => array_map(fn (JenisNotifikasi $jenis) => [
                'jenis' => $jenis->value,
                'label' => $jenis->label(),
                'aktif' => $jenis->aktif(),
            ], JenisNotifikasi::cases()),
        ]);
    }

    public function update(Request $request, JenisNotifikasi $jenis): RedirectResponse
    {
        $request->validate(['aktif' => ['required', 'boolean']]);
        $aktif = $request->boolean('aktif');

        DB::transaction(function () use ($jenis, $aktif) {
            if ($jenis->atur($aktif)) {
                Audit::catat(AksiAudit::UbahNotifikasi, "Notifikasi {$jenis->label()}", $aktif ? 'mati → aktif' : 'aktif → mati');
            }
        });

        return redirect('/admin/notifikasi')
            ->with('pesan', "Notifikasi {$jenis->label()} ".($aktif ? 'diaktifkan.' : 'dimatikan.'));
    }
}
