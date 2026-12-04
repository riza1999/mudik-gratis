<?php

namespace App\Models;

use App\Enums\StatusPendaftaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kendaraan milik satu program, melayani satu rute.
 *
 * @property int $program_id
 * @property int $rute_id
 * @property string $nomor
 * @property int $kapasitas
 * @property-read Rute $rute
 * @property-read Program $program
 */
class Bis extends Model
{
    /** Batas wajar kapasitas satu bis, untuk menangkap salah ketik. */
    public const KAPASITAS_MAKS = 100;

    protected $table = 'bis';

    protected $fillable = ['program_id', 'rute_id', 'nomor', 'kapasitas'];

    /** Kursi terpakai semua pendaftaran diterima yang ditempatkan di bis ini pada program tersebut. */
    public function kursiTerisi(?Program $program): int
    {
        return $this->diterima($program)->with('penumpang')->get()->sum(fn (Pendaftaran $p) => $p->kursiTerpakai());
    }

    /** Apakah nomor bis ini sudah diumumkan ke setidaknya satu pendaftar. */
    public function sudahDiumumkanKePendaftar(?Program $program): bool
    {
        return Pembagian::untuk($program, $this->rute_id)?->diumumkan() && $this->diterima($program)->exists();
    }

    /**
     * Pendaftaran diterima yang ditempatkan di bis ini pada program tersebut.
     *
     * @return Builder<Pendaftaran>
     */
    public function diterima(?Program $program): Builder
    {
        return Pendaftaran::query()
            ->where('program_id', $program?->id)
            ->where('bis_id', $this->getKey())
            ->where('status', StatusPendaftaran::Diterima);
    }

    /**
     * Isi bis per keluarga, urut nama pendaftar: urutan di layar check-in dan manifest.
     *
     * @return Collection<int, Pendaftaran>
     */
    public function perKeluarga(Program $program): Collection
    {
        return $this->diterima($program)->with('penumpang')->orderBy('nama_pendaftar')->orderBy('id')->get();
    }

    /** Nama objek di log audit. */
    public function namaDiLog(): string
    {
        return "Bis {$this->nomor} ({$this->rute->nama}, {$this->program->nama})";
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
}
