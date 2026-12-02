<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tujuan dari Palangkaraya. Empat rute tetap, diisi oleh migrasi.
 *
 * @property string $nama
 * @property int|null $bis_sum_kapasitas
 * @property-read Collection<int, Bis> $bis
 */
class Rute extends Model
{
    protected $table = 'rute';

    public $timestamps = false;

    /**
     * Semua rute berurutan, beserta total kapasitas bisnya.
     *
     * @return Collection<int, Rute>
     */
    public static function semua(): Collection
    {
        return self::query()->orderBy('urutan')->withSum('bis', 'kapasitas')->get();
    }

    /** Kuota = jumlah kapasitas semua bis di rute ini. Rute harus dimuat lewat semua(). */
    public function kuota(): int
    {
        return (int) $this->bis_sum_kapasitas;
    }

    /** @return HasMany<Bis, $this> */
    public function bis(): HasMany
    {
        return $this->hasMany(Bis::class)->orderBy('nomor');
    }
}
