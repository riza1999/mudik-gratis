<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $nama
 * @property string $nik
 */
class Penumpang extends Model
{
    protected $table = 'penumpang';

    public $timestamps = false;

    protected $fillable = ['nama', 'nik'];
}
