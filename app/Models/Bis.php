<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $rute_id
 * @property string $nomor
 * @property int $kapasitas
 * @property-read Rute $rute
 */
class Bis extends Model
{
    /** Batas wajar kapasitas satu bis, untuk menangkap salah ketik. */
    public const KAPASITAS_MAKS = 100;

    protected $table = 'bis';

    protected $fillable = ['rute_id', 'nomor', 'kapasitas'];

    /** Nama objek di log audit. */
    public function namaDiLog(): string
    {
        return "Bis {$this->nomor} ({$this->rute->nama})";
    }

    /** @return BelongsTo<Rute, $this> */
    public function rute(): BelongsTo
    {
        return $this->belongsTo(Rute::class);
    }
}
