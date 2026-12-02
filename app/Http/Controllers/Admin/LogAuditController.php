<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AksiAudit;
use App\Http\Controllers\Controller;
use App\Models\LogAudit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Log audit hanya bisa dibaca admin. Tidak ada aksi ubah atau hapus. */
class LogAuditController extends Controller
{
    public function index(Request $request): View
    {
        // Halaman GET: saringan yang salah diabaikan dan pesannya ditampilkan di halaman yang sama,
        // bukan dialihkan ke halaman sebelumnya (yang bisa berupa URL salah yang sama).
        $validator = Validator::make($request->query(), [
            'pengguna' => ['nullable', 'integer'],
            'aksi' => ['nullable', Rule::enum(AksiAudit::class)],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ], [
            'dari.date_format' => 'Tanggal dari tidak valid.',
            'sampai.date_format' => 'Tanggal sampai tidak valid.',
            'sampai.after_or_equal' => 'Tanggal sampai tidak boleh sebelum tanggal dari.',
        ]);
        /** @var array{pengguna?: string, aksi?: string, dari?: string, sampai?: string} $saring */
        $saring = $validator->valid();

        $log = LogAudit::query()
            ->with('pengguna')
            ->when($saring['pengguna'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($saring['aksi'] ?? null, fn ($q, $aksi) => $q->where('aksi', $aksi))
            ->when($saring['dari'] ?? null, fn ($q, $dari) => $q->where('dicatat_pada', '>=', $dari.' 00:00:00'))
            ->when($saring['sampai'] ?? null, fn ($q, $sampai) => $q->where('dicatat_pada', '<=', $sampai.' 23:59:59'))
            ->orderByDesc('dicatat_pada')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.log', [
            'log' => $log,
            'saring' => $saring,
            'galatSaring' => $validator->errors()->all(),
            'daftarPengguna' => User::query()->orderBy('name')->get(),
            'daftarAksi' => AksiAudit::cases(),
        ]);
    }
}
