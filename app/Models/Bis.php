<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $rute_id
 * @property string $nomor
 * @property int $kapasitas
 */
class Bis extends Model
{
    /** Batas wajar kapasitas satu bis, untuk menangkap salah ketik. */
    public const KAPASITAS_MAKS = 100;

    protected $table = 'bis';

    protected $fillable = ['rute_id', 'nomor', 'kapasitas'];
}
