<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Pembagian bis satu rute di satu program. Penempatannya disimpan di pendaftaran.bis_id.
 *
 * @property int $program_id
 * @property int $rute_id
 * @property Carbon $dibuat_pada
 */
class Pembagian extends Model
{
    protected $table = 'pembagian';

    public $timestamps = false;

    protected $fillable = ['program_id', 'rute_id', 'dibuat_pada'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['dibuat_pada' => 'datetime'];
    }
}
