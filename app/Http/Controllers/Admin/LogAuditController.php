<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AksiAudit;
use App\Http\Controllers\Controller;
use App\Models\LogAudit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Log audit hanya bisa dibaca admin. Tidak ada aksi ubah atau hapus. */
class LogAuditController extends Controller
{
    public function index(Request $request): Response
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

        return Inertia::render('admin/log', [
            'catatan' => collect($log->items())->map(fn (LogAudit $catatan) => [
                'id' => $catatan->id,
                'waktu' => $catatan->dicatat_pada->translatedFormat('j M Y H.i'),
                'pengguna' => $catatan->pengguna?->name,
                'aksi' => $catatan->aksi->label(),
                'objek' => $catatan->objek,
                'ringkasan' => $catatan->ringkasan,
            ]),
            'halaman' => $this->halaman($log),
            'saringan' => [
                'pengguna' => isset($saring['pengguna']) ? (int) $saring['pengguna'] : null,
                'aksi' => $saring['aksi'] ?? null,
                'dari' => $saring['dari'] ?? null,
                'sampai' => $saring['sampai'] ?? null,
            ],
            // Satu pesan per isian saringan.
            'galatSaring' => array_map(fn (array $pesan) => $pesan[0], $validator->errors()->toArray()),
            'pilihanPengguna' => User::query()->orderBy('name')->get()
                ->map(fn (User $u) => ['id' => $u->id, 'label' => "{$u->name} ({$u->username})"]),
            'pilihanAksi' => array_map(fn (AksiAudit $a) => ['nilai' => $a->value, 'label' => $a->label()], AksiAudit::cases()),
        ]);
    }
}
