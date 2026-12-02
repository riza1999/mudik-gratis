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
 * @property Carbon|null $diumumkan_pada
 */
class Pembagian extends Model
{
    protected $table = 'pembagian';

    public $timestamps = false;

    protected $fillable = ['program_id', 'rute_id', 'dibuat_pada', 'diumumkan_pada'];

    public static function untuk(?Program $program, int $idRute): ?self
    {
        return self::query()->where('program_id', $program?->id)->where('rute_id', $idRute)->first();
    }

    /** Setelah diumumkan, pembagian terkunci: tidak bisa dibuat ulang atau diubah. */
    public function diumumkan(): bool
    {
        return $this->diumumkan_pada !== null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['dibuat_pada' => 'datetime', 'diumumkan_pada' => 'datetime'];
    }
}
