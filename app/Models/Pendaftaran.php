<?php

namespace App\Models;

use App\Enums\StatusPendaftaran;
use App\Support\KodePendaftaran;
use App\Support\PesanWhatsapp;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Satu pengajuan per nomor KK, diidentifikasi dengan kode pendaftaran.
 *
 * @property int $program_id
 * @property int $rute_id
 * @property int|null $bis_id
 * @property string $kode
 * @property StatusPendaftaran $status
 * @property string $nomor_kk
 * @property string $nama_pendaftar
 * @property string $nomor_whatsapp
 * @property string|null $email kosong untuk pendaftaran lama dan setelah dianonimkan
 * @property string|null $lokasi_file_kk kosong setelah file dihapus
 * @property string|null $nomor_bis_arsip
 * @property-read Program $program
 * @property string|null $alasan_penolakan
 * @property bool $penerimaan_dicabut ditolak karena penerimaannya dicabut admin
 * @property Carbon $created_at
 * @property Carbon $diajukan_pada waktu terakhir diajukan (pertama kali atau kirim ulang)
 * @property-read Rute $rute
 * @property-read Bis|null $bis
 * @property-read int|null $penumpang_count
 * @property-read Collection<int, Penumpang> $penumpang
 */
class Pendaftaran extends Model
{
    /** Batas penumpang dalam satu pendaftaran, termasuk balita. */
    public const MAKS_PENUMPANG = 5;

    public const PERINGATAN_TANPA_BATAL = 'Pendaftaran yang sudah dikirim tidak bisa dibatalkan. Periksa lagi data Anda sebelum mengirim.';

    protected $table = 'pendaftaran';

    protected $fillable = [
        'program_id', 'rute_id', 'kode', 'status', 'nomor_kk', 'nama_pendaftar',
        'nomor_whatsapp', 'email', 'lokasi_file_kk', 'alasan_penolakan', 'penerimaan_dicabut', 'diajukan_pada',
    ];

    public const HANYA_DITOLAK_BISA_DIKIRIM_ULANG = 'Hanya pendaftaran yang ditolak yang bisa diperbaiki dan dikirim ulang.';

    /**
     * Pencarian petugas: kode pendaftaran, nomor KK, nama pendaftar, atau nama penumpang.
     *
     * @param  Builder<Pendaftaran>  $query
     */
    #[Scope]
    protected function cocok(Builder $query, string $cari): void
    {
        // LIKE tidak membedakan huruf besar-kecil di SQLite maupun collation bawaan MySQL.
        // % dan _ dibuang supaya tidak menjadi wildcard (tanda escape LIKE berbeda antar database).
        $nama = str_replace(['%', '_'], '', $cari);
        $pola = $nama === '' ? null : '%'.$nama.'%';

        $query->where(fn (Builder $q) => $q
            ->where('kode', KodePendaftaran::rapikan($cari))
            ->orWhere('nomor_kk', $cari)
            ->when($pola, fn (Builder $q) => $q
                ->orWhere('nama_pendaftar', 'like', $pola)
                ->orWhereHas('penumpang', fn (Builder $p) => $p->where('nama', 'like', $pola))));
    }

    /** Kirim ulang: hanya pendaftaran ditolak, selama pendaftaran programnya buka dan masih ada rute yang tidak ditutup. */
    public function bisaDikirimUlang(): bool
    {
        return $this->status === StatusPendaftaran::Ditolak && $this->programnyaBuka() && $this->program->adaRuteTidakDitutup();
    }

    public function programnyaBuka(): bool
    {
        return Program::yangMenerimaPendaftaran()?->id === $this->program_id;
    }

    /**
     * Penanda versi data untuk formulir keputusan verifikator dan antrean email: berubah setiap kali
     * pendaftaran diajukan (pertama kali atau kirim ulang).
     */
    public function versi(): string
    {
        return (string) $this->getRawOriginal('diajukan_pada');
    }

    /**
     * Tautan wa.me untuk petugas: hanya membuka percakapan; petugas sendiri yang mengirim. Setelah
     * diputuskan, pesannya terisi dari template. Nomor sudah disimpan dalam bentuk 62... saat pendaftaran.
     */
    public function tautanWhatsapp(): string
    {
        $pesan = PesanWhatsapp::untuk($this);

        return 'https://wa.me/'.preg_replace('/\D/', '', $this->nomor_whatsapp)
            .($pesan === null ? '' : '?text='.rawurlencode($pesan));
    }

    /** Nomor WhatsApp dalam bentuk yang biasa diketik pendaftar (08...). */
    public function nomorWhatsappLokal(): string
    {
        return '0'.substr($this->nomor_whatsapp, 2);
    }

    /**
     * Jumlah pendaftaran per rute dan status di satu program, untuk dashboard admin.
     * Skala kurang dari seribu pendaftaran, jadi cukup dihitung di PHP.
     *
     * @return \Illuminate\Support\Collection<array-key, \Illuminate\Support\Collection<array-key, int>> rute_id => (status => jumlah)
     */
    public static function jumlahPerRuteDanStatus(?Program $program): \Illuminate\Support\Collection
    {
        return self::query()
            ->where('program_id', $program?->id)
            ->get(['rute_id', 'status'])
            ->groupBy('rute_id')
            ->map(fn ($perRute) => $perRute->countBy(fn (self $p) => $p->status->value));
    }

    /** Nama objek di log audit: kode, bukan nama pendaftar. */
    public function namaDiLog(): string
    {
        return "Pendaftaran {$this->kode}";
    }

    /** Kursi terpakai: penumpang dikurangi balita (menurut usia berlaku). */
    public function kursiTerpakai(): int
    {
        return $this->penumpang->reject(fn (Penumpang $p) => $p->balita())->count();
    }

    /** Menunggu atau diterima (lihat StatusPendaftaran::aktif). */
    public function aktif(): bool
    {
        return in_array($this->status, StatusPendaftaran::aktif(), true);
    }

    /** @return BelongsTo<Program, $this> */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * Bis yang boleh ditampilkan ke pendaftar: hanya untuk pendaftaran diterima yang sudah punya bis,
     * setelah pembagian rutenya diumumkan.
     */
    public function bisDiumumkan(): ?Bis
    {
        if ($this->status !== StatusPendaftaran::Diterima || $this->bis_id === null) {
            return null;
        }

        return Pembagian::untuk($this->program, $this->rute_id)?->diumumkan() ? $this->bis : null;
    }

    /** Nomor bis di halaman status; program arsip memakai salinannya, karena bis bisa diubah atau dihapus. */
    public function nomorBisDiumumkan(): ?string
    {
        if ($this->program->diarsipkan()) {
            return $this->status === StatusPendaftaran::Diterima ? $this->nomor_bis_arsip : null;
        }

        return $this->bisDiumumkan()?->nomor;
    }

    /** @return BelongsTo<Bis, $this> */
    public function bis(): BelongsTo
    {
        return $this->belongsTo(Bis::class);
    }

    /** @return BelongsTo<Rute, $this> */
    public function rute(): BelongsTo
    {
        return $this->belongsTo(Rute::class);
    }

    /** @return HasMany<Penumpang, $this> */
    public function penumpang(): HasMany
    {
        return $this->hasMany(Penumpang::class)->orderBy('id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => StatusPendaftaran::class, 'diajukan_pada' => 'datetime', 'penerimaan_dicabut' => 'boolean'];
    }
}
