<?php

namespace App\Models;

use App\Enums\StatusJadwal;
use App\Support\UsiaDariNik;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Satu periode mudik gratis: disiapkan, lalu aktif (hanya satu), lalu diarsipkan.
 *
 * @property string $nama
 * @property Carbon $buka_pada
 * @property Carbon $tutup_pada
 * @property Carbon $tanggal_berangkat
 * @property bool $ditutup_manual
 * @property Carbon|null $diaktifkan_pada
 * @property Carbon|null $diarsipkan_pada
 * @property array<int, int>|null $kuota_arsip rute_id => kuota saat diarsipkan
 * @property Carbon|null $dianonimkan_pada
 */
class Program extends Model
{
    protected $table = 'program';

    protected $fillable = ['nama', 'buka_pada', 'tutup_pada', 'tanggal_berangkat'];

    /** @return BelongsToMany<Rute, $this> */
    public function rute(): BelongsToMany
    {
        return $this->belongsToMany(Rute::class, 'program_rute')->withPivot('grup_whatsapp', 'ditutup');
    }

    public function melayani(int $idRute): bool
    {
        return $this->rute()->whereKey($idRute)->exists();
    }

    public function ruteDitutup(int $idRute): bool
    {
        return $this->rute()->wherePivot('ditutup', true)->whereKey($idRute)->exists();
    }

    public function adaRuteTidakDitutup(): bool
    {
        return $this->rute()->wherePivot('ditutup', false)->exists();
    }

    /** Link grup WhatsApp rute itu di program ini, atau null kalau belum diisi. */
    public function grupWhatsapp(int $idRute): ?string
    {
        return $this->rute()->pluck('program_rute.grup_whatsapp', 'rute.id')->get($idRute);
    }

    /** Nama objek di log audit. */
    public function namaDiLog(): string
    {
        return "Program {$this->nama}";
    }

    public static function aktif(): ?self
    {
        return self::query()->whereNotNull('diaktifkan_pada')->whereNull('diarsipkan_pada')->first();
    }

    /** `disiapkan`, `aktif`, atau `diarsipkan`. */
    public function status(): string
    {
        return match (true) {
            $this->diarsipkan() => 'diarsipkan',
            $this->diaktifkan_pada !== null => 'aktif',
            default => 'disiapkan',
        };
    }

    /** Program arsip hanya-baca dan tanpa file KK. */
    public function diarsipkan(): bool
    {
        return $this->diarsipkan_pada !== null;
    }

    /**
     * Dipanggil sebagai langkah pertama transaksi yang mengubah data program: mengunci baris program
     * (urutan kunci: program, lalu rute) dan menolak kalau pengarsipan sudah mendahului.
     */
    public static function kunciBelumDiarsipkan(int $id): void
    {
        abort_if(self::query()->lockForUpdate()->findOrFail($id)->diarsipkan(), 404);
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

    /**
     * Usia penumpang dihitung per tanggal keberangkatan, jadi dihitung ulang saat tanggal itu berubah.
     * NIK yang menjadi tidak valid karena tebakan abad bergeser tetap memakai usia lama.
     */
    public function hitungUlangUsiaPenumpang(): void
    {
        Penumpang::query()
            ->whereIn('pendaftaran_id', Pendaftaran::query()->where('program_id', $this->id)->select('id'))
            ->each(function (Penumpang $penumpang) {
                $usia = UsiaDariNik::hitung($penumpang->nik, $this->tanggal_berangkat);
                if ($usia !== null && $usia !== $penumpang->usia) {
                    $penumpang->update(['usia' => $usia]);
                }
            });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'buka_pada' => 'datetime',
            'tutup_pada' => 'datetime',
            'tanggal_berangkat' => 'date',
            'ditutup_manual' => 'boolean',
            'diaktifkan_pada' => 'datetime',
            'diarsipkan_pada' => 'datetime',
            'kuota_arsip' => 'array',
            'dianonimkan_pada' => 'datetime',
        ];
    }
}
