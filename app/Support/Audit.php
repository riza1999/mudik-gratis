<?php

namespace App\Support;

use App\Enums\AksiAudit;
use App\Models\LogAudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Satu-satunya cara mencatat aksi (pengguna atau tugas terjadwal) ke log audit.
 * Setiap aksi baru wajib memanggil Audit::catat().
 */
final class Audit
{
    /**
     * Panggil di dalam transaksi yang sama dengan aksinya, supaya aksi tidak tersimpan tanpa catatan.
     * Objek dan ringkasan tidak boleh memuat nama, NIK, nomor KK, nomor WhatsApp, email, atau kata sandi.
     */
    public static function catat(AksiAudit $aksi, string $objek, ?string $ringkasan = null): void
    {
        LogAudit::create([
            'user_id' => Auth::id(),
            'aksi' => $aksi,
            'objek' => $objek,
            'ringkasan' => $ringkasan,
            'dicatat_pada' => now(),
        ]);
    }

    /**
     * Ringkasan perubahan model yang baru disimpan, mis. "kapasitas: 40 → 35". Hanya kolom yang
     * disebut di $kolomBerlabel (kolom => label istilah domain) yang dimasukkan, supaya data pribadi
     * tidak ikut tercatat. Panggil setelah save()/update(); null kalau tidak ada yang berubah.
     *
     * @param  array<string, string>  $kolomBerlabel
     */
    public static function perubahan(Model $model, array $kolomBerlabel): ?string
    {
        $bagian = [];
        foreach ($kolomBerlabel as $kolom => $label) {
            if ($model->wasChanged($kolom)) {
                $bagian[] = $label.': '.self::teks($model->getPrevious()[$kolom] ?? null).' → '.self::teks($model->getAttributes()[$kolom] ?? null);
            }
        }

        return $bagian === [] ? null : implode('; ', $bagian);
    }

    private static function teks(mixed $nilai): string
    {
        return match (true) {
            $nilai === null => '(kosong)',
            is_bool($nilai) => $nilai ? 'ya' : 'tidak',
            $nilai instanceof \BackedEnum => (string) $nilai->value,
            $nilai instanceof \DateTimeInterface => $nilai->format('Y-m-d H:i'),
            // Nilai mentah tanggal dari database: "2027-03-07 00:00:00" → "2027-03-07", detik dibuang.
            default => (string) preg_replace(['/^(\d{4}-\d{2}-\d{2}) 00:00:00$/', '/^(\d{4}-\d{2}-\d{2} \d{2}:\d{2}):00$/'], '$1', (string) $nilai),
        };
    }
}
