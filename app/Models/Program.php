<?php

namespace App\Models;

use App\Enums\StatusJadwal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Satu periode mudik gratis. Hanya satu program aktif (belum diarsipkan).
 *
 * @property string $nama
 * @property Carbon $buka_pada
 * @property Carbon $tutup_pada
 * @property Carbon $tanggal_berangkat
 * @property bool $ditutup_manual
 * @property Carbon|null $diarsipkan_pada
 */
class Program extends Model
{
    protected $table = 'program';

    protected $fillable = ['nama', 'buka_pada', 'tutup_pada', 'tanggal_berangkat'];

    public static function aktif(): ?self
    {
        return self::query()->whereNull('diarsipkan_pada')->first();
    }

    /** Buka hanya di antara jadwal buka (termasuk) dan tutup (tidak termasuk), kecuali ditutup manual. */
    public function statusJadwal(): StatusJadwal
    {
        $sekarang = now();

        return match (true) {
            $this->ditutup_manual, $sekarang->gte($this->tutup_pada) => StatusJadwal::Ditutup,
            $sekarang->lt($this->buka_pada) => StatusJadwal::BelumDibuka,
            default => StatusJadwal::Buka,
        };
    }

    /** Formulir pendaftaran hanya menerima kiriman saat ada program aktif yang jadwalnya buka. */
    public static function yangMenerimaPendaftaran(): ?self
    {
        $program = self::aktif();

        return $program?->statusJadwal() === StatusJadwal::Buka ? $program : null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'buka_pada' => 'datetime',
            'tutup_pada' => 'datetime',
            'tanggal_berangkat' => 'date',
            'ditutup_manual' => 'boolean',
            'diarsipkan_pada' => 'datetime',
        ];
    }
}
