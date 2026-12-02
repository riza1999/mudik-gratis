<?php

namespace App\Models;

use App\Enums\StatusPendaftaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Tujuan dari Palangkaraya. Empat rute tetap, diisi oleh migrasi.
 *
 * @property string $nama
 * @property int|null $bis_sum_kapasitas
 * @property int|null $penumpang_memakai_kuota
 * @property-read Collection<int, Bis> $bis
 */
class Rute extends Model
{
    protected $table = 'rute';

    public $timestamps = false;

    /**
     * Semua rute berurutan, beserta kuota dan penumpang yang memakai kuota di program aktif.
     *
     * @return Collection<int, Rute>
     */
    public static function semua(): Collection
    {
        $program = Program::aktif();

        return self::query()
            ->orderBy('urutan')
            ->withSum('bis', 'kapasitas')
            ->withCount(['penumpang as penumpang_memakai_kuota' => fn (Builder $q) => $q
                ->where('pendaftaran.program_id', $program?->id)
                ->whereIn('pendaftaran.status', StatusPendaftaran::memakaiKuota())])
            ->get();
    }

    /** Kuota = jumlah kapasitas semua bis di rute ini. Rute harus dimuat lewat semua(). */
    public function kuota(): int
    {
        return (int) $this->bis_sum_kapasitas;
    }

    /**
     * Sisa kuota = kuota dikurangi penumpang pendaftaran menunggu dan diterima.
     * Balita belum dikenali, jadi setiap penumpang dihitung satu kursi (balita: tiket #5).
     */
    public function sisaKuota(): int
    {
        return $this->kuota() - (int) $this->penumpang_memakai_kuota;
    }

    /** @return HasMany<Bis, $this> */
    public function bis(): HasMany
    {
        return $this->hasMany(Bis::class)->orderBy('nomor');
    }

    /** @return HasManyThrough<Penumpang, Pendaftaran, $this> */
    public function penumpang(): HasManyThrough
    {
        return $this->hasManyThrough(Penumpang::class, Pendaftaran::class);
    }
}
