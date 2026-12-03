<?php

namespace App\Models;

use App\Enums\StatusPendaftaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Tujuan dari Palangkaraya. Empat rute tetap, diisi oleh migrasi.
 *
 * @property string $nama
 * @property int|null $bis_sum_kapasitas
 * @property int|null $kursi_terpakai
 * @property int|null $orang_menunggu
 * @property-read Collection<int, Bis> $bis
 */
class Rute extends Model
{
    protected $table = 'rute';

    public $timestamps = false;

    /**
     * Semua rute berurutan, beserta kuota, kursi terpakai, dan orang menunggu di program aktif, atau di program arsip
     * (kuotanya diambil dari salinan saat diarsipkan).
     *
     * @return Collection<int, Rute>
     */
    public static function semua(?Program $arsip = null): Collection
    {
        $program = $arsip ?? Program::aktif();

        $daftar = self::query()
            ->orderBy('urutan')
            ->withSum('bis', 'kapasitas')
            ->withCount([
                'penumpang as kursi_terpakai' => fn (Builder $q) => self::saringBerkursi($q, $program, StatusPendaftaran::Diterima),
                'penumpang as orang_menunggu' => fn (Builder $q) => self::saringBerkursi($q, $program, StatusPendaftaran::Menunggu),
            ])
            ->get();

        if ($arsip) {
            $daftar->each(fn (self $rute) => $rute->bis_sum_kapasitas = $arsip->kuota_arsip[$rute->id] ?? 0);
        }

        return $daftar;
    }

    /**
     * Ringkasan setiap rute untuk tabel admin: program aktif (dasbor), atau program arsip.
     *
     * @return list<array{id: int, nama: string, pendaftar: int, status: array<string, int>, kursiTerpakai: int, kuota: int, sisaKuota: int}>
     */
    public static function ringkasan(?Program $arsip = null): array
    {
        $jumlah = Pendaftaran::jumlahPerRuteDanStatus($arsip ?? Program::aktif());

        return self::semua($arsip)->map(function (self $rute) use ($jumlah) {
            $perStatus = $jumlah->get($rute->id, collect());

            return [
                'id' => $rute->id,
                'nama' => $rute->nama,
                'pendaftar' => (int) $perStatus->sum(),
                'status' => collect(StatusPendaftaran::cases())
                    ->mapWithKeys(fn (StatusPendaftaran $s) => [$s->value => (int) $perStatus->get($s->value, 0)])->all(),
                'kursiTerpakai' => $rute->kursiTerpakai(),
                'kuota' => $rute->kuota(),
                'sisaKuota' => $rute->sisaKuota(),
            ];
        })->values()->all();
    }

    /**
     * Sisa kuota dihitung langsung dari database. Panggil di dalam transaksi setelah
     * baris rute dikunci (lockForUpdate), supaya pengiriman bersamaan tidak melampaui kuota.
     */
    public function sisaKuotaTerkini(?Program $program): int
    {
        return $this->kuotaTerkini() - $this->kursiTerpakaiTerkini($program);
    }

    /** Kuota dihitung langsung dari database (lihat sisaKuotaTerkini). */
    public function kuotaTerkini(): int
    {
        return (int) $this->bis()->sum('kapasitas');
    }

    /** Kursi terpakai dihitung langsung dari database (lihat sisaKuotaTerkini). */
    public function kursiTerpakaiTerkini(?Program $program): int
    {
        return self::saringBerkursi($this->penumpang()->getQuery(), $program, StatusPendaftaran::Diterima)->count();
    }

    /**
     * Penumpang bukan balita dari pendaftaran berstatus $status di program ini.
     *
     * @param  Builder<Penumpang>  $penumpang
     * @return Builder<Penumpang>
     */
    private static function saringBerkursi(Builder $penumpang, ?Program $program, StatusPendaftaran $status): Builder
    {
        return $penumpang
            ->where(fn (Builder $q) => $q // balita (menurut usia berlaku) tidak memakai kursi
                ->where('penumpang.usia_koreksi', '>=', Penumpang::BATAS_USIA_BALITA)
                ->orWhere(fn (Builder $q) => $q
                    ->whereNull('penumpang.usia_koreksi')
                    ->where('penumpang.usia', '>=', Penumpang::BATAS_USIA_BALITA)))
            ->where('pendaftaran.program_id', $program?->id)
            ->where('pendaftaran.status', $status);
    }

    /** Kuota = jumlah kapasitas semua bis di rute ini. Rute harus dimuat lewat semua(). */
    public function kuota(): int
    {
        return (int) $this->bis_sum_kapasitas;
    }

    /** Sisa kuota = kuota dikurangi kursi terpakai (penumpang bukan balita) pendaftaran diterima. */
    public function sisaKuota(): int
    {
        return max(0, $this->kuota() - (int) $this->kursi_terpakai);
    }

    /** Kursi terpakai rute ini; rute harus dimuat lewat semua(). */
    public function kursiTerpakai(): int
    {
        return (int) $this->kursi_terpakai;
    }

    public function penuh(): bool
    {
        return $this->sisaKuota() === 0;
    }

    /** Teks kuota untuk formulir (beranda menyusunnya sendiri di React). Rute harus dimuat lewat semua(). */
    public function teksKuota(): string
    {
        $teks = $this->penuh() ? 'Penuh' : "{$this->sisaKuota()} kursi kosong";

        return $this->orang_menunggu ? "{$teks}, {$this->orang_menunggu} orang menunggu verifikasi" : $teks;
    }

    /**
     * Bis rute ini dalam urutan nomor alami (S-2 sebelum S-10); urutan pengisian pembagian.
     *
     * @return Collection<int, Bis>
     */
    public function bisBerurutan(): Collection
    {
        return $this->bis()->get()->sortBy('nomor', SORT_NATURAL)->values();
    }

    /** @return HasMany<Bis, $this> */
    public function bis(): HasMany
    {
        return $this->hasMany(Bis::class)->orderBy('nomor');
    }

    /** @return HasManyThrough<Penumpang, Pendaftaran, $this> */
    public function penumpang(): HasManyThrough
    {
        return $this->hasManyThrough(Penumpang::class, Pendaftaran::class);
    }
}
