<?php

namespace App\Models;

use App\Enums\StatusPendaftaran;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu pengajuan per nomor KK, diidentifikasi dengan kode pendaftaran.
 *
 * @property int $program_id
 * @property int $rute_id
 * @property string $kode
 * @property StatusPendaftaran $status
 * @property string $nomor_kk
 * @property string $nama_pendaftar
 * @property string $nomor_whatsapp
 * @property string $lokasi_file_kk
 * @property string|null $alasan_penolakan
 * @property \Illuminate\Support\Carbon $created_at
 * @property-read Rute $rute
 * @property-read Collection<int, Penumpang> $penumpang
 */
class Pendaftaran extends Model
{
    /** Batas penumpang dalam satu pendaftaran, termasuk balita. */
    public const MAKS_PENUMPANG = 5;

    protected $table = 'pendaftaran';

    protected $fillable = [
        'program_id', 'rute_id', 'kode', 'status', 'nomor_kk', 'nama_pendaftar',
        'nomor_whatsapp', 'lokasi_file_kk',
    ];

    /** Kode pendaftaran dipakai di URL halaman petugas, bukan id. */
    public function getRouteKeyName(): string
    {
        return 'kode';
    }

    /** Pendaftaran menunggu dan diterima memakai kuota rute. */
    public function memakaiKuota(): bool
    {
        return in_array($this->status, StatusPendaftaran::memakaiKuota(), true);
    }

    /** @return BelongsTo<Program, $this> */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /** @return BelongsTo<Rute, $this> */
    public function rute(): BelongsTo
    {
        return $this->belongsTo(Rute::class);
    }

    /** @return HasMany<Penumpang, $this> */
    public function penumpang(): HasMany
    {
        return $this->hasMany(Penumpang::class)->orderBy('id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => StatusPendaftaran::class];
    }
}
