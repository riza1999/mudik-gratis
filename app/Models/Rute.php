<?php

namespace App\Models;

use App\Enums\StatusPendaftaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\DB;

/**
 * Tujuan dari Palangkaraya, dalam satu daftar induk; empat rute awal diisi oleh migrasi, sisanya diatur admin.
 * Setiap program memilih rute yang dilayaninya.
 *
 * @property string $nama
 * @property int|null $bis_sum_kapasitas
 * @property int|null $kursi_terpakai
 * @property int|null $orang_menunggu
 * @property bool|null $ditutup pendaftarannya ditutup di program yang dimuat
 * @property-read Collection<int, Bis> $bis
 */
class Rute extends Model
{
    protected $table = 'rute';

    public $timestamps = false;

    protected $fillable = ['nama', 'urutan'];

    /** Nama objek di log audit. */
    public function namaDiLog(): string
    {
        return "Rute {$this->nama}";
    }

    /** Dipilih program, punya bis, atau punya pendaftaran: tidak bisa dihapus. */
    public function dipakai(): bool
    {
        return DB::table('program_rute')->where('rute_id', $this->id)->exists()
            || $this->bis()->exists()
            || Pendaftaran::query()->where('rute_id', $this->id)->exists();
    }

    /**
     * Rute yang dilayani program ini, berurutan; kosong tanpa program.
     *
     * @return Builder<Rute>
     */
    public static function dilayani(?Program $program): Builder
    {
        return self::query()
            ->whereIn('id', DB::table('program_rute')->where('program_id', $program?->id)->select('rute_id'))
            ->orderBy('urutan');
    }

    /**
     * Rute yang dilayani satu program (bawaan: program aktif), beserta kuota, kursi terpakai, orang menunggu, dan tanda ditutupnya.
     * Kuota program diarsipkan diambil dari salinan saat diarsipkan.
     *
     * @return Collection<int, Rute>
     */
    public static function semua(?Program $program = null): Collection
    {
        $program ??= Program::aktif();

        $daftar = self::dilayani($program)
            ->withSum(['bis' => fn (Builder $q) => $q->where('program_id', $program?->id)], 'kapasitas')
            ->withCount([
                'penumpang as kursi_terpakai' => fn (Builder $q) => self::saringBerkursi($q, $program, StatusPendaftaran::Diterima),
                'penumpang as orang_menunggu' => fn (Builder $q) => self::saringBerkursi($q, $program, StatusPendaftaran::Menunggu),
            ])
            ->get();

        $ditutup = $program?->rute()->wherePivot('ditutup', true)->pluck('rute.id');
        // Bukan each(): nilai false dari callback menghentikan perulangannya.
        foreach ($daftar as $rute) {
            $rute->ditutup = (bool) $ditutup?->contains($rute->id);
        }

        if ($program?->diarsipkan()) {
            $daftar->each(fn (self $rute) => $rute->bis_sum_kapasitas = $program->kuota_arsip[$rute->id] ?? 0);
        }

        return $daftar;
    }

    /**
     * Ringkasan setiap rute untuk tabel admin: program aktif (dashboard), atau program arsip.
     *
     * @return list<array{id: int, nama: string, pendaftar: int, status: array<string, int>, kursiTerpakai: int, kuota: int, sisaKuota: int, ditutup: bool}>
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
                'ditutup' => (bool) $rute->ditutup,
            ];
        })->values()->all();
    }

    /**
     * Sisa kuota dihitung langsung dari database. Panggil di dalam transaksi setelah
     * baris rute dikunci (lockForUpdate), supaya pengiriman bersamaan tidak melampaui kuota.
     */
    public function sisaKuotaTerkini(?Program $program): int
    {
        return $this->kuotaTerkini($program) - $this->kursiTerpakaiTerkini($program);
    }

    /** Kuota dihitung langsung dari database (lihat sisaKuotaTerkini). */
    public function kuotaTerkini(?Program $program): int
    {
        return (int) $this->bis()->where('program_id', $program?->id)->sum('kapasitas');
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

    /** Kuota = jumlah kapasitas semua bis program di rute ini. Rute harus dimuat lewat semua(). */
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
        $teks = match (true) {
            (bool) $this->ditutup => 'Ditutup',
            $this->penuh() => 'Penuh',
            default => "{$this->sisaKuota()} kursi kosong",
        };

        return $this->orang_menunggu ? "{$teks}, {$this->orang_menunggu} orang menunggu verifikasi" : $teks;
    }

    /**
     * Bis rute ini di satu program, dalam urutan nomor alami (S-2 sebelum S-10); urutan pengisian pembagian.
     *
     * @return Collection<int, Bis>
     */
    public function bisBerurutan(?Program $program): Collection
    {
        return $this->bis()->where('program_id', $program?->id)->get()->sortBy('nomor', SORT_NATURAL)->values();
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
