<?php

namespace App\Models;

use App\Enums\Kehadiran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Orang yang berangkat. Usia dihitung dari NIK per tanggal keberangkatan.
 *
 * @property int $pendaftaran_id
 * @property string $nama
 * @property string $nik
 * @property int $usia usia hasil hitung dari NIK
 * @property int|null $usia_koreksi usia koreksi verifikator; kalau ada, menggantikan hasil hitung
 * @property Kehadiran|null $kehadiran tanda check-in; null berarti belum
 * @property-read Pendaftaran $pendaftaran
 */
class Penumpang extends Model
{
    /** Penumpang di bawah usia ini (tahun, per tanggal keberangkatan) adalah balita. */
    public const BATAS_USIA_BALITA = 2;

    protected $table = 'penumpang';

    public $timestamps = false;

    protected $fillable = ['nama', 'nik', 'usia', 'usia_koreksi', 'kehadiran'];

    /**
     * Usia yang dipakai untuk balita, kursi terpakai, dan tampilan.
     * Aturan yang sama ditulis ulang dalam query di Rute::saringKursiTerpakai().
     */
    public function usiaBerlaku(): int
    {
        return $this->usia_koreksi ?? $this->usia;
    }

    /** Urutan penumpang dalam pendaftarannya (1, 2, ...), dipakai di log sebagai pengganti nama. */
    public function urutan(): int
    {
        return (int) self::query()
            ->where('pendaftaran_id', $this->pendaftaran_id)
            ->where('id', '<=', $this->id)
            ->count();
    }

    /** Balita tidak memakai kursi, tetapi tetap dihitung dalam batas 5 penumpang. */
    public function balita(): bool
    {
        return $this->usiaBerlaku() < self::BATAS_USIA_BALITA;
    }

    /** @return BelongsTo<Pendaftaran, $this> */
    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['kehadiran' => Kehadiran::class];
    }
}
