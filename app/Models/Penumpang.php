<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Orang yang berangkat. Usia dihitung dari NIK per tanggal keberangkatan.
 *
 * @property string $nama
 * @property string $nik
 * @property int $usia
 */
class Penumpang extends Model
{
    /** Penumpang di bawah usia ini (tahun, per tanggal keberangkatan) adalah balita. */
    public const BATAS_USIA_BALITA = 2;

    protected $table = 'penumpang';

    public $timestamps = false;

    protected $fillable = ['nama', 'nik', 'usia'];

    /** Balita tidak memakai kursi, tetapi tetap dihitung dalam batas 5 penumpang. */
    public function balita(): bool
    {
        return $this->usia < self::BATAS_USIA_BALITA;
    }
}
