<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * File KK disimpan terenkripsi (APP_KEY, lihat ADR 0002) di disk `kk`, di luar folder publik.
 */
final class FileKk
{
    /** @return string lokasi file di disk `kk` */
    public static function simpan(UploadedFile $file): string
    {
        $lokasi = now()->format('Y/m').'/'.Str::uuid7()->toString();
        Storage::disk('kk')->put($lokasi, Crypt::encryptString((string) $file->get()));

        return $lokasi;
    }

    public static function ada(string $lokasi): bool
    {
        return Storage::disk('kk')->exists($lokasi);
    }

    public static function baca(string $lokasi): string
    {
        return Crypt::decryptString((string) Storage::disk('kk')->get($lokasi));
    }

    public static function hapus(string $lokasi): void
    {
        Storage::disk('kk')->delete($lokasi);
    }
}
